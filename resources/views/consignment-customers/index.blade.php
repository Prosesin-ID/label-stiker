@extends('layouts.app')

@section('title', 'Stock Consignment Gudang Customer')
@section('eyebrow', 'INVENTORY')
@section('heading', 'Stock Consignment Gudang Customer')

@section('content')

@php

    $selectedCustomer = $customers->firstWhere(
        'id',
        request('customer_id')
    );

    $selectedProduct = $products->firstWhere(
        'id',
        request('product_id')
    );

    $editCustomerHasErrors = $errors->any()
        && (string) old('editing_customer_id')
            === (string) ($selectedCustomer?->id ?? '');

    $formatQty = static function ($value) {

        return rtrim(
            rtrim(
                number_format(
                    (float) $value,
                    4,
                    ',',
                    '.'
                ),
                '0'
            ),
            ','
        );
    };

    $registeredItem = null;

    if ($selectedCustomer && $selectedProduct) {

        $registeredItem = $consignmentItems
            ->first(function ($item) use (
                $selectedCustomer,
                $selectedProduct
            ) {

                return
                    (int) $item->customer_id
                        === (int) $selectedCustomer->id

                    &&

                    (int) $item->product_id
                        === (int) $selectedProduct->id;
            });
    }

    $activeCustomerWarehouses = $customerWarehouses
        ->filter(function ($warehouse) use (
            $selectedCustomer
        ) {

            return $selectedCustomer
                && $warehouse->is_active
                && (int) $warehouse->customer_id
                    === (int) $selectedCustomer->id;

        })->values();

    $selectedItemBalances =
        $activeCustomerWarehouses
            ->mapWithKeys(function ($warehouse) use (
                $balancesByWarehouse,
                $selectedProduct
            ) {

                $balance = $balancesByWarehouse
                    ->get(
                        $warehouse->id,
                        collect()
                    )
                    ->firstWhere(
                        'product_id',
                        $selectedProduct?->id
                    );

                return [
                    $warehouse->id =>
                        (float) (
                            $balance?->quantity ?? 0
                        ),
                ];
            });

@endphp

