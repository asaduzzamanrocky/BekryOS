<?php

use App\Enums\AuditAction;
use App\Enums\CashMovementType;
use App\Enums\DeliveryDriver;
use App\Enums\SmsDriver;
use App\Enums\SmsTemplate;
use App\Models\Product;
use App\Models\Sale;
use App\Services\TenantContext;
use App\Support\AuditPresenter;
use App\Support\Display;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

it('remembers a signed-in user’s language on every device', function () {
    $owner = demoUser('owner');

    $this->actingAs($owner)->putJson('/language', ['locale' => 'bn'])->assertNoContent();
    expect($owner->fresh()->preferences->locale)->toBe('bn');

    // A new visit without the cookie still gets the saved language.
    $this->actingAs($owner->fresh())->get('/dashboard')
        ->assertSee('<html lang="bn"', false)
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('locale', 'bn')
            ->where('translations.Products', 'পণ্য'));
});

it('keeps a guest’s language in a cookie and shows the login page in it', function () {
    $this->putJson('/language', ['locale' => 'bn'])
        ->assertNoContent()
        ->assertCookie('locale', 'bn');

    $this->withCookie('locale', 'bn')->get('/login')
        ->assertSee('<html lang="bn"', false)
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('workspaces.1.label', 'দোকান 1')
            ->where('translations.Sign in', 'সাইন ইন'));
});

it('ignores languages it does not know', function () {
    $this->putJson('/language', ['locale' => 'fr'])->assertUnprocessable();
    $this->withCookie('locale', '../../etc/passwd')->get('/login')->assertSee('<html lang="en"', false);
});

it('translates validation messages, toasts and API errors', function () {
    $owner = demoUser('owner');
    $owner->preferences->fill(['locale' => 'bn'])->save();

    $this->actingAs($owner)->post('/categories', ['name' => ''])
        ->assertSessionHasErrors(['name' => 'নাম দিতে হবে।']);

    $cashier = demoUser('cashier1');
    $cashier->preferences->fill(['locale' => 'bn'])->save();
    $this->actingAs($cashier)->postJson('/api/v1/pos/sales', [])
        ->assertJsonPath('errors.items.0', 'পণ্য দিতে হবে।');
});

it('opens the POS in Bangla', function () {
    $cashier = demoUser('cashier1');
    $cashier->preferences->fill(['locale' => 'bn', 'bangla_digits' => true])->save();

    $response = $this->actingAs($cashier)->get('/pos')->assertOk();

    expect($response->viewData('config'))
        ->locale->toBe('bn')
        ->banglaDigits->toBeTrue();
});

it('formats money and dates for each language without changing the stored value', function () {
    $sold = CarbonImmutable::parse('2026-12-13 09:05:00', 'UTC');

    expect((new Display('en', false))->money('1250.00', 'BDT'))->toBe('৳ 1,250.00')
        ->and((new Display('bn', true))->money('1250.00', 'BDT'))->toBe('৳ ১,২৫০.০০')
        ->and((new Display('bn', false))->money('-5.50', 'BDT'))->toBe('−৳ 5.50')
        ->and((new Display('en', false))->dateTime($sold, 'Asia/Dhaka'))->toBe('13 Dec 2026, 3:05 PM')
        ->and((new Display('bn', true))->dateTime($sold, 'Asia/Dhaka'))->toBe('১৩ ডিসে ২০২৬, দুপুর ৩:০৫');
});

