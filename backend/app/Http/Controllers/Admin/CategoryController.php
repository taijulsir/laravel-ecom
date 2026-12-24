<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Requests\Admin\ListRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Support\Audit;
use App\Support\CatalogCache;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Response as ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index(ListRequest $request): AnonymousResourceCollection
    {
        $query = Category::query()->withCount('products')->orderBy('name');

        if ($request->filled('q')) {
            $query->where('name', 'like', '%'.addcslashes($request->validated('q'), '\\%_').'%');
        }

        return CategoryResource::collection($query->paginate($request->perPage())->withQueryString());
    }

    public function store(CategoryRequest $request): JsonResponse
    {
        $category = DB::transaction(function () use ($request) {
            $category = new Category($request->validated());
            $category->slug = $this->makeSlug($category->name);

            $changes = $category->getDirty();
            $category->save();

            Audit::record('category.created', $category, $changes);
            CatalogCache::invalidate();

            return $category;
        });

        $category->refresh()->loadCount('products');

        return (new CategoryResource($category))->response()->setStatusCode(201);
    }

    public function update(CategoryRequest $request, Category $category): CategoryResource
    {
        DB::transaction(function () use ($request, $category) {
            $category->fill($request->validated());

            $changes = $category->getDirty();
            $category->save();

            if (count($changes) > 0) {
                Audit::record('category.updated', $category, $changes);
                CatalogCache::invalidate();
            }
        });

        return new CategoryResource($category->refresh()->loadCount('products'));
    }

    #[ApiResponse(409, 'Conflict', examples: [new Example(['message' => 'This category still has products.', 'code' => 'conflict'])])]
    public function destroy(Category $category): Response
    {
        DB::transaction(function () use ($category) {
            // The lock stops a product being added to the category while it is deleted.
            $category = Category::query()->lockForUpdate()->findOrFail($category->id);

            abort_if($category->products()->exists(), 409, 'This category still has products.');

            $category->delete();

            Audit::record('category.deleted', $category, ['name' => $category->name]);
            CatalogCache::invalidate();
        });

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

        while (Category::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$number;
            $number++;
        }

        return $slug;
    }
}
