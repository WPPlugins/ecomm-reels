# Feature 1 Plan: Product Editor Video Controls (Ecomm Reels)

> **Status:** Planning only — ready for implementation after review. No feature code implemented in this pass.  
> **Source feature:** `vidshop-for-woocommerce/VIDSHOP_FEATURES_MISSING_IN_ECOMM_REELS.md` item 1.  
> **Tracker:** `ecomm-reels/VIDSHOP_FEATURES_TO_IMPLEMENT.md`  
> **Last updated:** 2026-12-01

## 1. Goal

Add VidShop-style product editor video controls to Ecomm Reels so store admins can manage which reels appear for a WooCommerce product.

This feature includes:

- **Product editor metabox/section** on the WooCommerce product editor.
- **Products list “Reels” column** showing reel count/status.
- **Quick Edit and Bulk Edit visibility controls**.
- **Block product editor support** in the same first pass.

Product-page rendering/placement is Feature 2. Feature 1 stores the data and admin controls that Feature 2 will consume.

## 2. Decisions locked

| # | Decision |
|---|---|
| 1 | **Count/source**: a reel counts for a product when a story’s `links` JSON contains that `product_id`. |
| 2 | **Products list column**: label is `ReelsWP Reels`. |
| 3 | **Metabox behavior**: same as VidShop — select/order linked reels and a Display group. |
| 4 | **Quick/Bulk edit**: same as VidShop — `Show on this product` visibility control. |
| 5 | **Feature 1/2 boundary**: same as VidShop — Feature 1 includes per-product display settings/storage; Feature 2 renders them. |
| 6 | **Block product editor**: include in first pass, same as VidShop. |
| 7 | **Code split**: PHP in free `ecomm-reels` (reusable). React/admin UI duplicated in both `ecomm-reels` and `ecomm-reels-pro` because Pro replaces the free admin/public build on the same script handle when licensed. |
| 8 | **Meta keys**: `_reelswp_product_reels`, `_reelswp_product_reels_display`. |
| 9 | **Override model**: available reels = stories linked to product by `links` JSON; selection/order override stored as ordered story IDs in product meta (VidShop-style). |
| 10 | **Metabox title/label**: `ReelsWP Reels`. |
| 11 | **Position values**: same as VidShop — `below_gallery`, `below_add_to_cart`, `in_gallery`. |
| 12 | **Store default settings source**: same as VidShop — global product-page reel defaults live in plugin settings (Ecomm Reels settings), with per-product “Store default (...)” labels resolved from those defaults. |
| 13 | **Old pro feature**: obsolete dormant pro product-reel group/placement feature exists in `ecomm-reels-pro` (`admin/class-product-reel-group.php`, `public/class-product-reel-placement.php`, commented loader lines in `includes/class-main.php`). **Bring back/keep as-is for now; remove it when Feature 1 implementation starts.** Do not revive it. Old meta keys `_ecommreels_product_reel_group_id` / `_ecommreels_product_reel_placement` must not be read, migrated, or written by new code. |

## 3. Current state (source-grounded)

### Ecomm Reels (free)

- **Story-product link model**: stories store product associations in `reels_stories.links` JSON. `StoriesRepo::normalize_links()` encodes links; frontend/admin types include `ProductLinkType { btn_type: "product", product_id }` (`src/types/custom-types.ts`).
- **No product-editor integration**: no WooCommerce product metabox, product list column, quick/bulk edit, or block product editor integration.
- **Settings**: stored in WP option `ecomm_reels_settings` via `ReelsWP\domain\repositories\SettingsRepo`; REST `GET/POST /wp-reels/v1/settings` via `SettingsController`; React settings page at `src/pages/Settings.tsx` with `useSettings`.
- **Admin build**: React app built to `build/index.min.js`; free enqueues it only when Pro is not license-active (`admin/class-reel-admin.php`).
- **Block editor**: only ReelsWP group block (`includes/block/class-block.php`, `src/block/*`, `build/block.min.js`).

### Ecomm Reels Pro

- **Build replacement**: Pro ships its own complete React build (`build/index-pro.min.js`) and enqueues it on the same script handle `ecommreels-ecomm-reels-build-script` when licensed. Free skips its build when licensed. Therefore React/admin UI changes must be duplicated in both plugins.
- **Settings UI**: Pro duplicates settings UI/build and also consumes `settings-pro`; any new free settings fields exposed through the shared settings endpoint must be reflected in Pro UI/build as needed.
- **Old product-reel feature**: obsolete dormant code is currently present (`admin/class-product-reel-group.php`, `public/class-product-reel-placement.php`; loader lines commented in `includes/class-main.php`). Keep it untouched until Feature 1 implementation starts, then remove it as part of cleanup. Do not depend on it.

