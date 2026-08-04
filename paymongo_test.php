<?php
// ============================================================
//  paymongo_test.php  — DELETE THIS FILE after debugging!
//  Visit: https://nana-resort.infinityfreeapp.com/paymongo_test.php
// ============================================================
require 'paymongo_config.php';

echo "<h2>PayMongo Connection Test</h2>";

// Test 1: Create a small checkout session
$result = paymongo_create_checkout_session(
    100.00,
    'Test payment - 100 PHP',
    '999',
    SITE_BASE_URL . '/paymongo_return.php?reservations=999'
);

echo "<h3>API Response:</h3>";
echo "<pre>" . json_encode($result, JSON_PRETTY_PRINT) . "</pre>";

if (isset($result['data']['attributes']['checkout_url'])) {
    $url = $result['data']['attributes']['checkout_url'];
    echo "<h3 style='color:green'>✅ SUCCESS! Checkout URL:</h3>";
    echo "<a href='$url' target='_blank'>$url</a>";
} else {
    echo "<h3 style='color:red'>❌ FAILED — see response above</h3>";
}
?>
