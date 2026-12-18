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

namespace Plugins\DixlaseCookie\Tests\Unit\Services;

use Plugins\DixlaseCookie\App\Services\CoreEmbedSwitches;
use Tests\TestCase;

/**
 * Unit tests for reading core's per-service CSP switches, which older
 * cores do not have.
 */
class CoreEmbedSwitchesTest extends TestCase
{
    private const FAKE = 'dxlc-test.core-embed-services';

    public function test_a_core_without_the_service_has_no_switches(): void
    {
        $this->assertNull((new CoreEmbedSwitches('Dxlc\\Missing\\CspEmbedServices'))->states());
    }

    public function test_switches_are_keyed_by_consent_key(): void
    {
        $this->app->instance(self::FAKE, new class
        {
            public function services(): array
            {
                return ['x' => [], 'google_maps' => [], 'google_maps_api' => [], 'google_fonts' => []];
            }

            public function isEnabled(string $service): bool
            {
                return $service === 'x';
            }
        });

        $this->assertSame(
            ['embed_x' => true, 'embed_google_maps' => false],
            (new CoreEmbedSwitches(self::FAKE))->states(),
        );
    }

    public function test_a_switch_core_does_not_define_is_left_out(): void
    {
        $this->app->instance(self::FAKE, new class
        {
            public function services(): array
            {
                return ['google_maps' => []];
            }

            public function isEnabled(string $service): bool
            {
                return true;
            }
        });

        $this->assertSame(['embed_google_maps' => true], (new CoreEmbedSwitches(self::FAKE))->states());
    }

    public function test_a_core_defining_none_of_the_switches_counts_as_having_none(): void
    {
        $this->app->instance(self::FAKE, new class
        {
            public function services(): array
            {
                return ['google_fonts' => []];
            }

            public function isEnabled(string $service): bool
            {
                return true;
            }
        });

        $this->assertNull((new CoreEmbedSwitches(self::FAKE))->states());
    }

    public function test_a_service_that_fails_counts_as_having_no_switches(): void
    {
        $this->app->instance(self::FAKE, new class
        {
            public function services(): array
            {
                throw new \RuntimeException('settings table missing');
            }

            public function isEnabled(string $service): bool
            {
                return true;
            }
        });

        $this->assertNull((new CoreEmbedSwitches(self::FAKE))->states());
    }

    public function test_a_service_of_another_shape_counts_as_having_no_switches(): void
    {
        $this->app->instance(self::FAKE, new \stdClass);

        $this->assertNull((new CoreEmbedSwitches(self::FAKE))->states());
    }

    public function test_the_real_core_lookup_never_throws(): void
    {
        $states = (new CoreEmbedSwitches)->states();

        if (class_exists(CoreEmbedSwitches::CORE_SERVICE)) {
            $this->assertIsArray($states);
            $this->assertArrayHasKey('embed_x', $states);
            $this->assertArrayHasKey('embed_google_maps', $states);
        } else {
            $this->assertNull($states);
        }
    }
}
