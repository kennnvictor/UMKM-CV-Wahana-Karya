<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $categories = [
            ['slug' => 'laptop', 'name' => 'Laptop & Notebook'],
            ['slug' => 'desktop', 'name' => 'PC Desktop & AIO'],
            ['slug' => 'networking', 'name' => 'Jaringan & Networking'],
            ['slug' => 'printer', 'name' => 'Printer & Scanner'],
            ['slug' => 'server', 'name' => 'Server & Storage'],
            ['slug' => 'accessories', 'name' => 'Aksesoris & Periferal'],
        ];

        foreach ($categories as $category) {
            Category::query()->updateOrCreate(['slug' => $category['slug']], ['name' => $category['name']]);
        }

        $laptop = Category::query()->where('slug', 'laptop')->firstOrFail();
        Product::query()->updateOrCreate(['sku' => 'DEMO-LAPTOP-001'], [
            'category_id' => $laptop->id,
            'name' => '[DUMMY] Fictional Development Laptop',
            'brand' => 'Example Brand',
            'price' => 1000000,
            'stock' => 1,
            'stock_status' => 'Dummy fixture only',
            'tkdn_status' => null,
            'short_desc' => 'Fictional local development fixture; not CV Wahana Karya data.',
            'description' => 'Clearly fictional product for local development and automated testing only.',
            'specifications' => ['Catatan' => 'Dummy fixture; no real product specifications.'],
            'features' => [],
            'tags' => ['dummy', 'development'],
            'is_active' => true,
        ]);
    }
}
