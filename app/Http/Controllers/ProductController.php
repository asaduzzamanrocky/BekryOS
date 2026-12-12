<?php

namespace App\Http\Controllers;

use App\Actions\Catalog\SaveProduct;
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
        $branch = $context->branchOrFail();

        return Inertia::render('products/index', [
            'products' => Product::query()
                ->with('category')
                ->with(['branchPrices' => fn (HasMany $query) => $query
                    ->where('branch_id', $branch->getKey())])
                ->orderBy('name')
                ->paginate(20)
                ->through(fn (Product $product): array => [
                    'id' => $product->getKey(),
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'image_url' => $product->image_url,
                    'is_active' => $product->is_active,
                    'category' => $product->category->name,
                    'price' => $product->branchPrices->first()?->price,
                ]),
        ]);
    }

    public function create(TenantContext $context): Response
    {
        return Inertia::render('products/form', [
            'product' => null,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'branchName' => $context->branchOrFail()->name,
        ]);
    }

    public function store(Request $request, TenantContext $context, SaveProduct $saveProduct): RedirectResponse
    {
        $validated = $request->validate($this->rules($context));
        $saveProduct->handle(null, $this->productData($validated), $context);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Product created.']);

        return to_route('products.index');
    }

    public function edit(Product $product, TenantContext $context): Response
    {
        $branch = $context->branchOrFail();

        return Inertia::render('products/form', [
            'product' => [
                'id' => $product->getKey(),
                'category_id' => $product->category_id,
                'name' => $product->name,
                'sku' => $product->sku,
                'image_url' => $product->image_url,
                'is_active' => $product->is_active,
                'price' => $product->branchPrices()
                    ->where('branch_id', $branch->getKey())
                    ->value('price'),
            ],
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'branchName' => $branch->name,
        ]);
    }

    public function update(
        Request $request,
        TenantContext $context,
        SaveProduct $saveProduct,
        Product $product,
    ): RedirectResponse {
        $validated = $request->validate($this->rules($context, $product));
        $saveProduct->handle($product, $this->productData($validated), $context);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Product updated.']);

        return to_route('products.index');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Product deleted.']);

        return to_route('products.index');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(TenantContext $context, ?Product $product = null): array
    {
        $tenantId = $context->tenantOrFail()->getKey();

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
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{category_id: int, sku: string, name: string, image_url: string|null, is_active: bool, price: string}
     */
    private function productData(array $validated): array
    {
        return [
            'category_id' => (int) $validated['category_id'],
            'sku' => $validated['sku'],
            'name' => $validated['name'],
            'image_url' => $validated['image_url'] ?? null,
            'is_active' => (bool) $validated['is_active'],
            'price' => (string) $validated['price'],
        ];
    }
}
