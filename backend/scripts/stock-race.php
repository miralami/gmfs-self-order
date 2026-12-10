<?php

/**
 * Stock race harness: many customers try to buy the last portions at once.
 *
 * Fires N parallel POST /api/v1/checkouts, each with its own Idempotency-Key and
 * one portion of the same menu item, spread over one or more server processes.
 * Then checks the database: the item's scarcest ingredient never goes below 0,
 * exactly min(N, available portions) checkouts succeed, and the ledger matches.
 *
 * Usage (needs a PostgreSQL-backed app; SQLite serialises writers):
 *   php scripts/stock-race.php <base-url[,base-url...]> <parallel> <productId>
 *
 * Run from backend/ with the same DB_* environment as the servers.
 */

use App\Models\Ingredient;
use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$bases = explode(',', $argv[1] ?? 'http://127.0.0.1:8000');
$parallel = max(2, (int) ($argv[2] ?? 50));
$productId = (int) ($argv[3] ?? 0);

$product = Product::query()->with('ingredients')->find($productId);

if ($product === null || $product->ingredients->isEmpty()) {
    fwrite(STDERR, "Give the id of a menu item that has a recipe.\n");
    exit(2);
}

$baseline = (int) InventoryMovement::query()->max('id');
$before = $product->ingredients->mapWithKeys(fn (Ingredient $i) => [$i->id => $i->stock])->all();
$portions = $product->ingredients->map(fn (Ingredient $i) => intdiv($i->stock, max(1, $i->pivot->quantity)))->min();
$expected = min($parallel, $portions);

echo "Item: {$product->name} (id {$product->id}), portions available: {$portions}, parallel requests: {$parallel}\n";

$multi = curl_multi_init();
$handles = [];

for ($n = 0; $n < $parallel; $n++) {
    $handle = curl_init(rtrim($bases[$n % count($bases)], '/').'/api/v1/checkouts');
    curl_setopt_array($handle, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Accept: application/json',
            'Idempotency-Key: stock-race-'.bin2hex(random_bytes(8)),
        ],
        CURLOPT_POSTFIELDS => json_encode(['items' => [['product_id' => $product->id, 'quantity' => 1]]]),
    ]);
    curl_multi_add_handle($multi, $handle);
    $handles[] = $handle;
}

do {
    curl_multi_exec($multi, $running);
    curl_multi_select($multi);
} while ($running > 0);

$codes = [];
$samples = [];

foreach ($handles as $handle) {
    $code = curl_getinfo($handle, CURLINFO_HTTP_CODE);
    $codes[$code] = ($codes[$code] ?? 0) + 1;
    $samples[$code] ??= substr((string) curl_multi_getcontent($handle), 0, 300);
    curl_multi_remove_handle($multi, $handle);
}

ksort($codes);
echo 'HTTP codes: '.json_encode($codes)."\n";

foreach ($samples as $code => $body) {
    echo "  sample {$code}: {$body}\n";
}

$created = $codes[201] ?? 0;
$checks = [];
$product->load('ingredients');

foreach ($product->ingredients as $ingredient) {
    $taken = -(int) InventoryMovement::query()->where('id', '>', $baseline)->where('ingredient_id', $ingredient->id)->where('reason', 'pesanan')->sum('change');
    $per = (int) $ingredient->pivot->quantity;

    $checks["{$ingredient->name}: stock never below 0"] = $ingredient->stock >= 0;
    $checks["{$ingredient->name}: stock = before - taken"] = $ingredient->stock === $before[$ingredient->id] - $taken;
    $checks["{$ingredient->name}: taken = successful checkouts x recipe"] = $taken === $created * $per;
}

$checks["successful checkouts = min(parallel, portions) = {$expected}"] = $created === $expected;
$checks['every other request was refused with 422'] = ($codes[422] ?? 0) === $parallel - $created;

$failed = 0;

foreach ($checks as $label => $ok) {
    echo ($ok ? 'PASS ' : 'FAIL ').$label."\n";
    $failed += $ok ? 0 : 1;
}

echo $failed === 0 ? "All stock checks passed.\n" : "{$failed} stock check(s) failed.\n";
exit($failed === 0 ? 0 : 1);
