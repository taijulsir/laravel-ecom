<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductIndexRequest;
use App\Http\Requests\Admin\ProductRequest;
use App\Http\Resources\AdminProductResource;
use App\Jobs\NotifyLowStock;
use App\Models\Product;
use App\Support\Audit;
use App\Support\CatalogCache;
use App\Support\ProductSearch;
use Dedoc\Scramble\Attributes\Response as ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(ProductIndexRequest $request): AnonymousResourceCollection
    {
        $query = Product::query()->with(['category', 'images']);

        if ($request->filled('q')) {
            ProductSearch::apply($query, $request->validated('q'));
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->validated('status'));
        }

        ProductSearch::sort($query, $request->validated('sort') ?? 'newest');

        return AdminProductResource::collection($query->paginate($request->perPage())->withQueryString());
    }

    public function show(Product $product): AdminProductResource
    {
        return new AdminProductResource($product->load(['category', 'images']));
    }

    public function store(ProductRequest $request): JsonResponse
    {
        $product = DB::transaction(function () use ($request) {
            $product = new Product($request->validated());
            $product->slug = $this->makeSlug($product->name);
            $product->price_cents ??= 0;
            $this->checkPublishedPrice($product);

            $changes = $this->changes($product);
            $product->save();

            Audit::record('product.created', $product, $changes);
            CatalogCache::invalidate();

            return $product;
        });

        $product->refresh()->load(['category', 'images']);

        return (new AdminProductResource($product))->response()->setStatusCode(201);
    }

    #[ApiResponse(409, 'Stock changed since the form was loaded.')]
    public function update(ProductRequest $request, Product $product): AdminProductResource
    {
        $product = DB::transaction(function () use ($request, $product) {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);

            if ($request->has(['stock', 'expected_stock']) && $request->integer('expected_stock') !== $product->stock) {
                abort(409, "Stock changed to {$product->stock} while you were editing. Reload and try again.");
            }

            $product->fill($request->safe()->except('expected_stock'));
            $this->checkPublishedPrice($product);

            $changes = $this->changes($product);

            if ($product->isDirty(['stock', 'low_stock_threshold']) && $product->stock > $product->low_stock_threshold) {
                $product->low_stock_notified_at = null;
            }

            $product->save();

            if (count($changes) > 0) {
                Audit::record('product.updated', $product, $changes);
                CatalogCache::invalidate();
            }

            return $product;
        });

        if ($product->wasChanged(['stock', 'low_stock_threshold']) && $product->stock <= $product->low_stock_threshold) {
            NotifyLowStock::dispatch($product->id);
        }

        return new AdminProductResource($product->refresh()->load(['category', 'images']));
    }

    public function destroy(Product $product): Response
    {
        $imagePaths = $product->images()->pluck('path')->all();

        DB::transaction(function () use ($product) {
            $product->delete();

            Audit::record('product.deleted', $product, ['sku' => $product->sku, 'name' => $product->name]);
            CatalogCache::invalidate();
        });

        Storage::disk('public')->delete($imagePaths);

        return response()->noContent();
    }

    private function makeSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name), 120, '');

        if ($base === '') {
            $base = Str::lower(Str::random(8));
        }

        $slug = $base;
        $number = 2;

        while (Product::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$number;
            $number++;
        }

        return $slug;
    }

    private function checkPublishedPrice(Product $product): void
    {
        if ($product->status === ProductStatus::Published && $product->price_cents <= 0) {
            throw ValidationException::withMessages(['price_cents' => 'A published product needs a price above zero.']);
        }
    }

    private function changes(Product $product): array
    {
        $changes = [];

        foreach ($product->getDirty() as $field => $value) {
            $changes[$field] = ['from' => $product->getRawOriginal($field), 'to' => $value];
        }

        return $changes;
    }
}
