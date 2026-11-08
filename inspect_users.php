<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

foreach (\App\Models\User::all() as $u) {
    $card = \App\Models\DigitalIdCard::where('user_id', $u->id)->first();
    echo "ID: {$u->id} | Name: {$u->name} | Email: {$u->email} | Role: {$u->account_type} | ProfileStatus: {$u->profile_completion_status} | OfficialID: " . ($u->official_id ?? 'NULL') . " | HasCard: " . ($card ? 'YES' : 'NO') . "\n";
}