<style>

    /*
    |--------------------------------------------------------------------------
    | STOCK CONSIGNMENT CUSTOMER
    |--------------------------------------------------------------------------
    */

    .cc-content {
        padding: 24px;
    }

    .cc-filter-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    .cc-card {
        background: #ffffff;
        border: 1px solid #d9e1ea;
        border-radius: 12px;
        padding: 20px;
        min-width: 0;
        box-shadow: 0 2px 6px rgba(15, 23, 42, .035);
    }

    .cc-filter-card {
        background: #fbfcfe;
    }

    .cc-card-label {
        display: block;
        font-size: 13px;
        font-weight: 700;
        color: #475569;
        margin-bottom: 10px;
    }

    .cc-control {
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
        line-height: 1.5;
    }

    .cc-control:focus {
        outline: none;
        border-color: #eab308;
        box-shadow: 0 0 0 3px rgba(234, 179, 8, .15);
    }

    .cc-detail-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }

    .cc-info-card {
        margin-top: 20px;
        border: 1px solid #d9e1ea;
        border-radius: 12px;
        background: #ffffff;
        overflow: hidden;
        box-shadow: 0 2px 6px rgba(15, 23, 42, .035);
    }

    .cc-info-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 17px 20px;
        background: #f8fafc;
        border-bottom: 1px solid #d9e1ea;
        border-left: 4px solid #f8c400;
    }

    .cc-info-header h3 {
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        color: #172033;
    }

    .cc-info-body {
        padding: 20px;
    }

    .cc-info-field {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        padding: 15px 16px;
        min-width: 0;
    }

    .cc-field-label {
        display: block;
        font-size: 12px;
        font-weight: 700;
        color: #64748b;
        letter-spacing: .3px;
        margin-bottom: 8px;
    }

    .cc-field-value {
        display: block;
        font-size: 14px;
        font-weight: 600;
        color: #172033;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .cc-info-actions {
        margin-top: 18px;
        padding-top: 16px;
        border-top: 1px solid #e2e8f0;
    }

    .cc-edit-details {
        width: 100%;
    }

    .cc-edit-toggle {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 42px;
        padding: 0 20px;
        background: #ffc400;
        border: 1px solid #ffc400;
        border-radius: 9px;
        color: #111827;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        list-style: none;
        user-select: none;
        box-sizing: border-box;
    }

    .cc-edit-toggle::-webkit-details-marker {
        display: none;
    }

    .cc-edit-toggle:hover {
        background: #edb600;
    }

    .cc-edit-toggle:focus-visible {
        outline: 3px solid rgba(234, 179, 8, .4);
        outline-offset: 3px;
    }

    .cc-edit-panel {
        margin-top: 18px;
        padding: 20px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #fbfcfe;
    }

    .cc-edit-title {
        margin: 0 0 6px;
        font-size: 16px;
        font-weight: 700;
        color: #172033;
    }

    .cc-edit-description {
        margin: 0 0 20px;
        color: #64748b;
        font-size: 13px;
        line-height: 1.6;
    }

    .cc-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    .cc-form-label {
        display: block;
        font-size: 13px;
        font-weight: 700;
        color: #334155;
        margin-bottom: 8px;
    }

    .cc-help-text {
        display: block;
        margin-top: 7px;
        color: #64748b;
        font-size: 12px;
        line-height: 1.5;
    }

    .cc-error-text {
        display: block;
        margin-top: 7px;
        color: #dc2626;
        font-size: 12px;
    }

    .cc-edit-note {
        margin-top: 17px;
        padding: 12px 14px;
        background: #fffdf2;
        border: 1px solid #fde68a;
        border-radius: 8px;
        color: #785e13;
        font-size: 12px;
        line-height: 1.6;
    }

    .cc-action-row {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 18px;
    }

    .cc-muted-text {
        color: #64748b;
        font-size: 12px;
    }

    .cc-add-item {
        margin-top: 20px;
        padding: 18px 20px;
        background: #f8fafc;
        border: 1px solid #d9e1ea;
        border-radius: 10px;
    }

    /*
    |--------------------------------------------------------------------------
    | TABEL SALDO
    |--------------------------------------------------------------------------
    */

    .cc-stock-table {
        width: 100%;
        min-width: 980px;
        border-collapse: collapse;
    }

    .cc-stock-table th {
        padding: 14px 16px;
        background: #f8fafc;
        border: 1px solid #dce3ec;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        text-align: left;
        white-space: nowrap;
    }

    .cc-stock-table td {
        padding: 14px 16px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        color: #334155;
        font-size: 13px;
        vertical-align: top;
    }

    .cc-stock-table tbody tr:hover td {
        background: #fffdf3;
    }

    .cc-stock-table td strong {
        display: block;
        font-weight: 700;
        color: #172033;
    }

    .cc-stock-table td small {
        display: block;
        margin-top: 5px;
        color: #64748b;
        font-size: 12px;
        overflow-wrap: anywhere;
    }

    .cc-success-box {
        padding: 14px 18px;
        margin-bottom: 18px;
        border: 1px solid #86efac;
        border-radius: 9px;
        background: #f0fdf4;
        color: #166534;
        font-size: 14px;
    }

    /*
    |--------------------------------------------------------------------------
    | PANEL TRANSAKSI
    |--------------------------------------------------------------------------
    */

    .cc-transaction-card {
        margin-top: 20px;
        border: 1px solid #d9e1ea;
        border-radius: 12px;
        background: #fff;
        overflow: hidden;
    }

    .cc-transaction-buttons {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    .cc-tx-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 42px;
        padding: 10px 18px;
        border-radius: 8px;
        border: 1px solid #d9e1ea;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        background: #ffffff;
        color: #334155;
    }

    .cc-tx-button:hover {
        background: #f8fafc;
    }

    .cc-tx-button.is-active {
        background: #ffc400;
        border-color: #ffc400;
        color: #111827;
    }

    .cc-transaction-form {
        margin-top: 18px;
        padding: 20px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #fbfcfe;
    }

    .cc-transaction-form[hidden],
    .cc-tx-field[hidden] {
        display: none !important;
    }

    .cc-form-full {
        grid-column: 1 / -1;
    }

    .cc-balance-display {
        margin-top: 14px;
        padding: 14px 16px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        font-size: 13px;
        color: #334155;
    }

    .cc-balance-display strong {
        display: inline-block;
        margin-left: 6px;
        font-size: 17px;
        color: #172033;
    }

    .cc-confirm {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        margin-top: 18px;
        font-size: 13px;
        line-height: 1.5;
        color: #475569;
        cursor: pointer;
    }

    .cc-confirm input {
        width: 17px;
        height: 17px;
        flex-shrink: 0;
        accent-color: #eab308;
    }

    .cc-status-registered {
        display: inline-flex;
        align-items: center;
        padding: 8px 12px;
        background: #f0fdf4;
        color: #166534;
        border: 1px solid #bbf7d0;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 700;
    }

    .cc-qty-in {
        color: #15803d !important;
        font-weight: 700;
    }

    .cc-qty-out {
        color: #dc2626 !important;
        font-weight: 700;
    }

    .cc-history-panel {
        margin-top: 24px;
    }

    .cc-history-notes {
        min-width: 240px;
        max-width: 420px;
        overflow-wrap: anywhere;
        white-space: normal;
    }

    .cc-history-caption {
        margin-top: 5px;
        font-size: 12px;
        color: #64748b;
    }

    @media (max-width: 768px) {

        .cc-content {
            padding: 16px;
        }

        .cc-filter-grid,
        .cc-form-grid,
        .cc-detail-grid {
            grid-template-columns: 1fr;
        }

        .cc-card,
        .cc-info-body {
            padding: 16px;
        }

        .cc-info-header {
            padding: 15px 16px;
        }

        .cc-edit-panel,
        .cc-transaction-form {
            padding: 16px;
        }

        .cc-edit-toggle {
            width: 100%;
        }

        .cc-action-row .button {
            width: 100%;
        }

        .cc-tx-button {
            flex: 1;
        }
    }

</style>

{{-- PESAN BERHASIL --}}

@if(session('success'))

    <div class="cc-success-box" role="status">

        <strong>Berhasil!</strong>

        {{ session('success') }}

    </div>

@endif

{{-- PESAN VALIDASI --}}

