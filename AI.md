# EXT:restdoc — AI working document

> Target release: **3.0.0** (nearly complete rewrite; branch alias `dev-master` = `3.0.x-dev`).
> Audience: AI agents and developers working on the TYPO3 v13+ rewrite of `causal/restdoc`.
> Status: **analysis + plan, no extension code changed yet** (written 2026-12-20, branch `feature/TYPO3v13`;
> revised the same day after inspecting the production TYPO3 6.2 site and its DB dump, see §1.3 and §10).
> Everything marked **[verified]** was checked in this repo or in `vendor/typo3/*` (v13);
> everything marked **[to verify]** is an assumption to confirm in a spike before relying on it.

---

## 1. Global picture

### 1.1 What the extension does

EXT:restdoc embeds documentation built with **Sphinx** (reStructuredText) into a TYPO3 site so that it looks like
**real TYPO3 pages**, with design, menu, breadcrumb and SEO inherited from the site.

* Sphinx is run with the **JSON builder** (`make json`), which yields one `*.fjson` file per chapter
  (`body`, `title`, `toc`, `parents`, `prev`, `next`, `rellinks`, …), plus `genindex.fjson`, `globalcontext.json`,
  `searchindex.json`, `_images/`, `_downloads/`, `_sources/*.txt`, `_static/`.
* A TYPO3 page carries the plugin **"Sphinx Documentation Viewer Plugin"** whose `path` points to the root of that
  JSON tree (a FAL folder).
* The **plugin is multi-purpose** (FlexForm/TypoScript `mode`): `BODY` (chapter), `TOC` (local TOC + prev/next),
  `MASTER_TOC` (whole tree), `BREADCRUMB`, `QUICK_NAVIGATION` (prev/next/parent/index/home, plus `<link rel>` in
  `<head>`), `RECENT` (recently changed chapters), `TITLE`, `FILENAME`, `REFERENCES` (`:ref:` labels), `SEARCH`
  (search form). The same plugin is placed several times (page content, sidebar, header) in different modes and
  they all render **the same chapter**, selected from the URL.
* A TypoScript cObject `REST_METADATA` exposes `globalcontext.json` metadata (project, release, copyright, …).

### 1.2 The crux: transparent dynamic URL part

The chapter is **not** a TYPO3 page. The URL tail after the page slug *is* the Sphinx chapter path, and must look
like genuine subpages. This is the main feature; everything else is secondary:

* Page "English" → `/resources/documentation/english.html` shows `index.fjson`.
* `/resources/documentation/english/General/Introduction/Index.html` → chapter `General/Introduction/Index`
* `/resources/documentation/english/General/Introduction/Architecture.html` → chapter `General/Introduction/Architecture`
  (`Architecture.fjson`).
* `.html` is the site's page-type suffix (routing config), not something the plugin invents.
* All links *generated from the JSON* (body links, TOC, prev/next, breadcrumb, search results, index) must be
  rewritten to those URLs, in both directions (generation and resolution) and without `?id=…&tx_restdoc_pi1[doc]=…`
  or `?cHash=…`.

### 1.3 Reference use case: https://www.lionsbase.org/resources/documentation.html

Probably the most extensive use of EXT:restdoc anywhere (the owner is very likely its only large-scale user), so
**lionsbase.org is the acceptance test**, and its integration style (heavy TypoScript) drives the design.

A TYPO3 **6.2 ELTS** site using **RealURL** and EXT:restdoc **1.6.0-dev** (`ext_emconf`), with ext conf
`enable_slash_as_separator=1`, `cache_plugin_output=0`. Sources inspected **[verified]**:
`/Users/xavier/Sites/www.lionsbase.org/OLD_typo3-62/` (`public/typo3conf/realurl_conf.php`, `LocalConfiguration.php`,
`ext/restdoc`, `ext/lb_documentation`, and the 21 GB DB dump `lionsbaseorg_2026-12-20.sql`, see §10 for how it was read).
The `_rest` content in that copy is **outdated**: always use `typo3.v13/public/fileadmin/_rest/` (up to date).

#### Page tree (production, unchanged for years)

```
890 LionsBase (site root)
└── 899 Resources
    └── 904 Documentation              landing page: 4 × plugin RECENT (one per language), template "+Documentation" (#24)
        ├── 906 English               plugin BODY  path=fileadmin/_rest/lionsbase/en/   template #21
        │   └── 919 Search            plugin SEARCH, rootPage=906                       template #27 (strips sidebar)
        ├── 907 Français              BODY fr/   └── 920 Recherche
        ├── 908 Deutsch               BODY de/   └── 921 Suche
        ├── 909 Italiano              BODY it/   └── 922 Ricerca
        ├── 925 Nederlandse           BODY nl/   └── 926 Zoek (hidden)
        ├── 910 Help Translating
        └── 911 Translated documentation   (doktype 199, spacer)
```

* The **site is single-language (English)**. Each documentation language is a **separate page**
  (slugs derived from titles by RealURL: `english`, `francais`, `deutsch`, `italiano`, `nederlandse`), i.e. the
  "translation" of the documentation is *emulated* with sibling pages. This must be preserved: the mobile app and
  third-party sites link to `/resources/documentation/<language>/<chapter>.html`. **Do not use TYPO3 site
  languages / language prefixes for this.**
* Plugin content elements: 14 rows, all `CType=list`, `list_type=restdoc_pi1`, FlexForm `path` stored as a
  **plain relative path** (`fileadmin/_rest/lionsbase/en/`, *not* FAL/`t3://`), `mode` ∈ `BODY|RECENT|SEARCH`,
  `rootPage` only for SEARCH. → plain-path mode must stay fully supported (the "FAL is not used" deprecation goes).

#### How the plugin is integrated (TypoScript from `sys_template`, rows #18, #21–#25, #27–#32)

The plugin is **used from TypoScript as a cObject, not only as content elements**:

