# 外部埋め込みの同意ゲート（開発者向け）

YouTube・X・Google マップなどの第三者コンテンツを埋め込むと、**ページを表示した瞬間**に訪問者の情報（IP アドレス、端末・ブラウザ情報、提供元の Cookie など）がその提供元へ送信されます。GDPR の同意モデルや外部送信規律では、これは同意を得てから行うべき送信として扱われます。

DixlaseCookie は、埋め込みを**同意されるまで読み込ませない**ための小さなフロント基盤を提供します。コンテンツ側（投稿・ページプラグインやサイト著者）は、決められたマークアップで埋め込みを包むだけで、同意ゲートと「表示する」ボタンを得られます。各プラグインが同意ロジックを再実装する必要はありません。

## 前提

- この基盤は**バナーが有効なときだけ**ページに載ります（スクリプトはバナーと一緒に注入されます）。同意を収集していないサイトでは、埋め込みはゲートされず通常どおり読み込まれます。
- 「表示する」ボタンが同意を記録できるのは、そのカテゴリを**運営者が有効化している**場合だけです。埋め込みサービス（X・YouTube・Google マップ）のカテゴリは、Cookie 管理設定の「外部コンテンツ（埋め込み）」で有効化します。
- **運営者が管理していないカテゴリの埋め込みは、ゲートされずそのまま読み込まれます。** バナーが管理するカテゴリ（標準カテゴリ＋運営者が有効化した埋め込みサービス）はクライアントに伝えられ、それ以外のカテゴリ（未有効化のサービス、埋め込みサービス機能が未導入など）でマークアップが包まれていても、同意しようがないプレースホルダで埋め込みを止め続けることはせず、その場で読み込みます。コンテンツ側は「有効化されているか」を気にせず常に規約どおり包んでかまいません。

## マークアップ規約

埋め込みを次の形で包みます。実際の iframe / script は `<template>` の中に置きます。`<template>` の中身は DOM に展開されるまで読み込まれないため、同意前は提供元へ一切送信されません。

```html
<div data-dxlc-embed="embed_youtube" data-dxlc-provider="Google LLC">
    <template data-dxlc-embed-content>
        <iframe src="https://www.youtube.com/embed/VIDEO_ID"
                title="..." loading="lazy" allowfullscreen></iframe>
    </template>
</div>
```

| 属性 | 必須 | 役割 |
| --- | --- | --- |
| `data-dxlc-embed="<category>"` | 必須 | ゲートに使う同意カテゴリキー。埋め込みサービスは `embed_x` / `embed_youtube` / `embed_google_maps`。標準カテゴリ（`analytics` など）も指定可能 |
| `data-dxlc-provider="<name>"` | 任意 | プレースホルダ案内に出す提供元名。省略すると汎用の文言になる |
| `<template data-dxlc-embed-content>` | 必須 | 同意後に DOM へ展開される実際の埋め込み |

### 動作

- **同意済み** — 読み込み時（および同意変更時）に、`<template>` の中身を DOM へ移して埋め込みを表示します。
- **未同意（運営者が管理するカテゴリ）** — 提供元名と「表示する」ボタンを添えた簡易プレースホルダを表示します。ボタンを押すと、そのカテゴリ**のみ**の同意を（既存の判断にマージして）記録し、埋め込みを差し替えます。
- **運営者が管理しないカテゴリ** — プレースホルダを出さず、読み込み時にそのまま埋め込みを展開します（バナーにトグルがなく同意を記録できないため、止め続けると永久に表示できないので）。
- 独自のプレースホルダを置きたい場合は、`<div>` の中に `data-dxlc-placeholder` を持つ要素を入れておきます。既定のプレースホルダは生成されず、同意時にその要素は取り除かれます。

### スクリプトを含む埋め込み（X の公式埋め込みなど）

`<iframe>` だけでなく、**ローダースクリプトを使う埋め込み**（X の `widgets.js` など）も規約で包めます。`<template>` の中身を DOM へ移す際、`<script>` 要素は作り直して実行されるため、同意後にローダーが動きます（`<template>` から複製しただけの `<script>` は HTML 仕様上は実行されないので、この再実行で補います）。

```html
<div data-dxlc-embed="embed_x" data-dxlc-provider="X Corp.">
    <template data-dxlc-embed-content>
        <blockquote class="twitter-tweet">...</blockquote>
        <script async src="https://platform.twitter.com/widgets.js"></script>
    </template>
</div>
```

- **CSP は迂回しません。** 再実行されるのは CSP が許可した src のスクリプトだけです。X のような第三者スクリプトを表示するには、運営者がセキュリティ設定の CSP カスタムディレクティブに提供元ドメインを追加する必要があります（例: X は `script-src` に `https://platform.x.com` と `https://platform.twitter.com`、`frame-src` に `https://platform.twitter.com`）。許可されていなければ、同意してもスクリプトはブロックされます。
- **インラインスクリプト**（src 無しの `<script>`）は CSP の nonce が無いと実行されません。公式の埋め込みは外部 src を使うため通常は問題になりません。

## クライアント API

スクリプトは `window.DixlaseCookie` を公開します。

| メソッド | 返り値 | 説明 |
| --- | --- | --- |
| `has(category)` | `boolean` | そのカテゴリが同意済みか |
| `categories()` | `object` | 現在のスナップショット（読み取り専用コピー） |
| `onChange(callback)` | `void` | 同意変更時に `callback(snapshot)` を呼ぶ購読 |
| `version()` | `number \| null` | 現在の同意ポリシーのバージョン |

同意が記録される（バナーの許可／拒否／選択保存、または埋め込みの「表示する」）たびに、`dixlase-cookie:changed` イベントが `document` にディスパッチされ、`detail` に新しいスナップショット（真偽値のマップ）が入ります。

```js
window.DixlaseCookie.onChange(function (snapshot) {
    if (snapshot.analytics) {
        // 例: 計測スクリプトを初期化する
    }
});

// 低レベルに扱いたい場合:
document.addEventListener('dixlase-cookie:changed', function (e) {
    console.log('new consent', e.detail);
});
```

## CSP

スクリプトはバニラ JS のみで、`eval` も Alpine も使いません。インラインスクリプトはプロジェクトの CSP が要求する `<script @cspNonce>` 形で注入され、インラインイベントハンドラ（`onclick` など）は使いません。状態は非実行の `<script type="application/json" id="dxlc-consent-state">` に載ります。

## 関連ドキュメント

- [管理画面の設定](admin-settings.md) — バナー表示 / 埋め込みサービスの有効化 / 同意バージョン管理
