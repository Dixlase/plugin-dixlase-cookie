# Changelog

All notable changes to the DixlaseCookie plugin are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this plugin follows Semantic Versioning.

## [0.2.4] — 2027-01-01

Version 0.2.4 is named by the maintainer; it collects every change since 0.2.3 (#89).

### Fixed

- The confirmation for asking every visitor again on the Cookie settings screen opens under the strict (CSP)
  Alpine build: the button calls core's `$openModal` magic (#89)

## [0.2.3] — 2026-12-31

Version 0.2.3 is named by the maintainer; it collects every change since 0.2.2 (#83, #85).

### Changed

- The consent banner works under the strict (CSP) Alpine build: its data is registered by name instead of
  written inline, so "Customize" and the decision buttons keep working when core switches to that build.
  The current build is not affected (#83).
- The list of embed services under the combined toggle opens and closes with the same animation as the
  details. While closed it is `inert`, so its toggles stay out of the focus order, and the transition is
  skipped under `prefers-reduced-motion` (#85).

## [0.2.2] — 2026-12-21

Version 0.2.2 is named by the maintainer; it collects every change since 0.2.1 (#78).

### Changed

- The embeds card points at core's per-service switches under Security settings → CSP → "Embedded
  Services" instead of asking for CSP custom directives. It shows each service's state there and flags a
  service enabled in only one place. On a core without the switches the previous note stays (#78).

## [0.2.1] — 2026-12-18

Version 0.2.1 is named by the maintainer; it collects every change since 0.2.0 (#69, #72, #73, #76).

### Changed

- The consent banner shows one "External embeds" toggle however many embed services are enabled,
  with a collapsed list of the services it covers, each with its provider, privacy-policy link and own
  toggle. While only some are granted the toggle shows a mixed state, and saving without touching it
  keeps each service's choice. Consent is still recorded per service (#72, fixes #70).
- The plugin is licensed under the GNU General Public License version 3, without "or later". The
  source headers and the license fields in the manifests now say `GPL-3.0-only`; the text of
  `LICENSE` is unchanged (#76).

### Development

- Vite is updated to 8.3.7 for CVE-2026-140097, which concerns a development server exposed to the
  network (#73).
- The deploy workflow reconciles the recorded versions after deploying (#69).

## [0.2.0] — 2026-12-06

Version 0.2.0 collects #64 and #66 into one release. No breaking change; core 0.2.1 or later is
still enough.

### Added

- Optional per-service consent for external embeds (#64). The operator can enable X, YouTube and
  Google Maps under "External content (embeds)" in the Cookie settings; each enabled service
  appears in the banner as its own toggle, with the provider and a link to its privacy policy.
  Nothing changes until a service is enabled. After enabling one, bump the consent version to
  ask visitors who have already decided again.
- Embeds that wait for consent (#66). The banner now ships a small script and a markup
  convention (`data-dxlc-embed="<category>"` around a `<template>`), so a post or page can hold
  an embed back until the visitor allows its category. Until then a compact placeholder with a
  "Show content" button is shown. Embeds that use a loader script, such as X's `widgets.js`, run once
  they are shown. An embed whose category the operator does not manage loads as before. Sites
  can read the decision through `window.DixlaseCookie` and the `dixlase-cookie:changed` event.
  See `docs/embeds.md`.
- The settings screen notes which CSP directives a third-party embed needs (for example, X's
  scripts).

### Changed

- The banner stylesheet is rebuilt with the placeholder and per-service toggle styles.

### Development

- Deploys run when a release is published, not when a pull request is merged (#62).
- The tests run on the newest LTS and the supported floor of MySQL and MariaDB (#61).

## [0.1.15] — 2026-11-09

### Development

- The tests run on every PHP version from 8.3 up: 8.3, 8.4, 8.5, and 8.6 while it is a
  development build (#57, part of Dixlase/dixlase-core#977).
- The tests run on MariaDB as well as SQLite, so a value SQLite accepts but MariaDB refuses is
  caught before release (#58, part of Dixlase/dixlase-core#978).

No change to the plugin itself.

## [0.1.14] — 2026-11-06

### Changed

- SCSS is compiled with `sass-embedded` only; the unused `sass` package is no longer installed
  (#54). The built stylesheet is unchanged.

## [0.1.13] — 2026-11-04

### Changed

- The built banner stylesheet is produced once, when the release is cut, and shipped with the
  release itself (#50). The release ZIP and every deployed site now carry the same bytes, and
  they are covered by the extension's signature like every other distributed file.
- Requires Dixlase core 0.2.1 or later (`requires.dixlase`: `>=0.2.1`) (#50). Update core
  before this plugin.

## [0.1.12] — 2026-11-01

### Fixed

- While the banner's details are collapsed, the category toggles and the "Accept selected" button
  are out of the tab order and the accessibility tree (#49, fixes #19). They were hidden only
  visually, so a keyboard user could tab into controls they could not see. The open and close
  animation is unchanged.

### Changed

- Both READMEs open with the social preview image (#47, fixes #46).

## [0.1.11] — 2026-10-30

### Changed

- `requires.dixlase` states the oldest core this works on as a floor (`>=0.1.0`) rather than a
  caret, so a core 0.2 release does not refuse to install or update it (#48;
  Dixlase/dixlase-core#790).
- The plugin thumbnail is replaced with a version with an adjusted layout and colours (#45, fixes
  #44).

### Development

- Pull requests against `next`, the development branch, run the checks (#41, fixes #40).
- The release build compares the files with the signature manifest at the tag and stops before
  building the ZIP on a mismatch (#42; part of Dixlase/dixlase-core#520).
- The deploy workflow recognises a checkout of this repository by its identity rather than by the
  text of its URL, and a site it refuses no longer holds the update back from the others (#43; fixes
  Dixlase/dixlase-core#518 and #519).

## [0.1.10] — 2026-10-24

### Development

- Bump `vite` from 8.3.1 to 8.3.3, a build-time dependency that is not shipped to sites (#39).
  No runtime code changed.

## [0.1.9] — 2026-10-18

### Changed

- Comments and this changelog no longer name plugins that are not distributed publicly. Each integration is
  described by the core mechanism it goes through (#38, fixes #37). No behaviour changed.

## [0.1.8] — 2026-10-16

### Development

- A self-audit test replays the admin plugin audit's own checks: it fails when a
  permission declared in `plugin.json` does not match the code, or when a view breaks
  the CSP strict mode (#36, fixes #35). No runtime code changed.

## [0.1.7] — 2026-10-13

### Fixed

- On a phone (below 640px) the button that re-opens the banner is now an icon-only,
  44px round button, so it is easy to tap and no longer covers the page with a label
  (#34, fixes #33). The "Cookie" label is hidden there, and the button carries an
  `aria-label` so screen readers still announce it. From 640px up it is unchanged.

## [0.1.6] — 2026-10-13

### Development

- A smoke test opens every admin GET route of the plugin as the admin and the editor
  role and checks that none returns a server error (#32, fixes #31). No runtime code
  changed.

## [0.1.5] — 2026-10-10

### Development

- Bump `source-map-js` from 1.2.1 to 1.2.2, a build-time dependency that is not
  shipped to sites (#28).
- The test workflow checks out core with its default token instead of
  `CORE_REPO_TOKEN`. Core is public, and Dependabot pull requests cannot read Actions
  secrets, so their tests stopped before running (#30, fixes #29).

## [0.1.4] — 2026-10-10

### Development

- The four banner-injection feature tests pass again: the test now resolves the HTTP
  kernel before pushing the injector middleware, so the push is not lost when the kernel
  is built later (#27, fixes #21). No runtime code changed.
- The test workflow no longer sets an unused `COMPOSER_AUTH` value (#26, fixes #25).

## [0.1.3] — 2026-10-03

### Changed

- On desktop and tablet the banner sits in the bottom-left corner instead of the bottom
  centre, so it no longer covers the middle of the page (#23, fixes #22).

### Development

- The built front-end assets (`resources/assets/`) are no longer tracked in git (#23,
  fixes #24). A committed `manifest.json` could point at an old build, so a local checkout
  showed the previous banner after pulling. Run `npm run build` in a local checkout;
  deployments and the release ZIP build the assets as before. The assets were never part of
  the signature, so signing is unaffected.

### Upgrade notes

No action needed for sites that install from a release or receive deployments. In a git
checkout of the plugin, run `npm ci && npm run build` once after pulling.

## [0.1.2] — 2026-10-03

### Changed

- The consent banner opens compact on every screen: a short summary with Reject /
  Customize / Accept on one line, and the category toggles behind a "Customize"
  accordion (#20, fixes #18). It no longer covers about half of a phone screen, and
  desktop and tablet show the same narrow card at the bottom instead of a wide bar.
- Button labels are shorter (Reject / Customize / Accept; 「すべて拒否」「詳細設定」
  「すべて許可」), and "Accept selected" sits below the toggles.

### Known issues

- With the details collapsed, the hidden toggles can still be reached with Tab (#19).
  The main buttons stay visible and usable, so consent is never blocked.

## [0.1.1] — 2026-10-01

### Changed

- Build tooling: `vite` 5 → 8.3.1, with `esbuild` and `postcss` 8.5.28 updated
  alongside (#17). This clears the Dependabot advisories for those packages,
  all of which affect only the development server and the asset build — nothing in
  them is shipped to sites. The prebuilt assets in the release ZIP are produced by
  the same build as before; only their hashed file names change.

## [0.1.0] — 2026-10-01
Initial release. Requires Dixlase `^0.1.0` (Plugin API `^0.1`), PHP `>= 8.3`.

### Added

- GDPR-ready cookie consent with a per-category banner — necessary, functional,
  analytics, and marketing.
- Re-openable consent panel so visitors can withdraw or change consent at any time.
- Injects the consent banner into front-end responses via the
  `InjectCookieConsentBanner` middleware.
- Implements Core's `App\Contracts\Cookie\ConsentStateProviderInterface` so other
  plugins can read consent state (e.g. DixlaseSEO's analytics gating).
- Dispatches Core's `ConsentChanged` event on consent updates.
- `dls:cookie:prune` Artisan command to prune abandoned / out-of-date consent rows.
