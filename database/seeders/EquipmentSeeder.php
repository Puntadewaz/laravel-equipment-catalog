<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class EquipmentSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed sample equipment. Idempotent: rows are matched on the unique code.
     */
    public function run(): void
    {
        $items = [
            ['code' => 'EQP-001', 'name' => 'Laptop Kerja 14 inci', 'category' => 'Elektronik', 'is_active' => true],
            ['code' => 'EQP-002', 'name' => 'Proyektor Ruang Rapat', 'category' => 'Elektronik', 'is_active' => true],
            ['code' => 'EQP-003', 'name' => 'Printer Laser Hitam Putih', 'category' => 'Elektronik', 'is_active' => false],
            ['code' => 'EQP-004', 'name' => 'Kursi Kerja Ergonomis', 'category' => 'Furnitur', 'is_active' => true],
            ['code' => 'EQP-005', 'name' => 'Meja Rapat 8 Orang', 'category' => 'Furnitur', 'is_active' => true],
            ['code' => 'EQP-006', 'name' => 'Lemari Arsip Besi 4 Laci', 'category' => 'Furnitur', 'is_active' => false],
            ['code' => 'EQP-007', 'name' => 'Stapler Heavy Duty', 'category' => 'Perlengkapan Kantor', 'is_active' => true],
            ['code' => 'EQP-008', 'name' => 'Mesin Penghancur Kertas', 'category' => 'Perlengkapan Kantor', 'is_active' => false],
        ];

        foreach ($items as $item) {
            $category = Category::query()->where('name', $item['category'])->firstOrFail();

            Equipment::query()->updateOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'category_id' => $category->id,
                    'is_active' => $item['is_active'],
                ],
            );
        }
    }
}
