<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

it('loads every Owner sidebar link', function () {
    $owner = demoUser('owner');
    $this->actingAs($owner);

    foreach ([
        '/dashboard',
        '/pos',
        '/sales',
        '/sales?date=today',
        '/products',
        '/categories',
        '/daily-stock',
        '/production-batches',
        '/expiry',
        '/stock-ledger',
        '/wastage',
        '/deliveries',
        '/riders',
        '/delivery-zones',
        '/accounts',
        '/accounts/list',
        '/accounts/expenses',
        '/accounts/income',
        '/accounts/transfers',
        '/accounts/day-book',
        '/accounts/books',
        '/accounts/reports',
        '/payment-methods',
        '/cash-shifts',
        '/settings?tab=sms',
        '/settings',
    ] as $url) {
        $this->get($url)->assertOk();
    }
});
