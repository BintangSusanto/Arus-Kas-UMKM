<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use App\Models\CashAccount;
use App\Models\Transaction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoTransactionSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local')) {
            throw new \RuntimeException('Seeder khusus pengujian lokal.');
        }

        $admin = User::where('email', 'admin@ruangkas.test')
            ->where('role', 'admin')
            ->firstOrFail();

        $cashAccount = CashAccount::where('name', 'Kas Tunai')
            ->firstOrFail();

        $transactions = [
            [
                'date' => '2027-01-01',
                'category' => 'Penjualan Produk',
                'type' => 'income',
                'amount' => 500000,
                'description' => '[DEMO] Penjualan produk pertama',
            ],
            [
                'date' => '2027-01-01',
                'category' => 'Pembelian Bahan',
                'type' => 'expense',
                'amount' => 400000,
                'description' => '[DEMO] Pembelian bahan baku',
            ],
            [
                'date' => '2027-01-02',
                'category' => 'Penjualan Produk',
                'type' => 'income',
                'amount' => 300000,
                'description' => '[DEMO] Penjualan produk kedua',
            ],
            [
                'date' => '2027-01-02',
                'category' => 'Biaya Operasional',
                'type' => 'expense',
                'amount' => 200000,
                'description' => '[DEMO] Pembayaran operasional',
            ],
        ];

        DB::transaction(function () use (
            $transactions, $admin, $cashAccount
        ) {
            foreach ($transactions as $data) {
                $category = Category::where('name', $data['category'])
                    ->where('type', $data['type'])
                    ->firstOrFail();

                $transaction = Transaction::firstOrNew([
                    'description' => $data['description'],
                ]);

                if ($transaction->exists) {
                    continue;
                }

                $transaction->transaction_date = $data['date'];
                $transaction->type = $data['type'];
                $transaction->amount = $data['amount'];

                $transaction->user()->associate($admin);
                $transaction->category()->associate($category);
                $transaction->cashAccount()->associate($cashAccount);

                $transaction->save();
            }
        });
    }
}