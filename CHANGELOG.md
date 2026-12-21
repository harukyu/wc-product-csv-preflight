# Changelog

## 0.1.3 — 2026-12-21

- Recognize the exported `GTIN, UPC, EAN, or ISBN` header as a Global Unique ID, so valid update CSVs with blank SKU/ID no longer receive a missing-identifier warning.
- Report exact duplicate Global Unique IDs in the CSV without exposing their values.
- Check a mapped Global Unique ID update against the real WooCommerce 11.2.2 importer in disposable CI.

## 0.1.2 — 2026-11-02

- Accept WooCommerce's documented `Published` values `2`, `true` and `false`, including mixed-case boolean words, without false error findings.
- Add regression cases for valid and invalid publication statuses and refresh the validation notes.

## 0.1.1 — 2026-10-07

- Add synthetic functional analyzer checks to the PHP CI matrix and source package.
- Create prerelease packages automatically from verified version tags.
- Document source attribution and remove a duplicate standalone CLI access guard.
- Align plugin folder, main file and text domain with Nakaryu branding for WordPress.org.
- Set the WordPress.org contributor to `nakaryu` and document local Plugin Check preparation.
- Normalize the request method before comparison.
- Validate the submitted delimiter and ship the standalone CLI only in the source package.

## 0.1.0 — 2026-10-07 (developer preview)

- Independent initial implementation by Nakaryu GmbH.
- WordPress admin interface and WP-CLI command.
- English documentation, German quick start and installable plugin ZIP.
- GPL-2.0-or-later source, bounded output and explicit privacy notes.

Validation scope: PHP syntax and deterministic packaging. No functional test suite or live WordPress/WooCommerce integration validation has been performed for this release. Do not interpret CI as proof of runtime compatibility or correctness.
