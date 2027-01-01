<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Category;
use App\Models\CashAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecapApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $owner;
    private Category $incomeCategory;
    private Category $expenseCategory;
    private CashAccount $account;

    // Melindungi database utama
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

    // Data awal pengujian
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

    // Membuat transaksi melalui REST API
    private function record(
        string $type,
        string $amount,
        string $date
    ): void {
        $category = $type === 'income'
            ? $this->incomeCategory
            : $this->expenseCategory;

        $this->actingAs($this->admin)
            ->postJson('/api/transactions', [
                'category_id' => $category->id,
                'cash_account_id' => $this->account->id,
                'transaction_date' => $date,
                'type' => $type,
                'amount' => $amount,
            ])
            ->assertCreated();
    }

    // Skenario contoh tugas UAS
    private function recordDemo(): void
    {
        $this->record('income', '800000.00', '2027-01-02');
        $this->record('expense', '600000.00', '2027-01-03');
    }

    // URL periode pengujian
    private function period(): string
    {
        return '?start_date=2027-01-01&end_date=2027-01-31';
    }

    // 1. Pengguna belum login ditolak
    public function test_guest_cannot_access_reports(): void
    {
        $this->getJson('/api/rekap' . $this->period())
            ->assertUnauthorized();

        $this->getJson('/api/rekap/kategori' . $this->period())
            ->assertUnauthorized();

        $this->getJson('/api/rekap/tren' . $this->period())
            ->assertUnauthorized();
    }

    // 2. Admin dan Owner memperoleh rekap yang benar
    public function test_admin_and_owner_can_read_summary(): void
    {
        $this->recordDemo();

        foreach ([$this->admin, $this->owner] as $user) {
            $this->actingAs($user)
                ->getJson('/api/rekap' . $this->period())
                ->assertOk()
                ->assertJsonPath('data.saldo_awal', '500000.00')
                ->assertJsonPath('data.total_pemasukan', '800000.00')
                ->assertJsonPath('data.total_pengeluaran', '600000.00')
                ->assertJsonPath('data.arus_kas_bersih', '200000.00')
                ->assertJsonPath('data.saldo_awal_akun_baru', '0.00')
                ->assertJsonPath('data.saldo_akhir', '700000.00');
        }
    }

    // 3. Transaksi yang ditolak tidak mengubah saldo
    public function test_rejected_transaction_preserves_summary(): void
    {
        $this->recordDemo();

        $before = $this->getJson('/api/rekap' . $this->period())
            ->assertOk()
            ->json('data');

        $this->postJson('/api/transactions', [
            'category_id' => $this->incomeCategory->id,
            'cash_account_id' => $this->account->id,
            'transaction_date' => '2027-01-04',
            'type' => 'income',
            'amount' => 0,
        ])->assertUnprocessable();

        $this->getJson('/api/rekap' . $this->period())
            ->assertOk()
            ->assertExactJson([
                'data' => $before,
            ]);

        $this->assertDatabaseCount('transactions', 2);
    }

    // 4. Saldo periode dan akun kas baru dihitung dengan benar
    public function test_summary_calculates_period_correctly(): void
    {
        $this->recordDemo();

        CashAccount::create([
            'name' => 'Rekening Bank',
            'opening_balance' => 100000,
            'opening_date' => '2027-01-04',
        ]);

        CashAccount::create([
            'name' => 'Akun Berikutnya',
            'opening_balance' => 250000,
            'opening_date' => '2027-01-06',
        ]);

        $this->getJson(
            '/api/rekap?start_date=2027-01-03&end_date=2027-01-05'
        )
            ->assertOk()
            ->assertJsonPath('data.saldo_awal', '1300000.00')
            ->assertJsonPath('data.total_pemasukan', '0.00')
            ->assertJsonPath('data.total_pengeluaran', '600000.00')
            ->assertJsonPath('data.arus_kas_bersih', '-600000.00')
            ->assertJsonPath('data.saldo_awal_akun_baru', '100000.00')
            ->assertJsonPath('data.saldo_akhir', '800000.00');
    }

    // 5. Rekap kategori dan tren sesuai transaksi
    public function test_category_and_trend_reports(): void
    {
        $this->recordDemo();

        $this->actingAs($this->owner)
            ->getJson('/api/rekap/kategori' . $this->period())
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment([
                'name' => 'Penjualan Produk',
                'total' => '800000.00',
                'jumlah_transaksi' => 1,
            ])
            ->assertJsonFragment([
                'name' => 'Pembelian Bahan',
                'total' => '600000.00',
                'jumlah_transaksi' => 1,
            ]);

        $this->getJson(
            '/api/rekap/tren' . $this->period() . '&group_by=day'
        )
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.periode', '2027-01-02')
            ->assertJsonPath('data.0.total_pemasukan', '800000.00')
            ->assertJsonPath('data.1.periode', '2027-01-03')
            ->assertJsonPath('data.1.total_pengeluaran', '600000.00');

        $this->getJson(
            '/api/rekap/tren' . $this->period() . '&group_by=month'
        )
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.periode', '2027-01')
            ->assertJsonPath('data.0.arus_kas_bersih', '200000.00');
    }

    // 6. Periode laporan tidak valid ditolak
    public function test_invalid_report_period_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/api/rekap')
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'start_date',
                'end_date',
            ]);

        $this->getJson(
            '/api/rekap?start_date=2027-02-01&end_date=2027-01-01'
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('end_date');

        $this->getJson(
            '/api/rekap/tren' . $this->period() . '&group_by=invalid'
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('group_by');
    }

    // 7. Periode kosong menghasilkan nominal nol
    public function test_empty_period_returns_zero(): void
    {
        $this->recordDemo();

        $this->getJson(
            '/api/rekap?start_date=2026-12-01&end_date=2026-12-31'
        )
            ->assertOk()
            ->assertJsonPath('data.saldo_awal', '0.00')
            ->assertJsonPath('data.total_pemasukan', '0.00')
            ->assertJsonPath('data.total_pengeluaran', '0.00')
            ->assertJsonPath('data.arus_kas_bersih', '0.00')
            ->assertJsonPath('data.saldo_akhir', '0.00');
    }

    // 8. Ketepatan perhitungan nominal desimal
    public function test_decimal_calculations(): void
    {
        $this->record('income', '0.10', '2027-01-02');
        $this->record('income', '0.20', '2027-01-02');
        $this->record('expense', '0.05', '2027-01-03');

        $this->getJson('/api/rekap' . $this->period())
            ->assertOk()
            ->assertJsonPath('data.total_pemasukan', '0.30')
            ->assertJsonPath('data.total_pengeluaran', '0.05')
            ->assertJsonPath('data.arus_kas_bersih', '0.25')
            ->assertJsonPath('data.saldo_akhir', '500000.25');
    }
}