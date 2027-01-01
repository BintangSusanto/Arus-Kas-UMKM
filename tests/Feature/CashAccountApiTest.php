<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Category;
use App\Models\CashAccount;
use App\Models\Transaction;
use Database\Seeders\FinanceMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashAccountApiTest extends TestCase
{
    use RefreshDatabase;

    // Memastikan database pengujian terpisah dari database utama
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

    // 1. Pengguna belum login ditolak
    public function test_guest_cannot_access_cash_accounts(): void
    {
        $this->getJson('/api/cash-accounts')
            ->assertUnauthorized();
    }

    // 2. Owner tidak dapat mengelola akun kas
    public function test_owner_cannot_manage_cash_accounts(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
        ]);

        $account = CashAccount::create([
            'name' => 'Kas Tunai',
            'opening_balance' => 500000,
            'opening_date' => '2027-01-01',
        ]);

        $this->actingAs($owner)
            ->getJson('/api/cash-accounts')
            ->assertForbidden();

        $this->postJson('/api/cash-accounts', [
            'name' => 'Akun Baru',
            'opening_balance' => 100000,
            'opening_date' => '2027-01-01',
        ])->assertForbidden();

        $this->patchJson("/api/cash-accounts/{$account->id}", [
            'opening_balance' => 1000000,
        ])->assertForbidden();

        $this->deleteJson("/api/cash-accounts/{$account->id}")
            ->assertForbidden();

        $this->assertDatabaseCount('cash_accounts', 1);

        $this->assertSame(
            '500000.00',
            $account->fresh()->opening_balance
        );
    }

    // 3. Admin dapat melihat dan mencari akun kas
    public function test_admin_can_read_cash_accounts(): void
    {
        $this->seed(FinanceMasterSeeder::class);

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->getJson('/api/cash-accounts')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->getJson('/api/cash-accounts?search=Tunai')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Kas Tunai');
    }

    // 4. Admin dapat menjalankan CRUD akun kas
    public function test_admin_can_manage_cash_account(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin);

        $response = $this->postJson('/api/cash-accounts', [
            'name' => 'Dompet Digital',
            'opening_balance' => '250000.50',
            'opening_date' => '2027-01-01',
        ])->assertCreated();

        $response->assertJsonPath(
            'data.opening_balance',
            '250000.50'
        );

        $id = $response->json('data.id');

        $this->getJson("/api/cash-accounts/{$id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Dompet Digital');

        $this->patchJson("/api/cash-accounts/{$id}", [
            'name' => 'Dompet Digital Usaha',
            'opening_balance' => '750000.25',
            'opening_date' => '2027-01-02',
        ])->assertOk();

        $account = CashAccount::findOrFail($id);

        $this->assertSame(
            '750000.25',
            $account->opening_balance
        );

        $this->assertSame(
            '2027-01-02',
            $account->opening_date->format('Y-m-d')
        );

        $this->deleteJson("/api/cash-accounts/{$id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('cash_accounts', [
            'id' => $id,
        ]);
    }

    // 5. Data akun kas tidak valid ditolak
    public function test_invalid_cash_account_is_rejected(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        CashAccount::create([
            'name' => 'Kas Tunai',
            'opening_balance' => 500000,
            'opening_date' => '2027-01-01',
        ]);

        $this->actingAs($admin)
            ->postJson('/api/cash-accounts', [
                'name' => 'Kas Tunai',
                'opening_balance' => 100000,
                'opening_date' => '2027-01-01',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->postJson('/api/cash-accounts', [
            'name' => 'Akun Tidak Valid',
            'opening_balance' => -500000,
            'opening_date' => 'tanggal-salah',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'opening_balance',
                'opening_date',
            ]);

        $this->postJson('/api/cash-accounts', [
            'name' => 'Saldo Tidak Valid',
            'opening_balance' => '100.123',
            'opening_date' => '2027-01-01',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('opening_balance');

        $this->assertDatabaseCount('cash_accounts', 1);
    }

    // 6. Akun kas yang sudah memiliki transaksi dilindungi
    public function test_used_cash_account_is_protected(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $category = Category::create([
            'name' => 'Penjualan Produk',
            'type' => 'income',
        ]);

        $account = CashAccount::create([
            'name' => 'Kas Tunai',
            'opening_balance' => 500000,
            'opening_date' => '2027-01-01',
        ]);

        $transaction = new Transaction([
            'category_id' => $category->id,
            'cash_account_id' => $account->id,
            'transaction_date' => '2027-01-02',
            'type' => 'income',
            'amount' => 800000,
        ]);

        $transaction->user()->associate($admin);
        $transaction->save();

        $this->actingAs($admin)
            ->patchJson("/api/cash-accounts/{$account->id}", [
                'opening_balance' => 1000000,
            ])
            ->assertStatus(409);

        $this->patchJson("/api/cash-accounts/{$account->id}", [
            'opening_date' => '2027-01-02',
        ])->assertStatus(409);

        $this->deleteJson("/api/cash-accounts/{$account->id}")
            ->assertStatus(409);

        $this->patchJson("/api/cash-accounts/{$account->id}", [
            'name' => 'Kas Tunai Usaha',
        ])->assertOk();

        $account->refresh();

        $this->assertSame('500000.00', $account->opening_balance);

        $this->assertSame(
            '2027-01-01',
            $account->opening_date->format('Y-m-d')
        );

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'cash_account_id' => $account->id,
        ]);
    }
}