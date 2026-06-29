<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = \App\Models\User::where('role', 'customer')->first();
if (!$user) {
    echo "No customer user found\n";
    exit;
}

$product = \App\Models\Product::first();
if (!$product) {
    echo "No product found\n";
    exit;
}

$payload = [
    'items' => [
        [
            'product_id' => $product->id,
            'qty' => 1,
            'reason' => 'Test return reason',
            'serial_numbers' => ['SN-TEST-123']
        ]
    ]
];

$request = Illuminate\Http\Request::create('/api/returns', 'POST', $payload);
$request->headers->set('Accept', 'application/json');
$request->headers->set('Content-Type', 'application/json');

// Log in the user
$request->setUserResolver(function () use ($user) {
    return $user;
});

// Bind request to app
$app->instance('request', $request);

$controller = $app->make(\App\Http\Controllers\Api\ReturnOrderController::class);
try {
    $response = $controller->store($request);
    echo "Status Code: " . $response->getStatusCode() . "\n";
    echo "Response Content: " . $response->getContent() . "\n";
} catch (\Throwable $e) {
    echo "Exception: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}
