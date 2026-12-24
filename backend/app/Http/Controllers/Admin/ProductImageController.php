<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductImageRequest;
use App\Http\Resources\AdminProductResource;
use App\Models\Product;
use App\Models\ProductImage;
use App\Support\Audit;
use App\Support\CatalogCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ProductImageController extends Controller
{
    public function store(ProductImageRequest $request, Product $product): JsonResponse
    {
        $path = $request->file('image')->store('products/'.$product->id, 'public');

        if ($path === false) {
            throw new RuntimeException('The image could not be stored.');
        }

        try {
            DB::transaction(function () use ($product, $path) {
                // The lock keeps two uploads from getting the same position.
                Product::query()->lockForUpdate()->findOrFail($product->id);

                $image = $product->images()->create([
                    'path' => $path,
                    'position' => (int) $product->images()->max('position') + 1,
                ]);

                Audit::record('product.image_added', $product, ['image_id' => $image->getKey()]);
                CatalogCache::invalidate();
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);

            throw $exception;
        }

        $product->load(['category', 'images']);

        return (new AdminProductResource($product))->response()->setStatusCode(201);
    }

    public function destroy(Product $product, ProductImage $image): Response
    {
        DB::transaction(function () use ($product, $image) {
            $image->delete();

            Audit::record('product.image_deleted', $product, ['image_id' => $image->getKey()]);
            CatalogCache::invalidate();
        });

        Storage::disk('public')->delete($image->path);

        return response()->noContent();
    }
}