### VidShop reference (behavior to mirror)

- **Metabox**: `includes/product-videos/class-product-metabox.php` — register/save/enqueue, select/order videos, Display group, “Change store default”, “View on product page”.
- **Products list**: `includes/product-videos/class-products-list.php` — `Videos` column, status text (`—`, `Hidden`, `Off (store default)`, `N videos`, `Shown (store default off)`), quick/bulk `Show on this product`.
- **Display model**: `includes/product-videos/class-display.php` — `show` and `position` fields, `default/show/hide`, store-default labels, sanitize/resolve, `settings_url()`.
- **Options/defaults**: `includes/product-videos/class-options.php` — store defaults `product_videos_enabled`, `product_videos_position`, `product_videos_playback`; positions `below_gallery`, `below_add_to_cart`, `in_gallery`; playback `autoplay`, `tap`.
- **Lookup/override**: `includes/product-videos/class-video-lookup.php` — tagged videos, override modes, ordered IDs, cleanup of stale IDs.
- **Block product editor**: `includes/product-videos/product-editor/class-editor-block.php`, `class-template.php`, `dist/product-editor/*`.

## 4. Scope

### In scope (Feature 1)

- Classic product metabox titled **`ReelsWP Reels`** on the WooCommerce `product` editor.
- Products list column `Reels`.
- Quick Edit and Bulk Edit `Show on this product` control.
- Product meta storage for reel selection/order and display settings.
- Global/store default settings for product-page reels (same pattern as VidShop) so “Store default (...)” labels resolve correctly.
- Block product editor section/block matching classic metabox behavior.
- PHP implementation in free, reusable by pro.
- React/block-editor UI duplicated in free and pro builds as needed.
- No revival of obsolete pro product-reel group/placement feature.

### Out of scope (Feature 2 / later)

- Rendering reels on the storefront single product page.
- Gallery/position placement hooks on frontend product template.
- New storefront shortcodes/blocks beyond existing behavior.
- Analytics, AI generation, or unrelated product-page styling.

## 5. Data model

## 5.1 Product meta

| Meta key | Purpose | Shape |
|---|---|---|
| `_reelswp_product_reels` | Reel selection/order override for product | VidShop-style override: `{ mode: 'auto'|'custom', ids: [int,...] }`. `auto` = show all linked reels in default order. `custom` = show only selected linked reels in saved order. |
| `_reelswp_product_reels_display` | Per-product display settings | `{ show: 'default'|'show'|'hide', position: 'default'|'below_gallery'|'below_add_to_cart'|'in_gallery', playback: 'default'|'autoplay'|'tap' }` (playback included for VidShop parity; if Ecomm Reels has no playback concept yet, keep field for forward compatibility and hide only if explicitly decided). |

**Notes:**

- Use `default` to inherit store/global setting.
- `show` controls visibility for Feature 2; Feature 1 stores and edits it.
- `position` uses VidShop values for Feature 2 compatibility.
- Sanitize IDs to positive ints, dedupe, and keep only IDs currently linked to the product.
- Do not reuse old pro keys `_ecommreels_product_reel_group_id` / `_ecommreels_product_reel_placement`.

## 5.2 Global/store default settings (same as VidShop)

Extend Ecomm Reels settings (same source as existing plugin settings: `ecomm_reels_settings` option, `SettingsRepo`, `SettingsController`, settings UI) with product-page reel defaults.

| Setting key | Type | Default | Allowed values |
|---|---|---:|---|
| `product_reels_enabled` | bool/int | `1` (true) | `0/1` |
| `product_reels_position` | string | `below_add_to_cart` | `below_gallery`, `below_add_to_cart`, `in_gallery` |
| `product_reels_playback` | string | `autoplay` | `autoplay`, `tap` |

**Behavior parity with VidShop:**

- Per-product display fields show `Store default (...)` labels resolved from these settings.
- “Change store default” link points to Ecomm Reels settings page/section for product-page reels (equivalent of VidShop’s `Display::settings_url()`).
- Existing installs: follow VidShop’s careful-upgrade intent where appropriate — do not unexpectedly change storefront behavior. Because Feature 2 rendering is not active yet, this is low risk, but default/init should be explicit and documented.

## 5.3 Source of linked reels

Available reels for a product are stories where `links` JSON contains a product link with matching `product_id`.

Implementation guidance:

- Add a repository/helper query that finds story IDs/titles/thumbnails/video status for a given product ID.
- Be careful with JSON matching in SQL; do not assume spacing. Prefer a safe normalized-JSON match strategy or conservative PHP filtering if needed. Correctness and safety over micro-optimization.
- Only include stories that are usable for display (confirm exact criteria during implementation: has file/video, not deleted; published/group membership as appropriate).
- Default order should match existing Ecomm Reels expectations; document the chosen order in code and tests.