@if($errors->any())

    <div class="error-box access-error">

        <strong>Periksa data berikut:</strong>

        <ul>

            @foreach($errors->all() as $error)

                <li>{{ $error }}</li>

            @endforeach

        </ul>

    </div>

@endif

<div class="panel">

    {{-- HEADER HALAMAN --}}

    <div class="panel-heading">

        <div>

            <p class="eyebrow">
                CONSIGNMENT CUSTOMER
            </p>

            <h3>
                Data Stock Consignment Gudang Customer
            </h3>

        </div>

        @if(
            \Illuminate\Support\Facades\Route::has('consignment-contracts.index')
            && \Illuminate\Support\Facades\Route::has('consignment-contracts.create')
        )

            <div style="display:flex; align-items:center; justify-content:flex-end; flex-wrap:wrap; gap:10px;">

                <a
                    href="{{ route(
                        'consignment-contracts.index',
                        $selectedCustomer
                            ? ['customer_id' => $selectedCustomer->id]
                            : []
                    ) }}"
                    class="button button-ghost"
                >
                    Daftar Kontrak Consignment
                </a>

                <a
                    href="{{ route(
                        'consignment-contracts.create',
                        $selectedCustomer
                            ? ['customer_id' => $selectedCustomer->id]
                            : []
                    ) }}"
                    class="button button-primary"
                >
                    + Buat Consignment
                </a>

            </div>

        @endif

    </div>

    <div class="cc-content">

        {{-- FILTER PELANGGAN DAN ITEM --}}

        <form
            method="GET"
            action="{{ route('consignment-customer.index') }}"
        >

            <div class="cc-filter-grid">

                {{-- NAMA PELANGGAN --}}

                <div class="cc-card cc-filter-card">

                    <label
                        for="customer_id"
                        class="cc-card-label"
                    >
                        Nama Pelanggan
                    </label>

                    <select
                        id="customer_id"
                        name="customer_id"
                        class="cc-control"
                        onchange="this.form.submit()"
                    >

                        <option value="">
                            -- Semua Pelanggan --
                        </option>

                        @foreach($customers as $customer)

                            <option
                                value="{{ $customer->id }}"
                                @selected(
                                    $selectedCustomer?->id === $customer->id
                                )
                            >

                                {{ $customer->name }}
                                ({{ $customer->code }})

                            </option>

                        @endforeach

                    </select>

                </div>

                {{-- DATA ITEM PARTS --}}

                <div class="cc-card cc-filter-card">

                    <label
                        for="product_id"
                        class="cc-card-label"
                    >

                        Data Item Parts Consignment

                    </label>

                    <select
                        id="product_id"
                        name="product_id"
                        class="cc-control"
                        onchange="this.form.submit()"
                    >

                        <option value="">
                            -- Pilih Item Parts --
                        </option>

                        @foreach($products as $product)

                            <option
                                value="{{ $product->id }}"
                                @selected(
                                    $selectedProduct?->id === $product->id
                                )
                            >

                                {{ $product->name }}
                                ({{ $product->sku }})

                            </option>

                        @endforeach

                    </select>

                </div>

            </div>

        </form>

        {{-- INFORMASI PELANGGAN --}}

        @if($selectedCustomer)

            <section class="cc-info-card">

                <div class="cc-info-header">

                    <h3>Informasi Pelanggan</h3>

                </div>

                <div class="cc-info-body">

                    <div class="cc-detail-grid">

                        <div class="cc-info-field">

                            <span class="cc-field-label">
                                NAMA PELANGGAN
                            </span>

                            <span class="cc-field-value">

                                {{ $selectedCustomer->name }}

                            </span>

                        </div>

                        <div class="cc-info-field">

                            <span class="cc-field-label">
                                KODE PELANGGAN
                            </span>

                            <span class="cc-field-value">

                                {{ $selectedCustomer->code }}

                            </span>

                        </div>

                        <div class="cc-info-field">

                            <span class="cc-field-label">
                                ALAMAT PELANGGAN
                            </span>

                            <span class="cc-field-value">

                                {{ $selectedCustomer->address ?: '-' }}

                            </span>

                        </div>

                    </div>

                    {{-- FORM EDIT PELANGGAN --}}

                    <div class="cc-info-actions">

                        <details
                            class="cc-edit-details"
                            @if($editCustomerHasErrors)
                                open
                            @endif
                        >

                            <summary class="cc-edit-toggle">

                                Edit Pelanggan

                            </summary>

                            <div class="cc-edit-panel">

                                <h3 class="cc-edit-title">

                                    Edit Data Pelanggan

                                </h3>

                                <p class="cc-edit-description">

                                    Ubah nama atau kode pelanggan
                                    melalui formulir berikut.

                                </p>

                                <form
                                    method="POST"
                                    action="{{ route(
                                        'consignment-customer.customers.update',
                                        [
                                            'customer' =>
                                                $selectedCustomer->id
                                        ]
                                    ) }}"
                                >

                                    @csrf

                                    @method('PUT')

                                    <input
                                        type="hidden"
                                        name="editing_customer_id"
                                        value="{{ $selectedCustomer->id }}"
                                    >

                                    <input
                                        type="hidden"
                                        name="return_product_id"
                                        value="{{ $selectedProduct?->id }}"
                                    >

                                    <div class="cc-form-grid">

                                        {{-- EDIT NAMA --}}

                                        <div>

                                            <label
                                                for="edit_customer_name"
                                                class="cc-form-label"
                                            >

                                                Nama Pelanggan

                                                <span style="color:#dc2626">
                                                    *
                                                </span>

                                            </label>

                                            <input
                                                type="text"
                                                id="edit_customer_name"
                                                name="name"
                                                class="cc-control"
                                                value="{{ $editCustomerHasErrors
                                                    ? old('name')
                                                    : $selectedCustomer->name }}"
                                                maxlength="160"
                                                required
                                                autocomplete="off"
                                            >

                                            @error('name')

                                                <small class="cc-error-text">

                                                    {{ $message }}

                                                </small>

                                            @enderror

                                        </div>

                                        {{-- EDIT KODE --}}

                                        <div>

                                            <label
                                                for="edit_customer_code"
                                                class="cc-form-label"
                                            >

                                                Kode Pelanggan

                                                <span style="color:#dc2626">
                                                    *
                                                </span>

                                            </label>

                                            <input
                                                type="text"
                                                id="edit_customer_code"
                                                name="code"
                                                class="cc-control"
                                                value="{{ $editCustomerHasErrors
                                                    ? old('code')
                                                    : $selectedCustomer->code }}"
                                                maxlength="40"
                                                required
                                                autocomplete="off"
                                            >

                                            <small class="cc-help-text">

                                                Maksimal 40 karakter
                                                dan tidak boleh duplikat.

                                            </small>

                                            @error('code')

                                                <small class="cc-error-text">

                                                    {{ $message }}

                                                </small>

                                            @enderror

                                        </div>

                                    </div>

                                    <div class="cc-edit-note">

                                        Perubahan nama dan kode tidak
                                        mengganti ID pelanggan maupun
                                        mengubah saldo stok consignment.

                                    </div>

                                    <div class="cc-action-row">

                                        <button
                                            type="submit"
                                            class="button button-primary"
                                        >

                                            Simpan Perubahan

                                        </button>

                                        <span class="cc-muted-text">

                                            Tutup panel untuk membatalkan.

                                        </span>

                                    </div>

                                </form>

                            </div>

                        </details>

                    </div>

                </div>

            </section>

        @endif

        {{-- INFORMASI ITEM PARTS --}}

        @if($selectedProduct)

            <section class="cc-info-card">

                <div class="cc-info-header">

                    <h3>Informasi Item Parts</h3>

                </div>

                <div class="cc-info-body">

                    <div class="cc-detail-grid">

                        <div class="cc-info-field">

                            <span class="cc-field-label">

                                NAMA ITEM

                            </span>

                            <span class="cc-field-value">

                                {{ $selectedProduct->name }}

                            </span>

                        </div>

                        <div class="cc-info-field">

                            <span class="cc-field-label">

                                CUSTOMER NO

                            </span>

                            <span class="cc-field-value">

                                {{ $selectedProduct->customer_part_no ?: '-' }}

                            </span>

                        </div>

                        <div class="cc-info-field">

                            <span class="cc-field-label">

                                WAF NO (SKU)

                            </span>

                            <span class="cc-field-value">

                                {{ $selectedProduct->sku }}

                            </span>

                        </div>

                        <div class="cc-info-field">

                            <span class="cc-field-label">

                                UNIT

                            </span>

                            <span class="cc-field-value">

                                {{ $selectedProduct->uom }}

                            </span>

                        </div>

                    </div>

                </div>

            </section>

        @endif

        {{-- TAMBAHKAN ITEM CONSIGNMENT --}}

        @if($selectedCustomer && $selectedProduct)

            <div class="cc-add-item">

                @if($registeredItem)

                    <span class="cc-status-registered">

                        &#10003; Item Consignment sudah terdaftar

                    </span>

                @else

                    <form
                        method="POST"
                        action="{{ route('consignment-customer.store') }}"
                    >

                        @csrf

                        <input
                            type="hidden"
                            name="action"
                            value="register"
                        >

                        <input
                            type="hidden"
                            name="customer_id"
                            value="{{ $selectedCustomer->id }}"
                        >

                        <input
                            type="hidden"
                            name="product_id"
                            value="{{ $selectedProduct->id }}"
                        >

                        <button
                            type="submit"
                            class="button button-primary"
                        >

                            + Tambahkan Item Consignment

                        </button>

                    </form>

                @endif

            </div>

        @endif

        {{--
        |--------------------------------------------------------------------------
        | TRANSAKSI STOCK CONSIGNMENT
        |--------------------------------------------------------------------------
        --}}

        @if(
            $selectedCustomer &&
            $selectedProduct &&
            $registeredItem
        )

            <section class="cc-transaction-card">

                <div class="cc-info-header">

                    <h3>

                        Transaksi Stock Consignment

                    </h3>

                </div>

                <div class="cc-info-body">

                    @if(!$selectedProduct->track_inventory)

                        <div class="cc-edit-note">

                            Produk ini belum menggunakan
                            tracking inventory.

                            Transaksi stok tidak dapat dilakukan.

                        </div>

                    @elseif($activeCustomerWarehouses->isEmpty())

                        <div class="cc-edit-note">

                            Pelanggan belum memiliki gudang
                            Consignment Customer yang aktif.

                            Silakan buat atau aktifkan gudang
                            melalui menu Master gudang.

                        </div>

                    @elseif(!$canStockIn && !$canStockOut)

                        <div class="cc-edit-note">

                            Anda dapat melihat saldo stok,
                            tetapi tidak memiliki izin untuk
                            melakukan transaksi persediaan.

                        </div>

                    @else

                        <p class="cc-edit-description">

                            Pilih jenis transaksi sesuai
                            laporan customer. Setiap transaksi
                            akan memperbarui saldo persediaan.

                        </p>

                        <div class="cc-transaction-buttons">

                            @if($canStockIn)

                                <button
                                    type="button"
                                    class="cc-tx-button"
                                    data-cc-action="stock_in"
                                >

                                    &#8595; Stock In

                                </button>

                            @endif

                            @if($canStockOut)

                                <button
                                    type="button"
                                    class="cc-tx-button"
                                    data-cc-action="stock_out"
                                >

                                    &#8593; Stock Out

                                </button>

                            @endif

                            @if($canReturn)

                                <button
                                    type="button"
                                    class="cc-tx-button"
                                    data-cc-action="return"
                                >

                                    &#8617; Return ke WAF

                                </button>

                            @endif

                        </div>

                        {{-- FORM TRANSAKSI --}}

                        <form
                            method="POST"
                            action="{{ route('consignment-customer.store') }}"
                            class="cc-transaction-form"
                            id="ccTransactionForm"
                            hidden
                        >

                            @csrf

                            <input
                                type="hidden"
                                name="action"
                                id="ccTransactionAction"
                                value=""
                            >

                            <input
                                type="hidden"
                                name="customer_id"
                                value="{{ $selectedCustomer->id }}"
                            >

                            <input
                                type="hidden"
                                name="product_id"
                                value="{{ $selectedProduct->id }}"
                            >

                            <h3
                                class="cc-edit-title"
                                id="ccTransactionTitle"
                            >

                                Transaksi

                            </h3>

                            <p
                                class="cc-edit-description"
                                id="ccTransactionDescription"
                            ></p>

                            <div class="cc-form-grid">

                                {{-- GUDANG CUSTOMER --}}

                                <div>

                                    <label
                                        for="ccWarehouse"
                                        class="cc-form-label"
                                    >

                                        Gudang Customer *

                                    </label>

                                    <select
                                        name="warehouse_id"
                                        id="ccWarehouse"
                                        class="cc-control"
                                        required
                                    >

                                        <option value="">

                                            -- Pilih Gudang Customer --

                                        </option>

                                        @foreach(
                                            $activeCustomerWarehouses
                                            as $warehouse
                                        )

                                            <option
                                                value="{{ $warehouse->id }}"
                                                @selected(
                                                    (string) old('warehouse_id')
                                                        === (string) $warehouse->id
                                                )
                                            >

                                                {{ $warehouse->name }}
                                                ({{ $warehouse->code }})

                                            </option>

                                        @endforeach

                                    </select>

                                </div>

                                {{-- QUANTITY --}}

                                <div>

                                    <label
                                        for="ccQuantity"
                                        class="cc-form-label"
                                    >

                                        Quantity *

                                    </label>

                                    <input
                                        type="number"
                                        name="quantity"
                                        id="ccQuantity"
                                        min="0.0001"
                                        max="99999999"
                                        step="0.0001"
                                        value="{{ old('quantity') }}"
                                        class="cc-control"
                                        placeholder="Masukkan jumlah"
                                        required
                                    >

                                    <small class="cc-help-text">

                                        Satuan:
                                        {{ $selectedProduct->uom }}

                                    </small>

                                </div>

                                {{-- HARGA POKOK STOCK IN --}}

                                <div
                                    id="ccUnitCostField"
                                    class="cc-tx-field"
                                    hidden
                                >

                                    <label
                                        for="ccUnitCost"
                                        class="cc-form-label"
                                    >

                                        Harga Pokok Satuan *

                                    </label>

                                    <input
                                        type="number"
                                        name="unit_cost"
                                        id="ccUnitCost"
                                        min="0"
                                        max="999999999"
                                        step="0.0001"
                                        class="cc-control"
                                        value="{{ old('unit_cost') }}"
                                        placeholder="Masukkan harga pokok"
                                        disabled
                                    >

                                    <small class="cc-help-text">

                                        Isi harga pokok yang sesuai
                                        dengan laporan persediaan.

                                    </small>

                                </div>

                                {{-- GUDANG TUJUAN RETURN --}}

                                <div
                                    id="ccDestinationField"
                                    class="cc-tx-field"
                                    hidden
                                >

                                    <label
                                        for="ccDestination"
                                        class="cc-form-label"
                                    >

                                        Gudang Tujuan WAF *

                                    </label>

                                    <select
                                        name="destination_warehouse_id"
                                        id="ccDestination"
                                        class="cc-control"
                                        disabled
                                    >

                                        <option value="">

                                            -- Pilih Gudang WAF --

                                        </option>

                                        @foreach($wafWarehouses as $warehouse)

                                            <option
                                                value="{{ $warehouse->id }}"
                                                @selected(
                                                    (string) old('destination_warehouse_id')
                                                        === (string) $warehouse->id
                                                )
                                            >

                                                {{ $warehouse->name }}
                                                ({{ $warehouse->code }})

                                            </option>

                                        @endforeach

                                    </select>

                                    <small class="cc-help-text">

                                        Pilih gudang Consignment
                                        WAF tujuan pengembalian,
                                        misalnya WAF Jakarta.

                                    </small>

                                    @if($wafWarehouses->isEmpty())

                                        <small class="cc-error-text">

                                            Belum ada gudang
                                            Consignment WAF aktif.

                                        </small>

                                    @endif

                                </div>

                                {{-- CATATAN --}}

                                <div class="cc-form-full">

                                    <label
                                        for="ccNotes"
                                        class="cc-form-label"
                                    >

                                        Catatan / Nomor Referensi *

                                    </label>

                                    <textarea
                                        name="notes"
                                        id="ccNotes"
                                        class="cc-control"
                                        rows="3"
                                        maxlength="300"
                                        placeholder="Nomor laporan customer atau keterangan transaksi"
                                        required
                                    >{{ old('notes') }}</textarea>

                                </div>

                            </div>

                            {{-- SALDO GUDANG --}}

                            <div class="cc-balance-display">

                                Saldo tersedia:

                                <strong id="ccAvailableBalance">

                                    -

                                </strong>

                            </div>

                            {{-- INFORMASI TRANSAKSI --}}

                            <div
                                id="ccTransactionNote"
                                class="cc-edit-note"
                            ></div>

                            {{-- KONFIRMASI --}}

                            <label class="cc-confirm">

                                <input
                                    type="checkbox"
                                    name="confirmed"
                                    value="1"
                                    id="ccConfirmed"
                                    required
                                >

                                <span>

                                    Saya sudah memeriksa laporan,
                                    gudang, item, dan jumlah barang.

                                    Transaksi ini belum pernah
                                    dicatat sebelumnya.

                                </span>

                            </label>

                            <div class="cc-action-row">

                                <button
                                    type="submit"
                                    class="button button-primary"
                                    id="ccSubmitTransaction"
                                >

                                    Simpan Transaksi

                                </button>

                                <button
                                    type="button"
                                    class="button button-ghost"
                                    id="ccCancelTransaction"
                                >

                                    Batal

                                </button>

                            </div>

                        </form>

                    @endif

                </div>

            </section>

        @endif

    </div>

    {{-- HEADER TABEL STOCK CONSIGNMENT --}}

    <div class="panel-heading">

        <div>

            <p class="eyebrow">

                DATA STOCK CONSIGNMENT

            </p>

            <h3>

                @if($selectedCustomer)

                    Stock Consignment:
                    {{ $selectedCustomer->name }}

                @else

                    Semua Stock Consignment Customer

                @endif

            </h3>

        </div>

    </div>

    {{-- TABEL STOCK CONSIGNMENT --}}

    <div class="table-wrap">

        <table class="cc-stock-table">

            <thead>

                <tr>

                    <th>No</th>
                    <th>Nama Pelanggan</th>
                    <th>Gudang Customer</th>
                    <th>Item Parts</th>
                    <th>Customer No</th>
                    <th>WAF No</th>
                    <th>Unit</th>
                    <th>Saldo Stock</th>

                </tr>

            </thead>

            <tbody>

                @forelse($consignmentItems as $item)

                    @php

                        $itemWarehouses =
                            $customerWarehouses->where(
                                'customer_id',
                                $item->customer_id
                            );

                    @endphp

                    @forelse($itemWarehouses as $warehouse)

                        @php

                            $balance =
                                $balancesByWarehouse
                                    ->get(
                                        $warehouse->id,
                                        collect()
                                    )
                                    ->firstWhere(
                                        'product_id',
                                        $item->product_id
                                    );

                            $stockQuantity = $balance
                                ? (float) $balance->quantity
                                : 0;

                        @endphp

                        <tr>

                            <td>

                                {{ $item->id }}

                            </td>

                            <td>

                                <strong>

                                    {{ $item->customer?->name ?? '-' }}

                                </strong>

                                <small>

                                    {{ $item->customer?->code ?? '-' }}

                                </small>

                            </td>

                            <td>

                                <strong>

                                    {{ $warehouse->name }}

                                </strong>

                                <small class="mono">

                                    {{ $warehouse->code }}

                                </small>

                                @if(!$warehouse->is_active)

                                    <small>

                                        Gudang tidak aktif

                                    </small>

                                @endif

                            </td>

                            <td>

                                <strong>

                                    {{ $item->product?->name ?? '-' }}

                                </strong>

                            </td>

                            <td>

                                {{ $item->product?->customer_part_no ?: '-' }}

                            </td>

                            <td>

                                {{ $item->product?->sku ?? '-' }}

                            </td>

                            <td>

                                {{ $item->product?->uom ?? '-' }}

                            </td>

                            <td>

                                <strong>

                                    {{ $formatQty($stockQuantity) }}

                                </strong>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td>

                                {{ $item->id }}

                            </td>

                            <td>

                                <strong>

                                    {{ $item->customer?->name ?? '-' }}

                                </strong>

                                <small>

                                    {{ $item->customer?->code ?? '-' }}

                                </small>

                            </td>

                            <td>

                                <span class="status draft">

                                    Belum ada gudang

                                </span>

                            </td>

                            <td>

                                <strong>

                                    {{ $item->product?->name ?? '-' }}

                                </strong>

                            </td>

                            <td>

                                {{ $item->product?->customer_part_no ?: '-' }}

                            </td>

                            <td>

                                {{ $item->product?->sku ?? '-' }}

                            </td>

                            <td>

                                {{ $item->product?->uom ?? '-' }}

                            </td>

                            <td>-</td>

                        </tr>

                    @endforelse

                @empty

                    <tr>

                        <td
                            colspan="8"
                            class="empty-state"
                        >

                            Belum ada Item Parts
                            Consignment terdaftar.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>

