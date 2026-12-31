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

@extends('layouts.admin')

@section('content')
    <form id="cookie-settings-form" action="{{ route('dixlase-cookie::admin.cookie.settings.update') }}" method="POST">
        @csrf
        @method('PATCH')

        <div class="space-y-6">
            {{-- Banner enable + persistent cookie lifetime --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                    {{ __('dixlase-cookie::admin/cookie/settings/index.banner_heading') }}
                </h3>
                <x-form-toggle
                    name="cookie_consent_enabled"
                    :label="__('dixlase-cookie::admin/cookie/settings/index.enabled_label')"
                    :checked="old('cookie_consent_enabled', $cookieConsentEnabled)"
                    value="1"
                />
                <x-form-help-text :text="__('dixlase-cookie::admin/cookie/settings/index.enabled_help')" />

                <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
                    <h4 class="text-sm font-semibold text-gray-900 dark:text-white mb-2">
                        {{ __('dixlase-cookie::admin/cookie/settings/index.lifetime_heading') }}
                    </h4>
                    <x-form-help-text :text="__('dixlase-cookie::admin/cookie/settings/index.lifetime_help', ['max' => $cookieConsentLifetimeMaxDays])" />
                    <div class="mt-3">
                        <x-form-text
                            id="cookie_consent_lifetime_days"
                            name="cookie_consent_lifetime_days"
                            type="number"
                            :min="1"
                            :max="$cookieConsentLifetimeMaxDays"
                            :value="old('cookie_consent_lifetime_days', $cookieConsentLifetimeDays)"
                            :label="__('dixlase-cookie::admin/cookie/settings/index.lifetime_label')"
                        />
                        <x-form-error name="cookie_consent_lifetime_days" />
                    </div>
                </div>
            </div>

            {{-- Optional policy links (URL input pattern, no cross-plugin dependency) --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                    {{ __('dixlase-cookie::admin/cookie/settings/index.links_heading') }}
                </h3>
                <x-form-help-text :text="__('dixlase-cookie::admin/cookie/settings/index.links_help')" />

                <div class="mt-3 space-y-4">
                    <div>
                        <x-form-label
                            for="cookie_consent_privacy_url"
                            :text="__('dixlase-cookie::admin/cookie/settings/index.privacy_url_label')"
                        />
                        <x-form-text
                            id="cookie_consent_privacy_url"
                            name="cookie_consent_privacy_url"
                            type="text"
                            :value="old('cookie_consent_privacy_url', $privacyUrl)"
                            placeholder="/privacy"
                        />
                        <x-form-error name="cookie_consent_privacy_url" />
                    </div>
                    <div>
                        <x-form-label
                            for="cookie_consent_cookie_url"
                            :text="__('dixlase-cookie::admin/cookie/settings/index.cookie_url_label')"
                        />
                        <x-form-text
                            id="cookie_consent_cookie_url"
                            name="cookie_consent_cookie_url"
                            type="text"
                            :value="old('cookie_consent_cookie_url', $cookieUrl)"
                            placeholder="/cookies"
                        />
                        <x-form-error name="cookie_consent_cookie_url" />
                    </div>
                </div>
            </div>

            {{-- Optional external embeds: enable consent per service for
                 third-party content (X, YouTube, Maps). The banner shows one
                 combined toggle for the enabled services and lists each with
                 its provider and policy link; enabling one does
                 NOT by itself defer the embed from loading (that is a separate
                 follow-up). --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                    {{ __('dixlase-cookie::admin/cookie/settings/index.embeds_heading') }}
                </h3>
                <x-form-help-text :text="__('dixlase-cookie::admin/cookie/settings/index.embeds_help')" />

                <div class="mt-4 space-y-4">
                    @foreach ($embedCatalog as $embed)
                        <div class="pt-4 border-t border-gray-100 dark:border-gray-700 first:pt-0 first:border-t-0">
                            <x-form-toggle
                                name="embeds[{{ $embed['key'] }}]"
                                :label="__('dixlase-cookie::front/cookie-consent.embeds.'.$embed['short'].'.label')"
                                :checked="old('embeds.'.$embed['key'], in_array($embed['key'], $enabledEmbeds, true))"
                                value="1"
                            />
                            <x-form-help-text :text="$embed['provider'].' — '.__('dixlase-cookie::front/cookie-consent.embeds.'.$embed['short'].'.data').' / '.__('dixlase-cookie::front/cookie-consent.embeds.'.$embed['short'].'.purpose')" />
                            <a href="{{ $embed['policy_url'] }}" target="_blank" rel="noopener noreferrer" class="text-sm text-blue-600 dark:text-blue-400 hover:underline">
                                {{ __('dixlase-cookie::front/cookie-consent.embeds_provider_policy') }}
                            </a>
                        </div>
                    @endforeach
                </div>

                {{-- Content-Security-Policy caveat. Enabling a service here
                     records consent, but an embed (X above all, which loads an
                     external script) also has to pass the site's CSP. A core
                     with per-service CSP switches gets their state, so a
                     service enabled in only one of the two places shows; an
                     older core keeps the note asking for custom directives. --}}
                <div class="mt-4 rounded-md border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-900/20 p-4 text-sm text-amber-800 dark:text-amber-200 leading-relaxed" data-dxlc-csp-note="{{ is_array($coreEmbedSwitches) ? 'switches' : 'custom' }}">
                    @if (is_array($coreEmbedSwitches))
                        <p>{{ __('dixlase-cookie::admin/cookie/settings/index.embeds_csp_switches_note') }}</p>
                        <ul class="mt-2 space-y-1 list-disc ps-5">
                            @foreach ($embedCatalog as $embed)
                                @php
                                    $enabledHere = in_array($embed['key'], $enabledEmbeds, true);
                                    $switchOn = $coreEmbedSwitches[$embed['key']] ?? null;
                                @endphp
                                <li data-dxlc-csp-service="{{ $embed['key'] }}">
                                    <span class="font-semibold">{{ __('dixlase-cookie::front/cookie-consent.embeds.'.$embed['short'].'.label') }}:</span>
                                    @if ($switchOn === null)
                                        {{ $embed['key'] === 'embed_youtube'
                                            ? __('dixlase-cookie::admin/cookie/settings/index.embeds_csp_youtube')
                                            : __('dixlase-cookie::admin/cookie/settings/index.embeds_csp_no_switch') }}
                                    @else
                                        {{ $switchOn
                                            ? __('dixlase-cookie::admin/cookie/settings/index.embeds_csp_switch_on')
                                            : __('dixlase-cookie::admin/cookie/settings/index.embeds_csp_switch_off') }}
                                        @if ($enabledHere && ! $switchOn)
                                            <span class="block font-semibold" data-dxlc-csp-mismatch="consent-only">{{ __('dixlase-cookie::admin/cookie/settings/index.embeds_csp_consent_only') }}</span>
                                        @elseif (! $enabledHere && $switchOn)
                                            <span class="block font-semibold" data-dxlc-csp-mismatch="csp-only">{{ __('dixlase-cookie::admin/cookie/settings/index.embeds_csp_csp_only') }}</span>
                                        @endif
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        <p class="mt-2">{{ __('dixlase-cookie::admin/cookie/settings/index.embeds_csp_custom_cleanup') }}</p>
                        @if ($cspSettingsUrl)
                            <a href="{{ $cspSettingsUrl }}" class="inline-block mt-2 font-semibold underline hover:no-underline">
                                {{ __('dixlase-cookie::admin/cookie/settings/index.embeds_csp_settings_link') }}
                            </a>
                        @endif
                    @else
                        {!! nl2br(e(__('dixlase-cookie::admin/cookie/settings/index.embeds_csp_note'))) !!}
                    @endif
                </div>

                <x-form-help-text class="mt-4" :text="__('dixlase-cookie::admin/cookie/settings/index.embeds_bump_note')" />
            </div>
        </div>
    </form>

    {{-- Consent version: re-prompt every visitor. Separate form so it is
         not submitted with the settings PATCH and not nested in it. --}}
    <div class="mt-6 bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">
            {{ __('dixlase-cookie::admin/cookie/settings/index.version_heading') }}
        </h3>
        <x-form-help-text :text="__('dixlase-cookie::admin/cookie/settings/index.version_help', ['version' => $currentVersion])" />

        <div class="mt-4">
            <form id="cookie-bump-version-form" action="{{ route('dixlase-cookie::admin.cookie.settings.bump-version') }}" method="POST" class="contents">
                @csrf
                <x-form-button
                    type="button"
                    variant="warning"
                    :label="__('dixlase-cookie::admin/cookie/settings/index.bump_button')"
                    icon="fas fa-rotate-right"
                    @click="$openModal('confirmCookieBumpModal')"
                />
            </form>
        </div>

        <x-ui-modal
            id="confirmCookieBumpModal"
            :title="__('dixlase-cookie::admin/cookie/settings/index.bump_confirm_title')"
            :message="__('dixlase-cookie::admin/cookie/settings/index.bump_confirm_message')"
            :confirm_label="__('dixlase-cookie::admin/cookie/settings/index.bump_button')"
            :cancel_label="__('common.cancel')"
            icon_type="warning"
            confirm_color="yellow"
            form="cookie-bump-version-form"
        />
    </div>
@endsection

@section('save')
    <x-admin.save-button
        id_confirmation="confirmCookieSettingsModal"
        :label="__('common.save')"
        :title="__('dixlase-cookie::admin/cookie/settings/index.confirm_title')"
        :message="__('dixlase-cookie::admin/cookie/settings/index.confirm_message')"
        :confirm_label="__('common.save')"
        :cancel_label="__('common.cancel')"
        form="cookie-settings-form"
    />
@endsection
