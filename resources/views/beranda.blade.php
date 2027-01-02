@extends('layouts.app')

@section('title', 'Beranda - RuangKas')
@section('topbar-title', 'Beranda')
@section('topbar-welcome')
    <div>
        <h3 class="fw-bold mb-1">Selamat Datang di RuangKas!</h3>
        <p class="text-secondary mb-0">
            Pantau kondisi keuangan bisnismu dalam satu tempat.
        </p>
    </div>
@endsection

@section('content')

@php
    // Data transaksi sementara.
    // Bagian ini nantinya dapat dihubungkan dengan API History.
    $transaksi = [
        [
            'nama' => 'Penjualan Produk',
            'kategori' => 'Penjualan',
            'tanggal' => '26 Des 2026',
            'jumlah' => 1500000,
            'jenis' => 'masuk'
        ],
        [
            'nama' => 'Pembelian Bahan',
            'kategori' => 'Operasional',
            'tanggal' => '25 Des 2026',
            'jumlah' => 450000,
            'jenis' => 'keluar'
        ],
        [
            'nama' => 'Penjualan Harian',
            'kategori' => 'Penjualan',
            'tanggal' => '24 Des 2026',
            'jumlah' => 850000,
            'jenis' => 'masuk'
        ],
        [
            'nama' => 'Biaya Kemasan',
            'kategori' => 'Perlengkapan',
            'tanggal' => '23 Des 2026',
            'jumlah' => 200000,
            'jenis' => 'keluar'
        ],
    ];
@endphp

@push('styles')
<style>
    .parallax-card {
        transform-style: preserve-3d;
        will-change: transform;
        transition:
            transform 180ms ease-out,
            box-shadow 180ms ease-out;
    }

    .parallax-card:hover {
        box-shadow: 0 18px 38px rgba(38, 58, 45, 0.12) !important;
    }

    @media (prefers-reduced-motion: reduce) {
        .parallax-card {
            transform: none !important;
            transition: none;
        }
    }
</style>
@endpush

{{-- RINGKASAN KEUANGAN --}}
<div class="row g-3 mb-4">

    {{-- TOTAL PEMASUKAN --}}
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card parallax-card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-secondary small">Total Pemasukan</span>
                    <span class="rounded-3 p-2" style="background:#e5efe4;color:#36764B">
                        <i class="bi bi-arrow-down-left fs-5"></i>
                    </span>
                </div>

                <h4 class="fw-bold mt-3 mb-1" id="totalPemasukan">
                    Memuat...
                </h4>

                <small class="text-secondary">Periode berjalan</small>
            </div>
        </div>
    </div>

    {{-- TOTAL PENGELUARAN --}}
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card parallax-card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-secondary small">Total Pengeluaran</span>
                    <span class="rounded-3 p-2" style="background:#f8e8eb;color:#bd7180">
                        <i class="bi bi-arrow-up-right fs-5"></i>
                    </span>
                </div>

                <h4 class="fw-bold mt-3 mb-1" id="totalPengeluaran">
                    Memuat...
                </h4>

                <small class="text-secondary">Periode berjalan</small>
            </div>
        </div>
    </div>

    {{-- ARUS KAS BERSIH --}}
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card parallax-card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-secondary small">Arus Kas Bersih</span>
                    <span class="rounded-3 p-2" style="background:#e5efe4;color:#36764B">
                        <i class="bi bi-activity fs-5"></i>
                    </span>
                </div>

                <h4 class="fw-bold mt-3 mb-1" id="arusKasBersih">
                    Memuat...
                </h4>

                <small class="text-success" id="statusArusKas">
                    Periode berjalan
                </small>
            </div>
        </div>
    </div>

    {{-- SALDO AKHIR --}}
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card parallax-card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-secondary small">Saldo Akhir</span>
                    <span class="rounded-3 p-2" style="background:#f8e8eb;color:#bd7180">
                        <i class="bi bi-wallet2 fs-5"></i>
                    </span>
                </div>

                <h4 class="fw-bold mt-3 mb-1" id="saldoAkhir">
                    Memuat...
                </h4>

                <small class="text-secondary">Saldo usaha saat ini</small>
            </div>
        </div>
    </div>

</div>

