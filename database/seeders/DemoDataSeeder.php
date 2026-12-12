<?php

namespace Database\Seeders;

use App\Actions\Cash\CloseShift;
use App\Actions\Cash\OpenShift;
use App\Actions\Cash\RecordCashMovement;
use App\Actions\Sales\CheckoutSale;
use App\Enums\CashMovementType;
use App\Enums\DeliveryDriver;
use App\Models\Branch;
use App\Models\CashRegister;
use App\Models\CashShift;
use App\Models\Category;
use App\Models\DeliveryPartner;
use App\Models\DeliveryZone;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\Sale;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ShiftTotals;
use App\Services\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A month of trading for the demo bakery, so that every page has something to show. It
 * only adds: `php artisan db:seed --class=DemoDataSeeder`. A second run changes nothing.
 */
class DemoDataSeeder extends Seeder
{
    private const DAYS = 30;

    private const REGISTER = 'Demo counter';

    private const CUSTOMERS = ['Rahim Uddin', 'Nusrat Jahan', 'তানভীর আহমেদ', 'Farzana Akter', 'সাদিয়া ইসলাম', 'Imran Hossain'];

    /** Product SKU => how often it is bought, compared with the others. */
    private const POPULAR = ['BRD-001' => 9, 'PST-002' => 8, 'CKI-001' => 7, 'DRK-003' => 7, 'PST-001' => 5, 'CKE-002' => 4];

    public function __construct(
        private readonly TenantContext $context,
        private readonly OpenShift $openShift,
        private readonly CloseShift $closeShift,
        private readonly RecordCashMovement $recordMovement,
        private readonly CheckoutSale $checkout,
        private readonly ShiftTotals $totals,
    ) {}

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $tenant = Tenant::query()->where('name', 'Sweet Crumbs Bakery')->firstOrFail();

