<?php

use App\Enums\SmsStatus;
use App\Enums\SmsTemplate;
use App\Jobs\SendSms;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SmsLog;
use App\Models\SmsSetting;
use App\Services\TenantContext;
use App\Support\PhoneNumber;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Http::preventStrayRequests();
    Http::fake();
});

function smsPayload(array $overrides = []): array
{
    return [
        'is_enabled' => true, 'driver' => 'log', 'sender_id' => '', 'language' => 'en',
        'owner_phone' => '01711-000000', 'summary_time' => '21:00', ...$overrides,
    ];
}

function bulkSmsBd(): array
{
    return smsPayload(['driver' => 'bulksmsbd', 'sender_id' => '8809600000000', 'credentials' => ['api_key' => 'live-key-9876543210']]);
}

function smsTenant(): void
{
    app(TenantContext::class)->set(demoTenant(), demoBranch('BR01'));
}

function sellWithSms(array $customer): void
{
    smsTenant();
    $product = Product::query()->where('name', 'Milk Bread')->firstOrFail();
    openCash(demoUser('cashier1'), demoBranch('BR01'));
    test()->actingAs(demoUser('cashier1'))->postJson('/api/v1/pos/sales', [
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
        'cash_tendered_paisa' => 8000,
        ...$customer,
    ])->assertCreated();
    smsTenant();
}

it('reads phone numbers the way people type them', function (?string $input, ?string $expected) {
    expect(PhoneNumber::normalize($input))->toBe($expected);
})->with([
    ['01711-000000', '8801711000000'],
    ['+880 1711 000000', '8801711000000'],
    ['৮৮০১৭১১০০০০০০', '8801711000000'],
    ['+447911123456', '447911123456'],
    ['0171100000', null],
    ['01211000000', null],
    ['+880171100000', null],
    ["01711000000\n", null],
    ['hello', null],
    [null, null],
]);

it('stores the API key encrypted and shows only how it ends', function () {
    $this->actingAs(demoUser('owner'))->put('/settings/sms', bulkSmsBd())->assertSessionHasNoErrors();

    expect(DB::table('sms_settings')->sole()->credentials)->not->toContain('live-key');
    $this->get('/settings?tab=sms')
        ->assertDontSee('live-key')
        ->assertInertia(fn ($page) => $page
            ->where('data.owner_phone', '8801711000000')
            ->where('data.drivers.1.saved.api_key', '••••3210'));

    // Saving again without a key keeps the old one.
    $this->put('/settings/sms', [...bulkSmsBd(), 'credentials' => ['api_key' => '']])->assertSessionHasNoErrors();
    smsTenant();
    expect(SmsSetting::sole()->credential('api_key'))->toBe('live-key-9876543210');
});

it('refuses providers that are not connected and incomplete accounts', function () {
    $this->actingAs(demoUser('owner'));
    $this->put('/settings/sms', smsPayload(['driver' => 'twilio']))->assertSessionHasErrors('driver');
    $this->put('/settings/sms', smsPayload(['driver' => 'bulksmsbd', 'sender_id' => 'X']))->assertSessionHasErrors('credentials.api_key');
    $this->put('/settings/sms', smsPayload(['owner_phone' => '123']))->assertSessionHasErrors('owner_phone');
    $this->assertDatabaseCount('sms_settings', 0);
});

it('lets only the owner see and change SMS settings', function (string $user) {
    $this->actingAs(demoUser($user));
    $this->put('/settings/sms', smsPayload())->assertForbidden();
    $this->put('/settings/sms/templates/sale_receipt', ['enabled' => true, 'en' => 'a', 'bn' => 'b'])->assertForbidden();
    $this->post('/settings/sms/test', ['phone' => '01711000000'])->assertForbidden();
})->with(['manager1', 'cashier1']);

it('only records a test SMS in Log mode', function () {
    $this->actingAs(demoUser('owner'))->post('/settings/sms/test', ['phone' => '01711000000'])->assertSessionHasNoErrors();

    Http::assertNothingSent();
    smsTenant();
    expect(SmsLog::sole())->to->toBe('8801711000000')->status->toBe(SmsStatus::Recorded);
});

it('sends through BulkSMSBD and records the answer', function () {
    Http::swap(new Factory);
    Http::preventStrayRequests();
    Http::fake(['bulksmsbd.net/*' => Http::sequence()
        ->push(['response_code' => 202, 'success_message' => 'SMS Submitted Successfully', 'error_message' => ''])
        ->push(['response_code' => 1007, 'success_message' => '', 'error_message' => 'Balance Insufficient live-key-9876543210'])
        ->push('<html>down</html>', 500)]);
    $this->actingAs(demoUser('owner'))->put('/settings/sms', bulkSmsBd());

    $this->post('/settings/sms/test', ['phone' => '01711000000'])->assertSessionHasNoErrors();
    Http::assertSent(fn ($request) => $request->url() === 'https://bulksmsbd.net/api/smsapi'
        && $request['api_key'] === 'live-key-9876543210'
        && $request['number'] === '8801711000000');

    $this->post('/settings/sms/test', ['phone' => '01711000000'])->assertSessionHasErrors('phone');
    $this->post('/settings/sms/test', ['phone' => '01711000000'])->assertSessionHasErrors('phone');

    smsTenant();
    expect(SmsLog::query()->orderBy('id')->pluck('status')->all())->toBe([SmsStatus::Sent, SmsStatus::Failed, SmsStatus::Failed])
        ->and(SmsLog::query()->pluck('provider_response')->implode(' '))
        ->toContain('1007 Balance Insufficient')->toContain('HTTP 500')->not->toContain('live-key');
});

