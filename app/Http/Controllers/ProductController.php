<?php

namespace App\Http\Controllers;

use App\Actions\Catalog\SaveProduct;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(TenantContext $context): Response
    {
        $branchIds = $context->branchIds();

        return Inertia::render('products/index', [
            'products' => fn () => Product::query()
                ->with('category')
                ->with(['branchPrices' => fn (HasMany $query) => $query
                    ->whereIn('branch_id', $branchIds)])
                ->orderBy('name')
                ->paginate(20)
                ->through(fn (Product $product): array => [
                    'id' => $product->getKey(),
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'image_url' => $product->image_url,
                    'is_active' => $product->is_active,
                    'category_id' => $product->category_id,
                    'category' => $product->category->name,
                    'prices' => (object) $product->branchPrices
                        ->pluck('price', 'branch_id')
                        ->all(),
                ]),
            'categories' => fn () => Category::query()->orderBy('name')->get(['id', 'name']),
            'priceBranches' => fn () => $context->branches()
                ->map(fn (Branch $branch): array => $branch->only(['id', 'name']))
                ->values(),
        ]);
    }

    public function store(Request $request, TenantContext $context, SaveProduct $saveProduct): RedirectResponse
    {
        $validated = $request->validate($this->rules($context), [], $this->priceNames($context));
        $saveProduct->handle(null, $this->productData($validated, $context), $context);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Product added')]);

        return back(fallback: route('products.index'));
    }

    public function update(
        Request $request,
        TenantContext $context,
        SaveProduct $saveProduct,
        Product $product,
    ): RedirectResponse {
        $validated = $request->validate($this->rules($context, $product), [], $this->priceNames($context));
        $saveProduct->handle($product, $this->productData($validated, $context), $context);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Product updated')]);

        return back(fallback: route('products.index'));
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Product deleted')]);

        return to_route('products.index');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(TenantContext $context, ?Product $product = null): array
    {
        $tenantId = $context->tenantOrFail()->getKey();
        $price = ['numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'];

        // With one active branch there is one price. In the all branches view each
        // branch has its own, and an empty price means it is not sold there.
        $priceRules = $context->branch() !== null
            ? ['price' => ['required', ...$price]]
            : [
                'prices' => ['required', 'array'],
                ...array_fill_keys(
                    array_map(fn (int $id): string => "prices.{$id}", $context->branchIds()),
                    ['present', 'nullable', ...$price],
                ),
            ];

        return [
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('tenant_id', $tenantId),
            ],
            'sku' => [
                'required',
                'string',
                'max:64',
                Rule::unique('products', 'sku')
                    ->where('tenant_id', $tenantId)
                    ->ignore($product?->getKey()),
            ],
            'name' => ['required', 'string', 'max:150'],
            'image_url' => ['nullable', 'url', 'max:2048'],
            'is_active' => ['required', 'boolean'],
            ...$priceRules,
        ];
    }

    /**
     * Readable names for the per-branch price fields in validation messages.
     *
     * @return array<string, string>
     */
    private function priceNames(TenantContext $context): array
    {
        return $context->branches()
            ->mapWithKeys(fn (Branch $branch): array => ["prices.{$branch->id}" => __(':branch price', ['branch' => $branch->name])])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{category_id: int, sku: string, name: string, image_url: string|null, is_active: bool, prices: array<int, string|null>}
     */
    private function productData(array $validated, TenantContext $context): array
    {
        $prices = [];

        // Only branches in the current context are read, so a price sent for any
        // other branch is ignored.
        foreach ($context->branchIds() as $branchId) {
            $price = $context->branch() !== null
                ? $validated['price']
                : $validated['prices'][$branchId];
            $prices[$branchId] = $price === null ? null : (string) $price;
        }

        return [
            'category_id' => (int) $validated['category_id'],
            'sku' => $validated['sku'],
            'name' => $validated['name'],
            'image_url' => $validated['image_url'] ?? null,
            'is_active' => (bool) $validated['is_active'],
            'prices' => $prices,
        ];
    }
}
