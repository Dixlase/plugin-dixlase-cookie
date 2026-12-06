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

namespace Plugins\DixlaseCookie\Tests\Unit\Services;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Plugins\DixlaseCookie\App\Models\DixlaseCookieSetting;
use Plugins\DixlaseCookie\App\Services\EmbedConsentCatalog;
use Tests\TestCase;

/**
 * Unit tests for the embed catalog and the operator's enabled subset.
 */
class EmbedConsentCatalogTest extends TestCase
{
    use RefreshDatabase;

    private EmbedConsentCatalog $catalog;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('migrate', [
            '--path' => 'plugins/DixlaseCookie/database/migrations',
            '--realpath' => false,
        ]);

        $this->catalog = new EmbedConsentCatalog();
    }

    public function test_catalog_exposes_the_built_in_services(): void
    {
        $this->assertSame(
            ['embed_x', 'embed_youtube', 'embed_google_maps'],
            $this->catalog->catalogKeys(),
        );
        $this->assertTrue($this->catalog->isCatalogKey('embed_x'));
        $this->assertFalse($this->catalog->isCatalogKey('embed_unknown'));

        // Every key carries a prefix, a short lang key, a provider and a URL.
        foreach ($this->catalog->all() as $entry) {
            $this->assertStringStartsWith(EmbedConsentCatalog::KEY_PREFIX, $entry['key']);
            $this->assertNotSame('', $entry['short']);
            $this->assertNotSame('', $entry['provider']);
            $this->assertStringStartsWith('https://', $entry['policy_url']);
        }
    }

    public function test_no_services_are_enabled_by_default(): void
    {
        $this->assertSame([], $this->catalog->enabledKeys());
        $this->assertSame([], $this->catalog->enabled());
    }

    public function test_enabled_keys_intersect_with_the_catalog_and_follow_catalog_order(): void
    {
        // Stored out of order and with an unknown key; the result keeps only
        // catalog keys, in catalog order.
        DixlaseCookieSetting::setValue(
            EmbedConsentCatalog::SETTING_KEY,
            json_encode(['embed_youtube', 'embed_not_real', 'embed_x']),
        );

        $this->assertSame(['embed_x', 'embed_youtube'], $this->catalog->enabledKeys());

        $enabled = $this->catalog->enabled();
        $this->assertCount(2, $enabled);
        $this->assertSame('embed_x', $enabled[0]['key']);
        $this->assertSame('X Corp.', $enabled[0]['provider']);
    }

    public function test_malformed_setting_yields_no_enabled_services(): void
    {
        DixlaseCookieSetting::setValue(EmbedConsentCatalog::SETTING_KEY, 'not json');

        $this->assertSame([], $this->catalog->enabledKeys());
    }
}
