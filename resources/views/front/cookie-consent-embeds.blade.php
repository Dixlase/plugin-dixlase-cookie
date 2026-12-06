{{--
This file is part of DixlaseCookie.

Copyright (C) 2026 exc-D inc. and Dixlase contributors
https://exc-d.com

DixlaseCookie is dual-licensed. You may use this file under either:

  (a) the GNU General Public License version 3 or later, as published
      by the Free Software Foundation; or

  (b) a commercial license agreement obtained from exc-D inc.

Unless you have entered into a commercial license agreement, this
file is governed by the GPL terms below.

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program. If not, see <https://www.gnu.org/licenses/>.
--}}

{{--
    Client consent primitive for deferred third-party embeds.

    Two parts, both injected with the banner (so they ship only where the
    banner is enabled):

    1. A non-executable JSON state blob (#dxlc-consent-state) carrying the
       visitor's current category snapshot and the policy version.
    2. A small vanilla-JS layer (no Alpine dependency, so it runs even
       though it is injected before the theme's module scripts) that:
       - exposes `window.DixlaseCookie` with has(category), categories()
         and onChange(callback);
       - listens for the `dixlase-cookie:changed` event the banner fires
         when a visitor records a decision;
       - activates any `[data-dxlc-embed]` placeholder whose category is
         consented, and otherwise shows a compact notice with an allow
         button that records consent for that one category.

    CSP: the executable block is the literal `<script @cspNonce>` form the
    strict-mode policy requires (nonce fixed per request; this partial is
    rendered inside the `web` group before the CSP header is built, so the
    nonce matches). No inline event handlers, no eval.

    Expects:
    - $current:        array<string,bool>  the visitor's current snapshot
    - $consentVersion: int|null            the current policy version
    - $managed:        list<string>         the categories the banner manages;
                       a placeholder whose category is NOT in this set is
                       activated as-is (the banner can never gate it)
--}}
@php
    $current = $current ?? [];
    $consentVersion = $consentVersion ?? null;
    $managed = array_values(array_filter((array) ($managed ?? []), 'is_string'));
    // Assembled here (not inline in the directives below) so Blade's
    // directive parser never has to balance the nested calls / brackets.
    $dxlcState = ['categories' => (object) array_map(fn ($v) => (bool) $v, $current), 'version' => $consentVersion, 'managed' => $managed];
    $dxlcAcceptUrl = route('dixlase-cookie::cookie-consent.accept');
    $dxlcCsrf = csrf_token();
    $dxlcStrings = [
        'notice' => __('dixlase-cookie::front/cookie-consent.embed_gate.notice'),
        'noticeGeneric' => __('dixlase-cookie::front/cookie-consent.embed_gate.notice_generic'),
        'allow' => __('dixlase-cookie::front/cookie-consent.embed_gate.allow'),
    ];
@endphp

<script type="application/json" id="dxlc-consent-state">@json($dxlcState)</script>

<script @cspNonce>
(function () {
    'use strict';

    var ACCEPT_URL = @json($dxlcAcceptUrl);
    var CSRF = @json($dxlcCsrf);
    var STRINGS = @json($dxlcStrings);
    var CHANGED_EVENT = 'dixlase-cookie:changed';

    // Current category map, seeded from the JSON state blob. Updated in
    // place whenever a decision is recorded.
    var categories = {};
    var version = null;
    // Set of category keys the banner manages, as a lookup map. A
    // placeholder whose category is absent here cannot be gated (there is
    // no toggle for it and the accept endpoint would not record it), so it
    // is activated as-is rather than stranded. An absent/empty list is
    // treated as "manages everything" so an older state blob keeps the
    // prior gate-everything behaviour rather than opening embeds wholesale.
    var managed = null;
    try {
        var el = document.getElementById('dxlc-consent-state');
        if (el) {
            var state = JSON.parse(el.textContent || '{}') || {};
            categories = state.categories || {};
            version = typeof state.version === 'undefined' ? null : state.version;
            if (Array.isArray(state.managed) && state.managed.length) {
                managed = {};
                for (var m = 0; m < state.managed.length; m++) {
                    managed[state.managed[m]] = true;
                }
            }
        }
    } catch (e) { categories = {}; }

    var subscribers = [];

    function has(category) {
        return categories[category] === true;
    }

    // Whether the banner manages this category. When the state blob did
    // not carry a managed list (null), fall back to "managed" so behaviour
    // matches the pre-managed-list client: gate on consent only.
    function isManaged(category) {
        return managed === null ? true : managed[category] === true;
    }

    function snapshot() {
        var copy = {};
        Object.keys(categories).forEach(function (k) { copy[k] = categories[k] === true; });
        return copy;
    }

    function onChange(callback) {
        if (typeof callback === 'function') { subscribers.push(callback); }
    }

    function notify() {
        var snap = snapshot();
        subscribers.forEach(function (cb) {
            try { cb(snap); } catch (e) {}
        });
    }

    // --- Public API -------------------------------------------------------
    var api = window.DixlaseCookie || {};
    api.has = has;
    api.categories = snapshot;
    api.onChange = onChange;
    api.version = function () { return version; };
    window.DixlaseCookie = api;

    // --- Placeholder activation ------------------------------------------
    function activate(container) {
        if (container.hasAttribute('data-dxlc-activated')) { return; }
        container.setAttribute('data-dxlc-activated', '');

        var placeholder = container.querySelector('[data-dxlc-placeholder]');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.removeChild(placeholder);
        }

        // The real embed lives in a <template> so its iframe/script does
        // not load until it is cloned into the live DOM here.
        var tpl = container.querySelector('template[data-dxlc-embed-content]');
        if (tpl && tpl.content) {
            container.appendChild(tpl.content.cloneNode(true));
            if (tpl.parentNode) { tpl.parentNode.removeChild(tpl); }
            runScripts(container);
        }
    }

    // A script element moved from a <template> into the live DOM via cloneNode
    // does NOT execute (per the HTML spec), so an embed that needs a loader
    // — X's widgets.js, say — would never run on activation. Re-create each
    // script element so the browser runs it. This does not widen CSP: the
    // policy still decides whether each script's src (or inline body) is
    // allowed, so a provider script only runs where the operator has
    // allowlisted it. Scope is the one embed container, so only this embed's
    // scripts re-run.
    function runScripts(container) {
        var scripts = container.querySelectorAll('script');
        for (var i = 0; i < scripts.length; i++) {
            var old = scripts[i];
            var fresh = document.createElement('script');
            for (var a = 0; a < old.attributes.length; a++) {
                fresh.setAttribute(old.attributes[a].name, old.attributes[a].value);
            }
            if (old.textContent) { fresh.textContent = old.textContent; }
            if (old.parentNode) { old.parentNode.replaceChild(fresh, old); }
        }
    }

    function showPlaceholder(container, category) {
        if (container.hasAttribute('data-dxlc-activated')) { return; }
        if (container.querySelector('[data-dxlc-placeholder]')) { return; }

        var provider = container.getAttribute('data-dxlc-provider') || '';

        var box = document.createElement('div');
        box.setAttribute('data-dxlc-placeholder', '');
        box.className = 'dxlc-embed-ph';

        var message = document.createElement('p');
        message.className = 'dxlc-embed-ph-msg';
        message.textContent = provider
            ? STRINGS.notice.replace(':provider', provider)
            : STRINGS.noticeGeneric;

        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'dxlc-embed-ph-btn';
        button.textContent = STRINGS.allow;
        button.addEventListener('click', function () { grant(category); });

        box.appendChild(message);
        box.appendChild(button);

        var tpl = container.querySelector('template[data-dxlc-embed-content]');
        if (tpl) { container.insertBefore(box, tpl); } else { container.appendChild(box); }
    }

    function refresh() {
        var nodes = document.querySelectorAll('[data-dxlc-embed]');
        for (var i = 0; i < nodes.length; i++) {
            var node = nodes[i];
            var category = node.getAttribute('data-dxlc-embed');
            if (!category) { continue; }
            // Consented, or a category the banner does not manage (and so
            // can never gate): load it as-is. Otherwise hold it behind the
            // placeholder until consent is recorded.
            if (has(category) || !isManaged(category)) { activate(node); }
            else { showPlaceholder(node, category); }
        }
    }

    function applyState(map) {
        categories = (map && typeof map === 'object') ? map : {};
        refresh();
        notify();
    }

    // Record consent for a single category, merged with the existing
    // decision so other categories are not reset. The server response is
    // the authoritative snapshot; broadcast it so every listener (and any
    // other placeholder on the page) updates from the same source.
    function grant(category) {
        var payload = {};
        Object.keys(categories).forEach(function (k) {
            if (categories[k] === true) { payload[k] = true; }
        });
        payload[category] = true;

        fetch(ACCEPT_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF,
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        }).then(function (r) {
            return r.ok ? r.json() : null;
        }).then(function (data) {
            if (data && data.consent) {
                document.dispatchEvent(new CustomEvent(CHANGED_EVENT, { detail: data.consent }));
            }
        }).catch(function () {});
    }

    // The banner fires this (bubbling to document) on accept/reject/save,
    // and grant() re-dispatches it after a per-embed allow. A single
    // handler keeps the page in step with the recorded decision.
    document.addEventListener(CHANGED_EVENT, function (event) {
        if (event && event.detail && typeof event.detail === 'object') {
            applyState(event.detail);
        } else {
            refresh();
            notify();
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', refresh);
    } else {
        refresh();
    }
})();
</script>
