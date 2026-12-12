<?php

use App\Couriers\CourierNotImplemented;
use App\Couriers\ManualCourier;
use App\Couriers\ParcelDetails;
use App\Enums\DeliveryDriver;
use App\Enums\ParcelStatus;
use App\Models\Branch;
use App\Models\DeliveryPartner;
use App\Models\DeliveryZone;
use App\Services\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

function partnerUrl(Branch $branch, string $driver): string
{
    return "/settings/branches/{$branch->getKey()}/delivery-partners/{$driver}";
}

const STEADFAST = ['api_key' => 'live-key-9876543210', 'secret_key' => 'short'];

it('stores partner credentials encrypted and never sends them back', function () {
    $branch = demoBranch('BR01');

    $this->actingAs(demoUser('manager1'))
        ->put(partnerUrl($branch, 'steadfast'), ['is_enabled' => true, 'credentials' => STEADFAST])
        ->assertSessionHasNoErrors();

    $stored = DB::table('delivery_partners')->sole();
    expect($stored->tenant_id)->toBe($branch->tenant_id)
        ->and($stored->credentials)->not->toContain('live-key')->not->toContain('short');

    app(TenantContext::class)->set($branch->tenant, $branch);
    $partner = DeliveryPartner::sole();
    expect($partner->credentials)->toBe(STEADFAST)
        ->and($partner->toArray())->not->toHaveKey('credentials');

    $this->get('/settings?tab=delivery')
        ->assertDontSee('live-key')
        ->assertInertia(fn ($page) => $page
            ->where('data.branches.0.partners.0.is_enabled', true)
            ->where('data.branches.0.partners.0.saved', ['api_key' => '••••3210', 'secret_key' => '••••']));
});

it('keeps the saved details that are left empty and can remove them all', function () {
    $branch = demoBranch('BR01');
    $this->actingAs(demoUser('manager1'));
    $this->put(partnerUrl($branch, 'steadfast'), ['is_enabled' => true, 'credentials' => STEADFAST]);
    $this->put(partnerUrl($branch, 'steadfast'), [
        'is_enabled' => false, 'credentials' => ['api_key' => '', 'secret_key' => 'new-secret'],
    ])->assertSessionHasNoErrors();

    app(TenantContext::class)->set($branch->tenant, $branch);
    expect(DeliveryPartner::sole())
        ->credentials->toBe(['api_key' => STEADFAST['api_key'], 'secret_key' => 'new-secret'])
        ->is_enabled->toBeFalse();

    $this->delete(partnerUrl($branch, 'steadfast'))->assertSessionHasNoErrors();
    $this->assertDatabaseCount('delivery_partners', 0);
});

it('needs every API detail before a partner is switched on, and forgets a refused one', function () {
    $this->actingAs(demoUser('manager1'))
        ->put(partnerUrl(demoBranch('BR01'), 'steadfast'), [
            'is_enabled' => true, 'credentials' => ['api_key' => 'live-key-9876543210'],
        ])->assertSessionHasErrors('is_enabled');

    expect(json_encode(session()->all()))->not->toContain('live-key');
    $this->assertDatabaseCount('delivery_partners', 0);

    $this->put(partnerUrl(demoBranch('BR01'), 'steadfast'), ['is_enabled' => false, 'credentials' => ['other' => 'x']])
        ->assertSessionHasErrors('credentials');
    $this->put(partnerUrl(demoBranch('BR01'), 'manual'), ['is_enabled' => false])->assertNotFound();
    $this->put(partnerUrl(demoBranch('BR01'), 'unknown'), ['is_enabled' => false])->assertNotFound();
});

