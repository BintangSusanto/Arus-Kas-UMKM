<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Category;
use App\Models\CashAccount;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $owner;
    private Category $incomeCategory;
    private Category $expenseCategory;
    private CashAccount $account;

    // Perlindungan database utama
    protected function beforeRefreshingDatabase(): void
    {
        if (
            !app()->environment('testing') ||
            config('database.default') !== 'sqlite' ||
            config('database.connections.sqlite.database') !== ':memory:' ||
            config('database.connections.sqlite.url')
        ) {
            throw new \RuntimeException(
                'Pengujian wajib menggunakan SQLite in-memory.'
            );
        }
    }

    // Menyiapkan data sebelum setiap pengujian
    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->owner = User::factory()->create([
            'role' => 'owner',
        ]);

        $this->incomeCategory = Category::create([
            'name' => 'Penjualan Produk',
            'type' => 'income',
        ]);

        $this->expenseCategory = Category::create([
            'name' => 'Pembelian Bahan',
            'type' => 'expense',
        ]);

        $this->account = CashAccount::create([
            'name' => 'Kas Tunai',
            'opening_balance' => 500000,
            'opening_date' => '2027-01-01',
        ]);
    }

    // Data standar transaksi pengujian
    private function payload(array $overrides = []): array
    {
        return array_replace([
            'category_id' => $this->incomeCategory->id,
            'cash_account_id' => $this->account->id,
            'transaction_date' => '2027-01-02',
            'type' => 'income',
            'amount' => '800000.00',
            'description' => 'Penjualan produk',
        ], $overrides);
    }

    // Membuat transaksi untuk persiapan pengujian
    private function record(array $overrides = []): Transaction
    {
        $transaction = new Transaction(
            $this->payload($overrides)
        );

        $transaction->user()->associate($this->admin);
        $transaction->save();

        return $transaction;
    }

    // 1. Pengguna belum login ditolak
    public function test_guest_cannot_access_transactions(): void
    {
        $this->getJson('/api/transactions')
            ->assertUnauthorized();

        $this->postJson('/api/transactions', $this->payload())
            ->assertUnauthorized();

        $this->assertDatabaseCount('transactions', 0);
    }

    // 2. Owner tidak dapat mengelola transaksi
    public function test_owner_cannot_manage_transactions(): void
    {
        $transaction = $this->record();

        $this->actingAs($this->owner)
            ->getJson('/api/transactions')
            ->assertForbidden();

        $this->postJson('/api/transactions', $this->payload())
            ->assertForbidden();

        $this->patchJson("/api/transactions/{$transaction->id}", [
            'amount' => 1000000,
        ])->assertForbidden();

        $this->deleteJson("/api/transactions/{$transaction->id}")
            ->assertForbidden();

        $this->assertDatabaseCount('transactions', 1);

        $this->assertSame(
            '800000.00',
            $transaction->fresh()->amount
        );
    }

    // 3. Admin dapat menjalankan CRUD transaksi
    public function test_admin_can_manage_transactions(): void
    {
        $this->actingAs($this->admin);

        $response = $this->postJson(
            '/api/transactions',
            $this->payload([
                'user_id' => $this->owner->id,
            ])
        )->assertCreated();

        $id = $response->json('data.id');

        $response->assertJsonPath(
            'data.user_id',
            $this->admin->id
        );

        $this->postJson('/api/transactions', $this->payload([
            'category_id' => $this->expenseCategory->id,
            'type' => 'expense',
            'amount' => '600000.00',
        ]))->assertCreated();

        $this->getJson("/api/transactions/{$id}")
            ->assertOk()
            ->assertJsonPath('data.amount', '800000.00');

        $this->patchJson("/api/transactions/{$id}", [
            'amount' => '900000.00',
            'user_id' => $this->owner->id,
        ])->assertOk();

        $this->assertDatabaseHas('transactions', [
            'id' => $id,
            'user_id' => $this->admin->id,
            'amount' => 900000,
        ]);

        $this->deleteJson("/api/transactions/{$id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('transactions', [
            'id' => $id,
        ]);

        $this->assertDatabaseCount('transactions', 1);
    }

    // 4. Pencarian dan filter transaksi
    public function test_admin_can_filter_transactions(): void
    {
        $this->record();

        $this->record([
            'category_id' => $this->expenseCategory->id,
            'type' => 'expense',
            'amount' => '600000.00',
            'description' => 'Pembelian bahan',
        ]);

        $this->actingAs($this->admin)
            ->getJson('/api/transactions?type=income')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->getJson(
            '/api/transactions?search=Pembelian&start_date=2027-01-01&end_date=2027-01-02'
        )
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.type', 'expense');

        $this->getJson(
            '/api/transactions?start_date=2027-01-03&end_date=2027-01-01'
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('end_date');
    }

    // 5. Nominal transaksi tidak valid ditolak
    public function test_invalid_amount_is_rejected(): void
    {
        $transaction = $this->record();

        $this->actingAs($this->admin);

        foreach ([0, -100000, '100.123'] as $amount) {
            $this->postJson(
                '/api/transactions',
                $this->payload(['amount' => $amount])
            )
                ->assertUnprocessable()
                ->assertJsonValidationErrors('amount');
        }

        $this->patchJson("/api/transactions/{$transaction->id}", [
            'amount' => 0,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('amount');

        $this->assertDatabaseCount('transactions', 1);

        $this->assertSame(
            '800000.00',
            $transaction->fresh()->amount
        );
    }

    // 6. Relasi dan tanggal yang tidak sesuai ditolak
    public function test_invalid_relations_and_date_are_rejected(): void
    {
        $this->actingAs($this->admin);

        $cases = [
            [
                ['category_id' => 999999],
                'category_id',
            ],
            [
                ['cash_account_id' => 999999],
                'cash_account_id',
            ],
            [
                ['type' => 'expense'],
                'type',
            ],
            [
                ['transaction_date' => '2026-12-31'],
                'transaction_date',
            ],
        ];

        foreach ($cases as [$changes, $field]) {
            $this->postJson(
                '/api/transactions',
                $this->payload($changes)
            )
                ->assertUnprocessable()
                ->assertJsonValidationErrors($field);
        }

        $this->assertDatabaseCount('transactions', 0);
    }

    // 7. Perubahan tidak valid tidak merusak data lama
    public function test_invalid_update_preserves_transaction(): void
    {
        $transaction = $this->record();

        $this->actingAs($this->admin)
            ->patchJson("/api/transactions/{$transaction->id}", [
                'category_id' => $this->expenseCategory->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('type');

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'category_id' => $this->incomeCategory->id,
            'type' => 'income',
            'amount' => 800000,
        ]);

        $this->assertDatabaseCount('transactions', 1);
    }
}