* Constants per language template: `plugin.tx_restdoc.path = fileadmin/_rest/lionsbase/<lang>/`; shared (#24):
  `showPermanentLink=1`, `publishSources=1`, `defaultFile=index`, legacy `pathSeparator=/`,
  `fallbackPathSeparators=|,\`, and page uids `page.restdoc.lionsbase.{english,french,german,italian,dutch}`.
* `page.headerData.2 < plugin.tx_restdoc_pi1` with `mode = TITLE` and `baseWrap.noTrimWrap` to emit `<title>`.
* `lib.menu.breadcrumb.30 < plugin.tx_restdoc_pi1` with `mode = BREADCRUMB` and a custom
  `setup.BREADCRUMB.renderObj.1` (NO/CUR → `<li>`).
* `lib.restdoc.toc < plugin.tx_restdoc_pi1`, `mode = TOC`, `baseWrap.wrap/postCObject`, heavily overridden
  `setup.TOC.renderObj` (menu levels 1/2, prev/next blocks) — this is the **left-hand sidebar menu** (must stay a plugin mode).
* `lib.restdoc.quickNavigationWithLanguage < plugin.tx_restdoc_pi1`, `mode = QUICK_NAVIGATION`, custom
  `setup.QUICK_NAVIGATION.renderObj`: builds a **language switcher EN/FR/DE/IT/NL with `typolink` +
  `addQueryString = 1` (`exclude = id`)** so the *same chapter* opens in the sibling-language page.
  Also `typolink.parameter` to Search page (919…).
* `mode = FILENAME` (feeds a "translate this page" link of the unrelated EXT:lb_documentation → out of scope,
  but the mode must keep working), `REST_METADATA` (footer "created using Sphinx"), TS conditions
  `if.isFalse.data = GP:tx_restdoc_pi1|doc` ("are we on the doc root?").
* Tuning: `plugin.tx_restdoc_pi1.setup.BODY.image.renderObj.params`,
  `plugin.tx_restdoc_pi1.setup.RECENT.renderObj.special {limit, excludeChapters}`, `plugin.tx_restdoc_pi1.baseWrap.wrap`.
* ⇒ **Backwards compatibility of the TypoScript API (`plugin.tx_restdoc_pi1.*`, `mode`, `baseWrap`,
  `setup.<MODE>.renderObj`, `lib.x < plugin.tx_restdoc_pi1`) is a hard requirement**, not a nice-to-have.

#### Routing history (RealURL)

* `fixedPostVars` for pages 906–909, 925 and the Search pages 919–922, 926 → `restdoc_advanced_url`, i.e.
  `tx_restdoc_pi1[doc]` eats every remaining path segment; `.html` suffix (`appendMissingSlash: ifNotFile`, `index.html`).
* **Two URL generations exist in the wild.** Stored in `tx_restdoc_toc` (crawled 2014–2015):
  `…/english/CLBM%7CGettingStarted%7CUnderstandingRole.html` (`|` as chapter separator, the old default);
  today: `…/english/CLBM/GettingStarted/UnderstandingRole.html`. The old code accepted *fallback separators*
  `|` and `\` (`str_replace($pathSeparators, '/', $piVars['doc'])`, `ext/restdoc` 1.6 `Pi1Controller` l.91–94).
  External links/Google may still use the `|` form ⇒ requirement: **accept and 301-redirect legacy forms** to the canonical slash URL.
* `tx_restdoc_toc` holds 434 rows (pid 906/907/908/909; ~109 per language) **all created/updated 2014-09 → 2015-05**,
  nothing since. So the "RECENT" landing-page boxes are de facto empty on production (default `maxAge` 60 days).

#### Content facts **[verified]** from `public/fileadmin/_rest/lionsbase/en/`

* Docutils 0.17.1 / Sphinx 4.x; `_static/` holds `jquery-3.5.1.js`, `searchtools.js`, `language_data.js`,
  `documentation_options.js` (`FILE_SUFFIX: '.fjson'`, `LINK_SUFFIX: '.html'`). Five languages `en fr de it nl`, 335 `.fjson` each (~76 MB).
* Root document is `index.fjson` (lowercase); every sub-directory index is `Index.fjson` (capitalised).
  → case sensitivity matters (macOS dev FS is case-insensitive, production and the ddev container are not).
* Links inside `body`/`toc`/`parents`/`prev`/`next` are **relative, directory-style**: `../Overview/`,
  `General/Index/`, `../../../_images/overview.png`, `#anchor`, cross-tree `../../../LionsBaseMobile/IOS/05-2-0/#…`.
* `searchindex.json` keys: `docnames, filenames, titles, terms, objects, objtypes, objnames, titleterms, envversion`.
* PDF downloads live in `_downloads/` (e.g. `_downloads/LionsBase-en.pdf`), linked from the sidebar.

---

## 2. Current state of the extension

Repo: `vendor/causal/restdoc`, branch `feature/TYPO3v13` (368 commits; last: "Raise dependencies",
"Kickstart migration of the plugin to Extbase", "Migrate registration of icons", "Drop support for TYPO3 v9").
Declared: `typo3/cms-core ^13 || ^14`, PHP `>=8.2 <=8.6`, version `3.0.0-dev`. Last published release: TYPO3 ≤ v11.

**The extension currently does not work at all on v13.** It is a half-finished port from a `pibase`
(`AbstractPlugin`, TS `userFunc`) plugin to Extbase. Findings **[verified]**:

### 2.1 Files and responsibilities

| File | Role | State |
|---|---|---|
| `Classes/Controller/Pi1Controller.php` (1072 l.) | Everything: settings, rendering of all modes, link generation, menu arrays, asset injection | `extends ActionController` but `mainAction()` is a stub (`'Plugin goes here...'`); real logic is in a **private, never-called** `main()` using removed pibase API |
| `Classes/Reader/SphinxJson.php` (839 l.) | Loads/parses `*.fjson`, rewrites links/images/tags, prev/next/parents, TOC, index, references | Mostly pure PHP, **the reusable core**; uses removed `GeneralUtility::isFirstPartOfStr`, FAL storage injection |
| `Classes/Utility/RestHelper.php` | Metadata, menu arrays from TOC XML, relative→absolute paths, index definition list, `showSources()` (`exit`) | reusable, needs cleanup; unit-tested |
| `Classes/Routing/Enhancer/RestdocPluginEnhancer.php` | Custom enhancer `RestdocPlugin` (`/{doc}`, `.+`) | Calls `->execute()->fetchAll()` (DBAL 4: removed), queries `list_type='restdoc_pi1'` (obsolete), bypasses parent constructor, `trigger_error` auto-config. See §4 — probably replaceable by core |
| `Classes/ContentObject/RestMetadataContentObject.php` | `REST_METADATA` cObj | registered through the **removed** `SC_OPTIONS[tslib/class.tslib_content.php][cObjTypeAndClass]` hook; v13 uses a DI tag `frontend.contentobject` (`identifier: REST_METADATA`) **[verified in cms-frontend Services.yaml]** |
| `Classes/Hooks/TableOfContents.php` | `renderHook` filling table `tx_restdoc_toc` (for a sitemap) | **Not registered anywhere** (the `dd_googlesitemap` integration was dropped); uses `$GLOBALS['ACCESS_TIME']`, `fetchAll()` |
| `Configuration/TypoScript/**` | Static templates (Base, Bootstrap5), `modes/*.typoscript` (renderObj per mode), constants | `userFunc = Causal\Restdoc\Controller\Pi1\Pi1Controller->…` points to a **class that no longer exists** (`…\Controller\Pi1\…` vs `…\Controller\…`); uses `HMENU special=userfunction` + `TMENU` |
| `Configuration/FlexForms/flexform_pi1.xml` + `_v12.xml` | Plugin options `path`, `mode`, `rootPage` | Two copies; LLL refs point to `locallang_db.xml` but only `.xlf` files exist; TCA/FlexForm registration still `list_type` based |
| `Configuration/TCA/Overrides/tt_content.php` | `registerPlugin` + `subtypes_*` + `addPiFlexFormValue` | List-type era; `subtypes_*`/`addPiFlexFormValue` are obsolete for CType |
| `ext_localconf.php` | `configurePlugin('Pi1', [Pi1Controller=>'main'])`, page TSconfig wizard (list_type), cObj hook, `routing.enhancers.RestdocPlugin` | plugin type not set to CType; cObj hook dead |
| `ext_tables.sql` | `tx_restdoc_toc` (root, document, title, checksum, lastmod, url) | only consumer left: `RECENT` mode; **nothing fills it any more** |
| `Resources/Public/JavaScript/{underscore,doctools,searchtools}.js` | Sphinx search client, bundled | old copies; depend on jQuery (not shipped by TYPO3 ≥ 10 in FE); prod docs ship newer ones in `_static/` |
| `Tests/` | `Unit/Utility/RestHelperTest`, `Functional/Reader/SphinxJsonTest`, `Functional/ContentObject/RestMetadataContentObjectTest` + tiny Sphinx fixture | never run on v13 (not verified), **no CI**, no phpunit config, no phpstan/cs config, no `require-dev` |
| `Documentation/` | reST manual | outdated (RealURL, pibase, list_type) |
| `.github/` | only `FUNDING.yml` | no workflows |

### 2.2 Removed / dead API used (non-exhaustive)

* pibase: `piVars`, `prefixId`, `extKey`, `pi_loadLL`, `pi_getLL`, `pi_wrapInBaseClass`, `pi_initPIflexForm`,
  `pi_getFFvalue`, `pi_getPageLink`, `pi_checkCHash`, `LOCAL_LANG*`, `$this->cObj` (not available on `ActionController`).
* `GeneralUtility::isFirstPartOfStr` (removed **[verified]**: not in v13 `GeneralUtility`) → `str_starts_with`.
* `Statement::execute()/fetchAll()` (DBAL 4) → `executeQuery()/fetchAllAssociative()`. `$GLOBALS['ACCESS_TIME']`,
  `$GLOBALS['SIM_ACCESS_TIME']` → `Context` date aspect.
* `$GLOBALS['TSFE']->additionalJavaScript / additionalHeaderData / csConvObj` → `AssetCollector`/`PageRenderer`
  (TSFE usage is on the way out; plan for v14).
* `exit` inside `RestHelper::showSources()` → return a PSR-7 response.
* Hook bug: checks `is_callable('postProcessMakeMenuArray')` then calls `postProcessTOC`.
* Process-wide **static state** (`self::$sphinxReader`, `self::$current`, `self::$defaultFile`) shared with TypoScript
  callbacks (`makeMenuArray` via `HMENU special=userfunction`) — fragile, un-testable.
* `ext_conf` options from the old days (`enable_slash_as_separator`, `cache_plugin_output`) no longer exist.
* A failing document currently **returns an error string with HTTP 200** (`'Document failed to load'`) — should be a 404.

### 2.3 Test site (`/Users/xavier/Sites/typo3.v13`)

* TYPO3 13 base distribution, DDEV project `typo3.v13` (PHP 8.4, MariaDB 10.11, nginx-fpm; I started it on 2026-12-20),
  URL `https://typo3.v13.ddev.site`.
* `causal/*` extensions are git clones in `vendor/causal/*` (dev-master). **`causal/restdoc` is not in the root
  `composer.json`** → not installed/active in the site yet.
* Existing site `typo3v13ddevsite`: `rootPageId: 1`, languages EN (0) and FR (1, base `/fr/`), no `routeEnhancers`.
  **Not suited for the demo** (the demo must be single-language, see §6) → use a *second* site.
* Scratch database **`lionsbase62`** in the ddev MariaDB holds the restored production tables (§10).
* Dev conventions (user's memory/instructions): `ddev exec_d composer install|update` inside each
  `vendor/causal/*` clone; `ddev typo3 …` for the console; **always work on a branch, never commit to master**,
  commit prefixes `[BUGFIX]`, `[DOC]`, `[TASK]`; rebase locally, keep signed commits.

---

## 3. Target architecture (v13 + v14, skipping v12)

Single code base for `^13 || ^14`, PHP 8.2+, no compatibility layer for v12 (ELTS).

### 3.1 Principles

1. **Stateless services, DI everywhere** (`Configuration/Services.yaml` already autowires `Classes/*`).
2. Split the god-controller:
   * `Reader\SphinxJson` — keep (cleaned), no TYPO3 frontend dependency except FAL path resolution → easy to unit-test.
   * `Service\DocumentRootResolver` — turns the configured `path` (`t3://folder?...`, legacy `file:1:/…`, plain path)
     into an absolute directory + public-relative base; refuses non-Local drivers; refuses `..`.
   * `Service\DocumentUrlBuilder` (the only place that builds URLs; see §4) — `build(string $chapter, int $pageUid,
     SiteLanguage $language, bool $absolute, ?string $fragment): string`. Replaces `Pi1Controller::getLink()`.
   * `Menu\…` builders producing plain arrays/DTOs for TOC, master TOC, breadcrumb, previous/next, recent.
   * One small renderer per mode (or one controller action per mode).
3. **No Extbase.** (Owner: "any lightweight solution is fine"; Extbase gives nothing here — no models, no
   persistence — and the prod integration is TypoScript-cObject based.) The entry point stays what it always was: a
   plain class called through TypoScript `USER` (`plugin.tx_restdoc_pi1 = USER`, `userFunc = Causal\Restdoc\Plugin\Pi1->main`),
   receiving the `ContentObjectRenderer` and the PSR-7 request (`setContentObjectRenderer()` / `setRequest()`
   **[to verify the exact v13/v14 mechanism for `USER` classes]**). Consequences:
   * `lib.x < plugin.tx_restdoc_pi1` + `mode = TOC` keeps working as on lionsbase.org (also from `page.headerData`).
   * As a content element the same plugin is bound to the CType: `tt_content.restdoc_pi1 =< plugin.tx_restdoc_pi1`
     (settings from TypoScript `$conf`, overridden by the record's FlexForm; `FlexFormService`, no `pi_*`).
   * Cacheable `USER` (not `USER_INT`): output depends only on page + static route argument `doc` (§4.2).
   * Logic lives in injectable services; the `Pi1` class is a thin adapter (so unit/functional tests do not need TSFE).
4. Rendering engine for the modes — **resolved: keep the TypoScript model** (`renderObj` per mode, `baseWrap`,
   `image`/`dl`/`table`/`alert` tag renderers, `HMENU special=userfunction` + `TMENU`), because lionsbase.org overrides
   it extensively (§1.3). `special=userfunction` still exists in v13 **[verified: `case 'userfunction'` in
   `AbstractMenuContentObject`]**; v14 status **[to verify]** → menus built by plain builder services with a thin
   `userFunc` adapter, so the adapter can be swapped. A Fluid-based alternative stays an optional later addition.
5. Assets via `AssetCollector`; `DOCUMENTATION_OPTIONS` inline JS with a correct `URL_ROOT`/`FILE_SUFFIX`/`LINK_SUFFIX`.
6. Unknown chapter ⇒ **404** (`PropagateResponseException`/error handler), never a 200 with an error string.

### 3.2 Plugin → dedicated CType

* Keep name `Pi1` ⇒ CType **`restdoc_pi1`** (identical to the old `list_type` value ⇒ trivial data migration, and
  `plugin.tx_restdoc_pi1` stays valid).
* Registration without Extbase: `ExtensionManagementUtility::addPlugin(…, 'CType', 'restdoc')` /
  `$GLOBALS['TCA']['tt_content']['types']['restdoc_pi1']` with `pi_flexform` + `columnsOverrides` (`ds`), plus
  `tt_content.restdoc_pi1 =< plugin.tx_restdoc_pi1`. In v13 the new-content-element wizard is generated from the CType
  items (icon/description) **[to verify]** ⇒ delete `Configuration/TsConfig/Page/Mod/Wizards/NewContentElement.tsconfig`
  and the `addPageTSConfig` in `ext_localconf.php`. Remove `subtypes_*`/`addPiFlexFormValue`.
* FlexForm: keep **one** file (the `_v12` style, no `<TCEforms>`), drop `wizards/suggest`/`internal_type`, `eval required` → `required`.
  `path` stays an input accepting **plain relative paths** (prod data), `t3://folder?…` and legacy `file:1:/…`.
* **LLL**: the label references use `locallang_db.xml`/`locallang.xml` while only `.xlf` exist. The `.xml`→`.xlf`
  alias was habitual in old TYPO3 ("keep the .xml ending, the .xlf is picked up"); to be independent of any remaining
  fallback **[to verify in v13]**, write explicit `.xlf` references everywhere (FlexForm, TCA, TypoScript `LLL:`).
* **Upgrade wizard** (optional): reuse the owner's existing pattern
  `…/lionsbase.lionsclub.ch/vendor/causal/clubase/Classes/Updates/AbstractPluginsCTypeUpdateWizard.php`
  (+ concrete example `…/causal/lionsbase/Classes/Updates/PluginsCTypeUpdateWizard.php`, `getMigratedCTypes()`):
  `CType=list, list_type IN (…)` → `CType=<list_type>, list_type=''`, and `be_groups.explicit_allowdeny`
  `tt_content:list_type:X` → `tt_content:CType:X`. Restdoc must stay **standalone** (no dependency on `causal/clubase`):
  copy the logic into `Classes/Updates/PluginCTypeUpdateWizard.php`. Note: the lionsbase concrete example shows **no
  `#[UpgradeWizard('…')]` attribute** (other wizards of that extension have it) — restdoc's wizard needs
  `#[UpgradeWizard('restdocPluginCType')]` (`TYPO3\CMS\Install\Attribute\UpgradeWizard`) to be registered in v13.
  The core alternative is `AbstractListTypeToCTypeUpdate` **[verified exists]**; choose one in the spike.
  Wizard does not touch TypoScript/`lib.*` usages (they need no migration).
* **Hooks → PSR-14 events** (owner decision): the behaviour of `renderHook`, `makeMenuArrayHook`, `quickNavigationHook`
  and `searchFormHook` is kept, but exposed as events (e.g. `ModifyRenderedOutputEvent`, `ModifyMenuArrayEvent`,
  `ModifyQuickNavigationEvent`, `ModifySearchFormConfigurationEvent`). The array-based hooks are **removed** (documented
  BC break in the migration notes). The existing hook bug (`postProcessMakeMenuArray` checked, `postProcessTOC` called) disappears with them.
* **No TypoScript `_LOCAL_LANG` label overlay** (pibase feature): labels come from XLIFF only (owner decision).
* TypoScript delivery: static templates stay (lionsbase.org includes `EXT:restdoc/Configuration/TypoScript/` as a static
  file), plus **Site Sets** (`Configuration/Sets/…`) as the v13+ way **[to verify the deprecation status of static templates]**.

---

## 4. Routing rework (the hard part)

### 4.1 What the legacy did

RealURL `postVarSets`/`fixedPostVars` mapped everything after the page path to `tx_restdoc_pi1[doc]` (with a user
function swallowing all remaining segments). The `.html` came from RealURL's `fileName`.

### 4.2 How v13 resolves such URLs (facts)

* `PageRouter` finds the **page by the longest matching slug prefix** (`/resources/documentation/english`);
  the remaining tail is handed to **route enhancers** that apply to that page (`limitToPages`).
  So the real child page "Search" (`…/english/search`) naturally wins over a chapter called `search`
  (longer slug) — a collision to document and test.
* The `PageTypeSuffix` decorator (`.html`) is applied on top; configure it once in the site config.
* **cHash**: arguments that are *dynamic* get `?cHash=` appended by `PageRouter::generateUri()` and are validated
  on resolve. Arguments flagged **static** are excluded **[verified: `PageRouter::generateCacheHash` uses
  `getDynamicArguments()` only]**.
* **Page cache is safe with static arguments** **[verified in
  `PrepareTypoScriptFrontendRendering::createPageCacheIdentifier`]**: `'staticRouteArguments' =>
  $pageArguments->getStaticArguments()` is part of the cache identifier ("additional variation trigger for static
  routes"). One cache entry per (page, chapter) ⇒ BODY + TOC plugins on the same page stay consistent.
* The **core `Plugin` enhancer already supports static variables declaratively** **[verified: `AbstractEnhancer::applyStaticVariables`,
  `PluginEnhancer` reads `configuration['static']`]** — requires a `requirements` entry for the variable and no aspect.

### 4.3 Proposed design

**Step A (spike, preferred): no custom PHP enhancer at all**, plain core config in the site `config.yaml`:

```yaml
routeEnhancers:
  PageTypeSuffix:
    type: PageType
    default: '.html'
    index: 'index'
    map:
      '.html': 0
  Restdoc:
    type: Plugin
    namespace: tx_restdoc_pi1
    routePath: '/{doc}'
    limitToPages: [12, 13]          # pages carrying a restdoc plugin
    requirements:
      doc: '.+'
    static:
      doc: true
```

(Route path `.+` must be allowed to contain `/`; **[to verify]** interplay of the greedy variable with the
`.html` PageType suffix and with `limitToPages` on the English page when the Search sub-page exists.)

**Step B (only if A is insufficient)**: a small custom enhancer `Restdoc` (clean rewrite of the current class,
extending `PluginEnhancer`, **calling the parent constructor**) providing what config cannot:

1. **Auto-discovery of pages** (no hand-maintained `limitToPages`): pages having a `tt_content` with
   `CType = 'restdoc_pi1'` (not `list_type`), non-deleted, any language; cached in a dedicated cache frontend,
   flushed by a `DataHandler` hook/`AfterDataHandlerOperation` listener on `tt_content`. The old code queried the DB
   on every request and emitted `E_USER_DEPRECATED` — do not do that. Keep explicit `limitToPages` as override.
2. **Route-level validation** (reject unknown chapters → router 404 instead of rendering) — requires knowing
   the doc root of the matched page; the aspect API only receives site/language, so do it in `buildResult()` where
   `$route->getOption('_page')` is available **[to verify how to reject from there]**. Fallback (baseline): the
   controller returns 404 when the JSON is missing — simple and robust since PropagateResponseException responses
   are not stored in the page cache.
3. Handling of `_sources/…rst.txt` URLs (no `.html`): needs a dedicated route variant or middleware (see §5).

**URL generation** (all links produced by the plugin): through `Service\DocumentUrlBuilder` calling
`$site->getRouter()->generateUri($pageUid, ['tx_restdoc_pi1' => ['doc' => $chapter]], $fragment, $type)`
(or `typolink` with `additionalParams` as a fallback). Includes the **root document** (empty `doc` ⇒ the bare page
URL, e.g. `english.html`) and the **`mailto:`, `_images/`, `_downloads/`, `#anchor`, `?query`** special cases that
`getLink()` handles today. Static assets (`_images/*`, `_downloads/*`) are linked to the real files under
`fileadmin/_rest/…` (FAL public URL).

**Chapter name normalisation** (must be unit-tested): `Index/` vs `Index`, trailing slash, `.html` stripped from
Sphinx links, URL-decoded, `..`/NUL/backslashes rejected, case-sensitive match, fall back from `X/` to `X/Index`
(today's `enableDefaultDocumentFallback`), `defaultFile` `index` (root) vs `Index` (subdirectories).

**Legacy URLs** of already-published sites (RealURL era) are `.html`-suffixed and slash-segmented, i.e. *identical*
to the new scheme for lionsbase.org — good; verify with a crawl (§6). Provide a redirect story only if differences are found.

**"Translations" = sibling pages (no TYPO3 language, no `/fr/` prefix)**. Switching language means linking
the *same chapter* in another documentation page: `DocumentUrlBuilder::build($chapter, $otherPageUid)`.
lionsbase.org does it today in TypoScript with `typolink` + `addQueryString=1` + `exclude=id`; keep that working
**[to verify]** (`addQueryString` reads the request's query params, which must contain the routed `tx_restdoc_pi1[doc]`,
and typolink must re-generate through the enhancer) and add a first-class helper (e.g. `QUICK_NAVIGATION` data keys
or a `LANGUAGE_MENU` mode) so integrators don't depend on that trick. TS conditions `GP:tx_restdoc_pi1|doc` must also
see the routed argument **[to verify]**; offer a `TSFE`-free alternative (e.g. `getText` key or the `FILENAME` mode).

**Legacy URL forms** (§1.3): `|` or `\` separators (`CLBM%7CGettingStarted%7CIndex.html`), explicit `index.html`
/ `…/Index` forms, missing `.html` or trailing slash. The canonical URL is the slash form; everything else
answers **301 → canonical** (resolve in the enhancer/middleware, before page rendering), and canonical `<link>`
is emitted for the remaining duplicates.

**Search form/page**: `SEARCH` mode plugin on the child page with `rootPage` = documentation page; form must
target the Search page URL (not `REQUEST_URI` hacks) and results must link to **`<rootPage URL>/<doc>.html?highlight=…`**.
The `highlight` query parameter is a non-routed *dynamic* argument ⇒ it would need a cHash:
add it to `$GLOBALS['TYPO3_CONF_VARS']['FE']['cacheHash']['excludedParameters']` (**[to verify]** exact behaviour
with `enforceValidation`), otherwise search-result links 404.

---

## 5. Other functional areas to port

| Area | Notes |
|---|---|
| **Settings** | TypoScript `plugin.tx_restdoc_pi1.*` (+ stdWrap on `path`, `defaultFile`, `mode`, `rootPage`, …) merged with FlexForm (`path`, `mode`, `rootPage` non-empty override). Use Extbase `$this->settings` + `FlexFormService`; keep stdWrap via `ContentObjectRenderer` from the request attribute `currentContentObject`. |
| **Document root (`path`)** | Production uses **plain relative paths** (`fileadmin/_rest/lionsbase/en/`) → must remain first-class; also `t3://folder?storage=1&identifier=…` and legacy `file:1:/…` (Local driver only). Remove the `E_USER_DEPRECATED` "FAL is not used" noise. Jail check against `..`. |
| **Sources (`_sources/*.txt`)** | `publishSources`; return a `Response` (text/plain) — not `exit`; needs routing for a URL without `.html` (route variant/middleware) + realpath jail check (exists). Search "show context" relies on it. |
| **Search JS** | Prefer serving the doc's own `_static/{jquery,underscore,doctools,language_data,searchtools}.js` + `documentation_options.js` (matches the Sphinx version that generated `searchindex.json`) over the old bundled copies; `URL_ROOT` / `FILE_SUFFIX: ''`→ must yield `…/Chapter.html` links. **[to verify]** compatibility of bundled vs. doc-provided `searchtools.js` with the production index format (Sphinx 4 `titleterms`, `envversion`). jQuery must be provided explicitly (not shipped by TYPO3). |
| **`<head>` extras** | `rel=prev/next/top` pagination, "advertise Sphinx" options JS → `AssetCollector`/`PageRenderer`; canonical URL (TYPO3 SEO would otherwise point to the bare page — **important for SEO**, use the `ModifyUrlForCanonicalTagEvent`/`CanonicalGenerator` hooks **[to verify]**), page `<title>` from the chapter title (`TITLE` mode today; consider `PageTitleProvider`), hreflang. |
| **Sitemap / `tx_restdoc_toc` / `RECENT`** | What `tx_restdoc_toc` did: a lazily-filled index of chapters (checksum, first-seen/refreshed timestamps, URL) written by the `renderHook` while visitors browsed, to feed `dd_googlesitemap` and the `RECENT` mode. On prod it has been stale since May 2015 (§1.3). **Decision (owner OK)**: replace by an `EXT:seo` XML-sitemap provider that enumerates chapters straight from the JSON tree (+ `filemtime`/`last_build`), compute `RECENT` from file mtimes, then drop the table and the `TableOfContents` hook. **The menu/TOC plugin modes (`TOC`, `MASTER_TOC`, `BREADCRUMB`, `QUICK_NAVIGATION`…) stay in EXT:restdoc** — only the DB-backed index goes. Low priority (P2/P3). |
| **`REST_METADATA` cObj** | Rewrite as `AbstractContentObject` with DI tag `frontend.contentobject`; take FAL path into account (TODO in code). |
| **Hooks** | `renderHook`, `makeMenuArrayHook`, `quickNavigationHook`, `searchFormHook` (documented in `Documentation/Development/Hooks`) → **PSR-14 events** with the same payloads (decided); rewrite `Documentation/Development/Hooks` accordingly. |
| **Icons / labels** | Icons registered via `Configuration/Icons.php` (done). `.xlf` labels exist; fix `.xml` LLL refs; Crowdin config present (`.crowdin.yaml`). |
| **Doc** | Rewrite `Documentation/` (no RealURL; routing section = §4; CType; sets). |

---

## 6. Test page tree & fixtures for the dev site ("it works" demo)

Mirror production, **single language**, two documentation languages (EN + FR) among the five available. Do **not**
use the existing `typo3v13ddevsite` (EN/FR site languages, base `/fr/`); create a **second site** with one language,
own root page, own hostname (proposal: ddev `additional_hostnames: [lionsbase]` → `https://lionsbase.typo3.v13.ddev.site`,
**needs owner OK** since it touches `.ddev/config.yaml`), reproducible by a script/`Build/dev-site/` kept out of the
extension's runtime code (or in a throw-away sitepackage under `typo3.v13/packages/`).

```
LionsBase (new root, is_siteroot)             /
└── Resources                                 /resources
    └── Documentation                         /resources/documentation          (landing: RECENT per language, optional)
        ├── English                           /resources/documentation/english    BODY path=fileadmin/_rest/lionsbase/en/
        │     + TOC (sidebar)  + BREADCRUMB + QUICK_NAVIGATION/language switcher + TITLE  — via TypoScript, like prod
        │   └── Search                        …/english/search    SEARCH, rootPage = English
        └── Français                          /resources/documentation/francais   BODY path=fileadmin/_rest/lionsbase/fr/
            └── Recherche                     …/francais/recherche    SEARCH, rootPage = Français
```

Build from production data: pages 890/899/904/906/907/919/920 and tt_content 148/149/181/182 (+157/160 for the landing),
read from `lionsbase62` (§10); TypoScript ported from templates #24/#21/#22 (§1.3) to v13 syntax (no TemplaVoilà
`lib.templavoila…`: replace with plain `page` / `lib.*` hooks of the demo sitepackage — design is not the point).
Include the real CE as `CType=list`+`list_type=restdoc_pi1` in the DB seed *before* running the upgrade wizard, so the
wizard gets a realistic functional test.

Site config: `routeEnhancers` per §4.3 (`PageType` suffix `.html`, `Restdoc` with `limitToPages`).

Acceptance URLs (all 200 with the right chapter, correct `<title>`, working links, **no `cHash`, no `?id=`**):

| URL (relative to the demo site) | Expected |
|---|---|
| `/resources/documentation/english.html` | root doc `index.fjson` ("LionsBase Documentation") |
| `/resources/documentation/english/General/Index.html` | chapter `General/Index` |
| `/resources/documentation/english/General/Introduction/Architecture.html` | `Architecture.fjson`; prev = Overview, next = Getting started; breadcrumb General › Introduction › Architecture |
| `/resources/documentation/english/genindex.html` | general index |
| `/resources/documentation/english/_sources/General/Introduction/Architecture.rst.txt` (or `.txt`, to be decided from the JSON `sourcelink_suffix`) | sources (if `publishSources`) |
| `/resources/documentation/english/search.html?q=architecture` (real Search page) | search form + results linking to chapters |
| `/resources/documentation/english/Nope/Missing.html` | **404** |
| `/resources/documentation/english/CLBM%7CGettingStarted%7CIndex.html` (legacy `|`) | **301** → `…/english/CLBM/GettingStarted/Index.html` |
| language switch on `…/english/General/Introduction/Architecture.html` → FR | `…/francais/General/Introduction/Architecture.html` |
| `/resources/documentation/francais/…` | same on `fr/` content |

An automated **crawl test** (shell/PHP script against the ddev site) walks every `.fjson`-derived URL of `en` and
`fr` (335 each): assert 200, assert every internal link on each page resolves (no 404, no `?id=`/`cHash`), compare the
URL set with the 434 historical URLs of `tx_restdoc_toc` (after `|`→`/`) as a regression oracle.

---

## 7. Prioritised steps

Legend: **P0** foundations/safety net · **P1** make the core scenario work · **P2** feature parity · **P3** polish/release.
Each step = a small `[TASK]` commit/PR on a feature branch (never on `master`).

### P0 — Foundations (quality gates first, so the refactoring is guided)

1. **Branch hygiene**: decide whether `feature/TYPO3v13` continues or is replaced by a fresh branch off it; no work on `master`.
2. **Dev environment**: `ddev start`; add `causal/restdoc` to the site (root `composer.json`, VCS/path same as other
   `causal/*`); `ddev exec_d composer install` inside `vendor/causal/restdoc`; `ddev typo3 extension:setup`.
3. **Tooling (copy from `causal/extractor`, the reference)**: `composer.json` `require-dev` (php-cs-fixer, phpstan,
   phpunit, typo3/testing-framework, typo3/cms-* needed) + `scripts` (`cs`, `csfix`, `stan`, `test`), `.php-cs-fixer.php`
   (PER-CS2x0), `phpstan.dist.neon` (level 5 + `phpstan-baseline.neon`, `Build/phpstan-bootstrap.php`),
   `Tests/phpunit.xml.dist`, `Tests/phpunit-functional.xml.dist`, `.editorconfig`, `.gitattributes`, `SECURITY.md`.
4. **CI**: `.github/workflows/ci.yml` (jobs: php-cs-fixer, phpstan, PHP lint, unit, functional with `pdo_sqlite`,
   PSR-4 check; matrix PHP 8.2–8.5/8.6 × TYPO3 **13 and 14 only**) + `security.yml`; same as `extractor` minus v12.
5. **Fixtures & characterisation tests**: commit a *small* subset of the lionsbase JSON (≈10 chapters incl. root,
   a nested `Index`, one with images/links to another tree, `genindex.fjson`, `globalcontext.json`, a trimmed
   `searchindex.json`) under `Tests/Fixtures/`; run the existing Unit/Functional tests, fix them, baseline PHPStan.

### P1 — Core scenario: one documentation, transparent URLs

6. **Plugin entry point + CType** (§3.1/§3.2): drop Extbase, `Pi1` USER class (thin adapter), `tt_content.restdoc_pi1 =< plugin.tx_restdoc_pi1`,
   single FlexForm, `.xlf` label refs, remove wizard tsconfig; plugin appears in the BE and renders *something*.
7. **Settings + DocumentRootResolver** (plain path first, `t3://folder`, `file:1:/…`, jail, no static state; TS `$conf` + FlexForm overlay).
8. **Spike routing step A** (§4.3) on the dev page tree: pure core config + `static` flag; decide whether step B is needed.
9. **`DocumentUrlBuilder`** (+ unit/functional tests on chapter normalisation, round-trip generate→resolve).
10. **BODY mode** end-to-end on `english.html` and `…/Architecture.html` (SphinxJson cleanup, link/image/tag
    rewriting through the URL builder, 404 on unknown chapter).
11. **Build the dev site from production data** (§6, §10): second single-language site, pages/CEs/TypoScript ported, `routeEnhancers`;
    make the acceptance table pass for EN, then FR. (Can start in parallel with step 6 as soon as the CType renders.)
11b. **Legacy URL handling**: `|`/`\` separators, `index`, trailing-slash variants → 301; tests from the 434 historical URLs.

### P2 — Feature parity

12. Menus: `TOC`, `MASTER_TOC`, `BREADCRUMB`, `QUICK_NAVIGATION` (+ `<head>` rel links + canonical/title), via
    menu builders + `HMENU special=userfunction` adapter; PSR-14 events replace the hooks.
13. `SEARCH` mode: assets, search page, results links, `highlight` handling; `_sources` response.
14. `genindex` (BODY on `genindex`), `REFERENCES`, `TITLE`, `FILENAME`.
15. `REST_METADATA` cObj via DI tag; `RECENT` from file mtimes + `EXT:seo` sitemap provider, then drop `tx_restdoc_toc` + `TableOfContents` hook (decided, §5).
16. Optional **upgrade wizard** `list_type=restdoc_pi1` → CType (port of the owner's `AbstractPluginsCTypeUpdateWizard`, standalone, with `#[UpgradeWizard]`), functional test on the seeded `list` rows.
17. Static crawl test + CI smoke job against fixtures.

### P3 — Polish and release

18. Rewrite `Documentation/` for v13+ (routing config, CType, sets, TypoScript, migration from ≤ v11 incl. RealURL → route enhancer).
19. Site Sets (`Configuration/Sets`) + Bootstrap-4 set; evaluate Fluid-based alternative rendering.
20. v14 verification run (CI matrix already includes it), fix deprecations; `ext_emconf`/`composer.json` version bump; TER/Packagist release; Crowdin sync.

---

## 8. Decisions & open questions

**Decided by the owner (2026-12-20)**
* Lightweight plugin, no Extbase required. (§3.1)
* Mirror production: single-language site, documentation languages as sibling pages, no language prefixes. (§1.3, §6)
* Source of truth for page tree/TypoScript = the 6.2 DB dump; `_rest` content = `typo3.v13/public/fileadmin/_rest`. (§10)
* CType migration code to reuse: clubase `AbstractPluginsCTypeUpdateWizard`. (§3.2)
* Replace `tx_restdoc_toc` by `EXT:seo` sitemap if a real sitemap is wanted; navigation menus stay plugin modes. (§5)
* `AI.md` name is fine. Scope: migrate EXT:restdoc alone first; migrating the whole lionsbase.org site comes later.

**Resolved by investigation**
* Non-FAL plain paths are the production format → keep. Rendering = TypoScript model → keep. Language = sibling pages.
* `tx_restdoc_toc`: stale since 2015, only feeds RECENT/sitemap.

**Also decided (2026-12-20, second round)**
* Demo site gets its own ddev hostname `lionsbase.typo3.v13.ddev.site` (edit of `.ddev/config.yaml` approved).
* Legacy `|` / `\` / `index` URLs → 301 to the canonical slash URL.
* No `_LOCAL_LANG` label overrides; XLIFF only.
* Hooks are replaced by PSR-14 events (same behaviour, BC break accepted).
* Demo content: English + French only (the other languages are identical in structure).

**Still open (non-blocking, decide when reached)**
1. Minimum PHP: composer says 8.2–8.6; CI matrix proposal 8.2–8.5 (+8.6 when available) × TYPO3 13/14.
2. Search JS: doc-provided `_static/*.js` (matches Sphinx 4 index) vs updated bundled copies — decide after the spike.
3. Exact event names/payloads for the PSR-14 events (propose in the P2 menu step).

---

## 9. Pitfalls checklist (read before touching routing/rendering)

* Linux is case-sensitive, macOS not: `index` vs `Index`; test inside the ddev container.
* The legacy `|` separator arrives as `%7C` in the path; resolve/redirect before anything else sees it.
* Language switching must keep the chapter: same `doc`, other page uid (siblings share the same chapter tree layout across `en/fr/de/it/nl`; a chapter missing in the target language must degrade gracefully, e.g. link to the target's root).
* Never trust the URL tail: reject `..`, NUL, backslash, absolute paths, anything not ending up inside the doc root.
* Don't let arbitrary tails create unbounded page-cache entries: unknown chapter ⇒ 404 *before* the page is cached.
* Two plugins on one page must read the chapter from the same routing arguments, not from separate parsing.
* The real "Search" subpage vs a chapter named "search": longest slug wins — keep a test.
* Link rewriting must preserve `#fragments`, `?query`, `mailto:` (obfuscated entities in Sphinx output), external URLs,
  `_images/`, `_downloads/`, and cross-tree links (`../../../OtherManual/…`).
* No `TSFE` in new code if avoidable (v14), no static state, no `exit`.

## 10. Appendix — how the 21 GB production dump was read (reproducible, nothing was imported into the main DB)

`lionsbaseorg_2026-12-20.sql` is a plain mysqldump-style file (≈ 21.9 GB, dominated by `tx_realurl_*cache` tables).
Table boundaries were located with `grep -a -b -E '^CREATE TABLE `(pages|sys_template|tt_content|…)`' <dump>` (≈ 4 s,
byte offsets), the wanted slices were cut with `tail -c +<offset+1> | head -c <len>` into `/tmp/restdoc-extract/`,
and loaded into a **separate database `lionsbase62`** of the ddev MariaDB (`ddev mysql -D lionsbase62 < slice.sql`),
not into the TYPO3 database. Loaded: `pages`, `pages_language_overlay`, `sys_template`, `tt_content`,
`tx_restdoc_toc` (full), `sys_domain` (slice cut one statement short — unusable beyond the first rows).
Because the `tt_content` slice ran up to the next wanted table, a number of unrelated tables (`tt_address`,
`tx_lbcal_*`, `static_*`, …) were created in `lionsbase62` too; ignore them. Handy queries:

```sql
-- plugin rows
select uid,pid,header,CType,list_type,
  ExtractValue(pi_flexform,'//field[@index="mode"]/value') mode,
  ExtractValue(pi_flexform,'//field[@index="path"]/value') path,
  ExtractValue(pi_flexform,'//field[@index="rootPage"]/value') rootPage
from tt_content where deleted=0 and list_type like '%restdoc%';
-- templates
select uid,pid,title,constants,config from sys_template where deleted=0 and pid in (904,906,907,908,909,919,920,925);
```

## 11. Progress log

### 2026-12-20 — P0 on `feature/ci-and-tooling`

Done:
* Tooling copied from `causal/extractor` and adapted: `composer.json` (`require-dev`, `autoload-dev`, scripts `cs`, `csfix`,
  `stan`, `test`, `test-functional`), `.php-cs-fixer.php` (PER-CS2x0; all existing files reformatted), `phpstan.dist.neon`
  (level 5, PHP 8.2, baseline), `Build/phpstan-bootstrap.php`, `Tests/phpunit{,-functional}.xml.dist`, `.editorconfig`,
  `.gitattributes`, `SECURITY.md`, `.gitignore`.
* CI: `.github/workflows/ci.yml` (cs, phpstan, lint, unit, functional/sqlite, PSR-4; PHP 8.2–8.6 × TYPO3 13/14, **no v12**) and `security.yml`.
* Tests run on PHPUnit 12 (`#[Test]` attributes, testing-framework base classes): 23 unit tests green. `SphinxJsonTest`
  moved to `Tests/Unit/Reader` (it never needed a TYPO3 instance); fixtures moved to `Tests/Fixtures`; new
  `LionsBaseDocumentationTest` + a 140 KB subset of the real lionsbase JSON (`Tests/Fixtures/lionsbase/{en,fr}`).
* Mechanical fixes found by running the tests: removed `GeneralUtility::isFirstPartOfStr` → `str_starts_with`; `LF`
  constant (not defined in unit tests) → `"\n"` in the reader/helper; invalid `ext_emconf.php` version `3.0.0-dev` →
  `3.0.0-dev` (made every functional bootstrap fail); `addPageTSConfig()` call removed (gone in v14) and the wizard TSconfig
  moved to the auto-loaded `Configuration/page.tsconfig` (temporary, step 6 deletes it).
* PHPStan baseline: **74 known errors** (was 83 before the mechanical fixes), nearly all in `Pi1Controller`/`TableOfContents`/
  `RestdocPluginEnhancer` — i.e. exactly the code scheduled for rewrite. New code must be clean.

Local environment: `ddev exec_d composer update` in the extension resolved **TYPO3 v14.3.14** (latest). v13 must be
checked separately (CI matrix does it; locally e.g. a throw-away copy with `composer require typo3/cms-core:^13 -W`).
**After editing files on the host, run `ddev mutagen sync` before `ddev exec_d composer …`** (mutagen lag produced
phantom "class not found" errors).

Known issues surfaced, not fixed yet (backlog):
* `SphinxJson::getReferences()` emits PHP warnings/deprecations on the tiny legacy fixture `objects.inv`
  (`Undefined array key 1..4`, `substr(null)`) — parse of the Sphinx inventory is fragile; rewrite with the real production
  `objects.inv` as fixture (step 14, REFERENCES).
* v14.3 deprecates `ext_emconf.php` (needs `extra.typo3/cms.version` and `Package.providesPackages` in `composer.json`,
  like `causal/extractor`) and `ExtensionManagementUtility::addPiFlexFormValue` — step 6 / step 20.
* `RestMetadataContentObjectTest` is *incomplete* (kept as specification) until `REST_METADATA` is ported (step 15); the
  functional CI job therefore only proves that the extension boots on TYPO3.
* `composer.json` still requires `typo3/cms-extbase` only because the code still uses it (drop at step 6).

### 2026-12-20 — P1 first slice on `feature/ctype-plugin` (steps 6, 7 and the routing spike of step 8)

Done:
* **No more Extbase**: `Classes/Controller/Pi1Controller.php` and `Classes/Hooks/TableOfContents.php` removed (their logic
  — menus, quick navigation, references, search form, `getLink()` — remains available in git history, e.g.
  `git show 60ac6f3:Classes/Controller/Pi1Controller.php`, and will be ported to services in steps 9–14).
  `typo3/cms-extbase` can be dropped from `composer.json` once nothing needs it (not done yet).
* **Entry point** `Classes/Plugin/Pi1.php` (`plugin.tx_restdoc_pi1 = USER`, `userFunc = …Plugin\Pi1->main`, public service,
  `#[AsAllowedCallable]` — **mandatory in v14**); content element `tt_content.restdoc_pi1 =< plugin.tx_restdoc_pi1`.
  Modes ported so far: `BODY` (images/tags still rendered through the TypoScript `setup.BODY.*`), `TITLE`, `FILENAME`.
  Others return an empty string (steps 12–14). `baseWrap` still honoured.
* **CType registration** (`Configuration/TCA/Overrides/tt_content.php`): `addPlugin()` has **different signatures in v13
  (`$item, 'CType', 'restdoc'`) and v14 (`$item, $flexForm`)** → version switch. v13 builds the New Content Element wizard
  from the CType items (verified), so `page.tsconfig` was deleted. `list_type` **does not exist any more in v14**, which
  makes the upgrade wizard (step 16) mandatory for existing installations.
* **FlexForm**: single `Configuration/FlexForms/Pi1.xml`, `.xlf` labels, `path` is now `type=link` (`allowedTypes` folder,
  `required`), `rootPage` plain `group`. No more on-the-fly migration deprecations.
* **Services**: `Configuration\PluginSettings` (TypoScript + FlexForm overlay, `STDWRAP_KEYS`),
  `Resource\DocumentRootResolver` (plain relative path, `t3://folder`, `file:UID:/…`; Local driver only; realpath jail into
  the public path), `Routing\ChapterNormalizer` (legacy `|`/`\` separators, `.html`, trailing/duplicate slashes, explicit root
  document → non-canonical flag for the 301 of step 11b; rejects `..`, `.`, NUL and control characters),
  `Rendering\BodyRenderer`. `SphinxJson` no longer knows about FAL storages (images are now public-path relative).
* A missing/invalid chapter now answers **404** (`ErrorController` + `PropagateResponseException`) instead of 200 + error text.
  The old "fall back to the root document when a chapter is missing" behaviour is gone on purpose.
* **Routing spike (step 8) = success on TYPO3 14.3**: *pure core configuration*, no custom enhancer, serves
  `/General/Introduction/Architecture.html` (and 404s on unknown chapters and `../` traversal) in a functional frontend test:

  ```yaml
  routeEnhancers:
    PageTypeSuffix: { type: PageType, default: '.html', index: '', map: { '.html': 0 } }
    Restdoc:
      type: Plugin
      namespace: tx_restdoc_pi1
      routePath: '/{doc}'
      limitToPages: [1]
      requirements: { doc: '.+' }
      static: { doc: true }
  ```
  Consequence: `Classes/Routing/Enhancer/RestdocPluginEnhancer.php` is probably unnecessary; remaining routing work
  is URL *generation* (step 9), auto-discovery of `limitToPages` (optional), `index`/legacy redirects (11b) and the page-slug
  collision test with the real Search page. Still to check on **v13** via CI (the run of the matrix decides).
* **Gotcha found, resolved in step 9**: the default `plugin.tx_restdoc.defaultFile = Index` was wrong for the root document of
  the lionsbase build (`index.fjson`). Owner decision: the default is now lowercase **`index`** (constants + `PluginSettings`).
* Tests: 58 unit tests + functional frontend tests (`Tests/Functional/Plugin/Pi1Test`: CType registered, root document,
  chapter through routing, 404, traversal). PHPStan baseline down from 74 to 6 errors.
* `README.md` added (with the Crowdin badge).

### 2026-12-20 — Step 9 on `feature/document-url-builder`: `DocumentUrlBuilder`

* `Routing\DocumentReference` parses what the reader hands to the link callback (`General/Index/#frag`, `x/?q=1`, `_images/…`,
  `_downloads/…`, `mailto:`, `.html`), `Routing\DocumentUrlBuilder` generates the URL **through the site's router**
  (`$site->getRouter()->generateUri()`, parameters `tx_restdoc_pi1[doc]`, `_language`), relative or absolute; assets
  (`_images/`, `_downloads/`) link to the real files under the document root. `createLinkBuilder()` returns the callback for
  `SphinxJson::getBody()`; `Pi1` BODY uses it, so **body links are now transparent URLs** (`/…/english/General/Introduction/Architecture.html#frag`,
  cross-tree links included) — no `cHash`, no `tx_restdoc_pi1` in the HTML.
* Round-trip functional tests: generated URL → frontend request → right chapter (root, chapter, directory index).
* **Realistic test tree** (root `/` + page `English` at `/resources/documentation/english`): the bare page URL
  `/resources/documentation/english.html` serves the root document and chapters hang below it — the Plugin enhancer with
  `limitToPages` coexists with the plain page match. Beware: a *site root* page (slug `/`) used as documentation page with the
  `.html` PageType suffix yields `/.html` — not a production layout, avoid in tests.
* Test fixtures load the extension TypoScript with `['constants' => […], 'setup' => […]]` (constants file needed for
  `{$plugin.tx_restdoc.*}`).
* Left for later: `_sources/…` URLs (step 13: currently treated as a chapter), obfuscation of `mailto:` (returned as is),
  `highlight` query parameter of the search results (would get a `cHash`, step 13), language-sibling links (step 12).

### Step 11 – demo site (`Build/dev-site/`)

`Build/dev-site/install.sh` seeds a single-language site on `https://lionsbase.ddev.site` (needs `ddev config --additional-hostnames=lionsbase`;
note DDEV yields `lionsbase.ddev.site`, not `lionsbase.<project>.ddev.site`): page tree 1000–1006 derived from production, CType `restdoc_pi1`
elements (BODY/SEARCH, EN+FR), TypoScript ported from production templates and a site configuration with `PageTypeSuffix` + `Restdoc` enhancers.
`acceptance.sh` checks the URLs. Menus, search and language switcher are placeholders until steps 12–13.

### Step 12 – menus

- `Menu\CurrentDocument` (shared service, set by the plugin before rendering) gives the HMENU user function access to the reader, the link
  builder and the request; it resolves the relative `prev`/`next`/`parents` links of the Sphinx JSON to chapters.
- `Menu\MenuBuilder` builds the entries; `Menu\MenuProvider->makeMenuArray` is the HMENU adapter
  (`special = userfunction`, types `menu`, `master_menu`, `previous`, `next`, `breadcrumb`, `rootline_breadcrumb`, `updated`).
  Entries are completed with the fields TYPO3 ≥ 13 requires from a page record (`RecordFactory`), derived from TCA.
- Modes `TOC`, `MASTER_TOC`, `BREADCRUMB`, `RECENT` render `setup.<MODE>.renderObj`; `QUICK_NAVIGATION` exposes its fields
  (incl. `document`, the current chapter, to build language switchers) and adds `<link rel="top|prev|next">` to `<head>`.
- `RECENT` ("updated") is computed from the modification time of the `.fjson` files; `tx_restdoc_toc` is no longer used.
- Hooks replaced by PSR-14 events: `ModifyMenuEntriesEvent` (was `makeMenuArrayHook`), `ModifyQuickNavigationEvent`
  (`quickNavigationHook`), `ModifyOutputEvent` (`renderHook`). `searchFormHook` follows with the SEARCH mode (step 13).
- Bug found on the way: `<INCLUDE_TYPOSCRIPT: DIR>` silently loaded nothing when setup is imported from a site set or test setup,
  so the `modes/*.typoscript` (incl. BODY image rendering) were never active; replaced by `@import`.
- Demo: sidebar TOC + recent, breadcrumb (with rootline), quick navigation and EN/FR language switcher keeping the chapter.

### Step 13 – search and sources

- `SEARCH` is rendered by `Search\SearchFormRenderer`; the search itself runs in the browser (`Resources/Public/JavaScript/restdoc.js`, no
  dependency) on the `searchindex.json` produced by Sphinx. The jQuery-based `doctools.js`/`searchtools.js`/`underscore.js` are gone, as is the
  multi-hundred-KB inline index. The form only carries `data-restdoc-*` attributes; chapter URLs come from the router (placeholder
  `RESTDOCCHAPTER`, replaced in the browser) and target the page given by `rootPage`.
- Index terms are stemmed by Sphinx in a language-dependent way; the script matches query words against the stems by prefix (both directions), all words
  must match, title terms weigh 5x. Verified on the production indexes (en, fr).
- No `cHash` anywhere: the query is kept in the fragment of the search page (`#q=`; `?q=` returned 404 "cHash empty" on v13/14) and results link to
  `<chapter>#restdoc-highlight=<terms>`, highlighted by the same script (constant `plugin.tx_restdoc.highlightSearchTerms`).
- `_sources/<name>.rst.txt` is served as `text/plain` (with `Last-Modified`/304) when `publishSources` is on, jailed to `_sources/*.txt`; quick navigation
  gets `source_uri`/`has_source`. Event `ModifySearchFormEvent` replaces `searchFormHook`.
- Not done: result excerpts (Sphinx fetches the source for them) and the no-JS fallback.

### Step 11b – legacy URLs

- A non-canonical chapter (`|` / `\` separators – RealURL stored them as `%7C` –, explicit root document `index.html`, doubled `.html`, duplicate
  slashes) answers **301** to the canonical URL, generated by the router (other query parameters are kept). Done in the plugin after the chapter was
  found to exist, so unknown legacy chapters stay 404 and no cache/`cHash` is involved.
- Replayed the 217 historical EN/FR URLs of `tx_restdoc_toc` against the demo site: 180 → 301 → 200, 34 → 404 (chapters that no longer exist in the
  documentation, e.g. `Developer|Api`), 3 genindex → 200. Mapping removed chapters is a content decision (none done).
- `SphinxJson` made tolerant to JSON files without `title`/`body`/`toc`/`parents` (genindex gave a 500); genindex rendering itself is step 14.
- Trailing-slash URLs (`…/Architecture/`) are not routed by the `PageType` suffix decorator; not handled (never produced by RealURL).

### Step 14 – genindex, REFERENCES, TITLE/FILENAME

- `Rendering\GenindexRenderer`: BODY of `genindex` (Sphinx ≥ 1.x entry format `[term, [links, subentries, key]]`, which the legacy
  `RestHelper::getIndexDefinitionList()` never matched – removed). Jump box uses plain `#anchors`. TITLE of the index is the localized "Index";
  other modes (TOC, quick navigation, ...) on the index page use the root document, like before.
- `Rendering\ReferencesRenderer` (mode REFERENCES, links target `rootPage`). `SphinxJson::getReferences()` rewritten for the `objects.inv` v2 format:
  only `std:label`, `$` and `-` shorthands, `.html` locations, no more PHP warnings; root-document labels are keyed by the empty chapter.
- Tested with the real production inventories (295 chapters) and genindex (240 entries) of en/fr on the demo site.

### Step 15 – REST_METADATA, sitemap, `tx_restdoc_toc`

- `REST_METADATA` is an `AbstractContentObject` registered with the DI tag `frontend.contentobject` (`identifier: REST_METADATA`), `path` goes through
  `DocumentRootResolver` (jail, FAL notations); missing/unsafe paths give an empty string. The 2 formerly incomplete tests are real tests now.
- Sitemap: `Sitemap\RestdocXmlSitemapDataProvider` (provider of EXT:seo, optional: `suggest` + `require-dev`) lists the chapters with `lastmod` = mtime
  of the JSON file and router-generated absolute URLs; config `path`, `pageId`, `defaultFile`, `excludeChapters`. `Reader\ChapterLister` is shared with `RECENT`.
- `tx_restdoc_toc` is gone (`ext_tables.sql` removed, nothing reads or fills it). The table of existing installs can be dropped with the
  Database Analyzer ("Remove unused tables"). `typo3/cms-extbase` removed from `require` (unused).

### Documentation pass (P3, partial)

- `Documentation/Development`: new architecture (request flow, services, menus from TypoScript, JavaScript), PSR-14 events (replacing the Hooks
  pages) and testing/demo site. `Documentation/Configuration`: new Routing page (core `Plugin` enhancer + `PageType`, no custom enhancer), updated
  plugin/setup properties (constants, `highlightSearchTerms`, quick navigation fields, language switcher), `REST_METADATA`, XML sitemap, bootstrap package.
  Administrator/Users manuals corrected (no table, no jQuery, routing).
- `RestdocPluginEnhancer` and `ext_localconf.php` removed (nothing left to register).
- Still to do: Introduction/ToDo/KnownProblems/ChangeLog review, screenshots, migration chapter "from ≤ v11" (incl. RealURL and the upgrade wizard of step 16).

### Step 16 – upgrade wizard

- `Updates\PluginCTypeUpdateWizard` (`#[UpgradeWizard('restdocPluginCType')]`, standalone port of the clubase pattern): `tt_content` `list` + `list_type=restdoc_pi1`
  → CType `restdoc_pi1` (all records, restrictions removed, FlexForm untouched) and `be_groups.explicit_allowdeny` `tt_content:list_type:restdoc_pi1` →
  `tt_content:CType:restdoc_pi1`. The column `list_type` is no longer in the TYPO3 v14 schema: the wizard does nothing when it does not exist; the
  functional test adds it on v14. `typo3/cms-install` added to `require`.

### Backend preview

- `Preview\PluginPreviewRenderer` (set as `previewRenderer` of the CType): mode, documentation path (red badge when it cannot be resolved), page of the documentation for SEARCH/REFERENCES. Reads the raw FlexForm on v13 and v14 (`getRow()` on v14).

### Bootstrap 5

- Static template `Configuration/TypoScript/Bootstrap4/` replaced by `Bootstrap5/` (tags: dl, table, image; components: alert, breadcrumb, TOC as `nav`, quick navigation as `pagination`),
  plus `Resources/Public/Css/bootstrap5.css` (permalink `headerlink` visible on hover only). Existing installations must re-select the static template.
- Gotcha: menu entries are virtual pages (uid 0), typolink cannot be built, so TMENU `ATagParams` is ignored; link classes are injected with `allStdWrap.replacement`.
- Demo site (`Build/dev-site`) now uses Bootstrap 5.3 (CDN) with a navbar/grid template.

### Documentation review

- Introduction (no more Backend/YouTube claims, feature list), Users Manual (modes list, default file `index`/`.fjson`), Known problems, To-Do, Links, `Settings.yml` cleaned up;
  new chapter `Migration/` (from 2.x: wizard, routing, events, sitemap, TypoScript).
- Still missing: real screenshots (the `|plugin_options|` / `|finger|` substitutions do not resolve in render-guides) and the `t3tsref:cobjects` interlink warning.

### Deferred

- `ext_emconf.php` deprecation on TYPO3 v14.3 (composer.json `version` / `providesPackages`): intentionally not handled, to be done when v15 support starts.

### Site Sets

- `Configuration/Sets/Restdoc` (`causal/restdoc`: setup + constants defaults + `settings.definitions.yaml` for the `plugin.tx_restdoc.*` globals) and
  `Configuration/Sets/RestdocBootstrap5` (`causal/restdoc-bootstrap5`, depends on the former). Static templates are kept.
- Gotcha: a root `sys_template` with `clear=3` wipes the set TypoScript (demo gave "No Content Object definition found at lib.restdoc.breadcrumb").
  Demo seed uses `clear=0`, the functional test resets it (the testing framework hardcodes 3). Demo site now uses `dependencies` instead of static templates.

### Merge to master

- `feature/TYPO3v13` fast-forwarded into `master` (was at the 2.1.0 line, tagged `2.1.0`); branch alias `dev-master` = `3.0.x-dev`, README CI badge on `master`.