it('accepts only ASCII numbers from the POS and prints the receipt in the branch language', function () {
    $branch = demoBranch('BR01');
    $cashier = demoUser('cashier1');
    Auth::login($cashier);
    app(TenantContext::class)->set(demoTenant(), $branch);
    $product = Product::query()->whereHas('branchPrices', fn ($query) => $query->where('branch_id', $branch->id))->firstOrFail();

    $this->actingAs($cashier)->postJson('/api/v1/pos/sales', [

        'items' => [['product_id' => $product->id, 'quantity' => '২']],
        'discount_paisa' => 0,
        'cash_tendered_paisa' => 100000,
    ])->assertUnprocessable();

    openCash($cashier, $branch);
    $uuid = $this->actingAs($cashier)->postJson('/api/v1/pos/sales', [
        'items' => [['product_id' => $product->id, 'quantity' => 2]],
        'cash_tendered_paisa' => 10_000_000,
    ])->assertCreated()->json('uuid');

    foreach (['en' => ['Subtotal', null], 'bn' => ['উপমোট', 'Subtotal'], 'both' => ['উপমোট / Subtotal', null]] as $language => [$shown, $hidden]) {
        $this->actingAs(demoUser('manager1'))->put("/settings/branches/{$branch->id}/receipt", [
            'paper_width' => 80, 'receipt_language' => $language, 'show_logo' => true, 'show_vat' => true,
        ])->assertSessionHasNoErrors();
        $response = $this->actingAs($cashier)->getJson("/pos/receipt/{$uuid}")
            ->assertOk()
            ->assertJsonPath('document.title', $language === 'both' ? 'রসিদ / Receipt' : ($language === 'bn' ? 'রসিদ' : 'Receipt'))
            ->assertJsonPath('paper.width', 80)
            ->assertJsonFragment(['label' => $shown]);

        if ($hidden !== null) {
            $response->assertJsonMissing(['label' => $hidden]);
        }
    }

    expect(Sale::query()->sole()->invoice_no)->toMatch('/^[\x20-\x7E]+$/');
});

it('has a Bangla translation for every text in the code', function () {
    $translations = json_decode(file_get_contents(lang_path('bn.json')), true, flags: JSON_THROW_ON_ERROR);
    // Left over from the starter kit and not shown anywhere.
    $unused = ['app-header.tsx', 'nav-footer.tsx', 'auth-card-layout.tsx', 'auth-simple-layout.tsx'];
    $text = "'((?:[^'\\\\]|\\\\.)*)'";
    $missing = [];

    foreach ([resource_path('js'), resource_path('views'), app_path()] as $folder) {
        foreach (File::allFiles($folder) as $file) {
            $path = str_replace('\\', '/', $file->getPathname());

            if (in_array($file->getFilename(), $unused, true) || preg_match('#/js/(actions|routes|wayfinder)/#', $path)) {
                continue;
            }

            $source = $file->getContents();
            preg_match_all("/(?:(?<![\\w.>$])t|__|\\\$label)\\(\\s*{$text}/", $source, $calls);
            preg_match_all("/(?<![\\w.>$])t\\(\\s*[^'()]*\\?\\s*{$text}\\s*:\\s*{$text}/", $source, $choices);
            preg_match_all('/\.layout = \{(.*?)\n\};/s', $source, $layouts);
            preg_match_all("/(?:title|description):\\s*{$text}/", str_contains($path, '/pages/auth/') ? $source : implode("\n", $layouts[1]), $titles);

            foreach ([...$calls[1], ...$choices[1], ...$choices[2], ...$titles[1]] as $key) {
                $key = stripslashes($key);

                if (! isset($translations[$key])) {
                    $missing[] = "{$file->getFilename()}: {$key}";
                }
            }
        }
    }

    foreach ([...CashMovementType::cases(), ...DeliveryDriver::cases(), ...SmsDriver::cases(), ...SmsTemplate::cases(), ...AuditAction::cases()] as $case) {
        if (! isset($translations[$case->text()])) {
            $missing[] = $case->text();
        }

        foreach (DB::table('payment_methods')->where('tenant_id', demoTenant()->id)->get(['name_en', 'name_bn']) as $method) {
            if (! isset($translations[$method->name_en]) || blank($method->name_bn)) {
                $missing[] = $method->name_en;
            }
        }
    }

    foreach ([...AuditAction::GROUPS, ...AuditPresenter::FIELDS, ...AuditPresenter::SUBJECTS] as $text) {
        if (! isset($translations[$text])) {
            $missing[] = $text;
        }
    }

    foreach (SmsTemplate::cases() as $template) {
        if (! isset($translations[$template->hint()])) {
            $missing[] = $template->hint();
        }
    }

    expect(array_values(array_unique($missing)))->toBe([]);
});

it('keeps every placeholder in the Bangla texts', function () {
    $translations = json_decode(file_get_contents(lang_path('bn.json')), true, flags: JSON_THROW_ON_ERROR);

    foreach ($translations as $english => $bangla) {
        preg_match_all('/:[a-z_]+/', $english, $expected);
        preg_match_all('/:[a-z_]+/', $bangla, $actual);
        sort($expected[0]);
        sort($actual[0]);
        expect($actual[0])->toBe($expected[0], "Placeholders differ in \"{$english}\"");
    }
});
