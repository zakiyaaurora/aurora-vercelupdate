<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Setting::firstOrCreate(
            ['key' => 'store'],
            ['value' => [
                'name' => 'AURORA SEWA KEBAYA',
                'address' => '',
                'phone' => '',
                'email' => '',
                'tax_percent' => 0,
                'terms' => 'Barang yang telah disewa menjadi tanggung jawab penyewa. Kerusakan/kehilangan dikenakan biaya sesuai ketentuan.',
            ]]
        );
    }
}
