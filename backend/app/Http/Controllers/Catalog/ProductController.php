<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\ProductIndexRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Support\CatalogCache;
use App\Support\ProductSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(ProductIndexRequest $request): JsonResponse
    {
        $filters = array_filter($request->validated(), fn ($value) => $value !== null);

        // The page links contain the host name, so it is part of the cache key.
        $cacheKey = $filters;
        $cacheKey['root'] = $request->root();

        $data = CatalogCache::remember('products', $cacheKey, function () use ($request, $filters) {
            $query = Product::query()->visible()->with(['category', 'images']);

            if (isset($filters['q'])) {
                ProductSearch::apply($query, $filters['q']);
            }

            if (isset($filters['category'])) {
                $query->whereRelation('category', 'slug', $filters['category']);
            }

            if (isset($filters['min_price_cents'])) {
                $query->where('price_cents', '>=', (int) $filters['min_price_cents']);
            }

            if (isset($filters['max_price_cents'])) {
                $query->where('price_cents', '<=', (int) $filters['max_price_cents']);
            }

            if ($request->boolean('in_stock')) {
                $query->where('stock', '>', 0);
            }

            ProductSearch::sort($query, $filters['sort'] ?? 'newest');

            $products = $query->paginate((int) ($filters['per_page'] ?? 12))->appends($filters);

            return ProductResource::collection($products)->response($request)->getData(true);
        });

        return response()->json($data);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $data = CatalogCache::remember('product', ['slug' => $slug], function () use ($request, $slug) {
            $product = Product::query()->visible()->with(['category', 'images'])->where('slug', $slug)->firstOrFail();

            return ['data' => (new ProductResource($product))->resolve($request)];
        });

        return response()->json($data);
    }
}
