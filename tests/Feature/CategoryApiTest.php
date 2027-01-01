<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Category;
use App\Models\CashAccount;
use App\Models\Transaction;
use Database\Seeders\FinanceMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryApiTest extends TestCase
{
    use RefreshDatabase;

    // Memastikan pengujian tidak menggunakan database utama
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

    // 1. Pengguna belum login tidak dapat mengakses kategori
    public function test_guest_cannot_access_categories(): void
    {
        $this->getJson('/api/categories')
            ->assertUnauthorized();
    }

    // 2. Owner tidak dapat mengakses master kategori
    public function test_owner_cannot_access_categories(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
        ]);

        $this->actingAs($owner)
            ->getJson('/api/categories')
            ->assertForbidden();
    }

    // 3. Admin dapat melihat dan mencari kategori
    public function test_admin_can_read_categories(): void
    {
        $this->seed(FinanceMasterSeeder::class);

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->getJson('/api/categories')
            ->assertOk()
            ->assertJsonPath('meta.total', 5);

        $this->getJson('/api/categories?type=income&search=Penjualan')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Penjualan Produk');
    }

    // 4. Filter kategori yang tidak valid ditolak
    public function test_invalid_filter_is_rejected(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->getJson('/api/categories?type=invalid')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('type');
    }

    // 5. Admin dapat menambah, melihat, mengubah, dan menghapus kategori
    public function test_admin_can_manage_category(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin);

        $response = $this->postJson('/api/categories', [
            'name' => 'Biaya Listrik',
            'type' => 'expense',
        ])->assertCreated();

        $id = $response->json('data.id');

        $this->getJson("/api/categories/{$id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Biaya Listrik');

        $this->patchJson("/api/categories/{$id}", [
            'name' => 'Biaya Listrik dan Air',
        ])->assertOk();

        $this->assertDatabaseHas('categories', [
            'id' => $id,
            'name' => 'Biaya Listrik dan Air',
        ]);

        $this->deleteJson("/api/categories/{$id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('categories', [
            'id' => $id,
        ]);
    }

    // 6. Kategori duplikat ditolak
    public function test_duplicate_category_is_rejected(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        Category::create([
            'name' => 'Transportasi',
            'type' => 'expense',
        ]);

        $this->actingAs($admin)
            ->postJson('/api/categories', [
                'name' => 'Transportasi',
                'type' => 'expense',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->assertDatabaseCount('categories', 1);
    }

    // 7. Kategori yang sudah digunakan dalam transaksi dilindungi
    public function test_used_category_is_protected(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $category = Category::create([
            'name' => 'Penjualan',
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
            ->patchJson("/api/categories/{$category->id}", [
                'type' => 'expense',
            ])
            ->assertStatus(409);

        $this->deleteJson("/api/categories/{$category->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'type' => 'income',
        ]);

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'category_id' => $category->id,
        ]);
    }

    // 8. Owner tidak dapat menambah, mengubah, atau menghapus kategori
    public function test_owner_cannot_modify_categories(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
        ]);

        $category = Category::create([
            'name' => 'Transportasi',
            'type' => 'expense',
        ]);

        $this->actingAs($owner)
            ->postJson('/api/categories', [
                'name' => 'Kategori Baru',
                'type' => 'income',
            ])
            ->assertForbidden();

        $this->patchJson("/api/categories/{$category->id}", [
            'name' => 'Kategori Diubah',
        ])->assertForbidden();

        $this->deleteJson("/api/categories/{$category->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Transportasi',
        ]);

        $this->assertDatabaseCount('categories', 1);
    }
}