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

namespace Plugins\DixlaseCookie\Tests\Feature\Front;

use App\Contracts\Cookie\ConsentStateProviderInterface;
use App\Contracts\Site\SiteContextInterface;
use App\Contracts\TranslationResolver;
use App\Models\Site;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Plugins\DixlaseCookie\App\Http\Controllers\Front\CookieConsentController;
use Plugins\DixlaseCookie\App\Http\Middleware\InjectCookieConsentBanner;
use Plugins\DixlaseCookie\App\Models\DixlaseCookieConsent;
use Plugins\DixlaseCookie\App\Models\DixlaseCookieSetting;
use Plugins\DixlaseCookie\App\Services\CookieConsentStateProvider;
use Plugins\DixlaseCookie\App\Services\EmbedConsentCatalog;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Feature tests for the B-3c banner injector middleware.
 *
 * A synthetic front route returns a minimal HTML page; the injector is
 * pushed onto the web group and we assert the banner is added (or not)
 * before </body> according to the enabled setting and the visitor's
 * current consent state.
 */
class CookieConsentBannerTest extends TestCase
{
    use RefreshDatabase;

    private string $pageUrl = '/__banner_test_page';

    /** Throwaway directory holding the stub Vite manifest for this test. */
    private string $tempAssetDir = '';

    protected function setUp(): void
    {
        parent::setUp();

        // Treat the app as installed so web requests are not redirected to
        // the installer (CI runs against a fresh, uninstalled Core).
        $_ENV['INSTALLED'] = 'true';
        $_SERVER['INSTALLED'] = 'true';

        // Provide a stub Vite manifest so `InjectCookieConsentBanner::
        // bannerStylesheetUrl()` can resolve the hashed banner CSS
        // filename without requiring `npm run build` to have run first
        // (CI's test job does not build assets). Kept under
        // storage/framework/testing/ per the root CLAUDE.md "tests must
        // not touch tracked working-tree files" rule — the middleware
        // reads the path from `config('dixlase_cookie.assets.manifest_path')`
        // so this override never touches the real plugins/… tree.
        $this->tempAssetDir = storage_path('framework/testing/cookie-banner-manifest-'.uniqid());
        File::ensureDirectoryExists($this->tempAssetDir);
        $stubManifestPath = $this->tempAssetDir.'/manifest.json';
        File::put($stubManifestPath, (string) json_encode([
            'resources/src/scss/banner.scss' => [
                'file' => 'css/banner-testhash.css',
                'src' => 'resources/src/scss/banner.scss',
                'isEntry' => true,
            ],
        ]));
        config(['dixlase_cookie.assets.manifest_path' => $stubManifestPath]);

        Artisan::call('migrate', [
            '--path' => 'plugins/DixlaseCookie/database/migrations',
            '--realpath' => false,
        ]);

        $this->app->singleton(
            ConsentStateProviderInterface::class,
            CookieConsentStateProvider::class,
        );

        // The injector renders the plugin's banner partial, which needs
        // the view and translation namespaces registered.
        $this->app['view']->addNamespace('dixlase-cookie', base_path('plugins/DixlaseCookie/resources/views'));
        $this->app['translator']->addNamespace('dixlase-cookie', base_path('plugins/DixlaseCookie/lang'));

        // `Illuminate\Foundation\Http\Kernel::__construct()` calls
        // `syncMiddlewareToRouter()`, which REPLACES the router's `web` and
        // `api` groups with the kernel's own arrays. In a feature test the
        // kernel is first resolved when the first request is made — after
        // `setUp()` — so a middleware pushed onto the `web` group here would
        // be thrown away before the request is dispatched, and the route
        // below would run with no middleware at all. That is exactly what
        // these tests used to see: the bare page, because the injector never
        // ran. Resolving the kernel now makes the sync happen before the push
        // instead of after it. Live requests are unaffected — public/index.php
        // constructs the kernel before any service provider boots, so the
        // provider's own push already lands after the sync there.
        app(HttpKernel::class);

        $router = app('router');
        $router->post('/cookie-consent/accept', [CookieConsentController::class, 'accept'])
            ->middleware(['web'])
            ->name('dixlase-cookie::cookie-consent.accept');
        $router->get($this->pageUrl, fn () => response('<html><body><p>page</p></body></html>')
            ->header('Content-Type', 'text/html'))
            ->middleware(['web']);

        // Idempotent: safe even if the plugin provider already pushed it.
        $router->pushMiddlewareToGroup('web', InjectCookieConsentBanner::class);

        $router->getRoutes()->refreshNameLookups();
        $router->getRoutes()->refreshActionLookups();
    }

