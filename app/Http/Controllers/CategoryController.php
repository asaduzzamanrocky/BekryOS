<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('categories/index', [
            'categories' => Category::query()
                ->withCount('products')
                ->orderBy('name')
                ->paginate(20),
        ]);
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('categories', 'name')->where(
                    'tenant_id',
                    $context->tenantOrFail()->getKey(),
                ),
            ],
        ]);

        Category::create(['name' => $validated['name']]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category added')]);

        return back(fallback: route('categories.index'));
    }

    public function update(Request $request, TenantContext $context, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('categories', 'name')
                    ->where('tenant_id', $context->tenantOrFail()->getKey())
                    ->ignore($category->getKey()),
            ],
        ]);

        $category->update(['name' => $validated['name']]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category updated')]);

        return back(fallback: route('categories.index'));
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return back()->withErrors([
                'category' => __('Move or remove this category’s products before deleting it.'),
            ]);
        }

        $category->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category deleted')]);

        return to_route('categories.index');
    }
}
