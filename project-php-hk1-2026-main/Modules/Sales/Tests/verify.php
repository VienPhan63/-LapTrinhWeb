<?php

/** Lightweight source-level checks; runtime feature tests require the Laravel app + a test database. */
$root = dirname(__DIR__);
$checks = [
    'SAL-MF-02 service exists' => is_file($root.'/Services/SalesOrderService.php'),
    'SAL-MF-03 service exists' => is_file($root.'/Services/SalesDeliveryService.php'),
    'Inventory contract exists' => is_file($root.'/Contracts/InventoryGateway.php'),
    'Fail-closed Inventory adapter exists' => is_file($root.'/Services/UnavailableInventoryGateway.php'),
    'Migration exists' => count(glob($root.'/Database/Migrations/*.php')) > 0,
    'Routes protected by auth and Sales permission' => str_contains(file_get_contents($root.'/Routes/web.php'), "['auth', 'can:access Sales']"),
    'Order reservation retry route exists' => str_contains(file_get_contents($root.'/Routes/web.php'), 'retry-reservation'),
    'Delivery dispatch retry route exists' => str_contains(file_get_contents($root.'/Routes/web.php'), 'deliveries/{delivery}/retry'),
    'Order idempotency unique constraint' => str_contains(file_get_contents($root.'/Database/Migrations/2026_12_24_010000_create_sales_order_delivery_tables.php'), "string('idempotency_key', 100)->unique()"),
    'Delivery history view exists' => str_contains(file_get_contents($root.'/Resources/views/order.blade.php'), 'Lịch sử các đợt giao'),
    'Feature test suite exists' => is_file($root.'/Tests/Feature/SalesFulfillmentTest.php'),
];
$failed = false;
foreach ($checks as $name => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ').$name.PHP_EOL;
    $failed = $failed || !$passed;
}
exit($failed ? 1 : 0);
