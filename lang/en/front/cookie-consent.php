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

return [
    'header' => 'Cookie settings',
    'message' => 'This website uses cookies. Necessary cookies are always on; choose which optional categories you allow.',

    'necessary_label' => 'Necessary',
    'necessary_description' => 'Required for the site to function. Always enabled.',
    'functional_label' => 'Functional',
    'functional_description' => 'Remembers your preferences to improve convenience.',
    'analytics_label' => 'Analytics',
    'analytics_description' => 'Helps us understand how the site is used.',
    'marketing_label' => 'Marketing',
    'marketing_description' => 'Used for advertising and cross-site tracking.',

    'always_on' => 'Always on',

    'reject_all' => 'Reject',
    'customize' => 'Customize',
    'collapse' => 'Hide',
    'save_selection' => 'Accept selected',
    'accept_all' => 'Accept',

    'reopen' => 'Cookie',
    'close' => 'Close',

    'privacy_link' => 'Privacy Policy',
    'cookie_link' => 'Cookie Policy',

    // Shown in place of a deferred third-party embed until the visitor
    // allows its consent category. :provider is the embed's provider name.
    'embed_gate' => [
        'notice' => 'This content is from :provider. Showing it loads external content and sends information to that provider.',
        'notice_generic' => 'This content comes from an external provider. Showing it loads external content and sends information to that provider.',
        'allow' => 'Show content',
    ],

    // External embeds (shown only when the operator enables a service).
    'embeds_notice_intro' => 'The toggles below control content embedded from other companies. Turning one on loads that content, and the provider receives your access information:',
    'embeds_provider_policy' => 'Provider privacy policy',
    'embeds' => [
        'x' => [
            'label' => 'X (embedded posts)',
            'data' => 'IP address, device and browser information, X cookies',
            'purpose' => 'to display embedded X posts',
        ],
        'youtube' => [
            'label' => 'YouTube (embedded videos)',
            'data' => 'IP address, device and browser information',
            'purpose' => 'to display embedded YouTube videos',
        ],
        'google_maps' => [
            'label' => 'Google Maps (embedded maps)',
            'data' => 'IP address, device and browser information',
            'purpose' => 'to display embedded Google Maps',
        ],
    ],
];
