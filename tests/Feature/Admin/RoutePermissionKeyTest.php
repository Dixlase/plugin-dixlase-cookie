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

namespace Plugins\DixlaseCookie\Tests\Feature\Admin;

use App\Enums\MemberRole;
use App\Http\Middleware\EnsurePluginAdminAccess;
use App\Models\Site;
use App\Services\PermissionRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Core judges every plugin admin route with EnsurePluginAdminAccess, which
 * takes the route name after `admin.` and uses the longest prefix declared in
 * the plugin's config/admin/roles.php. The Cookie routes are named
 * dixlase-cookie::admin.cookie.settings.<action>, so roles.php has to declare
 * the screen as `cookie.settings`. It used to be `cookie.cookie-settings`,
 * which nothing matched, so every route fell back to ADMIN/ADMIN.
 */
class RoutePermissionKeyTest extends TestCase
{
    use RefreshDatabase;

    private const PLUGIN = 'DixlaseCookie';

    private const ROUTE_PREFIX = 'dixlase-cookie::admin.cookie.';

    protected function tearDown(): void
    {
        PermissionRegistry::clearCache();

        parent::tearDown();
    }

    /**
     * Every route name in routes/admin.php, read from the file so a new route
     * is covered without editing this test.
     *
     * @return array<string, array{0: string}>
     */
    public static function adminRouteNames(): array
    {
        $source = (string) file_get_contents(dirname(__DIR__, 3).'/routes/admin.php');
        preg_match_all("/->name\\('([^']+)'\\)/", $source, $matches);

        $names = [];
        foreach ($matches[1] as $name) {
            if ($name === self::ROUTE_PREFIX) {
                continue;
            }
            $names[$name] = [self::ROUTE_PREFIX.$name];
        }

        return $names;
    }

    private function requestFor(string $routeName, string $method = 'GET'): Request
    {
        $route = (new Route([$method], 'cookie-test', fn () => null))->name($routeName);
        $request = Request::create('/cookie-test', $method);
        $request->setRouteResolver(fn () => $route);

        return $request;
    }

    private function resolveMenuKey(string $routeName): string
    {
        $method = new ReflectionMethod(EnsurePluginAdminAccess::class, 'resolveMenuKey');

        return $method->invoke(new EnsurePluginAdminAccess(), $this->requestFor($routeName), self::PLUGIN);
    }

    public function test_the_route_file_has_routes_to_check(): void
    {
        $this->assertGreaterThanOrEqual(3, count(self::adminRouteNames()));
    }

    #[DataProvider('adminRouteNames')]
    public function test_each_admin_route_resolves_to_a_declared_key(string $routeName): void
    {
        $key = $this->resolveMenuKey($routeName);

        $this->assertTrue(
            PermissionRegistry::hasPluginDefinition(self::PLUGIN, $key),
            "{$routeName} resolves to `{$key}`, which roles.php does not declare, so it would fall back to ADMIN/ADMIN."
        );
    }

    private function runMigration(string $direction = 'up'): void
    {
        $migration = require dirname(__DIR__, 3).'/database/migrations/0001_01_01_000003_move_role_overrides_to_route_keys.php';
        $migration->{$direction}();
    }

    private function override(string $sourceId, string $menuKey, int $siteId = 1): void
    {
        DB::table('role_permission_overrides')->insert([
            'site_id' => $siteId,
            'source_type' => 'plugin',
            'source_id' => $sourceId,
            'menu_key' => $menuKey,
            'access_roles' => MemberRole::SUPER_ADMIN->value,
            'view_roles' => MemberRole::SUPER_ADMIN->value,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @return list<string>
     */
    private function keys(string $sourceId): array
    {
        return DB::table('role_permission_overrides')
            ->where('source_id', $sourceId)
            ->orderBy('menu_key')
            ->pluck('menu_key')
            ->all();
    }

    public function test_the_migration_moves_saved_overrides_to_the_new_key(): void
    {
        $this->override(self::PLUGIN, 'cookie.cookie-settings');
        // Another plugin's rows are left alone, even with a look-alike key.
        $this->override('DixlaseSEO', 'cookie.cookie-settings');

        $this->runMigration();

        $this->assertSame(['cookie.settings'], $this->keys(self::PLUGIN));
        $this->assertSame(['cookie.cookie-settings'], $this->keys('DixlaseSEO'));

        $this->runMigration('down');

        $this->assertSame(['cookie.cookie-settings'], $this->keys(self::PLUGIN));
    }

    public function test_an_override_already_under_the_new_key_wins(): void
    {
        $this->override(self::PLUGIN, 'cookie.cookie-settings');
        $this->override(self::PLUGIN, 'cookie.settings');
        // The same key on another site is a different row and still moves.
        $second = Site::create([
            'slug' => 'second',
            'name' => 'Second Site',
            'primary_locale' => 'en',
            'timezone' => 'UTC',
            'is_primary' => false,
            'is_active' => true,
        ]);
        $this->override(self::PLUGIN, 'cookie.cookie-settings', $second->id);

        $this->runMigration();

        $this->assertSame(['cookie.settings', 'cookie.settings'], $this->keys(self::PLUGIN));
        $this->assertSame(
            2,
            DB::table('role_permission_overrides')->where('source_id', self::PLUGIN)->distinct()->count('site_id'),
            'Each site keeps its own row.'
        );
    }
}
