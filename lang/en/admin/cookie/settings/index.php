<?php

/**
 * This file is part of DixlaseCookie.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * DixlaseCookie is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU General Public License version 3, as published
 *       by the Free Software Foundation; or
 *
 *   (b) a commercial license agreement obtained from exc-D inc.
 *
 * Unless you have entered into a commercial license agreement, this
 * file is governed by the GPL terms below.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, version 3 of the License.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

return [
    'heading' => 'Cookie Management Settings',

    'banner_heading' => 'Consent banner',
    'enabled_label' => 'Show the cookie consent banner',
    'enabled_help' => 'When on, the banner is shown to visitors who have not made a choice, and a "Cookie settings" trigger lets anyone change or withdraw consent at any time.',

    'lifetime_heading' => 'Cookie lifetime',
    'lifetime_label' => 'Lifetime (days)',
    'lifetime_help' => 'How long the visitor\'s choice is remembered before they are asked again. 1–:max days (default 365).',

    'links_heading' => 'Policy links',
    'links_help' => 'Optional links shown in the banner. Enter an absolute http(s) URL or a path (e.g. /privacy or /page/privacy-policy). Leave blank to hide a link.',
    'privacy_url_label' => 'Privacy Policy',
    'cookie_url_label' => 'Cookie Policy',
    'url_invalid' => 'Enter an absolute http(s) URL or a path. Schemes such as javascript: are not allowed.',

    'embeds_heading' => 'External content (embeds)',
    'embeds_help' => 'Choose the third-party services embedded in your pages. The banner shows one "External embeds" toggle for all the services you enable, with a list naming each service, its provider and privacy policy, where visitors can also choose one by one. Consent is recorded per service. This is notice and consent only — it does not by itself stop the embed from loading.',
    'embeds_csp_note' => "Recording consent and the browser's Content-Security-Policy (CSP) are separate: an embed must also pass CSP to display. When you use a provider's official embed, add the following under Security settings → CSP custom directives:\n• YouTube (the built-in embed): nothing to add — frame-src is allowed automatically (youtube-nocookie.com) when it renders.\n• Google Maps (iframe): add https://www.google.com to frame-src.\n• X (official embed / widgets.js): add https://platform.x.com and https://platform.twitter.com to script-src, and https://platform.twitter.com to frame-src (X loads a third-party script).\nExact domains depend on the embed and can change; full instructions will be documented separately and linked here.",
    'embeds_csp_switches_note' => "Recording consent and the browser's Content-Security-Policy (CSP) are separate: an embed must also pass CSP to display. Allow each service under Security settings → CSP → \"Embedded Services\"; its hosts are then added only on pages that embed it. Current state:",
    'embeds_csp_switch_on' => 'on in the CSP settings.',
    'embeds_csp_switch_off' => 'off in the CSP settings.',
    'embeds_csp_consent_only' => 'Enabled here but off in the CSP settings: the embed will be blocked even after a visitor consents.',
    'embeds_csp_csp_only' => 'On in the CSP settings but not enabled here: the banner does not ask visitors about it.',
    'embeds_csp_youtube' => 'nothing to set. The built-in embed (youtube-nocookie.com) is allowed automatically when it renders.',
    'embeds_csp_no_switch' => 'no switch in the CSP settings. Add its hosts as CSP custom directives.',
    'embeds_csp_custom_cleanup' => 'If you added these hosts as CSP custom directives before, you can remove them once the switch is on: custom directives allow them on every page.',
    'embeds_csp_settings_link' => 'Open the CSP settings',
    'embeds_bump_note' => 'After enabling a service, use "Re-prompt all visitors" below so visitors who already chose are asked again, including about the new service.',

    'version_heading' => 'Re-prompt all visitors',
    'version_help' => 'Current consent version: :version. Bumping the version invalidates every stored choice so the banner re-appears for everyone — use this after a privacy policy revision.',
    'bump_button' => 'Ask everyone to re-consent',
    'bump_confirm_title' => 'Re-prompt all visitors?',
    'bump_confirm_message' => 'This increases the consent version by one. Every visitor will see the banner again on their next visit. This cannot be undone.',
    'bump_success' => 'Consent version bumped to :version. All visitors will be re-prompted.',

    'confirm_title' => 'Save cookie settings?',
    'confirm_message' => 'Apply these cookie consent settings?',
    'save_success' => 'Cookie settings saved.',
];
