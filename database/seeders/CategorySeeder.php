<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['Roti & Kue', 'Roti, kue, dan pastry dari toko roti.'],
            ['Makanan Berat', 'Nasi, mie, dan hidangan utama.'],
            ['Minuman', 'Kopi, teh, jus, dan minuman lainnya.'],
            ['Camilan', 'Snack dan makanan ringan.'],
            ['Dessert', 'Makanan penutup dan hidangan manis.'],
            ['Buah & Sayur', 'Buah dan sayur segar yang masih layak konsumsi.'],
            ['Lauk Pauk', 'Lauk siap santap.'],
            ['Lainnya', 'Produk makanan dan minuman lainnya.'],
        ];

        foreach ($categories as [$name, $description]) {
            Category::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => $description]
            );
        }
    }
}
