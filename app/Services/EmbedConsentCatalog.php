<?php

/**
 * This file is part of DixlaseCookie.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * DixlaseCookie is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU General Public License version 3 or later, as published
 *       by the Free Software Foundation; or
 *
 *   (b) a commercial license agreement obtained from exc-D inc.
 *
 * Unless you have entered into a commercial license agreement, this
 * file is governed by the GPL terms below.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

namespace Plugins\DixlaseCookie\App\Services;

use Plugins\DixlaseCookie\App\Models\DixlaseCookieSetting;

/**
 * Built-in catalog of known third-party embed services, and the
 * operator's enabled subset.
 *
 * Embedding third-party content — an X post with `widgets.js`, a YouTube
 * iframe, a Google Maps iframe — sends the visitor's information to that
 * provider the moment the page is shown, which the external-transmission
 * disclosure rules and the GDPR consent model treat as something to
 * disclose (and gate). This plugin lets an operator OPTIONALLY enable a
 * consent for such an embed, service by service. The banner shows ONE
 * combined toggle for all enabled services, with a collapsed list naming
 * each of them (and a toggle per service); consent is recorded under each
 * service's own key. The combined toggle has no key: a service enabled
 * later has no recorded value and so counts as not granted.
 *
 * The catalog is intentionally a fixed, code-defined set (not operator-
 * authored): each entry carries a stable string category key, the
 * provider, the provider's privacy-policy URL, and a short key the lang
 * files use for the localized label, "data sent" and purpose text. The
 * category keys are plugin-defined consent categories — the core consent
 * contract, event, provider and storage are all string-keyed and pass
 * them through unchanged, so no core change is involved. The keys MUST
 * NOT change once shipped (they are persisted in visitors' consent rows).
 *
 * Which services are enabled lives in a single key/value setting as a
 * JSON list of category keys, so enabling one is a settings change the
 * operator can make (and push dev-to-prod) with no schema change. Loading
 * an embed is NOT deferred until consent here — this is notice + consent
 * record only; the front-end gating of the embed itself is a separate
 * follow-up.
 */
class EmbedConsentCatalog
{
    /** Setting key holding the JSON list of enabled embed category keys. */
    public const SETTING_KEY = 'cookie_consent_embeds';

    /** Prefix every embed category key carries, so consumers can tell them apart. */
    public const KEY_PREFIX = 'embed_';

    /**
     * The built-in catalog, in display order.
     *
     * `short` keys the lang entries (`front/cookie-consent.embeds.<short>.*`);
     * `provider` and `policy_url` are proper nouns / fixed URLs and are not
     * localized.
     *
     * @var array<string, array{short: string, provider: string, policy_url: string}>
     */
    private const CATALOG = [
        'embed_x' => [
            'short' => 'x',
            'provider' => 'X Corp.',
            'policy_url' => 'https://x.com/en/privacy',
        ],
        'embed_youtube' => [
            'short' => 'youtube',
            'provider' => 'Google LLC',
            'policy_url' => 'https://policies.google.com/privacy',
        ],
        'embed_google_maps' => [
            'short' => 'google_maps',
            'provider' => 'Google LLC',
            'policy_url' => 'https://policies.google.com/privacy',
        ],
    ];

    /**
     * The full catalog, keyed by category key.
     *
     * @return array<string, array{short: string, provider: string, policy_url: string}>
     */
    public function catalog(): array
    {
        return self::CATALOG;
    }

    /**
     * Every catalog category key, in display order.
     *
     * @return list<string>
     */
    public function catalogKeys(): array
    {
        return array_keys(self::CATALOG);
    }

    /**
     * Whether a key is a known catalog category key.
     */
    public function isCatalogKey(string $key): bool
    {
        return array_key_exists($key, self::CATALOG);
    }

    /**
     * The operator's enabled embed category keys, intersected with the
     * catalog and returned in catalog order. Unreadable settings (table
     * not migrated yet) collapse to none enabled.
     *
     * @return list<string>
     */
    public function enabledKeys(): array
    {
        try {
            $raw = DixlaseCookieSetting::getValue(self::SETTING_KEY);
        } catch (\Throwable) {
            return [];
        }

        $stored = is_string($raw) ? json_decode($raw, true) : $raw;
        if (! is_array($stored)) {
            return [];
        }

        $enabled = [];
        foreach ($this->catalogKeys() as $key) {
            if (in_array($key, $stored, true)) {
                $enabled[] = $key;
            }
        }

        return $enabled;
    }

    /**
     * The enabled catalog entries, each as a flat array the banner and
     * admin views consume, in catalog order.
     *
     * @return list<array{key: string, short: string, provider: string, policy_url: string}>
     */
    public function enabled(): array
    {
        $entries = [];
        foreach ($this->enabledKeys() as $key) {
            $entries[] = array_merge(['key' => $key], self::CATALOG[$key]);
        }

        return $entries;
    }

    /**
     * Every catalog entry (enabled or not), each flattened with its key —
     * for the admin screen that lists all services with an enable toggle.
     *
     * @return list<array{key: string, short: string, provider: string, policy_url: string}>
     */
    public function all(): array
    {
        $entries = [];
        foreach (self::CATALOG as $key => $meta) {
            $entries[] = array_merge(['key' => $key], $meta);
        }

        return $entries;
    }
}