    protected function tearDown(): void
    {
        if ($this->tempAssetDir !== '' && File::isDirectory($this->tempAssetDir)) {
            File::deleteDirectory($this->tempAssetDir);
        }

        parent::tearDown();
    }

    public function test_panel_auto_opens_as_a_banner_when_enabled_and_no_consent(): void
    {
        DixlaseCookieSetting::setValue(InjectCookieConsentBanner::ENABLED_SETTING_KEY, '1');

        $response = $this->get($this->pageUrl);

        $response->assertOk();
        $response->assertSee('data-cookie-consent', false);
        // The plugin's own stylesheet is injected (theme-independent styling).
        // Vite content-hashes the built filename (`css/banner-<hash>.css`)
        // so anchor the assertion on the URL prefix through `banner-` —
        // the full name changes with every build whose CSS bytes changed,
        // and the prefix is unique enough that no other injected content
        // matches it.
        $response->assertSee('assets/plugins/DixlaseCookie/css/banner-', false);
        // Auto-opens as a banner on first visit.
        $response->assertSee('data-autoopen="1"', false);
        $response->assertSee('role="dialog"', false);
        // The accept URL travels in the banner's JSON config, where `@json`
        // escapes the slashes.
        $response->assertSee('cookie-consent\\/accept', false);
        $response->assertSee('"open":true', false);
        $response->assertSee(__('dixlase-cookie::front/cookie-consent.accept_all'), false);
        $response->assertSee(__('dixlase-cookie::front/cookie-consent.analytics_label'), false);
        // The persistent re-open trigger is always present.
        $response->assertSee('data-cookie-consent-trigger', false);
        $response->assertSee(__('dixlase-cookie::front/cookie-consent.reopen'), false);
    }

    public function test_banner_data_is_a_registered_component_for_the_strict_alpine_build(): void
    {
        DixlaseCookieSetting::setValue(InjectCookieConsentBanner::ENABLED_SETTING_KEY, '1');

        $response = $this->get($this->pageUrl);

        $response->assertOk();
        // The strict Alpine build (@alpinejs/csp) refuses an inline x-data
        // object with methods, so the banner's data is registered by name
        // from a nonce'd script, and its starting values travel as JSON
        // rather than inside an Alpine expression (issue #82).
        $response->assertSee('x-data="dixlaseCookieBanner"', false);
        $response->assertSee("window.Alpine.data('dixlaseCookieBanner', bannerData)", false);
        $response->assertSee('id="dxlc-banner-config"', false);
        $response->assertDontSee('x-data="{', false);
    }

    public function test_collapsed_details_region_is_marked_inert(): void
    {
        DixlaseCookieSetting::setValue(InjectCookieConsentBanner::ENABLED_SETTING_KEY, '1');

        $response = $this->get($this->pageUrl);

        $response->assertOk();
        // The details region collapses with a CSS grid-rows animation, not
        // `display: none`, so its toggles and the save button stay in the DOM
        // while hidden. `:inert="!showDetails"` removes them from the focus
        // order and the accessibility tree whenever the panel is closed, so a
        // keyboard user cannot Tab into controls they cannot see (issue #19).
        $response->assertSee('class="dxlc-details-inner" :inert="!showDetails"', false);
    }

