<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CashAccount;
use Illuminate\Database\Seeder;

class FinanceMasterSeeder extends Seeder
{
    public function run(): void
    {
        // Kategori pemasukan
        Category::firstOrCreate([
            'name' => 'Penjualan Produk',
            'type' => 'income',
        ]);

        Category::firstOrCreate([
            'name' => 'Pendapatan Lainnya',
            'type' => 'income',
        ]);

        // Kategori pengeluaran
        Category::firstOrCreate([
            'name' => 'Pembelian Bahan',
            'type' => 'expense',
        ]);

        Category::firstOrCreate([
            'name' => 'Biaya Operasional',
            'type' => 'expense',
        ]);

        Category::firstOrCreate([
            'name' => 'Transportasi',
            'type' => 'expense',
        ]);

        // Akun kas tunai
        CashAccount::firstOrCreate(
            ['name' => 'Kas Tunai'],
            [
                'opening_balance' => 500000,
                'opening_date' => '2027-01-01',
            ]
        );

        // Akun rekening bank
        CashAccount::firstOrCreate(
            ['name' => 'Rekening Bank'],
            [
                'opening_balance' => 0,
                'opening_date' => '2027-01-01',
            ]
        );
    }
}