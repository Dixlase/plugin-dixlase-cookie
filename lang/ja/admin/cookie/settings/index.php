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
    'heading' => 'Cookie 管理設定',

    'banner_heading' => '同意バナー',
    'enabled_label' => 'Cookie 同意バナーを表示する',
    'enabled_help' => 'ON にすると、まだ選択していない訪問者にバナーを表示します。「Cookie 設定」トリガーから、誰でもいつでも同意の変更・撤回ができます。',

    'lifetime_heading' => 'Cookie の寿命',
    'lifetime_label' => '寿命（日）',
    'lifetime_help' => '訪問者の選択を記憶し、再度確認するまでの期間です。1〜:max 日（デフォルト 365）。',

    'links_heading' => 'ポリシーリンク',
    'links_help' => 'バナーに表示する任意のリンクです。絶対 URL（http/https）またはパス（例: /privacy、/page/privacy-policy）を入力してください。空欄にするとリンクを表示しません。',
    'privacy_url_label' => 'プライバシーポリシー',
    'cookie_url_label' => 'クッキーポリシー',
    'url_invalid' => '絶対 URL（http/https）またはパスを入力してください。javascript: などのスキームは使用できません。',

    'embeds_heading' => '外部送信（埋め込み）',
    'embeds_help' => 'ページに埋め込む他社サービスを選びます。バナーには、有効にしたサービスをまとめた「外部サービスの埋め込み」のトグルが1つ現れます。その下の一覧に各サービスの名前・提供元・プライバシーポリシーを示し、訪問者はサービスごとに選ぶこともできます。同意はサービス別に記録します。これは案内と同意の取得のみで、これ自体で埋め込みの読み込みを止めるものではありません。',
    'embeds_csp_note' => "同意の記録と、ブラウザの Content-Security-Policy（CSP）は別の仕組みです。埋め込みを表示するには CSP も通す必要があります。公式の埋め込みを使う場合は、セキュリティ設定 → CSP の「カスタムディレクティブ」に次を追加してください。\n・YouTube（サイト標準の埋め込み）: 追加不要（表示時に frame-src へ youtube-nocookie.com が自動で許可されます）。\n・Google マップ（iframe）: frame-src に https://www.google.com を追加。\n・X（公式の埋め込み／widgets.js）: script-src に https://platform.x.com と https://platform.twitter.com、frame-src に https://platform.twitter.com を追加（X は第三者スクリプトを読み込みます）。\n正確なドメインは埋め込み方法により変わることがあります。詳しい手順は別途ドキュメントに記載し、ここからリンクします。",
    'embeds_csp_switches_note' => '同意の記録と、ブラウザの Content-Security-Policy（CSP）は別の仕組みです。埋め込みを表示するには CSP も通す必要があります。サービスごとに、セキュリティ設定 → CSP の「埋め込みのサービス」で許可してください。ホストは、埋め込んだページにだけ足されます。今の状態は次のとおりです。',
    'embeds_csp_switch_on' => 'CSP の設定でオンです。',
    'embeds_csp_switch_off' => 'CSP の設定でオフです。',
    'embeds_csp_consent_only' => 'ここでは有効ですが、CSP の設定ではオフです。訪問者が同意しても、埋め込みはブロックされます。',
    'embeds_csp_csp_only' => 'CSP の設定ではオンですが、ここでは有効にしていません。バナーは訪問者にこのサービスの同意を求めません。',
    'embeds_csp_youtube' => '設定は不要です。サイト標準の埋め込み（youtube-nocookie.com）は、表示するときに自動で許可されます。',
    'embeds_csp_no_switch' => 'CSP の設定にスイッチがありません。ホストを CSP のカスタムディレクティブに追加してください。',
    'embeds_csp_custom_cleanup' => '以前にこれらのホストを CSP のカスタムディレクティブに追加していた場合は、スイッチをオンにしたあとで削除できます。カスタムディレクティブは、すべてのページでホストを許可してしまいます。',
    'embeds_csp_settings_link' => 'CSP の設定を開く',
    'embeds_bump_note' => 'サービスを有効化したあとは、下の「全員に再同意を求める」を使って、すでに選択済みの訪問者にも新しいサービスについて改めて確認してください。',

    'version_heading' => '全訪問者に再同意を求める',
    'version_help' => '現在の同意バージョン: :version。バージョンを上げると保存済みの選択がすべて無効になり、全員にバナーが再表示されます。プライバシーポリシー改定後などに使用してください。',
    'bump_button' => '全員に再同意を求める',
    'bump_confirm_title' => '全訪問者に再同意を求めますか？',
    'bump_confirm_message' => '同意バージョンを 1 つ上げます。次回アクセス時にすべての訪問者へバナーが再表示されます。この操作は元に戻せません。',
    'bump_success' => '同意バージョンを :version に更新しました。全訪問者に再同意を求めます。',

    'confirm_title' => 'Cookie 設定を保存しますか？',
    'confirm_message' => 'これらの Cookie 同意設定を適用しますか？',
    'save_success' => 'Cookie 設定を保存しました。',
];