    /**
     * @param  list<string>  $enabled
     */
    #[DataProvider('enabledEmbedServices')]
    public function test_enabled_embed_services_share_one_toggle(array $enabled): void
    {
        DixlaseCookieSetting::setValue(InjectCookieConsentBanner::ENABLED_SETTING_KEY, '1');
        DixlaseCookieSetting::setValue(EmbedConsentCatalog::SETTING_KEY, json_encode($enabled));

        $response = $this->get($this->pageUrl);

        $response->assertOk();
        $html = (string) $response->getContent();

        // One combined toggle however many services are enabled (issue #70).
        $this->assertSame(1, substr_count($html, 'data-dxlc-embeds-toggle'));
        $response->assertSee(__('dixlase-cookie::front/cookie-consent.embeds_label'), false);
        $response->assertSee(__('dixlase-cookie::front/cookie-consent.embeds_services', ['count' => count($enabled)]), false);

        // Four standard toggles and the combined one sit outside the list;
        // the list starts closed and holds one toggle per service.
        [$outside, $list] = explode('id="dxlc-embeds-list"', $html, 2);
        $list = explode('</ul>', $list, 2)[0];
        $this->assertSame(5, substr_count($outside, 'class="dxlc-toggle-input"'));
        $this->assertSame(count($enabled), substr_count($list, 'class="dxlc-toggle-input"'));
        $this->assertStringContainsString('showEmbeds: false', $outside);
        // It opens with the details' grid-rows animation rather than
        // `x-show`, so it stays in the DOM and is inert while closed (#84).
        $this->assertStringContainsString('class="dxlc-embeds-panel" :class="embedListClass()"', $outside);
        $this->assertStringContainsString(':inert="!showEmbeds"', $list);
        $this->assertStringNotContainsString('x-show="showEmbeds"', $html);

        foreach ((new EmbedConsentCatalog())->all() as $embed) {
            $label = e(__('dixlase-cookie::front/cookie-consent.embeds.'.$embed['short'].'.label'));
            if (! in_array($embed['key'], $enabled, true)) {
                $response->assertDontSee($embed['key'], false);
                $response->assertDontSee($label, false);

                continue;
            }
            // The list says what the combined choice covers.
            $this->assertStringContainsString($label, $list);
            $this->assertStringContainsString($embed['provider'], $list);
            $this->assertStringContainsString('href="'.$embed['policy_url'].'"', $list);
            // Each service keeps its own key in the payload.
            $this->assertStringContainsString('"'.$embed['key'].'":"0"', $outside);
        }
    }

    /**
     * @return array<string, array{list<string>}>
     */
    public static function enabledEmbedServices(): array
    {
        return [
            'one service' => [['embed_x']],
            'every service' => [['embed_x', 'embed_youtube', 'embed_google_maps']],
        ];
    }

    public function test_no_embed_markup_when_none_enabled(): void
    {
        DixlaseCookieSetting::setValue(InjectCookieConsentBanner::ENABLED_SETTING_KEY, '1');

        $response = $this->get($this->pageUrl);

        $response->assertOk();
        $response->assertDontSee('embed_x', false);
        $response->assertDontSee('data-dxlc-embeds-toggle', false);
        $response->assertDontSee('dxlc-embeds-list', false);
        $response->assertDontSee(__('dixlase-cookie::front/cookie-consent.embeds_label'), false);
        $this->assertSame(4, substr_count((string) $response->getContent(), 'class="dxlc-toggle-input"'));
    }

    public function test_service_enabled_after_the_decision_counts_as_not_granted(): void
    {
        DixlaseCookieSetting::setValue(InjectCookieConsentBanner::ENABLED_SETTING_KEY, '1');
        DixlaseCookieSetting::setValue(EmbedConsentCatalog::SETTING_KEY, json_encode(['embed_x', 'embed_youtube']));

        // Decided while X was the only enabled service.
        $uuid = 'cccccccc-cccc-cccc-cccc-cccccccccccc';
        DixlaseCookieConsent::create([
            'consent_id' => $uuid,
            'categories' => ['necessary' => true, 'functional' => false, 'analytics' => false, 'marketing' => false, 'embed_x' => true],
            'policy_version' => 1,
            'consented_at' => now(),
        ]);

        $this->withoutMiddleware(EncryptCookies::class);

        $response = $this
            ->withUnencryptedCookie(CookieConsentStateProvider::COOKIE_NAME, $uuid)
            ->get($this->pageUrl);

        $response->assertOk();
        $response->assertSee('data-autoopen="0"', false);
        $response->assertSee('"embed_x":"1"', false);
        $response->assertSee('"embed_youtube":"0"', false);
    }

