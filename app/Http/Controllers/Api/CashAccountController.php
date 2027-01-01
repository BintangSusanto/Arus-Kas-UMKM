<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CashAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\UniqueConstraintViolationException;

class CashAccountController extends Controller
{
    // Menampilkan daftar akun kas
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:100',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = CashAccount::query();

        if (isset($filters['search'])) {
            $query->where(
                'name',
                'like',
                '%' . $filters['search'] . '%'
            );
        }

        $accounts = $query
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 15);

        return response()->json([
            'data' => $accounts->items(),
            'meta' => [
                'current_page' => $accounts->currentPage(),
                'per_page' => $accounts->perPage(),
                'total' => $accounts->total(),
                'last_page' => $accounts->lastPage(),
            ],
        ]);
    }

    // Menampilkan detail akun kas
    public function show($id)
    {
        $account = CashAccount::findOrFail($id);

        return response()->json([
            'data' => $account,
        ]);
    }

    // Menambahkan akun kas
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:cash_accounts,name',
            'opening_balance' => 'sometimes|required|numeric|min:0|max:9999999999999.99|decimal:0,2',
            'opening_date' => 'required|date_format:Y-m-d',
            'description' => 'nullable|string|max:255',
        ]);

        try {
            $account = CashAccount::create($data + [
                'opening_balance' => 0,
                'description' => null,
            ]);
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages([
                'name' => ['Nama akun kas sudah tersedia.'],
            ]);
        }

        return response()->json([
            'message' => 'Akun kas berhasil ditambahkan.',
            'data' => $account,
        ], 201);
    }

    // Memperbarui akun kas
    public function update(Request $request, $id)
    {
        try {
            return DB::transaction(function () use ($request, $id) {
                $account = CashAccount::lockForUpdate()->findOrFail($id);

                $data = $request->validate([
                    'name' => [
                        'sometimes',
                        'required',
                        'string',
                        'max:100',
                        Rule::unique('cash_accounts', 'name')
                            ->ignore($account->id),
                    ],
                    'opening_balance' => 'sometimes|required|numeric|min:0|max:9999999999999.99|decimal:0,2',
                    'opening_date' => 'sometimes|required|date_format:Y-m-d',
                    'description' => 'sometimes|nullable|string|max:255',
                ]);

                $oldBalance = $account->opening_balance;
                $oldDate = $account->opening_date->format('Y-m-d');

                $account->fill($data);

                $balanceChanged =
                    $oldBalance !== $account->opening_balance;

                $dateChanged =
                    $oldDate !== $account->opening_date->format('Y-m-d');

                if (
                    ($balanceChanged || $dateChanged) &&
                    $account->transactions()->exists()
                ) {
                    return response()->json([
                        'message' => 'Saldo dan tanggal awal tidak dapat diubah karena akun sudah memiliki transaksi.',
                    ], 409);
                }

                $account->save();

                return response()->json([
                    'message' => 'Akun kas berhasil diperbarui.',
                    'data' => $account,
                ]);
            });
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages([
                'name' => ['Nama akun kas sudah tersedia.'],
            ]);
        }
    }

    // Menghapus akun kas
    public function destroy($id)
    {
        return DB::transaction(function () use ($id) {
            $account = CashAccount::lockForUpdate()->findOrFail($id);

            if ($account->transactions()->exists()) {
                return response()->json([
                    'message' => 'Akun kas tidak dapat dihapus karena sudah memiliki transaksi.',
                ], 409);
            }

            $account->delete();

            return response()->noContent();
        });
    }
}