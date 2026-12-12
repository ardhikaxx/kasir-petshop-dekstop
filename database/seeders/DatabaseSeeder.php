<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Setting;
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
        // 1. Initial Store Settings
        $defaultSettings = [
            'store_name' => 'Aurora Vetcare',
            'store_phone' => '0812-3456-7890',
            'store_email' => 'info@petcareshop.local',
            'receipt_footer' => "Terima kasih atas kunjungan Anda!\nKesehatan & kebahagiaan anabul adalah prioritas kami.",
            'receipt_paper_size' => '58mm',
            'thermal_printer_mode' => 'browser',
            'thermal_printer_name' => '',
            'thermal_printer_host' => '',
            'thermal_printer_port' => '9100',
            'thermal_auto_cut' => '1',
            'thermal_open_drawer' => '0',
            'tax_enabled' => '0',
            'tax_percentage' => '0',
            'currency' => 'Rp',
            'timezone' => 'Asia/Jakarta',
            'default_min_stock' => '5',
            'initial_capital' => '0',
        ];

        foreach ($defaultSettings as $key => $value) {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        // 2. Initial Categories (helper master data; products, services, and transactions start empty)
        $categories = [
            ['name' => 'Kucing', 'slug' => 'kucing', 'type' => 'product', 'description' => 'Perlengkapan, pakan, & kebutuhan kucing'],
            ['name' => 'Anjing', 'slug' => 'anjing', 'type' => 'product', 'description' => 'Perlengkapan, pakan, & kebutuhan anjing'],
            ['name' => 'Burung', 'slug' => 'burung', 'type' => 'product', 'description' => 'Pakan & perlengkapan burung'],
            ['name' => 'Ikan & Akuarium', 'slug' => 'ikan', 'type' => 'product', 'description' => 'Pakan ikan & aksesoris akuarium'],
            ['name' => 'Hewan Kecil & Kelinci', 'slug' => 'hewan-kecil', 'type' => 'product', 'description' => 'Kebutuhan hamster, kelinci, guinea pig'],
            ['name' => 'Makanan Hewan', 'slug' => 'makanan-hewan', 'type' => 'product', 'description' => 'Dry food, wet food, treat & snack'],
            ['name' => 'Obat & Vitamin', 'slug' => 'obat-vitamin', 'type' => 'product', 'description' => 'Vitamin bulu, obat kutu, obat cacing, suplemen'],
            ['name' => 'Pasir & Kebersihan', 'slug' => 'pasir-kebersihan', 'type' => 'product', 'description' => 'Pasir gumpal, tofu cat litter, shampo & spray'],
            ['name' => 'Aksesori & Mainan', 'slug' => 'aksesori-mainan', 'type' => 'product', 'description' => 'Kalung, tali harness, mainan gigit, scratcher'],
            ['name' => 'Kandang & Tas Hewan', 'slug' => 'kandang-tas', 'type' => 'product', 'description' => 'Kandang lipat, pet cargo, kasur hewan'],
            ['name' => 'Layanan & Grooming', 'slug' => 'layanan-grooming', 'type' => 'service', 'description' => 'Layanan mandi, potong kuku, salon hewan'],
            ['name' => 'Penitipan & Pet Hotel', 'slug' => 'penitipan-pet-hotel', 'type' => 'service', 'description' => 'Penitipan harian hewan kesayangan'],
        ];

        foreach ($categories as $cat) {
            Category::query()->updateOrCreate(
                ['slug' => $cat['slug']],
                $cat
            );
        }
    }
}
