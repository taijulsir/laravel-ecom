<?php

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Tests\TestCase;

class ProductSearchTest extends TestCase
{
    use DatabaseTruncation;

    protected function tearDown(): void
    {
        Product::query()->delete();
        Category::query()->delete();

        parent::tearDown();
    }

    public function test_full_text_search_handles_operators_short_words_stopwords_and_wildcards(): void
    {
        $this->product('Wireless Headphones', 'HP-100', 'Over ear audio.');
        $this->product('Wireless Keyboard', 'KB-200', 'Mechanical switches.');
        $this->product('4K TV', 'TV-4', 'A screen for the lounge.');
        $this->product('Cotton 100% Shirt', 'SH-1', 'Soft.');

        $this->assertSearch('wireless', ['Wireless Headphones', 'Wireless Keyboard']);
        $this->assertSearch('wireless headph', ['Wireless Headphones']);
        $this->assertSearch('+wireless -keyboard', ['Wireless Keyboard']);
        $this->assertSearch('"wireless* (keyboard)~@', ['Wireless Keyboard']);
        $this->assertSearch('the keyboard', ['Wireless Keyboard']);
        $this->assertSearch('tv', ['4K TV']);
        $this->assertSearch('4k screen', ['4K TV']);
        $this->assertSearch('for the', ['4K TV']);
        $this->assertSearch('KB-200', ['Wireless Keyboard']);
        $this->assertSearch('%', ['Cotton 100% Shirt']);
        $this->assertSearch('_', []);
        $this->assertSearch('nothing', []);
    }

    private function assertSearch(string $term, array $expected): void
    {
        $names = $this->getJson('/api/v1/products?sort=name&q='.urlencode($term))->assertOk()->json('data.*.name');

        $this->assertEqualsCanonicalizing($expected, $names, "Search for [{$term}]");
    }

    private function product(string $name, string $sku, string $description): void
    {
        Product::factory()->create(['name' => $name, 'slug' => $sku, 'sku' => $sku, 'description' => $description]);
    }
}