    public function test_nothing_is_injected_when_disabled(): void
    {
        DixlaseCookieSetting::setValue(InjectCookieConsentBanner::ENABLED_SETTING_KEY, '0');

        $response = $this->get($this->pageUrl);

        $response->assertOk();
        $response->assertDontSee('data-cookie-consent', false);
    }

    public function test_nothing_is_injected_when_setting_is_absent(): void
    {
        // No enabled row at all defaults to off.
        $response = $this->get($this->pageUrl);

        $response->assertOk();
        $response->assertDontSee('data-cookie-consent', false);
    }

    public function test_returning_visitor_gets_a_closed_panel_prefilled_with_their_choices(): void
    {
        DixlaseCookieSetting::setValue(InjectCookieConsentBanner::ENABLED_SETTING_KEY, '1');

        $uuid = 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa';
        DixlaseCookieConsent::create([
            'consent_id' => $uuid,
            'categories' => ['necessary' => true, 'functional' => false, 'analytics' => true, 'marketing' => false],
            'policy_version' => 1,
            'consented_at' => now(),
        ]);

        $this->withoutMiddleware(EncryptCookies::class);

        $response = $this
            ->withUnencryptedCookie(CookieConsentStateProvider::COOKIE_NAME, $uuid)
            ->get($this->pageUrl);

        $response->assertOk();
        // Still injected (so withdrawal is always reachable) but closed.
        $response->assertSee('data-cookie-consent', false);
        $response->assertSee('data-autoopen="0"', false);
        $response->assertSee('data-cookie-consent-trigger', false);
        // Toggles are pre-filled from the visitor's current decision
        // (strings '1'/'0' to match the core x-form-toggle xModel contract).
        $response->assertSee('"analytics":"1"', false);
        $response->assertSee('"marketing":"0"', false);
        $response->assertSee('"open":false', false);
    }

    public function test_embed_consent_api_is_injected_when_enabled(): void
    {
        DixlaseCookieSetting::setValue(InjectCookieConsentBanner::ENABLED_SETTING_KEY, '1');

        $response = $this->get($this->pageUrl);

        $response->assertOk();
        // The non-executable state blob and the client API ship with the
        // banner so page markup can gate deferred third-party embeds.
        $response->assertSee('id="dxlc-consent-state"', false);
        $response->assertSee('window.DixlaseCookie', false);
        // The banner broadcasts decisions, and the layer reacts to them.
        $response->assertSee('dixlase-cookie:changed', false);
        // It activates the documented placeholder convention.
        $response->assertSee('[data-dxlc-embed]', false);
    }

    public function test_state_blob_carries_the_visitor_snapshot(): void
    {
        DixlaseCookieSetting::setValue(InjectCookieConsentBanner::ENABLED_SETTING_KEY, '1');

        $uuid = 'bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb';
        DixlaseCookieConsent::create([
            'consent_id' => $uuid,
            'categories' => ['necessary' => true, 'functional' => false, 'analytics' => true, 'marketing' => false],
            'policy_version' => 1,
            'consented_at' => now(),
        ]);

        $this->withoutMiddleware(EncryptCookies::class);

        $response = $this
            ->withUnencryptedCookie(CookieConsentStateProvider::COOKIE_NAME, $uuid)
            ->get($this->pageUrl);

        $response->assertOk();
        // The client reads its initial state from this blob, so the
        // visitor's granted categories must be serialized into it.
        $response->assertSee('"analytics":true', false);
        $response->assertSee('"marketing":false', false);
    }

    public function test_state_blob_carries_the_managed_categories(): void
    {
        DixlaseCookieSetting::setValue(InjectCookieConsentBanner::ENABLED_SETTING_KEY, '1');

        $response = $this->get($this->pageUrl);

        $response->assertOk();
        // The client uses this list to tell a category it can gate from one
        // it can never gate (which it then loads as-is instead of stranding
        // behind a dead allow button). The banner's own toggles are always
        // managed; the per-service embed catalog is not installed on this
        // branch, so no embed_* category appears.
        $response->assertSee('"managed":["necessary","functional","analytics","marketing"]', false);
        $response->assertDontSee('embed_youtube', false);
    }