{{--
|--------------------------------------------------------------------------
| RIWAYAT TRANSAKSI STOCK
|--------------------------------------------------------------------------
--}}

<div class="panel cc-history-panel">

    <div class="panel-heading">

        <div>

            <p class="eyebrow">

                STOCK MOVEMENTS

            </p>

            <h3>

                Riwayat Transaksi Consignment Customer

            </h3>

            <p class="cc-history-caption">

                Menampilkan 50 pergerakan stok terakhir
                berdasarkan filter pelanggan.

            </p>

        </div>

    </div>

    <div class="table-wrap">

        <table class="cc-stock-table">

            <thead>

                <tr>

                    <th>Tanggal</th>
                    <th>Gudang Customer</th>
                    <th>Item Parts</th>
                    <th>Jenis Transaksi</th>
                    <th>Qty</th>
                    <th>Saldo Setelah Transaksi</th>
                    <th>Catatan</th>

                </tr>

            </thead>

            <tbody>

                @forelse($recentMovements as $movement)

                    @php

                        $movementQty =
                            (float) $movement->quantity;

                        $movementNotes =
                            (string) $movement->notes;

                        $isReturn =
                            str_starts_with(
                                $movementNotes,
                                'Consignment Return OUT'
                            );

                        $movementType = $isReturn
                            ? 'Return'
                            : (
                                $movementQty > 0
                                    ? 'Stock In'
                                    : 'Stock Out'
                            );

                    @endphp

                    <tr>

                        <td>

                            {{ \Illuminate\Support\Carbon::parse(
                                $movement->occurred_at
                            )->format('d/m/Y H:i') }}

                        </td>

                        <td>

                            <strong>

                                {{ $movement->warehouse?->name ?? '-' }}

                            </strong>

                            <small>

                                {{ $movement->warehouse?->code ?? '-' }}

                            </small>

                        </td>

                        <td>

                            <strong>

                                {{ $movement->product?->name ?? '-' }}

                            </strong>

                            <small>

                                {{ $movement->product?->sku ?? '-' }}

                            </small>

                        </td>

                        <td>

                            {{ $movementType }}

                        </td>

                        <td
                            class="{{ $movementQty > 0
                                ? 'cc-qty-in'
                                : 'cc-qty-out' }}"
                        >

                            {{ $movementQty > 0 ? '+' : '' }}

                            {{ $formatQty($movementQty) }}

                            {{ $movement->product?->uom }}

                        </td>

                        <td>

                            <strong>

                                {{ $formatQty(
                                    $movement->balance_after
                                ) }}

                            </strong>

                        </td>

                        <td class="cc-history-notes">

                            {{ $movement->notes ?: '-' }}

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td
                            colspan="7"
                            class="empty-state"
                        >

                            Belum ada riwayat transaksi
                            gudang Consignment Customer.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>

