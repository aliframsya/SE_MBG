<?php

namespace Database\Seeders;


use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OperationalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $items = [
            [
                'kode' => 'BOP001',
                'nama' => 'Beli Gas 50 kg',
                'harga_default' => 950000,
            ],
            [
                'kode' => 'BOP002',
                'nama' => 'Beli Sabun 1 liter',
                'harga_default' => 9500,
            ],
            [
                'kode' => 'BOP003',
                'nama' => 'Beli Tisu 1 pack',
                'harga_default' => 10000,
            ],
            [
                'kode' => 'BOP004',
                'nama' => 'Beli Kertas 1 rim',
                'harga_default' => 50000,
            ],
        ];

        foreach ($items as $item) {
            DB::table('operationals')->updateOrInsert(
                ['kode' => $item['kode']],
                array_merge($item, ['created_at' => now(), 'updated_at' => now()])
            );
        }
    }
}