    public function test_embed_consent_api_absent_when_disabled(): void
    {
        DixlaseCookieSetting::setValue(InjectCookieConsentBanner::ENABLED_SETTING_KEY, '0');

        $response = $this->get($this->pageUrl);

        $response->assertOk();
        $response->assertDontSee('dxlc-consent-state', false);
        $response->assertDontSee('window.DixlaseCookie', false);
    }

    public function test_policy_links_render_when_url_settings_are_present(): void
    {
        DixlaseCookieSetting::setMany([
            InjectCookieConsentBanner::ENABLED_SETTING_KEY => '1',
            InjectCookieConsentBanner::PRIVACY_URL_SETTING_KEY => 'https://example.com/privacy',
            InjectCookieConsentBanner::COOKIE_URL_SETTING_KEY => 'https://example.com/cookies',
        ]);

        $response = $this->get($this->pageUrl);

        $response->assertOk();
        $response->assertSee('https://example.com/privacy', false);
        $response->assertSee('https://example.com/cookies', false);
        $response->assertSee(__('dixlase-cookie::front/cookie-consent.privacy_link'), false);
    }

    /**
     * Without a translation provider, core's SetFrontLocale lets the browser
     * Accept-Language outrank the site default, so a Japanese single-language
     * site would show an English banner to an English-browser visitor. The
     * banner must instead follow the site's configured default language.
     */
    public function test_banner_renders_in_site_default_locale_when_multilingual_absent(): void
    {
        $this->setSiteDefaultLocale('ja');
        // Simulate an English-browser visitor: the resolved app locale is en.
        app()->setLocale('en');
        $this->assertFalse(app()->bound(TranslationResolver::class));

        DixlaseCookieSetting::setValue(InjectCookieConsentBanner::ENABLED_SETTING_KEY, '1');

        $response = $this->get($this->pageUrl, ['Accept-Language' => 'en']);

        $response->assertOk();
        // Banner UI is Japanese (site default), not the app/browser locale.
        $response->assertSee(__('dixlase-cookie::front/cookie-consent.accept_all', [], 'ja'), false);
        $response->assertDontSee(__('dixlase-cookie::front/cookie-consent.customize', [], 'en'), false);
    }

    /**
     * renderBanner() must render under the site-default locale but restore
     * the request locale afterwards so the rest of the response is untouched.
     */
    public function test_render_banner_restores_the_request_locale(): void
    {
        $this->setSiteDefaultLocale('ja');
        app()->setLocale('en');

        $html = $this->invokeProtected('renderBanner');

        // Rendered in the site default (ja) ...
        $this->assertStringContainsString(__('dixlase-cookie::front/cookie-consent.accept_all', [], 'ja'), $html);
        // ... but the request locale is put back.
        $this->assertSame('en', app()->getLocale());
    }

    /**
     * bannerLocale() honors the visitor's app locale when Multilingual is
     * present (it binds TranslationResolver), and falls back to the site
     * default when it is absent.
     */
    public function test_banner_locale_uses_app_locale_with_multilingual_else_site_default(): void
    {
        $this->setSiteDefaultLocale('ja');
        app()->setLocale('en');

        // Multilingual absent -> site default.
        $this->assertFalse(app()->bound(TranslationResolver::class));
        $this->assertSame('ja', $this->invokeProtected('bannerLocale'));

        // Multilingual present -> visitor's app locale, ignoring site default.
        app()->instance(TranslationResolver::class, \Mockery::mock(TranslationResolver::class));
        $this->assertSame('en', $this->invokeProtected('bannerLocale'));
    }

    /**
     * Point the primary site's default language at $locale and reload it into
     * the SiteContext so LocaleHelper::getSiteDefaultLocale() reflects it.
     */
    private function setSiteDefaultLocale(string $locale): void
    {
        Site::query()->whereKey(1)->update(['primary_locale' => $locale]);
        app(SiteContextInterface::class)->setCurrent(1);
    }

    /**
     * Invoke a protected method on a fresh injector instance.
     */
    private function invokeProtected(string $method): string
    {
        $ref = new ReflectionMethod(InjectCookieConsentBanner::class, $method);
        $ref->setAccessible(true);

        return $ref->invoke(new InjectCookieConsentBanner());
    }
}