{{--
|--------------------------------------------------------------------------
| JAVASCRIPT TRANSAKSI
|--------------------------------------------------------------------------
--}}

<script>

    document.addEventListener(
        'DOMContentLoaded',
        function () {

            const form = document.getElementById(
                'ccTransactionForm'
            );

            if (!form) {
                return;
            }

            const buttons =
                document.querySelectorAll(
                    '[data-cc-action]'
                );

            const actionInput =
                document.getElementById(
                    'ccTransactionAction'
                );

            const title =
                document.getElementById(
                    'ccTransactionTitle'
                );

            const description =
                document.getElementById(
                    'ccTransactionDescription'
                );

            const note =
                document.getElementById(
                    'ccTransactionNote'
                );

            const warehouse =
                document.getElementById(
                    'ccWarehouse'
                );

            const quantity =
                document.getElementById(
                    'ccQuantity'
                );

            const availableBalance =
                document.getElementById(
                    'ccAvailableBalance'
                );

            const costField =
                document.getElementById(
                    'ccUnitCostField'
                );

            const unitCost =
                document.getElementById(
                    'ccUnitCost'
                );

            const destinationField =
                document.getElementById(
                    'ccDestinationField'
                );

            const destination =
                document.getElementById(
                    'ccDestination'
                );

            const confirmed =
                document.getElementById(
                    'ccConfirmed'
                );

            const submitButton =
                document.getElementById(
                    'ccSubmitTransaction'
                );

            const cancelButton =
                document.getElementById(
                    'ccCancelTransaction'
                );

            const balances =
                @json($selectedItemBalances);

            const unit =
                @json($selectedProduct?->uom ?? '');

            const oldAction =
                @json(old('action'));

            let submitting = false;

            const config = {

                stock_in: {

                    title:
                        'Stock In Consignment Customer',

                    description:
                        'Catat penambahan persediaan customer berdasarkan laporan yang valid.',

                    note:
                        'Stock In menambah saldo gudang customer dan total Master Stock. Jangan gunakan untuk barang yang sudah tercatat melalui pengiriman atau Stock Masuk sebelumnya.',

                    submit:
                        'Simpan Stock In'

                },

                stock_out: {

                    title:
                        'Stock Out Consignment Customer',

                    description:
                        'Catat barang yang sudah digunakan atau keluar dari persediaan customer tanpa label.',

                    note:
                        'Stock Out mengurangi saldo gudang customer dan total Master Stock. Jangan gunakan untuk barang yang akan dikembalikan ke gudang WAF.',

                    submit:
                        'Simpan Stock Out'

                },

                return: {

                    title:
                        'Return ke Gudang Consignment WAF',

                    description:
                        'Catat pengembalian barang dari gudang customer ke gudang Consignment WAF.',

                    note:
                        'Return mengurangi stok customer dan menambah stok WAF dengan jumlah yang sama. Total Master Stock tidak berubah.',

                    submit:
                        'Simpan Return'

                }

            };

            function currentBalance() {

                if (!warehouse.value) {
                    return 0;
                }

                return Number(
                    balances[warehouse.value] || 0
                );

            }

            function updateBalance() {

                if (!warehouse.value) {

                    availableBalance.textContent = '-';

                    quantity.max = '99999999';

                    return;
                }

                const balance = currentBalance();

                availableBalance.textContent =
                    new Intl.NumberFormat(
                        'id-ID',
                        {
                            maximumFractionDigits: 4
                        }
                    ).format(balance)
                    + ' '
                    + unit;

                if (
                    actionInput.value === 'stock_out' ||
                    actionInput.value === 'return'
                ) {

                    quantity.max = String(
                        Math.min(
                            99999999,
                            Math.max(0, balance)
                        )
                    );

                } else {

                    quantity.max = '99999999';

                }

            }

            function openTransaction(action) {

                if (
                    !config[action] ||
                    !Array.from(buttons).some(
                        button =>
                            button.dataset.ccAction === action
                    )
                ) {

                    return;
                }

                actionInput.value = action;

                form.hidden = false;

                title.textContent =
                    config[action].title;

                description.textContent =
                    config[action].description;

                note.textContent =
                    config[action].note;

                submitButton.textContent =
                    config[action].submit;

                const isStockIn =
                    action === 'stock_in';

                const isReturn =
                    action === 'return';

                costField.hidden =
                    !isStockIn;

                unitCost.disabled =
                    !isStockIn;

                unitCost.required =
                    isStockIn;

                destinationField.hidden =
                    !isReturn;

                destination.disabled =
                    !isReturn;

                destination.required =
                    isReturn;

                confirmed.checked = false;

                buttons.forEach(
                    function (button) {

                        button.classList.toggle(
                            'is-active',
                            button.dataset.ccAction === action
                        );

                    }
                );

                updateBalance();

            }

            buttons.forEach(
                function (button) {

                    button.addEventListener(
                        'click',
                        function () {

                            openTransaction(
                                button.dataset.ccAction
                            );

                        }
                    );

                }
            );

            warehouse.addEventListener(
                'change',
                updateBalance
            );

            cancelButton.addEventListener(
                'click',
                function () {

                    form.hidden = true;

                    actionInput.value = '';

                    confirmed.checked = false;

                    buttons.forEach(
                        function (button) {

                            button.classList.remove(
                                'is-active'
                            );

                        }
                    );

                }
            );

            form.addEventListener(
                'submit',
                function (event) {

                    if (submitting) {

                        event.preventDefault();

                        return;
                    }

                    const action =
                        actionInput.value;

                    const qty =
                        Number(quantity.value);

                    if (!config[action]) {

                        event.preventDefault();

                        alert(
                            'Pilih jenis transaksi.'
                        );

                        return;
                    }

                    if (
                        !Number.isFinite(qty) ||
                        qty <= 0
                    ) {

                        event.preventDefault();

                        alert(
                            'Quantity harus lebih dari nol.'
                        );

                        return;
                    }

                    if (
                        (
                            action === 'stock_out' ||
                            action === 'return'
                        )
                        &&
                        qty > currentBalance()
                    ) {

                        event.preventDefault();

                        alert(
                            'Quantity melebihi saldo stok customer.'
                        );

                        return;
                    }

                    if (
                        !window.confirm(
                            'Simpan transaksi '
                            + config[action].title
                            + ' sebanyak '
                            + qty
                            + ' '
                            + unit
                            + '?'
                        )
                    ) {

                        event.preventDefault();

                        return;
                    }

                    submitting = true;

                    submitButton.disabled = true;

                    submitButton.textContent =
                        'Menyimpan transaksi...';

                }
            );

            if (
                oldAction &&
                config[oldAction]
            ) {

                openTransaction(oldAction);

            }

        }
    );

</script>

@endsection