it('keeps delivery settings inside the branch and the bakery', function () {
    $zone = ['name' => 'Sadar', 'charge' => '60'];
    $url = fn (string $code): string => '/settings/branches/'.demoBranch($code)->getKey().'/delivery-zones';
    $off = ['is_enabled' => false];

    $this->actingAs(demoUser('cashier1'));
    $this->post($url('BR01'), $zone)->assertForbidden();
    $this->put(partnerUrl(demoBranch('BR01'), 'redx'), $off)->assertForbidden();

    $this->actingAs(demoUser('manager1'));
    $this->post($url('BR02'), $zone)->assertForbidden();
    $this->put(partnerUrl(demoBranch('BR02'), 'redx'), $off)->assertForbidden();
    $this->post($url('OT01'), $zone)->assertNotFound();
    $this->put(partnerUrl(demoBranch('OT01'), 'redx'), $off)->assertNotFound();
    $this->assertDatabaseCount('delivery_zones', 0);

    $other = demoBranch('OT01');
    app(TenantContext::class)->set($other->tenant, $other);
    $theirs = $other->deliveryZones()->create($zone);
    $this->actingAs(demoUser('owner'));
    $this->put($url('BR01')."/{$theirs->id}", ['name' => 'Mine', 'charge' => '0'])->assertNotFound();
    $this->delete($url('BR01')."/{$theirs->id}")->assertNotFound();
    $this->assertDatabaseHas('delivery_zones', ['id' => $theirs->id, 'name' => 'Sadar']);
});

it('adds, changes and deletes zones', function () {
    $branch = demoBranch('BR01');
    $url = "/settings/branches/{$branch->id}/delivery-zones";

    $this->actingAs(demoUser('manager1'))->post($url, ['name' => 'Sadar', 'charge' => '60.50'])->assertSessionHasNoErrors();
    $this->post($url, ['name' => 'Sadar', 'charge' => '10'])->assertSessionHasErrors('name');
    $this->post($url, ['name' => 'Far', 'charge' => '-1'])->assertSessionHasErrors('charge');

    app(TenantContext::class)->set($branch->tenant, $branch);
    $zone = DeliveryZone::sole();
    expect($zone->charge)->toBe('60.50');

    $this->put("{$url}/{$zone->id}", ['name' => 'Sadar', 'charge' => '0'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('delivery_zones', ['id' => $zone->id, 'charge' => 0]);
    $this->delete("{$url}/{$zone->id}")->assertSessionHasNoErrors();
    $this->assertDatabaseCount('delivery_zones', 0);
});

it('books, tracks and cancels a manual parcel by hand', function () {
    $branch = demoBranch('BR01');
    app(TenantContext::class)->set($branch->tenant, $branch);
    $courier = DeliveryDriver::Manual->courier();
    expect($courier)->toBeInstanceOf(ManualCourier::class);

    $parcel = $courier->createParcel($branch, new ParcelDetails('Rahim', 'R-12', 6050, 125000));
    expect($parcel->fresh())
        ->courier_name->toBe('Rahim')
        ->tracking_id->toBe('R-12')
        ->charge->toBe('60.50')
        ->cod_amount->toBe('1250.00')
        ->and($courier->track($parcel))->toBe(ParcelStatus::Pending);

    $courier->setStatus($parcel, ParcelStatus::OnTheWay);
    expect($courier->track($parcel->fresh()))->toBe(ParcelStatus::OnTheWay);
    $courier->cancel($parcel);
    expect($courier->track($parcel->fresh()))->toBe(ParcelStatus::Cancelled)
        ->and(fn () => $courier->setStatus($parcel, ParcelStatus::Delivered))->toThrow(DomainException::class);
});

it('refuses to book with a partner that is not connected yet', function (DeliveryDriver $driver) {
    $branch = demoBranch('BR01');
    app(TenantContext::class)->set($branch->tenant, $branch);

    expect(fn () => $driver->courier()->createParcel($branch, new ParcelDetails('x', null, 0)))
        ->toThrow(CourierNotImplemented::class, 'not implemented yet');
    $this->assertDatabaseCount('delivery_parcels', 0);
})->with([DeliveryDriver::Steadfast, DeliveryDriver::Pathao, DeliveryDriver::Redx]);