it('texts the receipt to the customer through the queue', function () {
    Queue::fake();
    $this->actingAs(demoUser('owner'))->put('/settings/sms', smsPayload());
    sellWithSms(['customer_phone' => '০১৭১১০০০০০০', 'customer_name' => 'Karim {total}']);

    $log = SmsLog::sole();
    expect($log)
        ->status->toBe(SmsStatus::Queued)
        ->template->toBe(SmsTemplate::SaleReceipt)
        ->message->toBe('Dear Karim {total}, thank you for shopping at Sweet Crumbs Bakery. Invoice '.Sale::sole()->invoice_no.', total BDT 80.00.');
    Queue::assertPushed(SendSms::class, 1);

    // Running the same job twice sends once.
    $context = app(TenantContext::class);
    $job = new SendSms($log->tenant_id, $log->id);
    $job->handle($context);
    $log->update(['provider_response' => 'first']);
    $job->handle($context);
    expect($log->fresh())->status->toBe(SmsStatus::Recorded)->provider_response->toBe('first')
        ->and($context->branch()?->code)->toBe('BR01');
});

it('sends no receipt when SMS is off, the message is off or there is no phone', function (Closure $prepare, array $customer) {
    $this->actingAs(demoUser('owner'));
    $prepare($this);
    sellWithSms($customer);
    expect(SmsLog::count())->toBe(0);
})->with([
    'off' => [fn ($test) => $test->put('/settings/sms', smsPayload(['is_enabled' => false])), ['customer_phone' => '01711000000']],
    'message off' => [function ($test) {
        $test->put('/settings/sms', smsPayload());
        $test->put('/settings/sms/templates/sale_receipt', ['enabled' => false, 'en' => 'a', 'bn' => 'b']);
    }, ['customer_phone' => '01711000000']],
    'no phone' => [fn ($test) => $test->put('/settings/sms', smsPayload()), []],
]);

it('uses the edited message in the chosen language and refuses unknown fields', function () {
    $url = '/settings/sms/templates/sale_receipt';
    $this->actingAs(demoUser('owner'))->put('/settings/sms', smsPayload(['language' => 'bn']));
    $this->put($url, ['enabled' => true, 'en' => 'Hi {password}', 'bn' => 'ক'])->assertSessionHasErrors('en');
    $this->put($url, ['enabled' => true, 'en' => 'Hi', 'bn' => 'মোট {total}'])->assertSessionHasNoErrors();
    $this->put('/settings/sms/templates/nope', ['enabled' => true, 'en' => 'Hi', 'bn' => 'ক'])->assertNotFound();

    sellWithSms(['customer_phone' => '01711000000']);
    expect(SmsLog::sole()->message)->toBe('মোট ৳ 80.00');
});

it('texts the owner one daily summary after the chosen time', function () {
    $this->travelTo('2026-12-13 14:30:00'); // 8:30 PM in Dhaka
    $this->actingAs(demoUser('owner'))->put('/settings/sms', smsPayload());
    sellWithSms([]);

    $this->artisan('sms:daily-summary')->assertSuccessful();
    smsTenant();
    expect(SmsLog::count())->toBe(0);

    $this->travelTo('2026-12-13 15:05:00');
    $this->artisan('sms:daily-summary')->assertSuccessful();
    $this->artisan('sms:daily-summary')->assertSuccessful();
    smsTenant();
    expect(SmsLog::sole()->message)->toBe('Sweet Crumbs Bakery, 13 Dec 2026: 1 sale(s), total BDT 80.00.');

    $this->travelTo('2026-12-14 15:05:00');
    $this->artisan('sms:daily-summary')->assertSuccessful();
    smsTenant();
    expect(SmsLog::query()->latest('id')->first()->message)->toContain('14 Dec 2026: 0 sale(s), total BDT 0.00');
});

it('keeps SMS settings and logs inside each bakery', function () {
    $this->actingAs(demoUser('owner'))->put('/settings/sms', smsPayload());
    $this->post('/settings/sms/test', ['phone' => '01711000000']);

    app(TenantContext::class)->set(demoBranch('OT01')->tenant);
    expect(SmsLog::count())->toBe(0)->and(SmsSetting::count())->toBe(0);
});
