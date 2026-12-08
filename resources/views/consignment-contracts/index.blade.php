@extends('layouts.app')

@section('title', 'Daftar Kontrak Consignment')
@section('eyebrow', 'INVENTORY')
@section('heading', 'Daftar Kontrak Consignment')

@section('content')

<style>

    /*
    |--------------------------------------------------------------------------
    | DAFTAR KONTRAK CONSIGNMENT
    |--------------------------------------------------------------------------
    |
    | CSS khusus halaman daftar kontrak.
    | Tidak mengubah styling halaman lainnya.
    |
    */

    .ccl-content {
        padding: 24px;
    }

    .ccl-description {
        margin: 6px 0 0;
        color: #64748b;
        font-size: 13px;
        line-height: 1.6;
    }

    .ccl-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
    }

    .ccl-header-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    /*
    |--------------------------------------------------------------------------
    | RINGKASAN DATA
    |--------------------------------------------------------------------------
    */

    .ccl-summary {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }

    .ccl-summary-card {
        padding: 20px;
        border: 1px solid #d9e1ea;
        border-radius: 12px;
        background: #ffffff;
        box-shadow: 0 2px 6px rgba(15, 23, 42, .035);
    }

    .ccl-summary-label {
        display: block;
        margin-bottom: 10px;
        color: #64748b;
        font-size: 13px;
        font-weight: 600;
    }

    .ccl-summary-value {
        display: block;
        color: #172033;
        font-size: 28px;
        font-weight: 700;
        line-height: 1.2;
    }

    .ccl-summary-note {
        display: block;
        margin-top: 8px;
        color: #64748b;
        font-size: 12px;
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER KONTRAK
    |--------------------------------------------------------------------------
    */

    .ccl-filter {
        margin-bottom: 24px;
        padding: 20px;
        border: 1px solid #d9e1ea;
        border-radius: 12px;
        background: #f8fafc;
    }

    .ccl-filter-grid {
        display: grid;
        grid-template-columns:
            minmax(0, 1.3fr)
            minmax(0, 1fr)
            auto;
        align-items: end;
        gap: 16px;
    }

    .ccl-field {
        min-width: 0;
    }

    .ccl-label {
        display: block;
        margin-bottom: 8px;
        font-size: 13px;
        font-weight: 700;
        color: #334155;
    }

    .ccl-control {
        display: block;
        width: 100%;
        min-height: 44px;
        padding: 10px 12px;
        box-sizing: border-box;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #ffffff;
        color: #172033;
        font-size: 14px;
    }

    .ccl-control:focus {
        outline: none;
        border-color: #eab308;
        box-shadow: 0 0 0 3px rgba(234, 179, 8, .15);
    }

    .ccl-filter-actions {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /*
    |--------------------------------------------------------------------------
    | TABEL KONTRAK
    |--------------------------------------------------------------------------
    */

    .ccl-table-container {
        border: 1px solid #d9e1ea;
        border-radius: 12px;
        overflow: hidden;
        background: #ffffff;
    }

    .ccl-table-header {
        padding: 17px 20px;
        background: #f8fafc;
        border-bottom: 1px solid #d9e1ea;
        border-left: 4px solid #ffc400;
    }

    .ccl-table-header h3 {
        margin: 0;
        color: #172033;
        font-size: 16px;
        font-weight: 700;
    }

    .ccl-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .ccl-table {
        width: 100%;
        min-width: 980px;
        border-collapse: collapse;
    }

    .ccl-table th {
        padding: 14px 12px;
        background: #f8fafc;
        border-bottom: 1px solid #dce3ec;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        text-align: left;
        white-space: nowrap;
    }

    .ccl-table td {
        padding: 16px 12px;
        border-bottom: 1px solid #e2e8f0;
        background: #ffffff;
        color: #334155;
        font-size: 13px;
        vertical-align: middle;
    }

    .ccl-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .ccl-table tbody tr:hover td {
        background: #fffdf3;
    }

    .ccl-table td strong {
        display: block;
        color: #172033;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .ccl-table td small {
        display: block;
        margin-top: 5px;
        color: #64748b;
        font-size: 12px;
        overflow-wrap: anywhere;
    }

    .ccl-center {
        text-align: center !important;
    }

    .ccl-contract-number {
        color: #172033;
        font-weight: 700;
        text-decoration: none;
        overflow-wrap: anywhere;
    }

    .ccl-contract-number:hover {
        color: #927000;
        text-decoration: underline;
    }

    .ccl-document {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 8px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        background: #ffffff;
        color: #334155;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
    }

    .ccl-document:hover {
        background: #f1f5f9;
        color: #172033;
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS KONTRAK
    |--------------------------------------------------------------------------
    */

    .ccl-status {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }

    .ccl-status-active {
        color: #166534;
        background: #dcfce7;
        border: 1px solid #bbf7d0;
    }

    .ccl-status-completed {
        color: #1d4ed8;
        background: #dbeafe;
        border: 1px solid #bfdbfe;
    }

    .ccl-status-cancelled {
        color: #991b1b;
        background: #fee2e2;
        border: 1px solid #fecaca;
    }

    .ccl-status-unknown {
        color: #475569;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
    }

    /*
    |--------------------------------------------------------------------------
    | TOMBOL DETAIL
    |--------------------------------------------------------------------------
    */

    .ccl-detail-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 36px;
        padding: 8px 14px;
        border: 1px solid #ffc400;
        border-radius: 7px;
        background: #ffc400;
        color: #111827;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
    }

    .ccl-detail-button:hover {
        background: #edb600;
        color: #111827;
    }

    /*
    |--------------------------------------------------------------------------
    | KONDISI DATA KOSONG
    |--------------------------------------------------------------------------
    */

    .ccl-empty {
        padding: 45px 20px !important;
        text-align: center;
    }

    .ccl-empty-title {
        display: block;
        margin-bottom: 8px;
        color: #334155;
        font-size: 15px;
        font-weight: 700;
    }

    .ccl-empty-description {
        display: block;
        margin-bottom: 20px;
        color: #64748b;
        font-size: 13px;
        line-height: 1.6;
    }

    /*
    |--------------------------------------------------------------------------
    | PAGINATION
    |--------------------------------------------------------------------------
    */

    .ccl-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding: 16px 20px;
        border-top: 1px solid #e2e8f0;
        background: #f8fafc;
    }

    .ccl-pagination-info {
        color: #64748b;
        font-size: 12px;
    }

    .ccl-pagination-actions {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .ccl-page-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 36px;
        padding: 8px 14px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        background: #ffffff;
        color: #334155;
        text-decoration: none;
        font-size: 12px;
        font-weight: 600;
    }

    .ccl-page-link:hover {
        background: #f1f5f9;
    }

    .ccl-page-disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    /*
    |--------------------------------------------------------------------------
    | NOTIFIKASI
    |--------------------------------------------------------------------------
    */

    .ccl-success {
        padding: 15px 18px;
        margin-bottom: 20px;
        border: 1px solid #86efac;
        border-radius: 9px;
        background: #f0fdf4;
        color: #166534;
        font-size: 13px;
    }

    .ccl-error {
        padding: 15px 18px;
        margin-bottom: 20px;
        border: 1px solid #fecaca;
        border-radius: 9px;
        background: #fef2f2;
        color: #991b1b;
        font-size: 13px;
    }

    .ccl-information {
        margin-top: 20px;
        padding: 15px 18px;
        border: 1px solid #fde68a;
        border-radius: 9px;
        background: #fffdf2;
        color: #785e13;
        font-size: 13px;
        line-height: 1.7;
    }

    /*
    |--------------------------------------------------------------------------
    | RESPONSIVE
    |--------------------------------------------------------------------------
    */

    @media (max-width: 768px) {

        .ccl-content {
            padding: 16px;
        }

        .ccl-summary {
            grid-template-columns: 1fr;
        }

        .ccl-filter-grid {
            grid-template-columns: 1fr;
        }

        .ccl-header-actions {
            width: 100%;
        }

        .ccl-header-actions .button {
            flex: 1;
            text-align: center;
        }

        .ccl-filter-actions .button {
            flex: 1;
            text-align: center;
        }

        .ccl-pagination {
            justify-content: center;
        }
    }

</style>

{{-- NOTIFIKASI BERHASIL --}}

@if(session('success'))

    <div class="ccl-success" role="status">

        <strong>Berhasil!</strong>

        {{ session('success') }}

    </div>

@endif

{{-- NOTIFIKASI ERROR --}}

@if($errors->any())

    <div class="ccl-error" role="alert">

        <strong>Periksa kembali data berikut:</strong>

        <ul>

            @foreach($errors->all() as $error)

                <li>{{ $error }}</li>

            @endforeach

        </ul>

    </div>

@endif

<div class="panel">

    {{-- HEADER HALAMAN --}}

    <div class="panel-heading ccl-header">

        <div>

            <p class="eyebrow">

                CONSIGNMENT CUSTOMER

            </p>

            <h3>

                Daftar Kontrak Consignment

            </h3>

            <p class="ccl-description">

                Kelola kontrak kerja sama, kebutuhan parts,
                pengiriman dan pemakaian barang pelanggan.

            </p>

        </div>

        <div class="ccl-header-actions">

            <a
                href="{{ route('consignment-customer.index') }}"
                class="button button-ghost"
            >

                Kembali ke Stock Customer

            </a>

            <a
                href="{{ route(
                    'consignment-contracts.create',
                    $customerId > 0
                        ? ['customer_id' => $customerId]
                        : []
                ) }}"
                class="button button-primary"
            >

                + Buat Consignment

            </a>

        </div>

    </div>

    <div class="ccl-content">

        {{--
        |--------------------------------------------------------------------------
        | RINGKASAN KONTRAK
        |--------------------------------------------------------------------------
        --}}

        <div class="ccl-summary">

            <div class="ccl-summary-card">

                <span class="ccl-summary-label">

                    Total Kontrak

                </span>

                <strong class="ccl-summary-value">

                    {{ number_format(
                        $contracts->total(),
                        0,
                        ',',
                        '.'
                    ) }}

                </strong>

                <small class="ccl-summary-note">

                    Berdasarkan filter yang digunakan.

                </small>

            </div>

            <div class="ccl-summary-card">

                <span class="ccl-summary-label">

                    Kontrak Ditampilkan

                </span>

                <strong class="ccl-summary-value">

                    {{ $contracts->count() }}

                </strong>

                <small class="ccl-summary-note">

                    Jumlah kontrak pada halaman ini.

                </small>

            </div>

        </div>

        {{--
        |--------------------------------------------------------------------------
        | FILTER DAN PENCARIAN
        |--------------------------------------------------------------------------
        --}}

        <form
            method="GET"
            action="{{ route('consignment-contracts.index') }}"
            class="ccl-filter"
        >

            <div class="ccl-filter-grid">

                <div class="ccl-field">

                    <label
                        for="cclSearch"
                        class="ccl-label"
                    >

                        Cari Kontrak

                    </label>

                    <input
                        type="search"
                        id="cclSearch"
                        name="search"
                        value="{{ $search }}"
                        class="ccl-control"
                        placeholder="Nomor kontrak atau nama pelanggan"
                    >

                </div>

                <div class="ccl-field">

                    <label
                        for="cclCustomer"
                        class="ccl-label"
                    >

                        Nama Pelanggan

                    </label>

                    <select
                        name="customer_id"
                        id="cclCustomer"
                        class="ccl-control"
                    >

                        <option value="">

                            -- Semua Pelanggan --

                        </option>

                        @foreach($customers as $customer)

                            <option
                                value="{{ $customer->id }}"
                                @selected(
                                    (int) $customerId
                                        === (int) $customer->id
                                )
                            >

                                {{ $customer->name }}
                                ({{ $customer->code }})

                            </option>

                        @endforeach

                    </select>

                </div>

                <div class="ccl-filter-actions">

                    <button
                        type="submit"
                        class="button button-primary"
                    >

                        Cari

                    </button>

                    <a
                        href="{{ route(
                            'consignment-contracts.index'
                        ) }}"
                        class="button button-ghost"
                    >

                        Reset

                    </a>

                </div>

            </div>

        </form>

        {{--
        |--------------------------------------------------------------------------
        | TABEL DAFTAR KONTRAK
        |--------------------------------------------------------------------------
        --}}

        <section class="ccl-table-container">

            <div class="ccl-table-header">

                <h3>

                    Data Kontrak Consignment

                </h3>

            </div>

            <div class="ccl-table-wrap">

                <table class="ccl-table">

                    <thead>

                        <tr>

                            <th class="ccl-center">
                                No
                            </th>

                            <th>
                                Nomor Kontrak
                            </th>

                            <th>
                                Tanggal Kontrak
                            </th>

                            <th>
                                Nama Pelanggan
                            </th>

                            <th class="ccl-center">
                                Jumlah Parts
                            </th>

                            <th>
                                Dokumen Kontrak
                            </th>

                            <th class="ccl-center">
                                Status
                            </th>

                            <th class="ccl-center">
                                Aksi
                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse($contracts as $contract)

                            @php

                                $statusClass = match (
                                    $contract->status
                                ) {

                                    'active' =>
                                        'ccl-status-active',

                                    'completed' =>
                                        'ccl-status-completed',

                                    'cancelled' =>
                                        'ccl-status-cancelled',

                                    default =>
                                        'ccl-status-unknown',
                                };

                            @endphp

                            <tr>

                                {{-- NOMOR URUT --}}

                                <td class="ccl-center">

                                    {{ $contracts->firstItem()
                                        + $loop->index }}

                                </td>

                                {{-- NOMOR KONTRAK --}}

                                <td>

                                    <a
                                        href="{{ route(
                                            'consignment-contracts.show',
                                            $contract
                                        ) }}"
                                        class="ccl-contract-number"
                                    >

                                        {{ $contract->contract_number }}

                                    </a>

                                </td>

                                {{-- TANGGAL KONTRAK --}}

                                <td>

                                    {{ $contract->contract_date
                                        ?->format('d/m/Y')
                                        ?? '-' }}

                                </td>

                                {{-- PELANGGAN --}}

                                <td>

                                    <strong>

                                        {{ $contract->customer?->name
                                            ?? '-' }}

                                    </strong>

                                    <small>

                                        {{ $contract->customer?->code
                                            ?? '-' }}

                                    </small>

                                </td>

                                {{-- JUMLAH ITEM PARTS --}}

                                <td class="ccl-center">

                                    <strong>

                                        {{ $contract->items_count }}

                                    </strong>

                                    <small>

                                        Jenis Parts

                                    </small>

                                </td>

                                {{-- DOKUMEN KONTRAK --}}

                                <td>

                                    @if($contract->contract_file_path)

                                        <a
                                            href="{{ route(
                                                'consignment-contracts.download',
                                                $contract
                                            ) }}"
                                            class="ccl-document"
                                        >

                                            Unduh Kontrak

                                        </a>

                                        <small>

                                            {{ \Illuminate\Support\Str::limit(
                                                $contract->contract_file_name
                                                    ?? 'Dokumen Kontrak',
                                                35
                                            ) }}

                                        </small>

                                    @else

                                        <small>

                                            Tidak ada dokumen

                                        </small>

                                    @endif

                                </td>

                                {{-- STATUS KONTRAK --}}

                                <td class="ccl-center">

                                    <span class="ccl-status {{ $statusClass }}">

                                        {{ $contract->status_label }}

                                    </span>

                                </td>

                                {{-- TOMBOL DETAIL --}}

                                <td class="ccl-center">

                                    <a
                                        href="{{ route(
                                            'consignment-contracts.show',
                                            $contract
                                        ) }}"
                                        class="ccl-detail-button"
                                    >

                                        Detail Kontrak

                                    </a>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td
                                    colspan="8"
                                    class="ccl-empty"
                                >

                                    @if(
                                        $search !== ''
                                        || $customerId > 0
                                    )

                                        <span class="ccl-empty-title">

                                            Kontrak tidak ditemukan

                                        </span>

                                        <span class="ccl-empty-description">

                                            Coba gunakan kata kunci
                                            atau filter pelanggan lainnya.

                                        </span>

                                        <a
                                            href="{{ route(
                                                'consignment-contracts.index'
                                            ) }}"
                                            class="button button-ghost"
                                        >

                                            Reset Filter

                                        </a>

                                    @else

                                        <span class="ccl-empty-title">

                                            Belum ada Kontrak Consignment

                                        </span>

                                        <span class="ccl-empty-description">

                                            Buat kontrak pertama untuk
                                            mencatat kebutuhan item parts
                                            pelanggan.

                                        </span>

                                        <a
                                            href="{{ route(
                                                'consignment-contracts.create'
                                            ) }}"
                                            class="button button-primary"
                                        >

                                            + Buat Consignment

                                        </a>

                                    @endif

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            {{--
            |--------------------------------------------------------------------------
            | PAGINATION
            |--------------------------------------------------------------------------
            --}}

            <div class="ccl-pagination">

                <span class="ccl-pagination-info">

                    @if($contracts->total() > 0)

                        Menampilkan

                        {{ $contracts->firstItem() }}

                        -

                        {{ $contracts->lastItem() }}

                        dari

                        {{ $contracts->total() }}

                        kontrak.

                    @else

                        Belum ada data kontrak.

                    @endif

                </span>

                @if($contracts->hasPages())

                    <div class="ccl-pagination-actions">

                        @if($contracts->onFirstPage())

                            <span class="ccl-page-link ccl-page-disabled">

                                Sebelumnya

                            </span>

                        @else

                            <a
                                href="{{ $contracts->previousPageUrl() }}"
                                class="ccl-page-link"
                            >

                                Sebelumnya

                            </a>

                        @endif

                        <span class="ccl-pagination-info">

                            {{ $contracts->currentPage() }}

                            /

                            {{ $contracts->lastPage() }}

                        </span>

                        @if($contracts->hasMorePages())

                            <a
                                href="{{ $contracts->nextPageUrl() }}"
                                class="ccl-page-link"
                            >

                                Selanjutnya

                            </a>

                        @else

                            <span class="ccl-page-link ccl-page-disabled">

                                Selanjutnya

                            </span>

                        @endif

                    </div>

                @endif

            </div>

        </section>

        {{-- INFORMASI SISTEM --}}

        <div class="ccl-information">

            <strong>Informasi:</strong>

            Kontrak Consignment digunakan untuk mencatat
            kebutuhan barang berdasarkan kerja sama
            dengan pelanggan.

            Pembuatan kontrak tidak mengubah saldo persediaan.

            Informasi pengiriman dan pemakaian parts
            dapat dilihat melalui halaman detail kontrak.

        </div>

    </div>

</div>

@endsection