## 5.4 Override semantics (VidShop-style)

- **Auto/default mode:** show all linked reels for the product, in default order.
- **Custom mode:** show only selected reel IDs, in saved order; ignore IDs no longer linked to the product.
- **Hidden:** represented by display `show=hide` (legacy-compatible handling not required unless discovered).

## 6. Admin UX behavior

## 6.1 Product metabox (classic editor)

Add a side metabox on `product` edit screen titled **`ReelsWP Reels`**.

**Display group:**

- `Show on this product`: `Store default (...)`, `Show`, `Hide`.
- `Position`: `Store default (...)` and VidShop-equivalent positions.
- `Playback` (if included for parity): `Store default (...)`, `Autoplay`, `Tap to play`.
- “More display options” details section for position/playback/secondary controls, same pattern as VidShop.
- Helper text: clarify shortcode/block placements may still show reels depending on Feature 2/render rules.
- Links: `Change store default`, `View on product page`.

**Videos group:**

- Options: `Show all linked reels` / `Choose reels and order` (wording can be Ecomm Reels-branded, behavior same as VidShop).
- If custom mode: checklist of linked reels with thumbnail/title/status and reorder controls.
- If no linked reels: empty state with clear next action (e.g. tag this product in a reel).

**Save:**

- Verify nonce, autosave/revision, capability `edit_post`.
- Sanitize display settings through a Display helper.
- Sanitize reel override and keep only IDs currently linked to the product.

## 6.2 Products list column

Add `Reels` column before `Date`.

Cell states (same as VidShop semantics):

- `—` when no linked reels.
- `Hidden` when product display is hidden.
- `Off (store default)` when store default is off and product uses default.
- `N reels` / `1 reel` when shown.
- `Shown (store default off)` note when product overrides to show while store default is off.

Also output hidden inline data for Quick Edit prefill.

## 6.3 Quick Edit / Bulk Edit

Add `Show on this product` field.

- **Quick Edit:** options `Store default (...)`, `Show`, `Hide`; prefilled from inline data.
- **Bulk Edit:** prepend `— No change —`.
- Save on `woocommerce_product_quick_edit_save` / `woocommerce_product_bulk_edit_save` with nonce + capability checks.
- Only update display `show`; preserve position/playback/other display fields.

## 6.4 Block product editor

Implement first pass using WooCommerce product editor block/template APIs, same pattern as VidShop:

- Register product editor block/script in admin.
- Inject section into product form template (after Images, same as VidShop, unless Ecomm Reels layout requires adjustment).
- Block UI reads/saves the same meta keys as classic metabox.
- Support display fields and reel selection/order.
- Provide REST endpoint for linked reels by product ID if needed by block editor UI.
- Ensure script/style handles, translations, and asset registration work in both free and pro licensed contexts.

## 7. Technical design

## 7.1 Free PHP (reusable)

Add a product-reels module in `ecomm-reels/includes/` (naming to follow Ecomm Reels conventions, e.g. `includes/product-reels/`).

Suggested components:

| Component | Responsibility |
|---|---|
| `class-product-reels-module.php` | Bootstraps hooks only when WooCommerce/admin context is relevant. |
| `class-options.php` | Product-reel default settings keys, defaults, sanitize, labels, position/playback enums. |
| `class-display.php` | Sanitize/save/resolve `show/position/playback`; store defaults; field definitions; settings URL. |
| `class-reel-lookup.php` | Find linked reels by product ID; clean override IDs against linked reels. |
| `class-product-meta.php` | Register post meta for REST/block editor visibility where needed. |
| `class-product-metabox.php` | Classic metabox register/render/save/enqueue assets. |
| `class-products-list.php` | Column, quick/bulk edit fields, save handlers, inline prefill data. |
| `product-editor/class-editor-block.php` | Register block editor script/block metadata. |
| `product-editor/class-template.php` | Add section/block to product form template. |
| `class-rest-controller.php` or route file | REST endpoint for block editor to fetch linked reels for a product. |

Integration points:

- Load module from free plugin bootstrap/main loader.
- Extend `SettingsRepo` defaults/get/save normalization and `SettingsController` args/sanitization for new product-reels settings keys.
- Add settings UI section in free `Settings.tsx` and duplicate in pro settings UI.
- Ensure pro can reuse classes; avoid pro-only dependencies in free PHP.

## 7.2 Free React / admin assets

Classic metabox/list need lightweight admin JS/CSS (plain JS like VidShop is acceptable; TS compiled asset also acceptable if consistent).

Block editor needs compiled JS:

- Add `src/product-editor/` or equivalent.
- Add Vite build config/entry for product editor block, similar to existing block build pattern.
- Register script translations and style.

