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
        ['id' => 1, 'name' => 'Penjualan Produk', 'type' => 'income'],
        ['id' => 2, 'name' => 'Pendapatan Lainnya', 'type' => 'income'],
        ['id' => 3, 'name' => 'Pembelian Bahan', 'type' => 'expense'],
        ['id' => 4, 'name' => 'Biaya Operasional', 'type' => 'expense'],
        ['id' => 5, 'name' => 'Transportasi', 'type' => 'expense'],
    ] : [];
@endphp

{{-- Tombol Kembali --}}
<a href="{{ url($isPreview ? '/preview/keuangan' : '/keuangan') }}"
   class="btn btn-outline-success mb-4">
    <i class="bi bi-arrow-left me-2"></i>
    Kembali ke Keuangan
</a>

{{-- Halaman Master Kategori --}}
<div id="categoryPage"
     data-preview="{{ $isPreview ? 'true' : 'false' }}"
     data-categories="{{ json_encode($categories) }}"
     data-api="{{ $isPreview ? '' : url('/api/categories') }}"
     data-csrf="{{ $isPreview ? '' : csrf_token() }}">

    <div class="card border-0 shadow-sm rounded-4">

        <div class="card-body p-4">

            {{-- Judul dan Tombol Tambah --}}
            <div class="d-flex flex-wrap justify-content-between
                        align-items-center gap-3 mb-4">

                <h5 class="fw-bold mb-0">Daftar Kategori</h5>

                <button type="button"
                        class="btn text-white"
                        style="background: #36764B"
                        id="addCategoryBtn"
                        @disabled(!$isPreview)>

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

            {{-- Informasi Pratinjau --}}
            @if($isPreview)

                <p class="small text-secondary">
                    Pratinjau data contoh.
                    Perubahan tidak disimpan ke database.
                </p>

            @endif

            {{-- Pesan Keberhasilan dan Kesalahan --}}
            <div id="categoryMessage"
                 class="alert alert-success"
                 role="status" hidden>
            </div>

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

                        <tr>

                            <td colspan="3"
                                class="text-center text-secondary py-4">

                                Data belum dimuat.

                            </td>

                        </tr>

                    </tbody>

                </table>

            </div>

            {{-- Navigasi Halaman --}}
            <div id="categoryPagination" class="d-none mt-3">

                <div class="d-flex flex-wrap
                            justify-content-between
                            align-items-center gap-3">

                    <small id="pageInfo"
                           class="text-secondary">
                    </small>

                    <div class="d-flex gap-2">

                        <button type="button"
                                id="prevPage"
                                class="btn btn-sm btn-outline-success">

                            Sebelumnya

                        </button>

                        <button type="button"
                                id="nextPage"
                                class="btn btn-sm btn-outline-success">

                            Berikutnya

                        </button>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

{{-- Modal Tambah dan Ubah Kategori --}}
<div class="modal fade"
     id="categoryModal"
     tabindex="-1"
     aria-labelledby="categoryModalTitle"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 rounded-4">

            <form id="categoryForm">

                {{-- Judul Modal --}}
                <div class="modal-header">

                    <h5 class="modal-title fw-bold"
                        id="categoryModalTitle">

                        Tambah Kategori

                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Tutup">
                    </button>

                </div>

                {{-- Formulir Kategori --}}
                <div class="modal-body">

                    <div id="categoryError"
                         class="alert alert-danger"
                         role="alert" hidden>
                    </div>

                    {{-- Nama Kategori --}}
                    <div class="mb-3">

                        <label for="categoryName"
                               class="form-label">

                            Nama Kategori

                        </label>

                        <input type="text"
                               class="form-control"
                               id="categoryName"
                               placeholder="Contoh: Penjualan Online"
                               maxlength="100"
                               required>

                    </div>

                    {{-- Jenis Kategori --}}
                    <div class="mb-3">

                        <label for="categoryType"
                               class="form-label">

                            Jenis Kategori

                        </label>

                        <select class="form-select"
                                id="categoryType"
                                required>

                            <option value="">
                                Pilih jenis kategori
                            </option>

                            <option value="income">
                                Pemasukan
                            </option>

                            <option value="expense">
                                Pengeluaran
                            </option>

                        </select>

                    </div>

                    {{-- Deskripsi Kategori --}}
                    <div>

                        <label for="categoryDescription"
                               class="form-label">

                            Deskripsi (opsional)

                        </label>

                        <textarea class="form-control"
                                  id="categoryDescription"
                                  rows="3"
                                  maxlength="255"
                                  placeholder="Keterangan kategori"></textarea>

                    </div>

                </div>

                {{-- Tombol Formulir --}}
                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">

                        Batal

                    </button>

                    <button type="submit"
                            class="btn text-white"
                            style="background: #36764B">

                        Simpan

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

{{-- Modal Konfirmasi Hapus --}}
<div class="modal fade"
     id="deleteCategoryModal"
     tabindex="-1"
     aria-labelledby="deleteModalTitle"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 rounded-4">

            {{-- Judul Modal --}}
            <div class="modal-header">

                <h5 class="modal-title fw-bold"
                    id="deleteModalTitle">

                    Hapus Kategori

                </h5>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Tutup">
                </button>

            </div>

            {{-- Konfirmasi Penghapusan --}}
            <div class="modal-body">

                Apakah kamu yakin ingin menghapus kategori
                <strong id="deleteCategoryName"></strong>?

                <div id="deleteError"
                     class="alert alert-danger mt-3 mb-0"
                     role="alert" hidden>
                </div>

            </div>

            {{-- Tombol Konfirmasi --}}
            <div class="modal-footer">

                <button type="button"
                        class="btn btn-outline-secondary"
                        data-bs-dismiss="modal">

                    Batal

                </button>

                <button type="button"
                        class="btn btn-danger"
                        id="confirmDeleteBtn">

                    Hapus

                </button>

            </div>

        </div>

    </div>

</div>

@endsection

{{-- JavaScript --}}
@push('scripts')

    @unless($isPreview)

        <script src="https://cdn.jsdelivr.net/npm/axios@1/dist/axios.min.js"></script>

    @endunless

    <script src="{{ asset('js/keuangan-kategori.js') }}"></script>

@endpush