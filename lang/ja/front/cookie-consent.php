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
    'header' => 'Cookie の設定',
    'message' => '当サイトでは Cookie を使用しています。必須 Cookie は常時有効です。任意のカテゴリは許可するものを選択してください。',

    'necessary_label' => '必須',
    'necessary_description' => 'サイトの動作に必要です。常に有効です。',
    'functional_label' => '機能',
    'functional_description' => '利便性向上のために設定を記憶します。',
    'analytics_label' => '分析',
    'analytics_description' => 'サイトの利用状況の把握に役立てます。',
    'marketing_label' => 'マーケティング',
    'marketing_description' => '広告やサイトをまたいだトラッキングに使用します。',

    'always_on' => '常時有効',

    'reject_all' => 'すべて拒否',
    'customize' => '詳細設定',
    'collapse' => '詳細を閉じる',
    'save_selection' => 'この設定で許可',
    'accept_all' => 'すべて許可',

    'reopen' => 'Cookie',
    'close' => '閉じる',

    'privacy_link' => 'プライバシーポリシー',
    'cookie_link' => 'クッキーポリシー',

    // 遅延読み込みの第三者埋め込みの代わりに、訪問者がその同意カテゴリを
    // 許可するまで表示する案内。:provider は埋め込みの提供元名。
    'embed_gate' => [
        'notice' => 'このコンテンツは :provider から提供されています。表示すると外部コンテンツを読み込み、提供元に情報が送信されます。',
        'notice_generic' => 'このコンテンツは外部の提供元から提供されています。表示すると外部コンテンツを読み込み、提供元に情報が送信されます。',
        'allow' => 'コンテンツを表示',
    ],

    // 外部埋め込み（運営者がサービスを有効化したときのみ表示）。
    'embeds_notice_intro' => '下のトグルは、他社のコンテンツの埋め込みを制御します。有効にするとそのコンテンツを読み込み、提供元に閲覧情報が送られます:',
    'embeds_provider_policy' => '提供元のプライバシーポリシー',
    'embeds' => [
        'x' => [
            'label' => 'X（投稿の埋め込み）',
            'data' => 'IP アドレス、端末・ブラウザの情報、X の Cookie',
            'purpose' => 'X の投稿の埋め込みを表示するため',
        ],
        'youtube' => [
            'label' => 'YouTube（動画の埋め込み）',
            'data' => 'IP アドレス、端末・ブラウザの情報',
            'purpose' => 'YouTube の動画の埋め込みを表示するため',
        ],
        'google_maps' => [
            'label' => 'Google マップ（地図の埋め込み）',
            'data' => 'IP アドレス、端末・ブラウザの情報',
            'purpose' => 'Google マップの埋め込みを表示するため',
        ],
    ],
];
