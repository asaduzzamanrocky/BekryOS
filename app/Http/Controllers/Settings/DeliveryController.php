<?php

namespace App\Http\Controllers\Settings;

use App\Enums\DeliveryDriver;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\DeliveryZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** Delivery partners and zones of one branch. The route checks that the user manages that branch. */
class DeliveryController extends Controller
{
    public function updatePartner(Request $request, Branch $branch, DeliveryDriver $driver): RedirectResponse
    {
        // Your own rider needs no account and cannot be switched off.
        abort_if($driver === DeliveryDriver::Manual, 404);

        $fields = $driver->credentialFields();
        $data = $request->validate([
            'is_enabled' => ['required', 'boolean'],
            'credentials' => ['array:'.implode(',', $fields)],
            'credentials.*' => ['nullable', 'string', 'max:2000'],
        ]);

        $partner = $branch->deliveryPartners()->firstOrNew(['driver' => $driver]);
        $partner->fill(['is_enabled' => $data['is_enabled']])->mergeCredentials($data['credentials'] ?? []);

        if ($partner->is_enabled && ! $partner->hasCredentials($fields)) {
            throw ValidationException::withMessages([
                'is_enabled' => __('Fill in every API detail before switching this on.'),
            ]);
        }

        $partner->save();

        return $this->done(__('Settings saved'));
    }

    public function destroyPartner(Branch $branch, DeliveryDriver $driver): RedirectResponse
    {
        $branch->deliveryPartners()->where('driver', $driver)->delete();

        return $this->done(__('Saved details removed'));
    }

    public function storeZone(Request $request, Branch $branch): RedirectResponse
    {
        $branch->deliveryZones()->create($this->zoneData($request, $branch));

        return $this->done(__('Zone added'));
    }

    public function updateZone(Request $request, Branch $branch, int $zone): RedirectResponse
    {
        $zone = $branch->deliveryZones()->findOrFail($zone);
        $zone->update($this->zoneData($request, $branch, $zone));

        return $this->done(__('Zone updated'));
    }

    public function destroyZone(Branch $branch, int $zone): RedirectResponse
    {
        $branch->deliveryZones()->findOrFail($zone)->delete();

        return $this->done(__('Zone deleted'));
    }

    /** @return array<string, mixed> */
    private function zoneData(Request $request, Branch $branch, ?DeliveryZone $zone = null): array
    {
        return $request->validate([
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('delivery_zones', 'name')
                    ->where('branch_id', $branch->getKey())
                    ->ignore($zone?->getKey()),
            ],
            'charge' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999.99'],
        ]);
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
