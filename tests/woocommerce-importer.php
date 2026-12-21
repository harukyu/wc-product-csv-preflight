<?php
/**
 * Compare the public analyzer with WooCommerce's real CSV importer.
 *
 * Run only in a disposable WordPress installation with WooCommerce active:
 * wp eval-file tests/woocommerce-importer.php
 *
 * Copyright 2026 Max Wellner / Nakaryu GmbH.
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

if (!defined('WP_CLI') || !WP_CLI || !defined('WC_ABSPATH')) {
    fwrite(STDERR, "Run this test under WP-CLI with WooCommerce active.\n");
    exit(1);
}
if (wp_get_environment_type() !== 'local' || wp_parse_url(home_url(), PHP_URL_HOST) !== 'localhost') {
    fwrite(STDERR, "This importer test only runs on a local localhost installation.\n");
    exit(1);
}

// CI loads the source analyzer; a locally activated plugin may have loaded it.
if (!class_exists('Nakaryu\\CsvPreflight\\Analyzer', false)) {
    require_once dirname(__DIR__) . '/includes/Analyzer.php';
}

// The importer is an admin class and may not already be loaded in a CLI request.
if (!class_exists('WC_Product_CSV_Importer_Controller')) {
    require_once WC_ABSPATH . 'includes/admin/importers/class-wc-product-csv-importer-controller.php';
}
if (!class_exists('WC_Product_CSV_Importer')) {
    require_once WC_ABSPATH . 'includes/import/class-wc-product-csv-importer.php';
}

$expected = array(
    '1' => 'publish',
    '0' => 'private',
    '-1' => 'draft',
    '2' => 'pending',
    'TRUE' => 'publish',
    'false' => 'draft',
);

// A random prefix prevents collisions if a developer reruns this against a test site.
$prefix = 'nakaryu-parity-' . bin2hex(random_bytes(6));
$rows = array('Type,SKU,Name,Published');
$products = array();
$number = 0;
foreach ($expected as $published => $status) {
    $number++;
    $sku = $prefix . '-' . $number;
    $products[$sku] = $status;
    $rows[] = 'simple,' . $sku . ',Synthetic Product ' . $number . ',' . $published;
}
$csv = implode("\n", $rows) . "\n";
$report = (new \Nakaryu\CsvPreflight\Analyzer())->analyze($csv);
if ($report['errors'] !== 0 || $report['warnings'] !== 0 || $report['rows_checked'] !== count($products)) {
    fwrite(STDERR, "Preflight did not accept the six synthetic publication values.\n");
    exit(1);
}

$uploads = wp_upload_dir();
if (!empty($uploads['error']) || empty($uploads['basedir'])) {
    fwrite(STDERR, "Could not locate the disposable site's uploads directory.\n");
    exit(1);
}
// WooCommerce only accepts CSVs inside the site's upload area.
$file = trailingslashit($uploads['basedir']) . $prefix . '.csv';
if (file_put_contents($file, $csv) === false) {
    fwrite(STDERR, "Could not create the disposable CSV fixture.\n");
    exit(1);
}
try {
    // Explicit mappings mirror the importer wizard's recognized English columns.
    $importer = new WC_Product_CSV_Importer($file, array(
        'mapping' => array('Type' => 'type', 'SKU' => 'sku', 'Name' => 'name', 'Published' => 'published'),
        'parse' => true,
        'update_existing' => false,
        'prevent_timeouts' => false,
    ));
    $result = $importer->import();
} finally {
    unlink($file);
}

if (count($result['imported']) !== count($products) || $result['failed'] || $result['skipped']) {
    fwrite(STDERR, "WooCommerce did not import every synthetic row.\n");
    exit(1);
}
foreach ($products as $sku => $status) {
    $id = wc_get_product_id_by_sku($sku);
    $product = $id ? wc_get_product($id) : false;
    if (!$product || $product->get_status() !== $status) {
        fwrite(STDERR, "WooCommerce publication status differs from the documented expectation.\n");
        exit(1);
    }
}

echo "PASS: six Published forms match WooCommerce importer statuses.\n";

// Match an existing product by Global Unique ID with blank ID and SKU. The
// explicit mapping mirrors WooCommerce 11.2's import wizard selection; its
// exported header is recognized by default only from WooCommerce 11.4 onward.
$target_id = wc_get_product_id_by_sku(array_keys($products)[0]);
$target = wc_get_product($target_id);
$target->set_global_unique_id('4006381333931');
$target->save();
$updated_name = 'Updated Synthetic Product';
$global_csv = "\"GTIN, UPC, EAN, or ISBN\",Name\n4006381333931,{$updated_name}\n";
$global_report = (new \Nakaryu\CsvPreflight\Analyzer())->analyze($global_csv);
if ($global_report['errors'] !== 0 || $global_report['warnings'] !== 0 || $global_report['rows_checked'] !== 1) {
    fwrite(STDERR, "Preflight did not accept the mapped Global Unique ID update.\n");
    exit(1);
}
$global_file = trailingslashit($uploads['basedir']) . $prefix . '-global.csv';
if (file_put_contents($global_file, $global_csv) === false) {
    fwrite(STDERR, "Could not create the disposable Global Unique ID fixture.\n");
    exit(1);
}
try {
    $global_importer = new WC_Product_CSV_Importer($global_file, array(
        'mapping' => array('GTIN, UPC, EAN, or ISBN' => 'global_unique_id', 'Name' => 'name'),
        'parse' => true,
        'update_existing' => true,
        'prevent_timeouts' => false,
    ));
    $global_result = $global_importer->import();
} finally {
    unlink($global_file);
}
$reloaded = wc_get_product($target_id);
if (count($global_result['updated']) !== 1 || $global_result['failed'] || $global_result['skipped'] || !$reloaded || $reloaded->get_name() !== $updated_name) {
    fwrite(STDERR, "WooCommerce did not update the existing product by Global Unique ID.\n");
    exit(1);
}
echo "PASS: mapped Global Unique ID updates an existing product with blank ID and SKU.\n";
