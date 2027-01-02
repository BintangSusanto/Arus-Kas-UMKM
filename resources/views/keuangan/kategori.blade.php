@extends('layouts.app')

@section('title', 'Master Kategori - RuangKas')

@section('topbar-welcome')
    <h3 class="fw-bold mb-1">Master Kategori</h3>
    <p class="text-secondary mb-0">
        Kelola kategori pemasukan dan pengeluaran.
    </p>
@endsection

@section('content')

@php
    $isPreview = $isPreview ?? false;

    $categories = $isPreview ? [
        ['name' => 'Penjualan Produk', 'type' => 'income'],
        ['name' => 'Pendapatan Lainnya', 'type' => 'income'],
        ['name' => 'Pembelian Bahan', 'type' => 'expense'],
        ['name' => 'Biaya Operasional', 'type' => 'expense'],
        ['name' => 'Transportasi', 'type' => 'expense'],
    ] : [];
@endphp

<a href="{{ url($isPreview ? '/preview/keuangan' : '/keuangan') }}"
   class="btn btn-outline-success mb-4">
    <i class="bi bi-arrow-left me-2"></i>
    Kembali ke Keuangan
</a>

<div class="card border-0 shadow-sm rounded-4">

    <div class="card-body p-4">

        <div class="d-flex flex-wrap justify-content-between
                    align-items-center gap-3 mb-4">

            <h5 class="fw-bold mb-0">Daftar Kategori</h5>

            <button class="btn text-white"
                    style="background: #36764B"
                    id="addCategoryBtn">

                <i class="bi bi-plus-lg me-2"></i>
                Tambah Kategori

            </button>

        </div>

        {{-- Pencarian dan Filter --}}

        <div class="row g-3 mb-4">

            <div class="col-md-8">
                <input type="search"
                       class="form-control"
                       id="searchCategory"
                       placeholder="Cari nama kategori...">
            </div>

            <div class="col-md-4">
                <select class="form-select" id="filterType">
                    <option value="">Semua Jenis</option>
                    <option value="income">Pemasukan</option>
                    <option value="expense">Pengeluaran</option>
                </select>
            </div>

        </div>

        @if($isPreview)
            <p class="small text-secondary">
                Pratinjau data contoh
            </p>
        @endif

        {{-- Tabel Kategori --}}

        <div class="table-responsive">

            <table class="table align-middle table-hover">

                <thead class="table-light">
                    <tr>
                        <th>Nama Kategori</th>
                        <th>Jenis</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>

                <tbody id="categoryRows">

                    @forelse($categories as $category)

                        <tr data-name="{{ $category['name'] }}"
                            data-type="{{ $category['type'] }}">
                            <td class="fw-semibold">
                                {{ $category['name'] }}
                            </td>

                            <td>
                                @if($category['type'] === 'income')
                                    <span class="badge
                                        bg-success-subtle text-success">
                                        Pemasukan
                                    </span>
                                @else
                                    <span class="badge
                                        bg-danger-subtle text-danger">
                                        Pengeluaran
                                    </span>
                                @endif
                            </td>

                            <td class="text-end">

                                <button class="btn btn-sm
                                               btn-outline-success"
                                        aria-label="Ubah" disabled>
                                    <i class="bi bi-pencil-square"></i>
                                </button>

                                <button class="btn btn-sm
                                               btn-outline-danger"
                                        aria-label="Hapus" disabled>
                                    <i class="bi bi-trash"></i>
                                </button>

                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="3"
                                class="text-center text-secondary py-4">
                                Data belum dimuat.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</div>

@endsection

@push('scripts')
    <script src="{{ asset('js/keuangan-kategori.js') }}"></script>
@endpush