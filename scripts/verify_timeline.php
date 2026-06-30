<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$req = Illuminate\Http\Request::create('/', 'GET');
$kernel->bootstrap();

use App\Modules\DriverHub\Http\Controllers\Web\DispatcherDashboardController as C;

$ref = new ReflectionMethod(C::class, 'trackingPayload');
$ref->setAccessible(true);
$ctrl = $app->make(C::class);
$p = $ref->invoke($ctrl, $req);

echo "phases: " . json_encode($p['phases']) . PHP_EOL;
echo "rows: " . count($p['rows']) . PHP_EOL;
foreach (array_slice($p['rows'], 0, 5) as $r) {
    echo $r['code'] . " status=" . $r['status'] . " total=" . ($r['total_min'] ?? 'null') . " tl=" . count($r['timeline']) . PHP_EOL;
    foreach ($r['timeline'] as $seg) {
        echo "  - " . $seg['label'] . " (" . $seg['kind'] . ") " . $seg['min'] . "m  [" . $seg['a'] . " -> " . $seg['b'] . "]" . PHP_EOL;
    }
}
echo "top_spk: " . count($p['top_spk']) . PHP_EOL;
foreach ($p['top_spk'] as $t) {
    echo "  " . $t['code'] . " total=" . $t['total_min'] . " segs=" . count($t['timeline']) . PHP_EOL;
}
