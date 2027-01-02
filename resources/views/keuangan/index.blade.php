@extends('layouts.app')

@section('title', 'Keuangan - RuangKas')

@section('topbar-welcome')
    <h3 class="fw-bold mb-1">Keuangan</h3>
    <p class="text-secondary mb-0">
        Kelola keuangan usaha dengan mudah.
    </p>
@endsection

@section('content')

@php
    $isPreview = $isPreview ?? false;

    $cards = [
        ['id' => 'saldo_akhir', 'title' => 'Saldo Akhir',
         'icon' => 'bi-wallet2', 'example' => 'Rp700.000'],

        ['id' => 'total_pemasukan', 'title' => 'Pemasukan',
         'icon' => 'bi-arrow-down-left', 'example' => 'Rp800.000'],

        ['id' => 'total_pengeluaran', 'title' => 'Pengeluaran',
         'icon' => 'bi-arrow-up-right', 'example' => 'Rp600.000'],

        ['id' => 'arus_kas_bersih', 'title' => 'Arus Kas Bersih',
         'icon' => 'bi-graph-up-arrow', 'example' => 'Rp200.000'],
    ];

    $transactions = [
        [
            'title' => 'Catat Pemasukan',
            'description' => 'Tambahkan uang masuk.',
            'icon' => 'bi-arrow-down-left-circle',
            'url' => '/keuangan/pemasukan/tambah',
        ],
        [
            'title' => 'Catat Pengeluaran',
            'description' => 'Tambahkan uang keluar.',
            'icon' => 'bi-arrow-up-right-circle',
            'url' => '/keuangan/pengeluaran/tambah',
        ],
        [
            'title' => 'Kelola Pemasukan',
            'description' => 'Lihat dan ubah pemasukan.',
            'icon' => 'bi-journal-check',
            'url' => '/keuangan/pemasukan',
        ],
        [
            'title' => 'Kelola Pengeluaran',
            'description' => 'Lihat dan ubah pengeluaran.',
            'icon' => 'bi-journal-minus',
            'url' => '/keuangan/pengeluaran',
        ],
    ];

    $masters = [
        [
            'title' => 'Master Kategori',
            'description' => 'Kelola kategori transaksi.',
            'icon' => 'bi-tags',
            'url' => '/keuangan/kategori',
        ],
        [
            'title' => 'Master Akun Kas',
            'description' => 'Kelola akun dan saldo awal.',
            'icon' => 'bi-bank',
            'url' => '/keuangan/akun-kas',
        ],
    ];
@endphp

{{-- Ringkasan Keuangan --}}

<h4 class="fw-bold mb-3">Ringkasan Keuangan</h4>

@if($isPreview)
    <p class="text-secondary small">
        Pratinjau data contoh Januari 2027
    </p>
@endif

<div class="row g-3 mb-5">

    @foreach($cards as $card)

        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">

                    <i class="bi {{ $card['icon'] }}
                              fs-3 text-success"></i>

                    <p class="text-secondary mt-3 mb-1">
                        {{ $card['title'] }}
                    </p>

                    <h4 class="fw-bold mb-0"
                        id="{{ $card['id'] }}">
                        {{ $isPreview ? $card['example'] : '—' }}
                    </h4>

                </div>
            </div>
        </div>

    @endforeach

</div>


{{-- Menu Pengelolaan --}}

<div class="row g-4">

    {{-- Transaksi Keuangan --}}

    <div class="col-xl-8">

        <h5 class="fw-bold mb-3">Transaksi Keuangan</h5>

        <div class="row g-3">

            @foreach($transactions as $menu)

                <div class="col-md-6">

                    <a class="card border-0 shadow-sm rounded-4
                              text-decoration-none text-dark h-100"
                       @if(!$isPreview)
                           href="{{ url($menu['url']) }}"
                       @else
                           aria-disabled="true"
                       @endif>

                        <div class="card-body d-flex
                                    align-items-center gap-3 p-3">

                            <div class="bg-success-subtle
                                        rounded-3 p-3">
                                <i class="bi {{ $menu['icon'] }}
                                          fs-4 text-success"></i>
                            </div>

                            <div class="flex-grow-1">
                                <h6 class="fw-bold mb-1">
                                    {{ $menu['title'] }}
                                </h6>

                                <small class="text-secondary">
                                    {{ $menu['description'] }}
                                </small>
                            </div>

                            <i class="bi bi-arrow-right text-success"></i>

                        </div>

                    </a>

                </div>

            @endforeach

        </div>

    </div>


    {{-- Data Master --}}

    <div class="col-xl-4">

        <h5 class="fw-bold mb-3">Data Master</h5>

        <div class="row g-3">

            @foreach($masters as $menu)

                <div class="col-md-6 col-xl-12">

                    <a class="card border-0 shadow-sm rounded-4
                              text-decoration-none text-dark h-100"
                       @if(!$isPreview)
                           href="{{ url($menu['url']) }}"
                       @else
                           aria-disabled="true"
                       @endif>

                        <div class="card-body d-flex
                                    align-items-center gap-3 p-3">

                            <div class="bg-success-subtle rounded-3 p-3">
                                <i class="bi {{ $menu['icon'] }}
                                          fs-4 text-success"></i>
                            </div>

                            <div class="flex-grow-1">
                                <h6 class="fw-bold mb-1">
                                    {{ $menu['title'] }}
                                </h6>

                                <small class="text-secondary">
                                    {{ $menu['description'] }}
                                </small>
                            </div>

                            <i class="bi bi-arrow-right text-success"></i>

                        </div>

                    </a>

                </div>

            @endforeach

        </div>

    </div>

</div>

@endsection