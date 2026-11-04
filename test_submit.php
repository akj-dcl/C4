<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$request = Illuminate\Http\Request::create('/surveys/9/submit', 'POST', [
    'answers' => [
        219 => ['type' => 'multiple_choice', 'value' => 'Opsi 1'],
        222 => ['type' => 'checkbox', 'value' => ['Opsi 1', 'Opsi 2']]
    ]
]);
$response = $kernel->handle($request);
echo $response->getContent();
