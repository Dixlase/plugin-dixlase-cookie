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

namespace Plugins\DixlaseCookie\App\Services;

/**
 * Reads core's per-service CSP switches for embeds, where core has them.
 *
 * Core lets the operator allow an embed service's hosts under Security
 * settings → CSP → "Embedded services" (`App\Services\Csp\CspEmbedServices`,
 * an `@api` service). Older cores do not have it, and this plugin still
 * supports them, so the service is looked up by name and every failure
 * counts as "core has no switches". The settings screen then keeps the
 * older note, which asks for custom directives instead.
 */
class CoreEmbedSwitches
{
    /** The core service that holds the switches. */
    public const CORE_SERVICE = 'App\\Services\\Csp\\CspEmbedServices';

    /**
     * This plugin's consent key => the name of core's switch for it.
     * YouTube has no switch: core allows its privacy-enhanced embed itself.
     */
    public const SWITCHES = [
        'embed_x' => 'x',
        'embed_google_maps' => 'google_maps',
    ];

    public function __construct(private readonly string $coreService = self::CORE_SERVICE) {}

    /**
     * Whether each switch is on, keyed by this plugin's consent key, or
     * null when core has no switches.
     *
     * @return array<string, bool>|null
     */
    public function states(): ?array
    {
        $core = $this->coreService();
        if ($core === null) {
            return null;
        }

        try {
            $services = $core->services();
            if (! is_array($services)) {
                return null;
            }

            $states = [];
            foreach (self::SWITCHES as $key => $service) {
                if (array_key_exists($service, $services)) {
                    $states[$key] = (bool) $core->isEnabled($service);
                }
            }
        } catch (\Throwable) {
            return null;
        }

        return $states === [] ? null : $states;
    }

    /**
     * The core service, or null when this core does not have it.
     */
    private function coreService(): ?object
    {
        if (! class_exists($this->coreService) && ! app()->bound($this->coreService)) {
            return null;
        }

        try {
            $core = app($this->coreService);
        } catch (\Throwable) {
            return null;
        }

        return method_exists($core, 'services') && method_exists($core, 'isEnabled') ? $core : null;
    }
}
