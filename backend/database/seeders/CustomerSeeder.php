<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $customers = [
            [
                'customer_code' => 'CST-0001', 'name' => 'Siti Nurhaliza',
                'phone' => '081234567890', 'whatsapp' => '081234567890',
                'email' => 'siti@example.com', 'address' => 'Jl. Melati No. 12, Jakarta', 'gender' => 'P',
                'lingkar_dada' => 88, 'lingkar_perut' => 76, 'lingkar_lengan' => 28, 'lingkar_ketiak' => 40,
                'tinggi_badan' => 165, 'berat_badan' => 55, 'panjang_badan' => 92, 'panjang_lengan' => 58,
            ],
            [
                'customer_code' => 'CST-0002', 'name' => 'Dewi Anggraini',
                'phone' => '081298765432', 'whatsapp' => '081298765432',
                'email' => 'dewi@example.com', 'address' => 'Jl. Mawar No. 5, Bandung', 'gender' => 'P',
                'lingkar_dada' => 92, 'lingkar_perut' => 80, 'lingkar_lengan' => 30, 'lingkar_ketiak' => 42,
                'tinggi_badan' => 160, 'berat_badan' => 60, 'panjang_badan' => 90, 'panjang_lengan' => 56,
            ],
            [
                'customer_code' => 'CST-0003', 'name' => 'Rina Wulandari',
                'phone' => '081377788899', 'whatsapp' => '081377788899',
                'email' => 'rina@example.com', 'address' => 'Jl. Kenanga No. 8, Surabaya', 'gender' => 'P',
                'lingkar_dada' => 85, 'lingkar_perut' => 72, 'lingkar_lengan' => 27, 'lingkar_ketiak' => 38,
                'tinggi_badan' => 168, 'berat_badan' => 52, 'panjang_badan' => 94, 'panjang_lengan' => 60,
            ],
        ];

        foreach ($customers as $customer) {
            Customer::firstOrCreate(['customer_code' => $customer['customer_code']], $customer);
        }
    }
}