        $this->context->during($tenant, function (Tenant $tenant): void {
            if (CashRegister::query()->where('name', self::REGISTER)->exists()) {
                $this->command->warn('The demo data is already there.');

                return;
            }

            mt_srand(2026);

            try {
                // All or nothing, so a failed run can simply be started again.
                DB::transaction(function () use ($tenant): void {
                    $this->products($tenant);

                    foreach (['BR01' => 'cashier1', 'BR02' => 'cashier2'] as $code => $login) {
                        $branch = Branch::query()->where('code', $code)->firstOrFail();
                        $cashier = User::query()->where('email', "{$login}@bakeryos.test")->firstOrFail();

                        $this->context->set($tenant, $branch);
                        $this->settings($branch);
                        $this->month($branch, $cashier);
                    }
                });
            } finally {
                Carbon::setTestNow();
                CarbonImmutable::setTestNow();
            }

            $this->command->info(Sale::query()->count().' sales, '.CashShift::query()->count().' shifts.');
        });
    }

    private function products(Tenant $tenant): void
    {
        $catalog = [
            ['BRD-003', 'ব্রাউন ব্রেড', 'Breads', 110],
            ['BRD-004', 'Garlic Bread', 'Breads', 140],
            ['CKE-004', 'Black Forest Cake', 'Cakes', 1400],
            ['CKE-005', 'Cup Cake', 'Cakes', 70],
            ['PST-004', 'ভেজিটেবল রোল', 'Pastries', 50],
            ['PST-005', 'Chicken Sandwich', 'Pastries', 130],
            ['CKI-003', 'Nankhatai', 'Cookies', 160],
            ['DRK-003', 'দুধ চা', 'Drinks', 30],
        ];

        foreach ($catalog as [$sku, $name, $category, $price]) {
            $product = Product::query()->firstOrCreate(['sku' => $sku], [
                'category_id' => Category::query()->firstOrCreate(['name' => $category])->getKey(),
                'name' => $name,
                'is_active' => true,
            ]);

            foreach (Branch::query()->whereIn('code', ['BR01', 'BR02'])->get() as $branch) {
                ProductBranchPrice::query()->firstOrCreate(
                    ['branch_id' => $branch->getKey(), 'product_id' => $product->getKey()],
                    ['price' => number_format($price, 2, '.', ''), 'currency_code' => $tenant->currency_code],
                );
            }
        }
    }

    /** Fills in what is still empty and leaves everything that was already set. */
    private function settings(Branch $branch): void
    {
        $first = $branch->code === 'BR01';

        if (! $branch->settings->exists) {
            $branch->settings->fill([
                'address' => $first ? 'Sadar Road, Barishal' : 'Road 27, Dhanmondi, Dhaka',
                // Not real numbers.
                'phone' => $first ? '01700000001' : '01700000002',
                'opening_hours' => '8:00 AM – 10:00 PM',
                'receipt_footer' => $first ? 'ধন্যবাদ, আবার আসবেন!' : 'Thank you, see you again!',
                'receipt_language' => $first ? 'both' : 'en',
            ])->save();
        }
        foreach ([
            'cash' => [true, null],
            'card' => [true, null],
            'bkash' => [true, '01700000001'],
            'nagad' => [true, '01700000001'],
            'rocket' => [false, null],
        ] as $code => [$isActive, $walletNumber]) {
            $methodId = DB::table('payment_methods')->where('tenant_id', $branch->tenant_id)->where('code', $code)->value('id');
            DB::table('branch_payment_methods')->updateOrInsert(
                ['branch_id' => $branch->id, 'payment_method_id' => $methodId],
                ['is_active' => $isActive, 'wallet_number_override' => $walletNumber, 'updated_at' => now(), 'created_at' => now()],
            );
        }

        $zones = $first
            ? ['Sadar Road' => 40, 'Nathullabad' => 60, 'Rupatali' => 80]
            : ['Dhanmondi' => 50, 'Mohammadpur' => 70, 'Mirpur' => 100, 'Uttara' => 130];

        foreach ($zones as $name => $charge) {
            DeliveryZone::query()->firstOrCreate(
                ['branch_id' => $branch->getKey(), 'name' => $name],
                ['charge' => number_format($charge, 2, '.', '')],
            );
        }

        DeliveryPartner::query()->firstOrCreate(
            ['branch_id' => $branch->getKey(), 'driver' => DeliveryDriver::Manual],
            ['is_enabled' => true],
        );
    }

    private function month(Branch $branch, User $cashier): void
    {
        $now = CarbonImmutable::now();
        $today = $now->setTimezone($branch->timezone)->startOfDay();
        $register = $branch->registers()->create(['name' => self::REGISTER]);
        $prices = ProductBranchPrice::query()->where('branch_id', $branch->getKey())
            ->whereRelation('product', 'is_active', true)->with('product')->get();
        $choices = $prices->flatMap(fn (ProductBranchPrice $price): array => array_fill(
            0,
            self::POPULAR[$price->product->sku] ?? ((float) $price->price > 1000 ? 1 : 3),
            $price,
        ))->all();

        for ($ago = self::DAYS; $ago >= 0; $ago--) {
            $day = $today->subDays($ago);
            $opens = $ago === 0 ? $day->addMinutes(5) : $day->addHours(8);
            $ends = $ago === 0 ? $now : $day->addHours(22);

            if ($ends->lessThanOrEqualTo($opens->addMinutes(10))) {
                continue;
            }

            $this->travel($opens);
            $shift = $this->openShift->handle($cashier, $register->getKey(), 200000);
            // Fridays and Saturdays are busier.
            $count = $ago === 0 ? 9 : mt_rand(9, 15) + ($day->isFriday() || $day->isSaturday() ? 6 : 0);
            $times = [];

            for ($i = 0; $i < $count; $i++) {
                $times[] = mt_rand(5, (int) $opens->diffInMinutes($ends) - 2);
            }

            sort($times);

            foreach ($times as $index => $minute) {
                $this->travel($opens->addMinutes($minute)->addSeconds($index));
                $this->sell($cashier, $choices);
            }

            if ($ago === 0) {
                continue; // Today's shift stays open, so the cashier can go on selling.
            }

            $this->travel($ends);

            if ($ago % 3 === 0) {
                $this->recordMovement->handle($shift, $cashier, CashMovementType::CashOut, mt_rand(2, 9) * 5000, Arr::random(['Milk and eggs', 'Cleaning supplies', 'Van fare']));
            }

            if ($ago % 8 === 0) {
                $this->recordMovement->handle($shift, $cashier, CashMovementType::CashIn, 100000, 'Change from the bank');
            }

            // Now and then the drawer is a little short or over.
            $difference = $ago % 7 === 4 ? Arr::random([-5000, -2000, 1000]) : 0;
            $this->closeShift->handle(
                $shift,
                $cashier,
                $this->totals->expectedCash($shift) + $difference,
                $difference === 0 ? null : 'Counted twice. Probably wrong change.',
            );
        }
    }

    /** @param  list<ProductBranchPrice>  $choices */
    private function sell(User $cashier, array $choices): void
    {
        $items = [];
        $subtotal = 0;

        for ($lines = mt_rand(1, 4); $lines > 0; $lines--) {
            $price = $choices[mt_rand(0, count($choices) - 1)];
            $quantity = (float) $price->price > 500 ? 1 : mt_rand(1, 4);
            $items[] = ['product_id' => $price->product_id, 'quantity' => $quantity];
            $subtotal += (int) round((float) $price->price * 100) * $quantity;
        }

        $roll = mt_rand(1, 100);
        $method = match (true) {
            $roll <= 62 => 'cash',
            $roll <= 82 => 'bkash',
            $roll <= 92 => 'nagad',
            default => 'card',
        };
        $discount = $subtotal >= 50000 && mt_rand(1, 5) === 1 ? (int) round($subtotal * 0.05 / 1000) * 1000 : 0;

        // No phone numbers: a text message must never reach a stranger.
        $this->checkout->handle(
            $cashier,
            $items,
            $discount,
            // Far enough above any VAT, rounded up to whole 500 taka notes.
            (int) ceil($subtotal * 1.3 / 50000) * 50000,
            $this->context,
            $method,
            in_array($method, ['bkash', 'nagad'], true) ? strtoupper(Str::random(10)) : null,
            in_array($method, ['bkash', 'nagad'], true) ? '8801700000001' : null,
            mt_rand(1, 6) === 1 ? self::CUSTOMERS[mt_rand(0, count(self::CUSTOMERS) - 1)] : null,
        );
    }

    private function travel(CarbonImmutable $moment): void
    {
        Carbon::setTestNow($moment);
        CarbonImmutable::setTestNow($moment);
    }
}