Settings UI:

- Add a “Product Page Reels” / equivalent section in `src/pages/Settings.tsx`.
- Expose controls for `Show reels on product pages` (enabled), `Position`, `Playback` (if included).
- Ensure `useSettings` and settings types include new keys.

## 7.3 Pro duplication

Because Pro replaces the free admin build handle when licensed:

- Duplicate required React/product-editor UI source in `ecomm-reels-pro`.
- Duplicate settings UI changes in `ecomm-reels-pro/src/pages/Settings.tsx` (and related hooks/types/constants as needed).
- Add/build corresponding pro assets.
- Ensure pro enqueues/registers the product editor script/style when licensed and on relevant admin screens.
- PHP logic should not be duplicated unless unavoidable; pro should call or autoload free classes where possible.

## 7.4 Old pro feature cleanup (during implementation)

The obsolete dormant pro product-reel feature is intentionally kept in place for now. **When Feature 1 implementation starts, remove it as cleanup:**

- Delete `ecomm-reels-pro/admin/class-product-reel-group.php`.
- Delete `ecomm-reels-pro/public/class-product-reel-placement.php`.
- Remove commented loader lines/references in `ecomm-reels-pro/includes/class-main.php` and any stale README/docs references.
- Do not read, migrate, or write old meta keys `_ecommreels_product_reel_group_id` / `_ecommreels_product_reel_placement`.
- Ensure no new code depends on this obsolete feature.

## 8. Risks and mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| Pro replaces free admin script | React/block editor/settings changes invisible in licensed pro installs | Duplicate UI in pro build and test with license active/inactive. |
| JSON `links` querying is fragile | Wrong reel counts/empty metabox | Centralize lookup helper; test with encoded JSON shapes and multiple links. |
| Feature 1 stores display but Feature 2 not built | Admin settings appear with no storefront effect yet | Clear UI copy and internal dependency note; Feature 2 consumes same keys. |
| Old pro product meta conflicts | Confusing behavior/regressions | Do not read/write old keys; old feature removed. |
| Block editor APIs differ by WooCommerce version | Editor section missing/broken | Detect support; guard registration; test classic and block product editor. |
| Quick/Bulk edit nonce/capability mistakes | Security issue | Use nonces, `current_user_can('edit_post', $product_id)`, sanitize all inputs. |
| Settings schema drift free/pro | Pro UI breaks or cannot save new fields | Update shared REST schema and duplicate pro settings UI/types/hooks. |

## 9. Acceptance criteria

- Product editor shows a **ReelsWP Reels** metabox/section for WooCommerce products.
- Metabox lists linked reels for the product (stories whose `links` include the product ID).
- Admin can choose auto/custom selection and reorder custom reels.
- Admin can set `Show on this product`, `Position`, and parity display fields with store-default behavior.
- Global Product Page Reels defaults exist in Ecomm Reels settings and drive `Store default (...)` labels.
- Products list has `Reels` column with correct status/count.
- Quick Edit and Bulk Edit can update `Show on this product`.
- Block product editor supports the same behavior in first pass.
- Data is saved in `_reelswp_product_reels` and `_reelswp_product_reels_display`; global defaults saved in `ecomm_reels_settings`.
- Licensed Pro install shows the same admin capability where applicable.
- No old pro reel-widget/group placement code is active or referenced by new code.

## 10. Test plan

### Manual

- Classic product editor: add/remove linked reels, save, reload.
- Custom order persists and excludes unlinked IDs.
- Products list column: no reels, hidden, store default off, shown, count.
- Quick Edit prefill/save.
- Bulk Edit no-change/show/hide/default.
- Block product editor: section appears, loads linked reels, saves display + order.
- Settings: change product-page reel defaults; verify metabox “Store default (...)” labels update.
- Pro license active: admin UI still present, settings save, product editor UI present.
- Pro license inactive: free UI present.
- Regression: existing reels, groups, story save, and product links unaffected.

### Technical checks

- PHP lint/syntax for touched files.
- `npm run build` in `ecomm-reels`.
- `npm run build` in `ecomm-reels-pro`.
- `npm run lint` where feasible.
- Verify script translations/asset registration for block editor and settings.

## 11. Implementation order

1. Add free PHP data model: options/display helpers, reel lookup, meta keys, post meta registration.
2. Extend settings storage/REST/schema for product-page reel defaults.
3. Add classic metabox save/render/enqueue.
4. Add products list column + quick/bulk edit.
5. Add REST/lookup support for block editor.
6. Add block product editor section/block in free.
7. Duplicate required settings/product-editor UI/build in pro.
8. Run builds, lint, and manual QA.
9. Hand off stored meta/defaults contract to Feature 2.