{{-- GRAFIK DAN RINGKASAN --}}
<div class="row g-3 mb-4">

    <div class="col-lg-8">
        <div class="card parallax-card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
                    <div>
                        <h5 class="fw-bold mb-1">Arus Kas Usaha</h5>
                        <small class="text-secondary">Perbandingan pemasukan dan pengeluaran</small>
                    </div>

                    <span class="badge rounded-pill px-3 py-2"
                          style="background:#f5f5ea;color:#36764B">
                        6 Bulan Terakhir
                    </span>
                </div>

                <div style="height:280px">
                    <canvas id="grafikKas"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- TRAFFIC --}}
    <div class="col-lg-4">
        <div class="card parallax-card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-1">Perkembangan Usaha</h5>
                <small class="text-secondary">Ringkasan aktivitas bisnis</small>

                <div class="mt-4 p-3 rounded-3" style="background:#F5F5EA">
                    <small class="text-secondary">Jumlah transaksi</small>
                    <h3 class="fw-bold mt-1 mb-0">48</h3>
                    <small class="text-secondary">Contoh data periode ini</small>
                </div>

                <div class="mt-3 p-3 rounded-3" style="background:#f9ebed">
                    <small class="text-secondary">Kategori transaksi</small>
                    <h3 class="fw-bold mt-1 mb-0">5</h3>
                    <small class="text-secondary">Kategori aktif</small>
                </div>

                <a href="{{ url('/traffic') }}"
                   class="btn btn-sm mt-3 w-100"
                   style="background:#36764B;color:white">
                    Lihat Traffic <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>

</div>

