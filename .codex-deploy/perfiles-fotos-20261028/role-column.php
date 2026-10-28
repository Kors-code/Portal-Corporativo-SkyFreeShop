<?php
require '/var/www/skyfree/vendor/autoload.php';
$app = require '/var/www/skyfree/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
echo json_encode(Illuminate\Support\Facades\DB::select("SHOW COLUMNS FROM users WHERE Field = 'role'"), JSON_PRETTY_PRINT)."\n";
