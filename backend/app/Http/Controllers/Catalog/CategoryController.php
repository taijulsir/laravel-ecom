<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Support\CatalogCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = CatalogCache::remember('categories', [], function () use ($request) {
            $categories = Category::query()
                ->where('is_active', true)
                ->withCount(['products' => fn ($query) => $query->visible()])
                ->orderBy('name')
                ->get();

            return ['data' => CategoryResource::collection($categories)->resolve($request)];
        });

        return response()->json($data);
    }
}
