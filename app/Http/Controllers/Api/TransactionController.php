<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Category;
use App\Models\CashAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    private const RELATIONS = [
        'user:id,name',
        'category:id,name,type',
        'cashAccount:id,name',
    ];

    // Menampilkan daftar transaksi
    public function index(Request $request)
    {
        $endDateRules = 'nullable|date_format:Y-m-d';

        if ($request->filled('start_date')) {
            $endDateRules .= '|after_or_equal:start_date';
        }

        $filters = $request->validate([
            'type' => 'nullable|in:income,expense',
            'category_id' => 'nullable|integer|min:1',
            'cash_account_id' => 'nullable|integer|min:1',
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => $endDateRules,
            'search' => 'nullable|string|max:255',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = Transaction::with(self::RELATIONS);

        foreach (['type', 'category_id', 'cash_account_id'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        if (isset($filters['start_date'])) {
            $query->where(
                'transaction_date',
                '>=',
                $filters['start_date']
            );
        }

        if (isset($filters['end_date'])) {
            $query->where(
                'transaction_date',
                '<=',
                $filters['end_date']
            );
        }

        if (isset($filters['search'])) {
            $query->where(
                'description',
                'like',
                '%' . $filters['search'] . '%'
            );
        }

        $transactions = $query
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15);

        return response()->json([
            'data' => $transactions->items(),
            'meta' => [
                'current_page' => $transactions->currentPage(),
                'per_page' => $transactions->perPage(),
                'total' => $transactions->total(),
                'last_page' => $transactions->lastPage(),
            ],
        ]);
    }

    // Menampilkan detail transaksi
    public function show($id)
    {
        $transaction = Transaction::with(self::RELATIONS)
            ->findOrFail($id);

        return response()->json([
            'data' => $transaction,
        ]);
    }

    // Menambahkan transaksi
    public function store(Request $request)
    {
        $data = $this->validatePayload($request);

        return DB::transaction(function () use ($request, $data) {
            $this->validateRelations($data);

            $transaction = new Transaction($data + [
                'description' => null,
            ]);

            $transaction->user()->associate($request->user());
            $transaction->save();

            return response()->json([
                'message' => 'Transaksi berhasil dicatat.',
                'data' => $transaction->load(self::RELATIONS),
            ], 201);
        }, 3);
    }

    // Memperbarui transaksi
    public function update(Request $request, $id)
    {
        $changes = $this->validatePayload($request, true);

        return DB::transaction(function () use ($changes, $id) {
            $transaction = Transaction::lockForUpdate()
                ->findOrFail($id);

            $data = $changes + [
                'category_id' => $transaction->category_id,
                'cash_account_id' => $transaction->cash_account_id,
                'transaction_date' => $transaction
                    ->transaction_date->format('Y-m-d'),
                'type' => $transaction->type,
                'amount' => $transaction->amount,
                'description' => $transaction->description,
            ];

            $this->validateRelations($data);

            $transaction->update($data);

            return response()->json([
                'message' => 'Transaksi berhasil diperbarui.',
                'data' => $transaction->load(self::RELATIONS),
            ]);
        }, 3);
    }

    // Menghapus transaksi
    public function destroy($id)
    {
        return DB::transaction(function () use ($id) {
            $transaction = Transaction::lockForUpdate()
                ->findOrFail($id);

            $transaction->delete();

            return response()->noContent();
        }, 3);
    }

    // Validasi data yang dikirim pengguna
    private function validatePayload(
        Request $request,
        bool $partial = false
    ): array {
        $required = $partial
            ? 'sometimes|required'
            : 'required';

        return $request->validate([
            'category_id' => $required . '|integer|min:1',
            'cash_account_id' => $required . '|integer|min:1',
            'transaction_date' => $required . '|date_format:Y-m-d',
            'type' => $required . '|in:income,expense',
            'amount' => $required . '|numeric|min:0.01|max:9999999999999.99|decimal:0,2',
            'description' => 'sometimes|nullable|string|max:255',
        ]);
    }

    // Validasi hubungan dan aturan bisnis transaksi
    private function validateRelations(array $data): void
    {
        $category = Category::lockForUpdate()
            ->find($data['category_id']);

        if (!$category) {
            throw ValidationException::withMessages([
                'category_id' => ['Kategori tidak ditemukan.'],
            ]);
        }

        $account = CashAccount::lockForUpdate()
            ->find($data['cash_account_id']);

        if (!$account) {
            throw ValidationException::withMessages([
                'cash_account_id' => ['Akun kas tidak ditemukan.'],
            ]);
        }

        if ($category->type !== $data['type']) {
            throw ValidationException::withMessages([
                'type' => ['Jenis transaksi tidak sesuai dengan kategori.'],
            ]);
        }

        if (
            $data['transaction_date'] <
            $account->opening_date->format('Y-m-d')
        ) {
            throw ValidationException::withMessages([
                'transaction_date' => [
                    'Tanggal transaksi tidak boleh mendahului tanggal saldo awal akun.',
                ],
            ]);
        }
    }
}