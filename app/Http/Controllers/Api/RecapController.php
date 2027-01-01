<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\CashAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

class RecapController extends Controller
{
    // Ringkasan arus kas
    public function index(Request $request)
    {
        $period = $this->validatePeriod($request);

        $start = $period['start_date'];
        $end = $period['end_date'];

        return DB::transaction(function () use ($start, $end) {

            // Transaksi sebelum periode
            $previous = $this->totals(
                Transaction::where('transaction_date', '<', $start)
            );

            // Saldo awal periode
            $opening = $this->money(
                CashAccount::where('opening_date', '<=', $start)
                    ->sum('opening_balance')
            )
                ->plus($previous['income'])
                ->minus($previous['expense']);

            // Saldo awal akun yang dibuat selama periode
            $newOpening = $this->money(
                CashAccount::where('opening_date', '>', $start)
                    ->where('opening_date', '<=', $end)
                    ->sum('opening_balance')
            );

            // Pemasukan dan pengeluaran dalam periode
            $current = $this->totals(
                Transaction::whereBetween(
                    'transaction_date',
                    [$start, $end]
                )
            );

            // Arus kas bersih
            $net = $current['income']
                ->minus($current['expense']);

            // Saldo akhir
            $closing = $opening
                ->plus($net)
                ->plus($newOpening);

            return response()->json([
                'data' => [
                    'start_date' => $start,
                    'end_date' => $end,
                    'saldo_awal' => (string) $opening,
                    'total_pemasukan' => (string) $current['income'],
                    'total_pengeluaran' => (string) $current['expense'],
                    'arus_kas_bersih' => (string) $net,
                    'saldo_awal_akun_baru' => (string) $newOpening,
                    'saldo_akhir' => (string) $closing,
                ],
            ]);
        });
    }

    // Rekap pemasukan dan pengeluaran per kategori
    public function categories(Request $request)
    {
        $period = $this->validatePeriod($request);

        $rows = DB::table('transactions')
            ->join(
                'categories',
                'categories.id',
                '=',
                'transactions.category_id'
            )
            ->whereBetween('transactions.transaction_date', [
                $period['start_date'],
                $period['end_date'],
            ])
            ->select(
                'categories.id as category_id',
                'categories.name',
                'transactions.type'
            )
            ->selectRaw(
                'SUM(transactions.amount) AS total,
                 COUNT(*) AS jumlah_transaksi'
            )
            ->groupBy(
                'categories.id',
                'categories.name',
                'transactions.type'
            )
            ->orderBy('transactions.type')
            ->orderBy('categories.name')
            ->get();

        $data = $rows->map(function ($row) {
            return [
                'category_id' => (int) $row->category_id,
                'name' => $row->name,
                'type' => $row->type,
                'total' => (string) $this->money($row->total),
                'jumlah_transaksi' => (int) $row->jumlah_transaksi,
            ];
        });

        return response()->json([
            'data' => $data,
        ]);
    }

    // Rekap tren harian atau bulanan
    public function trends(Request $request)
    {
        $period = $this->validatePeriod($request);

        $options = $request->validate([
            'group_by' => 'nullable|in:day,month',
        ]);

        $group = $options['group_by'] ?? 'day';

        $expression = $group === 'month'
            ? 'SUBSTR(transaction_date, 1, 7)'
            : 'SUBSTR(transaction_date, 1, 10)';

        $rows = DB::table('transactions')
            ->whereBetween('transaction_date', [
                $period['start_date'],
                $period['end_date'],
            ])
            ->selectRaw("$expression AS periode")
            ->selectRaw("
                SUM(CASE
                    WHEN type = 'income' THEN amount
                    ELSE 0
                END) AS pemasukan,

                SUM(CASE
                    WHEN type = 'expense' THEN amount
                    ELSE 0
                END) AS pengeluaran
            ")
            ->groupByRaw($expression)
            ->orderBy('periode')
            ->get();

        $data = $rows->map(function ($row) {
            $income = $this->money($row->pemasukan);
            $expense = $this->money($row->pengeluaran);

            return [
                'periode' => $row->periode,
                'total_pemasukan' => (string) $income,
                'total_pengeluaran' => (string) $expense,
                'arus_kas_bersih' => (string) $income->minus($expense),
            ];
        });

        return response()->json([
            'data' => $data,
        ]);
    }

    // Validasi periode laporan
    private function validatePeriod(Request $request): array
    {
        return $request->validate([
            'start_date' => 'required|date_format:Y-m-d',
            'end_date' => 'required|date_format:Y-m-d|after_or_equal:start_date',
        ]);
    }

    // Menghitung total pemasukan dan pengeluaran
    private function totals($query): array
    {
        $row = $query->selectRaw("
            COALESCE(SUM(CASE
                WHEN type = 'income' THEN amount
                ELSE 0
            END), 0) AS total_income,

            COALESCE(SUM(CASE
                WHEN type = 'expense' THEN amount
                ELSE 0
            END), 0) AS total_expense
        ")->first();

        return [
            'income' => $this->money($row->total_income),
            'expense' => $this->money($row->total_expense),
        ];
    }

    // Menjaga ketepatan nominal desimal
    private function money($value): BigDecimal
    {
        return BigDecimal::of((string) ($value ?? 0))
            ->toScale(2, RoundingMode::HalfUp);
    }
}