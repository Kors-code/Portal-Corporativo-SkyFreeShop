<?php
require '/var/www/skyfree/vendor/autoload.php';
$app = require '/var/www/skyfree/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
echo json_encode(DB::table('users')->whereIn(DB::raw('LOWER(email)'),['paola.guzman@dutyfreepartners.com','paola.guzma@dutyfreepartners.com'])->get(['id','name','email','username','seller_code','role']), JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)."\n";
echo json_encode(DB::select("SELECT TABLE_NAME,COLUMN_NAME,DELETE_RULE FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r USING(CONSTRAINT_SCHEMA,CONSTRAINT_NAME,TABLE_NAME) WHERE k.REFERENCED_TABLE_SCHEMA=DATABASE() AND k.REFERENCED_TABLE_NAME='users'"),JSON_PRETTY_PRINT)."\n";
