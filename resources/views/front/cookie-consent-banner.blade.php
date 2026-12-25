{{--
This file is part of DixlaseCookie.

Copyright (C) 2026 exc-D inc. and Dixlase contributors
https://exc-d.com

DixlaseCookie is dual-licensed. You may use this file under either:

  (a) the GNU General Public License version 3, as published
      by the Free Software Foundation; or

  (b) a commercial license agreement obtained from exc-D inc.

Unless you have entered into a commercial license agreement, this
file is governed by the GPL terms below.

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, version 3 of the License.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program. If not, see <https://www.gnu.org/licenses/>.
--}}

{{--
    GDPR-ready cookie consent UI — banner + re-openable withdrawal panel.

    Theme-independent by design: the markup uses only this plugin's own
    `dxlc-*` classes, styled by `resources/assets/banner.css` (injected by
    the middleware). It does NOT depend on the host theme's Tailwind build,
    so changing the banner never requires rebuilding the theme.

    Self-contained: registers its own Alpine component from an inline
    nonce'd script and never uses @push/@section/@stack, so it can be
    rendered standalone from the injector middleware without corrupting the
    host page's Blade stack.

    Expects:
    - $autoOpen: bool  open the panel as a banner on load (first visit /
                       no current decision); otherwise it stays closed
                       behind the persistent "Cookie" trigger
    - $current:  array<string,bool>  the visitor's current category map,
                       used to pre-fill the toggles when re-opening
    - $links:    list<array{url:string,label:string}>  optional policy links
    - $consentVersion: int|null  the current policy version, forwarded to
                       the embed-consent layer (see cookie-consent-embeds)
    - $managed:  list<string>  the categories this banner manages, forwarded
                       to the embed-consent layer so it loads an un-gateable
                       embed as-is instead of stranding it
    - $embeds:   list<array{key:string,short:string,provider:string,policy_url:string}>
                       embed services the operator has enabled. The banner
                       shows ONE combined "External embeds" toggle for all of
                       them, plus a collapsed list naming each service with
                       its provider, policy link and own toggle. Consent is
                       still recorded per service; the combined toggle has no
                       key of its own. Empty by default, so the banner is
                       unchanged when none are enabled.

    The submit() helper posts the chosen category map to the accept
    endpoint; necessary is implicit server-side. Every action (accept-all,
    reject-all, save-selection) records the decision, so changing a choice
    here IS the withdrawal mechanism. On a non-OK response the panel stays
    open so the visitor can retry rather than silently losing their choice.
--}}
{{-- A single PHP block. Blade extracts raw PHP blocks before it strips
     comments, and the one-line form followed by a block is read as one long
     block, so the two forms cannot be mixed in this file (nor named in a
     comment with the directive's at sign). --}}
@php
    $links = $links ?? [];
    $autoOpen = $autoOpen ?? true;
    $current = $current ?? [];
    $consentVersion = $consentVersion ?? null;
    $managed = $managed ?? [];
    $embeds = $embeds ?? [];

    // Everything the banner's Alpine component starts from, handed over as
    // JSON that init() reads. It is not written into an Alpine expression:
    // the strict Alpine build parses expressions itself and refuses an
    // object literal with methods (#82). Choices are the strings '1'/'0' so
    // an unchecked toggle posts a definite denial; any enabled embed services
    // are extra keys, pre-filled from the visitor's current snapshot the same
    // way.
    $dxlcBannerCats = [
        'functional' => ($current['functional'] ?? false) ? '1' : '0',
        'analytics' => ($current['analytics'] ?? false) ? '1' : '0',
        'marketing' => ($current['marketing'] ?? false) ? '1' : '0',
    ];
    foreach ($embeds as $embed) {
        $dxlcBannerCats[$embed['key']] = ($current[$embed['key']] ?? false) ? '1' : '0';
    }
    $dxlcBanner = [
        'open' => (bool) $autoOpen,
        'cats' => $dxlcBannerCats,
        'embedKeys' => array_values(array_map(static fn (array $embed): string => $embed['key'], $embeds)),
        'acceptUrl' => route('dixlase-cookie::cookie-consent.accept'),
        'csrf' => csrf_token(),
    ];
@endphp

<script type="application/json" id="dxlc-banner-config">@json($dxlcBanner)</script>

{{-- The banner's Alpine component. Registered by name so the markup only
     calls methods, which the strict Alpine build accepts. The middleware
     injects this partial before </body>, so this classic script runs before
     core's module bundle starts Alpine, and `alpine:init` is still to come.
     The literal `<script @cspNonce>` form matches cookie-consent-embeds. --}}
<script @cspNonce>
(function () {
    'use strict';

    function bannerData() {
        return {
            open: false,
            {{-- Collapsed-first on every screen: the compact banner shows only
                 reject / customize / accept so it covers less of the page; the
                 category toggles appear when the visitor taps "customize". The
                 card is the same compact width on desktop, so there is no
                 reason to pre-expand it there. --}}
            showDetails: false,
            cats: {},
            {{-- The last recorded decision, kept apart from the (possibly
                 unsaved) toggles so an outside change can be told from an
                 edit the visitor has not saved yet. See applyDecision(). --}}
            recorded: {},
            embedKeys: [],
            showEmbeds: false,
            acceptUrl: '',
            csrf: '',

            init: function () {
                var config = {};
                try {
                    var el = document.getElementById('dxlc-banner-config');
                    if (el) { config = JSON.parse(el.textContent) || {}; }
                } catch (e) {}
                this.open = config.open === true;
                this.cats = Object.assign({}, config.cats || {});
                this.recorded = Object.assign({}, this.cats);
                this.embedKeys = Array.isArray(config.embedKeys) ? config.embedKeys : [];
                this.acceptUrl = config.acceptUrl || '';
                this.csrf = config.csrf || '';
            },

            detailsClass: function () { return this.showDetails ? 'is-open' : ''; },

            {{-- Combined embeds toggle. It is derived from the per-service
                 values and never stored, so there is no state to fall out of
                 step. --}}
            toggleEmbedList: function () { this.showEmbeds = !this.showEmbeds; },
            embedListClass: function () { return this.showEmbeds ? 'is-open' : ''; },
            embedGranted: function (key) { return this.cats[key] === '1'; },
            setEmbed: function (key, event) { this.cats[key] = event.target.checked ? '1' : '0'; },
            allEmbedsGranted: function () {
                var self = this;
                return this.embedKeys.every(function (key) { return self.embedGranted(key); });
            },
            someEmbedsGranted: function () {
                var self = this;
                return this.embedKeys.some(function (key) { return self.embedGranted(key); });
            },
            {{-- All granted turns everything off; none or only some granted
                 turns everything on. --}}
            toggleAllEmbeds: function () {
                var value = this.allEmbedsGranted() ? '0' : '1';
                for (var i = 0; i < this.embedKeys.length; i++) { this.cats[this.embedKeys[i]] = value; }
            },
            {{-- `indeterminate` is a DOM property with no attribute, so a
                 plain attribute bind cannot set it. --}}
            paintEmbedsToggle: function (input) {
                var all = this.allEmbedsGranted();
                var some = this.someEmbedsGranted();
                input.checked = all;
                input.indeterminate = some && !all;
            },

            {{-- Follow a decision recorded outside the banner (the allow
                 button of an embed placeholder), so re-opening it without a
                 reload shows the current choice. Only keys whose recorded
                 value changed are taken over: a toggle the visitor moved but
                 has not saved yet stays. --}}
            applyDecision: function (event) {
                var decision = event.detail;
                if (!decision || typeof decision !== 'object') { return; }
                for (var key in this.cats) {
                    var value = decision[key] === true ? '1' : '0';
                    if (value !== this.recorded[key]) { this.cats[key] = value; }
                    this.recorded[key] = value;
                }
            },

            submit: function (payload) {
                var self = this;
                return fetch(this.acceptUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                }).then(function (r) {
                    if (!r.ok) { return; }
                    self.open = false;
                    {{-- Broadcast the authoritative post-decision snapshot so
                         the embed-consent layer (and any onChange subscriber)
                         can activate or re-gate deferred third-party content
                         without a page reload. --}}
                    return r.json().then(function (data) {
                        return (data && data.consent) ? data.consent : null;
                    }, function () {
                        return null;
                    }).then(function (detail) {
                        self.$dispatch('dixlase-cookie:changed', detail);
                    });
                }).catch(function () {});
            },

            {{-- Grant / deny every current key (standard categories plus any
                 enabled embed services), so acceptAll / rejectAll cover the
                 embed toggles too rather than dropping them. --}}
            acceptAll: function () {
                for (var k in this.cats) { this.cats[k] = '1'; }
                this.submit(this.cats);
            },
            rejectAll: function () {
                for (var k in this.cats) { this.cats[k] = '0'; }
                this.submit(this.cats);
            },
            saveSelection: function () { this.submit(this.cats); }
        };
    }

    function register() {
        if (window.Alpine && typeof window.Alpine.data === 'function') {
            window.Alpine.data('dixlaseCookieBanner', bannerData);
        }
    }

    document.addEventListener('alpine:init', register);
})();
</script>

<div data-cookie-consent
     data-autoopen="{{ $autoOpen ? '1' : '0' }}"
     class="dxlc"
     x-data="dixlaseCookieBanner"
     @dixlase-cookie:changed.document="applyDecision($event)">

    {{-- Persistent re-open trigger: lets a visitor change or withdraw
         their consent at any time (GDPR: as easy to withdraw as to give). --}}
    <button type="button"
            @click="open = true"
            x-show="!open"
            x-cloak
            data-cookie-consent-trigger
            class="dxlc-trigger"
            aria-label="{{ __('dixlase-cookie::front/cookie-consent.reopen') }}">
        <svg class="dxlc-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.94 6.94a1.5 1.5 0 112.12 2.12 1.5 1.5 0 01-2.12-2.12zM12 13a1 1 0 11-2 0 1 1 0 012 0zM7 11a1 1 0 100-2 1 1 0 000 2zm6.5-2.5a1 1 0 11-2 0 1 1 0 012 0z" clip-rule="evenodd" />
        </svg>
        {{-- Hidden on mobile (icon-only); the button keeps its name via aria-label. --}}
        <span class="dxlc-trigger-label">{{ __('dixlase-cookie::front/cookie-consent.reopen') }}</span>
    </button>

    {{-- Consent panel: banner on first visit, re-openable editor after. --}}
    <div x-show="open"
         x-transition:enter="dxlc-enter"
         x-transition:enter-start="dxlc-enter-from"
         x-transition:enter-end="dxlc-enter-to"
         x-transition:leave="dxlc-leave"
         x-transition:leave-start="dxlc-leave-from"
         x-transition:leave-end="dxlc-leave-to"
         x-cloak
         class="dxlc-panel"
         role="dialog"
         aria-modal="false"
         aria-label="{{ __('dixlase-cookie::front/cookie-consent.header') }}"
         aria-live="polite">
        <div class="dxlc-card">
            {{-- Close: only meaningful when re-opened; dismisses without
                 recording a change. --}}
            <button type="button"
                    @click="open = false"
                    class="dxlc-close"
                    aria-label="{{ __('dixlase-cookie::front/cookie-consent.close') }}">
                <svg class="dxlc-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                </svg>
            </button>

            <div class="dxlc-head">
                <p class="dxlc-title">{{ __('dixlase-cookie::front/cookie-consent.header') }}</p>
                <p class="dxlc-message">{{ __('dixlase-cookie::front/cookie-consent.message') }}</p>
                @if (! empty($links))
                    <div class="dxlc-links">
                        @foreach ($links as $i => $link)
                            @if ($i > 0)
                                <span class="dxlc-sep">/</span>
                            @endif
                            <a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer" class="dxlc-link">{{ $link['label'] }}</a>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Collapsible details (category toggles + per-selection save),
                 animated open/closed like an accordion via CSS grid rows
                 (no Alpine plugin needed, so it stays theme-independent).
                 Per-category descriptions live in the linked cookie policy,
                 not inline, to keep it small.

                 The grid-rows collapse hides the content visually but keeps
                 it in the DOM so it can animate, so the toggles and the save
                 button would stay in the tab order while collapsed. Mark the
                 inner region `inert` whenever the details are closed: that
                 removes it from focus order and from the accessibility tree
                 without a `display: none` that would break the animation.
                 (`:inert` is a plain attribute bind — Alpine adds it when the
                 expression is truthy and removes it otherwise, so no boolean
                 attribute plugin is needed.) --}}
            <div class="dxlc-details" :class="detailsClass()">
              <div class="dxlc-details-inner" :inert="!showDetails">
            <div class="dxlc-cats">
                <label class="dxlc-toggle dxlc-toggle--disabled">
                    <input type="checkbox" class="dxlc-toggle-input" checked disabled>
                    <span class="dxlc-toggle-track" aria-hidden="true"><span class="dxlc-toggle-thumb"></span></span>
                    <span class="dxlc-toggle-label">{{ __('dixlase-cookie::front/cookie-consent.necessary_label') }}</span>
                    <span class="dxlc-badge">{{ __('dixlase-cookie::front/cookie-consent.always_on') }}</span>
                </label>

                <label class="dxlc-toggle">
                    <input type="checkbox" class="dxlc-toggle-input"
                           :checked="cats.functional === '1'"
                           @change="cats.functional = $event.target.checked ? '1' : '0'">
                    <span class="dxlc-toggle-track" aria-hidden="true"><span class="dxlc-toggle-thumb"></span></span>
                    <span class="dxlc-toggle-label">{{ __('dixlase-cookie::front/cookie-consent.functional_label') }}</span>
                </label>

                <label class="dxlc-toggle">
                    <input type="checkbox" class="dxlc-toggle-input"
                           :checked="cats.analytics === '1'"
                           @change="cats.analytics = $event.target.checked ? '1' : '0'">
                    <span class="dxlc-toggle-track" aria-hidden="true"><span class="dxlc-toggle-thumb"></span></span>
                    <span class="dxlc-toggle-label">{{ __('dixlase-cookie::front/cookie-consent.analytics_label') }}</span>
                </label>

                <label class="dxlc-toggle">
                    <input type="checkbox" class="dxlc-toggle-input"
                           :checked="cats.marketing === '1'"
                           @change="cats.marketing = $event.target.checked ? '1' : '0'">
                    <span class="dxlc-toggle-track" aria-hidden="true"><span class="dxlc-toggle-thumb"></span></span>
                    <span class="dxlc-toggle-label">{{ __('dixlase-cookie::front/cookie-consent.marketing_label') }}</span>
                </label>

                {{-- One toggle for every enabled embed service together, so
                     the panel does not grow with the number of services. It is
                     mixed (indeterminate) while only some are granted. --}}
                @if (! empty($embeds))
                <label class="dxlc-toggle dxlc-toggle--wide">
                    <input type="checkbox" class="dxlc-toggle-input"
                           data-dxlc-embeds-toggle
                           x-effect="paintEmbedsToggle($el)"
                           @change="toggleAllEmbeds()">
                    <span class="dxlc-toggle-track" aria-hidden="true"><span class="dxlc-toggle-thumb"></span></span>
                    <span class="dxlc-toggle-label">{{ __('dixlase-cookie::front/cookie-consent.embeds_label') }}</span>
                </label>
                @endif
            </div>

            {{-- What the combined toggle covers, with a toggle per service for
                 visitors who want to choose one by one. It opens and closes
                 with the same grid-rows animation as the details (#84), so
                 it stays in the DOM while closed; `inert` keeps it out of
                 the focus order and the accessibility tree then. --}}
            @if (! empty($embeds))
            <div class="dxlc-embeds">
                <button type="button"
                        class="dxlc-embeds-summary"
                        @click="toggleEmbedList()"
                        aria-expanded="false"
                        :aria-expanded="showEmbeds"
                        aria-controls="dxlc-embeds-list">
                    <svg class="dxlc-icon dxlc-embeds-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" />
                    </svg>
                    {{ __('dixlase-cookie::front/cookie-consent.embeds_services', ['count' => count($embeds)]) }}
                </button>
                <div class="dxlc-embeds-panel" :class="embedListClass()">
                <ul id="dxlc-embeds-list" class="dxlc-embeds-list" :inert="!showEmbeds">
                    @foreach ($embeds as $embed)
                    <li class="dxlc-embeds-item">
                        <label class="dxlc-toggle">
                            <input type="checkbox" class="dxlc-toggle-input"
                                   :checked="embedGranted('{{ $embed['key'] }}')"
                                   @change="setEmbed('{{ $embed['key'] }}', $event)">
                            <span class="dxlc-toggle-track" aria-hidden="true"><span class="dxlc-toggle-thumb"></span></span>
                            <span class="dxlc-toggle-label">{{ __('dixlase-cookie::front/cookie-consent.embeds.'.$embed['short'].'.label') }}</span>
                        </label>
                        <p class="dxlc-embeds-meta">
                            {{ $embed['provider'] }}
                            <span class="dxlc-sep" aria-hidden="true">/</span>
                            <a href="{{ $embed['policy_url'] }}" target="_blank" rel="noopener noreferrer" class="dxlc-link">{{ __('dixlase-cookie::front/cookie-consent.privacy_link') }}</a>
                        </p>
                    </li>
                    @endforeach
                </ul>
                </div>
            </div>
            @endif

                {{-- Save the current selection; styled like the action buttons
                     (right-aligned), inside the collapsible panel. --}}
                <button type="button"
                        @click="saveSelection()"
                        class="dxlc-btn dxlc-btn--secondary dxlc-save">
                    {{ __('dixlase-cookie::front/cookie-consent.save_selection') }}
                </button>
              </div>
            </div>

            <div class="dxlc-actions">
                <button type="button" @click="rejectAll()" class="dxlc-btn dxlc-btn--secondary">
                    {{ __('dixlase-cookie::front/cookie-consent.reject_all') }}
                </button>
                {{-- Single slot that toggles the detail panel open / closed. --}}
                <button type="button" @click="showDetails = true" x-show="!showDetails" class="dxlc-btn dxlc-btn--secondary">
                    {{ __('dixlase-cookie::front/cookie-consent.customize') }}
                </button>
                <button type="button" @click="showDetails = false" x-show="showDetails" class="dxlc-btn dxlc-btn--secondary">
                    {{ __('dixlase-cookie::front/cookie-consent.collapse') }}
                </button>
                <button type="button" @click="acceptAll()" class="dxlc-btn dxlc-btn--primary">
                    {{ __('dixlase-cookie::front/cookie-consent.accept_all') }}
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Client consent API + deferred-embed placeholder swap. Rides with the
     banner so it ships only where consent is being collected. --}}
@include('dixlase-cookie::front.cookie-consent-embeds', ['current' => $current, 'consentVersion' => $consentVersion, 'managed' => $managed])
