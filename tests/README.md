# WooCommerce importer parity check

The `importer-parity` CI job starts a disposable WordPress 7.1.4 installation with MySQL 8 and WooCommerce 11.2.2. It runs `tests/woocommerce-importer.php` through WP-CLI. The script checks six synthetic `Published` forms in the read-only analyzer, imports those rows with WooCommerce's real CSV importer, and compares the stored product statuses. It then sets a Global Unique ID on one synthetic product and confirms that a mapped update row with blank SKU and ID updates that product, while the preflight reports no missing identifier.

To repeat it locally, install those versions on an **isolated test site**, activate WooCommerce, and run:

```sh
wp eval-file tests/woocommerce-importer.php --path=/path/to/test-wordpress
```

The script refuses to run unless the WordPress environment type is `local` and the site URL uses `localhost`. It creates six products in that disposable site and removes its CSV fixtures from the uploads directory. It uses no store exports or external requests. It does not cover the browser import wizard, other CSV rules, older WooCommerce versions or MySQL versions other than the one pinned in CI. The manual SQLite check of the six publication values is recorded in [validation scope](../docs/VALIDATION.md).
