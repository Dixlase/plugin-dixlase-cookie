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

use App\Services\PermissionRegistry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Move this plugin's saved role overrides from the old permission key to the
 * new one.
 *
 * The settings screen used to be declared as `cookie.cookie-settings` in
 * config/admin/roles.php, which no route path contains, so core's route check
 * never found it. It is now `cookie.settings`, the path every Cookie admin
 * route carries (dixlase-cookie::admin.cookie.settings.<action>). Overrides an
 * operator saved under the old key still reflect a real decision, so they
 * follow the key rather than being left behind.
 *
 * Only this plugin's rows are touched: source_type `plugin` with source_id
 * `DixlaseCookie`. Where a site already has a row under the new key, that row
 * wins and the old one is dropped.
 */
return new class extends Migration
{
    private const SOURCE_ID = 'DixlaseCookie';

    public function up(): void
    {
        $this->move('cookie.cookie-settings', 'cookie.settings');
    }

    public function down(): void
    {
        $this->move('cookie.settings', 'cookie.cookie-settings');
    }

    private function move(string $from, string $to): void
    {
        if (! Schema::hasTable('role_permission_overrides')) {
            return;
        }

        $rows = DB::table('role_permission_overrides')
            ->where('source_type', 'plugin')
            ->where('source_id', self::SOURCE_ID)
            ->where(function ($query) use ($from) {
                $query->where('menu_key', $from)
                    ->orWhere('menu_key', 'like', $from.'.%');
            })
            ->get(['id', 'site_id', 'menu_key']);

        foreach ($rows as $row) {
            $newKey = $to.substr($row->menu_key, strlen($from));

            $taken = DB::table('role_permission_overrides')
                ->where('site_id', $row->site_id)
                ->where('source_type', 'plugin')
                ->where('source_id', self::SOURCE_ID)
                ->where('menu_key', $newKey)
                ->exists();

            if ($taken) {
                DB::table('role_permission_overrides')->where('id', $row->id)->delete();

                continue;
            }

            DB::table('role_permission_overrides')
                ->where('id', $row->id)
                ->update(['menu_key' => $newKey]);
        }

        if ($rows->isNotEmpty() && class_exists(PermissionRegistry::class)) {
            PermissionRegistry::clearCache();
        }
    }
};
