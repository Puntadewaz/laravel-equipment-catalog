<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed equipment categories. Idempotent: safe to run repeatedly.
     */
    public function run(): void
    {
        foreach (['Elektronik', 'Furnitur', 'Perlengkapan Kantor'] as $name) {
            Category::query()->firstOrCreate(['name' => $name]);
        }
    }
}