{{-- TRANSAKSI TERBARU --}}
<div class="card parallax-card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <h5 class="fw-bold mb-1">Transaksi Terbaru</h5>
                <small class="text-secondary">Aktivitas keuangan terakhir</small>
            </div>

            <a href="{{ url('/history') }}"
               class="text-decoration-none fw-semibold small"
               style="color:#36764B">
                Lihat Semua <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr class="text-secondary small">
                        <th>Transaksi</th>
                        <th>Kategori</th>
                        <th>Tanggal</th>
                        <th class="text-end">Jumlah</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($transaksi as $item)
                        <tr>
                            <td class="fw-semibold">
                                {{ $item['nama'] }}
                            </td>

                            <td>
                                <span class="badge rounded-pill"
                                      style="background:#F5F5EA;color:#36764B">
                                    {{ $item['kategori'] }}
                                </span>
                            </td>

                            <td class="text-secondary small">
                                {{ $item['tanggal'] }}
                            </td>

                            <td class="text-end fw-semibold {{ $item['jenis'] == 'masuk' ? 'text-success' : 'text-danger' }}">
                                {{ $item['jenis'] == 'masuk' ? '+' : '-' }}Rp{{ number_format($item['jumlah'], 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

    </div>
</div>

@endsection

@push('scripts')
<script>
function formatRupiah(angka) {
    return 'Rp' + Number(angka || 0).toLocaleString('id-ID', {
        maximumFractionDigits: 0
    });
}


// ==========================================
// PERIODE BERJALAN
// ==========================================

function getPeriodeBerjalan() {
    const sekarang = new Date();

    const tahun = sekarang.getFullYear();
    const bulan = String(sekarang.getMonth() + 1).padStart(2, '0');
    const hari = String(sekarang.getDate()).padStart(2, '0');

    return {
        start_date: `${tahun}-${bulan}-01`,
        end_date: `${tahun}-${bulan}-${hari}`
    };
}


// ==========================================
// API REKAP KEUANGAN
// ==========================================

async function ambilRekap() {

    try {
        const periode = getPeriodeBerjalan();

        const response = await axios.get('/api/rekap', {
            params: periode,
            headers: {
                'Accept': 'application/json'
            }
        });

        const data = response.data.data;

        // Menampilkan ringkasan keuangan
        document.getElementById('totalPemasukan').textContent =
            formatRupiah(data.total_pemasukan);

        document.getElementById('totalPengeluaran').textContent =
            formatRupiah(data.total_pengeluaran);

        document.getElementById('arusKasBersih').textContent =
            formatRupiah(data.arus_kas_bersih);

        document.getElementById('saldoAkhir').textContent =
            formatRupiah(data.saldo_akhir);

        // Status arus kas
        const status = document.getElementById('statusArusKas');

        if (Number(data.arus_kas_bersih) >= 0) {
            status.textContent = 'Positif';
            status.className = 'text-success';
        } else {
            status.textContent = 'Negatif';
            status.className = 'text-danger';
        }

    } catch (error) {

        console.error('Kesalahan API Rekap:', error);

        document.getElementById('totalPemasukan').textContent = 'Gagal memuat';
        document.getElementById('totalPengeluaran').textContent = 'Gagal memuat';
        document.getElementById('arusKasBersih').textContent = 'Gagal memuat';
        document.getElementById('saldoAkhir').textContent = 'Gagal memuat';

        document.getElementById('statusArusKas').textContent =
            'Data tidak tersedia';
    }
}


// ==========================================
// API GRAFIK ARUS KAS
// ==========================================

async function ambilGrafikKas() {

    const canvas = document.getElementById('grafikKas');

    if (!canvas) return;

    try {
        const sekarang = new Date();

        // Enam bulan terakhir, termasuk bulan berjalan
        const akhir = new Date(
            sekarang.getFullYear(),
            sekarang.getMonth(),
            1
        );

        const awal = new Date(
            sekarang.getFullYear(),
            sekarang.getMonth() - 5,
            1
        );

        const formatTanggal = tanggal => {
            const tahun = tanggal.getFullYear();
            const bulan = String(tanggal.getMonth() + 1).padStart(2, '0');

            return `${tahun}-${bulan}`;
        };

        const response = await axios.get('/api/rekap/tren', {
            params: {
                start_date: `${formatTanggal(awal)}-01`,
                end_date: `${sekarang.getFullYear()}-${String(sekarang.getMonth() + 1).padStart(2, '0')}-${String(sekarang.getDate()).padStart(2, '0')}`,
                group_by: 'month'
            },
            headers: {
                'Accept': 'application/json'
            }
        });

        const data = response.data.data;

        // Membuat enam label bulan
        const labels = [];
        const pemasukan = [];
        const pengeluaran = [];

        const namaBulan = [
            'Januari', 'Februari', 'Maret',
            'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September',
            'Oktober', 'November', 'Desember'
        ];

        for (let i = 0; i < 6; i++) {
            const tanggal = new Date(
                awal.getFullYear(),
                awal.getMonth() + i,
                1
            );

            const periode = formatTanggal(tanggal);

            labels.push(namaBulan[tanggal.getMonth()]);

            const ditemukan = data.find(
                item => item.periode === periode
            );

            pemasukan.push(
                ditemukan ? Number(ditemukan.total_pemasukan) : 0
            );

            pengeluaran.push(
                ditemukan ? Number(ditemukan.total_pengeluaran) : 0
            );
        }

        // Membuat grafik
        new Chart(canvas, {
            type: 'bar',

            data: {
                labels: labels,

                datasets: [
                    {
                        label: 'Pemasukan',
                        data: pemasukan,
                        backgroundColor: '#36764B',
                        borderRadius: 6
                    },
                    {
                        label: 'Pengeluaran',
                        data: pengeluaran,
                        backgroundColor: '#E8B3BC',
                        borderRadius: 6
                    }
                ]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            padding: 20
                        }
                    }
                },

                scales: {
                    y: {
                        beginAtZero: true,

                        ticks: {
                            callback: value =>
                                'Rp' + (value / 1000000) + ' jt'
                        },

                        grid: {
                            color: '#eeeeea'
                        }
                    },

                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

    } catch (error) {

        console.error('Kesalahan API Grafik:', error);

        const container = canvas.parentElement;

        container.innerHTML = `
            <div class="d-flex align-items-center justify-content-center h-100">
                <p class="text-secondary small">
                    Grafik belum dapat dimuat.
                </p>
            </div>
        `;
    }
}


// ==========================================
// JALANKAN API
// ==========================================

ambilRekap();
ambilGrafikKas();


// ==========================================
// EFEK PARALLAX CARD
// ==========================================

if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {

    document.querySelectorAll('.parallax-card').forEach(card => {

        card.addEventListener('mousemove', event => {

            const rect = card.getBoundingClientRect();

            const x = (event.clientX - rect.left) / rect.width - 0.5;
            const y = (event.clientY - rect.top) / rect.height - 0.5;

            card.style.transform =
                `perspective(900px) rotateX(${y * -3}deg) rotateY(${x * 3}deg) translateY(-3px)`;
        });

        card.addEventListener('mouseleave', () => {
            card.style.transform = '';
        });

    });

}

</script>
@endpush
