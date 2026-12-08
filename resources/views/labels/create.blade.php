@extends('layouts.app')

@section('title', 'Buat Label')
@section('eyebrow', 'CETAK LABEL')
@section('heading', 'Buat label barcode')

@section('content')

@php
    $requestedContractItemId = request()->integer(
        'consignment_contract_item_id'
    );

    $prefillContractItem = null;

    if ($requestedContractItemId > 0) {
        $prefillContractItem = collect(
            $consignmentContractItems ?? []
        )->first(
            fn ($item) =>
                (int) $item['id'] === $requestedContractItemId
        );
    }

    if ($prefillContractItem) {
        $requestedProductId = request()->integer('product_id');
        $requestedCustomerId = request()->integer('customer_id');

        if (
            (
                $requestedProductId > 0
                && $requestedProductId !== (int) $prefillContractItem['product_id']
            )
            ||
            (
                $requestedCustomerId > 0
                && $requestedCustomerId !== (int) $prefillContractItem['customer_id']
            )
        ) {
            $prefillContractItem = null;
        }
    }

    $prefillProductId =
        $prefillContractItem['product_id'] ?? null;

    $prefillCustomerId =
        $prefillContractItem['customer_id'] ?? null;

    $prefillContractItemId =
        $prefillContractItem['id'] ?? null;

@endphp

<style>

    .label-consignment-destination {
        grid-column: 1 / -1;
        padding: 18px;
        background: #fffdf2;
        border: 1px solid #e8d78c;
        border-left: 4px solid #ffc400;
        border-radius: 10px;
    }

    .label-consignment-destination[hidden] {
        display: none !important;
    }

    .label-consignment-heading {
        margin: 0 0 6px;
        color: #172033;
        font-size: 14px;
        font-weight: 700;
    }

    .label-consignment-description {
        margin: 0 0 16px;
        color: #64748b;
        font-size: 13px;
        line-height: 1.6;
    }

    .label-consignment-info {
        margin-top: 14px;
        padding: 14px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
    }

    .label-consignment-info[hidden] {
        display: none !important;
    }

    .label-consignment-info-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .label-consignment-info-label {
        display: block;
        margin-bottom: 5px;
        color: #64748b;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .label-consignment-info-value {
        display: block;
        color: #172033;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.5;
        overflow-wrap: anywhere;
        white-space: pre-line;
    }

    .label-consignment-address {
        grid-column: 1 / -1;
    }

    .label-stock-impact {
        margin-top: 14px;
        padding: 12px 14px;
        border: 1px solid #bbf7d0;
        border-radius: 8px;
        background: #f0fdf4;
        color: #166534;
        font-size: 12px;
        line-height: 1.6;
    }

    .label-stock-impact strong {
        display: block;
        margin-bottom: 4px;
    }

    .label-consignment-warning {
        margin-top: 12px;
        padding: 12px 14px;
        border: 1px solid #fecaca;
        border-radius: 8px;
        background: #fef2f2;
        color: #991b1b;
        font-size: 12px;
        line-height: 1.6;
    }

    /*
    |--------------------------------------------------------------------------
    | KONTRAK CONSIGNMENT
    |--------------------------------------------------------------------------
    */

    .label-contract-panel {
        margin-top: 14px;
        padding: 15px;
        border: 1px solid #e8d78c;
        border-radius: 8px;
        background: #ffffff;
    }

    .label-contract-panel[hidden],
    .label-contract-summary[hidden],
    .label-contract-message[hidden] {
        display: none !important;
    }

    .label-contract-heading {
        margin: 0 0 12px;
        color: #172033;
        font-size: 14px;
        font-weight: 700;
    }

    .label-contract-summary {
        margin-top: 14px;
    }

    .label-contract-summary-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }

    .label-contract-stat {
        padding: 12px 10px;
        min-width: 0;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
    }

    .label-contract-stat-label {
        display: block;
        margin-bottom: 7px;
        font-size: 11px;
        color: #64748b;
        font-weight: 600;
        line-height: 1.5;
    }

    .label-contract-stat-value {
        display: block;
        color: #172033;
        font-size: 20px;
        font-weight: 700;
        line-height: 1.4;
        overflow-wrap: anywhere;
    }

    .label-contract-stat-unit {
        display: block;
        margin-top: 3px;
        color: #64748b;
        font-size: 11px;
    }

    .label-contract-meta {
        margin-top: 10px;
        color: #64748b;
        font-size: 12px;
        line-height: 1.6;
    }

    .label-contract-message {
        margin-top: 12px;
        padding: 11px 12px;
        border: 1px solid #fde68a;
        border-radius: 7px;
        background: #fffbeb;
        color: #854d0e;
        font-size: 12px;
        line-height: 1.6;
    }

    .label-contract-projection {
        margin-top: 12px;
        padding: 11px 12px;
        border: 1px solid #bbf7d0;
        border-radius: 7px;
        background: #f0fdf4;
        color: #166534;
        font-size: 12px;
        line-height: 1.7;
    }

    @media (max-width: 768px) {

        .label-consignment-info-grid {
            grid-template-columns: 1fr;
        }

        .label-consignment-destination {
            padding: 14px;
        }

        .label-contract-summary-grid {
            grid-template-columns: 1fr;
        }

    }

</style>

<div
    class="builder-layout"
    data-label-builder
    data-products="{{ $products->toJson() }}"
    data-catalog-qrs="{{ $catalogQrs->toJson() }}"
>

    <form
        method="POST"
        action="{{ route('labels.store') }}"
        enctype="multipart/form-data"
        class="builder-form"
        id="labelCreateForm"
    >

        @csrf

        {{-- IDEMPOTENCY TOKEN --}}

        <input
            type="hidden"
            name="idempotency_token"
            value="{{ $idempotencyToken }}"
        >

        <div class="builder-intro">

            <span class="live-dot"></span>

            <div>

                <h2>Satu form, langsung jadi.</h2>

                <p id="labelBuilderIntro">
                    Pilih part dari inventory.
                    Qty label akan otomatis dicatat sebagai
                    stock keluar.
                </p>

            </div>

        </div>

        {{-- PESAN VALIDASI --}}

        @if($errors->any())

            <div class="error-box">

                <strong>
                    Ada data yang perlu dicek:
                </strong>

                <ul>

                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach

                </ul>

            </div>

        @endif

        {{-- INFORMASI PENGIRIMAN DARI KONTRAK --}}

        @if($requestedContractItemId > 0 && !$prefillContractItem)

            <div class="label-consignment-warning">

                Kontrak Consignment yang dipilih tidak tersedia
                atau tidak sesuai dengan produk dan customer.

                Periksa kembali kontrak sebelum melakukan
                pengiriman.

            </div>

        @elseif($prefillContractItem && !session()->hasOldInput())

            <div
                class="label-contract-projection"
                style="margin-bottom:16px;"
            >

                <strong>
                    Pengiriman dari Kontrak Consignment
                </strong>

                <div>
                    Nomor Kontrak:
                    {{ $prefillContractItem['contract_number'] }}
                </div>

                <div>
                    WAF No:
                    {{ $prefillContractItem['part_number'] }}
                </div>

                <div>
                    Item:
                    {{ $prefillContractItem['part_name'] }}
                </div>

                <div>
                    Periksa gudang asal, gudang tujuan,
                    kontrak dan Qty sebelum Generate Label.
                </div>

            </div>

        @endif

        {{-- STEP 01 - INVENTORY --}}

        <section class="form-step">

            <div class="step-heading">

                <span>01</span>

                <div>

                    <p class="eyebrow">INVENTORY</p>

                    <h3>Pilih part (SKU)</h3>

                </div>

            </div>

            <div class="product-picker">

                <span class="search-icon">⌕</span>

                <input
                    type="search"
                    id="productSearch"
                    autocomplete="off"
                    placeholder="Cari nama part, WAF part no., customer part, atau kode..."
                >

                <button
                    type="button"
                    id="clearProduct"
                    aria-label="Hapus pilihan"
                >
                    x
                </button>

                <div
                    class="product-results"
                    id="productResults"
                ></div>

            </div>

            <input
                type="hidden"
                name="product_id"
                id="productId"
                value="{{ old('product_id', $prefillProductId) }}"
            >

            <div
                class="selected-product"
                id="selectedProduct"
                hidden
            >

                <div class="part-badge">PT</div>

                <div>

                    <small>PART TERPILIH</small>

                    <strong id="selectedName"></strong>

                    <span id="selectedMeta"></span>

                </div>

                <span class="selected-check">✓</span>

            </div>

            <p
                class="input-hint"
                id="selectedCatalog"
                hidden
            >

                <span id="selectedCategory"></span>

                ·

                <a
                    id="selectedCatalogLink"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    Buka katalog
                </a>

            </p>

        </section>

        {{-- STEP 02 - DATA PENGIRIMAN --}}

        <section class="form-step">

            <div class="step-heading">

                <span>02</span>

                <div>

                    <p class="eyebrow">DATA PENGIRIMAN</p>

                    <h3>Lengkapi informasi label</h3>

                </div>

            </div>

            <div class="form-grid">

                {{-- PURCHASE ORDER --}}

                <div class="field">

                    <label for="purchaseOrder">
                        P.O number
                    </label>

                    <input
                        id="purchaseOrder"
                        name="purchase_order_no"
                        value="{{ old('purchase_order_no') }}"
                        placeholder="Contoh: 1011873938"
                    >

                </div>

                {{-- SURAT JALAN --}}

                <div class="field">

                    <label for="deliveryNote">
                        Surat jalan <b>*</b>
                    </label>

                    <input
                        id="deliveryNote"
                        name="delivery_note_no"
                        value="{{ old('delivery_note_no') }}"
                        placeholder="Contoh: SJ-2026-001"
                        required
                    >

                </div>

                {{-- CUSTOMER PART NUMBER --}}

                <div class="field">

                    <label for="customerPart">
                        Customer part no. <b>*</b>
                    </label>

                    <input
                        id="customerPart"
                        name="customer_part_no"
                        value="{{ old('customer_part_no') }}"
                        placeholder="Terisi dari master data"
                        required
                    >

                </div>

                {{-- QUANTITY --}}

                <div class="field">

                    <label for="quantity">
                        Qty <b>*</b>
                    </label>

                    <input
                        type="number"
                        min="1"
                        max="99999999"
                        step="1"
                        id="quantity"
                        name="quantity"
                        value="{{ old('quantity') }}"
                        placeholder="100"
                        required
                    >

                    <small
                        class="input-hint"
                        id="labelQuantityHint"
                    >
                        Qty ini akan otomatis mengurangi
                        stock inventory.
                    </small>

                </div>

                {{-- GUDANG ASAL --}}

                <div class="field">

                    <label for="warehouse">
                        Gudang stock <b>*</b>
                    </label>

                    <select
                        id="warehouse"
                        name="warehouse_id"
                        required
                    >

                        <option value="">
                            Pilih gudang
                        </option>

                        @foreach($warehouses as $warehouse)

                            <option
                                value="{{ $warehouse->id }}"
                                data-warehouse-type="{{ $warehouse->warehouse_type }}"
                                data-warehouse-code="{{ $warehouse->code }}"
                                data-warehouse-name="{{ $warehouse->name }}"
                                @selected(
                                    (string) old('warehouse_id')
                                    ===
                                    (string) $warehouse->id
                                )
                            >
                                {{ $warehouse->code }}
                                -
                                {{ $warehouse->name }}
                            </option>

                        @endforeach

                    </select>

                    <small
                        class="input-hint"
                        id="labelWarehouseHint"
                    >
                        Stock akan dikurangi dari
                        gudang yang dipilih.
                    </small>

                </div>

                {{-- SATUAN --}}

                <div class="field">

                    <label for="uom">
                        Satuan <b>*</b>
                    </label>

                    <input
                        id="uom"
                        name="uom"
                        value="{{ old('uom', 'PCS') }}"
                        placeholder="PCS"
                        required
                    >

                </div>

                {{-- GUDANG CUSTOMER TUJUAN --}}

                <div
                    class="label-consignment-destination"
                    id="labelConsignmentDestination"
                    hidden
                >

                    <h4 class="label-consignment-heading">
                        Pengiriman Consignment WAF
                    </h4>

                    <p class="label-consignment-description">

                        Pilih gudang customer yang akan menerima
                        barang konsinyasi.

                        Stok gudang WAF akan berkurang dan stok
                        gudang customer akan bertambah dengan
                        jumlah yang sama.

                    </p>

                    <div class="field">

                        <label for="destinationWarehouse">
                            Gudang Customer Tujuan <b>*</b>
                        </label>

                        <select
                            id="destinationWarehouse"
                            name="destination_warehouse_id"
                            disabled
                        >

                            <option value="">
                                -- Pilih Gudang Customer --
                            </option>

                            @foreach(
                                $consignmentCustomerWarehouses
                                as $customerWarehouse
                            )

                                <option
                                    value="{{ $customerWarehouse->id }}"
                                    data-customer-id="{{ $customerWarehouse->customer_id }}"
                                    data-customer-name="{{ $customerWarehouse->customer?->name ?? '' }}"
                                    data-customer-code="{{ $customerWarehouse->customer?->code ?? '' }}"
                                    data-customer-address="{{ $customerWarehouse->customer?->address ?? '' }}"
                                    data-warehouse-name="{{ $customerWarehouse->name }}"
                                    data-warehouse-code="{{ $customerWarehouse->code }}"
                                    @selected(
                                        (string) old('destination_warehouse_id')
                                        ===
                                        (string) $customerWarehouse->id
                                    )
                                >

                                    {{ $customerWarehouse->code }}
                                    -
                                    {{ $customerWarehouse->name }}

                                    @if($customerWarehouse->customer)
                                        ({{ $customerWarehouse->customer->name }})
                                    @endif

                                </option>

                            @endforeach

                        </select>

                        <small class="input-hint">

                            Hanya gudang Consignment Customer
                            yang aktif dan memiliki pelanggan
                            terdaftar yang ditampilkan.

                        </small>

                        @error('destination_warehouse_id')

                            <small style="color:#dc2626;">
                                {{ $message }}
                            </small>

                        @enderror

                    </div>

                    {{-- INFORMASI CUSTOMER TUJUAN --}}

                    <div
                        class="label-consignment-info"
                        id="labelConsignmentCustomerInfo"
                        hidden
                    >

                        <div class="label-consignment-info-grid">

                            <div>

                                <span class="label-consignment-info-label">
                                    Nama Customer
                                </span>

                                <strong
                                    class="label-consignment-info-value"
                                    id="labelDestinationCustomerName"
                                >
                                    -
                                </strong>

                            </div>

                            <div>

                                <span class="label-consignment-info-label">
                                    Kode Customer
                                </span>

                                <strong
                                    class="label-consignment-info-value"
                                    id="labelDestinationCustomerCode"
                                >
                                    -
                                </strong>

                            </div>

                            <div class="label-consignment-address">

                                <span class="label-consignment-info-label">
                                    Gudang Tujuan
                                </span>

                                <strong
                                    class="label-consignment-info-value"
                                    id="labelDestinationWarehouseName"
                                >
                                    -
                                </strong>

                            </div>

                            <div class="label-consignment-address">

                                <span class="label-consignment-info-label">
                                    Alamat Customer
                                </span>

                                <strong
                                    class="label-consignment-info-value"
                                    id="labelDestinationCustomerAddress"
                                >
                                    -
                                </strong>

                            </div>

                        </div>

                    </div>

                    {{-- PILIHAN KONTRAK CONSIGNMENT --}}

                    <div
                        class="label-contract-panel"
                        id="labelContractPanel"
                        hidden
                    >

                        <h4 class="label-contract-heading">
                            Kontrak Consignment
                        </h4>

                        <div class="field">

                            <label for="consignmentContractItem">
                                Nomor Kontrak
                            </label>

                            <select
                                id="consignmentContractItem"
                                name="consignment_contract_item_id"
                                disabled
                            >

                                <option value="">
                                    -- Tanpa Kontrak --
                                </option>

                            </select>

                            <small class="input-hint">

                                Pilih kontrak apabila pengiriman
                                ini merupakan bagian dari kontrak
                                kerja sama customer.

                                Qty Dikirim pada kontrak akan
                                bertambah otomatis.

                            </small>

                            @error('consignment_contract_item_id')

                                <small style="color:#dc2626;">
                                    {{ $message }}
                                </small>

                            @enderror

                        </div>

                        <div
                            class="label-contract-message"
                            id="labelContractMessage"
                            hidden
                        ></div>

                        {{-- RINGKASAN KONTRAK --}}

                        <div
                            class="label-contract-summary"
                            id="labelContractSummary"
                            hidden
                        >

                            <div class="label-contract-summary-grid">

                                <div class="label-contract-stat">

                                    <span class="label-contract-stat-label">
                                        Qty Kebutuhan
                                    </span>

                                    <strong
                                        class="label-contract-stat-value"
                                        id="labelContractRequired"
                                    >
                                        0
                                    </strong>

                                    <span
                                        class="label-contract-stat-unit"
                                        data-contract-unit
                                    >
                                        PCS
                                    </span>

                                </div>

                                <div class="label-contract-stat">

                                    <span class="label-contract-stat-label">
                                        Qty Dikirim
                                    </span>

                                    <strong
                                        class="label-contract-stat-value"
                                        id="labelContractShipped"
                                    >
                                        0
                                    </strong>

                                    <span
                                        class="label-contract-stat-unit"
                                        data-contract-unit
                                    >
                                        PCS
                                    </span>

                                </div>

                                <div class="label-contract-stat">

                                    <span class="label-contract-stat-label">
                                        Qty Terpakai
                                    </span>

                                    <strong
                                        class="label-contract-stat-value"
                                        id="labelContractUsed"
                                    >
                                        0
                                    </strong>

                                    <span
                                        class="label-contract-stat-unit"
                                        data-contract-unit
                                    >
                                        PCS
                                    </span>

                                </div>

                            </div>

                            <div
                                class="label-contract-meta"
                                id="labelContractMeta"
                            ></div>

                            <div
                                class="label-contract-projection"
                                id="labelContractProjection"
                            ></div>

                        </div>

                    </div>

                    {{-- INFORMASI DAMPAK STOCK --}}

                    <div class="label-stock-impact">

                        <strong>
                            Perpindahan Stock Consignment
                        </strong>

                        <span id="labelConsignmentImpact">

                            Stok WAF berkurang, stok customer
                            bertambah, dan total Master Stock
                            tidak berubah.

                        </span>

                    </div>

                    @if($consignmentCustomerWarehouses->isEmpty())

                        <div class="label-consignment-warning">

                            Belum ada gudang Consignment Customer
                            yang aktif.

                            Silakan buat gudang customer terlebih
                            dahulu melalui menu Master gudang
                            dan hubungkan dengan pelanggan
                            yang sesuai.

                        </div>

                    @endif

                </div>

            </div>

            {{-- ALAMAT PENGIRIM DAN PENERIMA --}}

            <div class="form-grid delivery-address-grid">

                <div class="field">

                    <label for="senderAddress">
                        Alamat pengirim <b>*</b>
                    </label>

                    <textarea
                        id="senderAddress"
                        name="sender_address"
                        rows="3"
                        placeholder="Nama perusahaan, alamat, kota"
                        required
                    >{{ old('sender_address') }}</textarea>

                </div>

                <div class="field">

                    <label for="recipientAddress">
                        Alamat penerima <b>*</b>
                    </label>

                    <textarea
                        id="recipientAddress"
                        name="recipient_address"
                        rows="3"
                        placeholder="Nama penerima, alamat, kota"
                        required
                    >{{ old('recipient_address') }}</textarea>

                    <small
                        class="input-hint"
                        id="labelRecipientHint"
                        hidden
                    >

                        Pastikan alamat penerima sesuai dengan
                        customer dan tujuan pengiriman.

                    </small>

                </div>

            </div>

            {{-- UPLOAD LOGO --}}

            <div class="label-logo-upload">

                <div>

                    <label>
                        Logo khusus label
                        <span>opsional</span>
                    </label>

                    <p>

                        Kosongkan untuk memakai logo part;
                        jika part tidak punya logo,
                        sistem memakai logo global.

                    </p>

                </div>

                <label class="compact-file-picker">

                    <input
                        type="file"
                        name="logo"
                        accept=".png,.jpg,.jpeg,.webp"
                    >

                    <span>
                        + Pilih gambar
                    </span>

                    <small>
                        PNG 600x450 px - maks. 1 MB
                    </small>

                </label>

            </div>

        </section>

        {{-- TOMBOL GENERATE LABEL --}}

        <div class="builder-actions">

            <a
                href="{{ url(auth()->user()->homePath()) }}"
                class="button button-ghost"
            >
                Batal
            </a>

            <button
                class="button button-primary"
                id="generateButton"
                disabled
            >

                <span>▣</span>

                Generate label

                <span>→</span>

            </button>

        </div>

        <p
            class="secure-note"
            id="labelSecureNote"
        >

            ⓘ Saat label dibuat, Qty akan otomatis
            dicatat sebagai Stock Keluar.

            Cetak ulang tidak mengurangi stock lagi.

        </p>

    </form>

    {{-- LIVE PREVIEW LABEL --}}

    <aside class="preview-card">

        <div class="preview-heading">

            <div>

                <p class="eyebrow">LIVE PREVIEW</p>

                <h3>Pratinjau label</h3>

            </div>

            <span>10 x 10 cm</span>

        </div>

        <div
            class="empty-preview"
            id="emptyPreview"
        >

            <div class="barcode-placeholder">
                |||| ||| || ||
            </div>

            <strong>Label menunggu data</strong>

            <p>
                Pilih part untuk melihat
                gambaran label.
            </p>

        </div>

        <div
            class="preview-content builder-preview-content"
            id="previewContent"
            hidden
        >

            <div class="result-stage builder-result-stage">

                <div class="builder-label-scale">

                    <div
                        class="result-stage builder-label-layout"
                        data-label-layout
                    >

                        <div class="sticker-page is-result-label">

                            <div class="sticker-body">

                                <div class="sticker-panel">

                                    {{-- HEADER STICKER --}}

                                    <table
                                        class="sticker-header"
                                        role="presentation"
                                    >

                                        <colgroup>

                                            <col style="width:25.5%">

                                            <col style="width:74.5%">

                                        </colgroup>

                                        <tr>

                                            <td class="sticker-logo has-image">

                                                <img
                                                    class="sticker-logo-image"
                                                    src="{{ asset('logo.jpeg') }}"
                                                    alt="WAF Spare Parts"
                                                >

                                            </td>

                                            <td class="sticker-description">

                                                <span class="sticker-description-label">
                                                    DESCRIPTION.
                                                </span>

                                                <strong id="previewDesc">
                                                    -
                                                </strong>

                                            </td>

                                        </tr>

                                    </table>

                                    {{-- CUSTOMER NO DAN PO --}}

                                    <table
                                        class="sticker-fields sticker-fields-top"
                                        role="presentation"
                                    >

                                        <colgroup>

                                            <col style="width:55.5%">

                                            <col style="width:44.5%">

                                        </colgroup>

                                        <tr class="field-titles">

                                            <td>CUST NO.</td>

                                            <td>P.O NO.</td>

                                        </tr>

                                        <tr class="field-values">

                                            <td id="previewCustomer">
                                                -
                                            </td>

                                            <td
                                                class="value-po"
                                                id="previewPo"
                                            >
                                                -
                                            </td>

                                        </tr>

                                    </table>

                                    {{-- WAF NO DAN QUANTITY --}}

                                    <table
                                        class="sticker-fields sticker-fields-bottom"
                                        role="presentation"
                                    >

                                        <colgroup>

                                            <col style="width:55.5%">

                                            <col style="width:44.5%">

                                        </colgroup>

                                        <tr class="field-titles">

                                            <td>WAF NO.</td>

                                            <td>QTY.</td>

                                        </tr>

                                        <tr class="field-values">

                                            <td id="previewSku">
                                                -
                                            </td>

                                            <td id="previewQty">
                                                -
                                            </td>

                                        </tr>

                                    </table>

                                    {{-- QR CODE DAN INFORMASI STICKER --}}

                                    <table
                                        class="sticker-barcodes"
                                        role="presentation"
                                    >

                                        <colgroup>

                                            <col style="width:60%">

                                            <col style="width:40%">

                                        </colgroup>

                                        <tr>

                                            <td>

                                                <div class="barcode-standard">

                                                    <span>
                                                        MANUFACTURED TO WAF
                                                    </span>

                                                    <span>
                                                        SPECIFICATIONS , A INDONESIA
                                                    </span>

                                                    <span>
                                                        REGISTERED TRADEMARK
                                                    </span>

                                                    <span>
                                                        ISO 9001 2015 CERTIFIED
                                                    </span>

                                                </div>

                                            </td>

                                            <td>

                                                <div class="sticker-barcode-canvas">

                                                    <img
                                                        id="previewCatalogQr"
                                                        class="pdf-qr"
                                                        src="{{ $catalogQrDataUri }}"
                                                        alt="QR code katalog produk"
                                                    >

                                                </div>

                                            </td>

                                        </tr>

                                    </table>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>

        <ul class="preview-tips">

            <li>

                <span>✓</span>

                Code 128 mudah dibaca scanner kasir

            </li>

            <li>

                <span>✓</span>

                <span id="labelPreviewStockTip">
                    Qty label otomatis menjadi Stock Keluar
                </span>

            </li>

            <li>

                <span>✓</span>

                Cetak ulang tidak mengurangi stock kembali

            </li>

            <li>

                <span>✓</span>

                Halaman PDF native 100 x 100 mm

            </li>

        </ul>

    </aside>

</div>

<script>

    document.addEventListener(
        'DOMContentLoaded',
        function () {

            const form =
                document.getElementById('labelCreateForm');

            const warehouse =
                document.getElementById('warehouse');

            const destination =
                document.getElementById('destinationWarehouse');

            const destinationPanel =
                document.getElementById(
                    'labelConsignmentDestination'
                );

            const customerInfo =
                document.getElementById(
                    'labelConsignmentCustomerInfo'
                );

            const customerName =
                document.getElementById(
                    'labelDestinationCustomerName'
                );

            const customerCode =
                document.getElementById(
                    'labelDestinationCustomerCode'
                );

            const customerAddress =
                document.getElementById(
                    'labelDestinationCustomerAddress'
                );

            const destinationWarehouseName =
                document.getElementById(
                    'labelDestinationWarehouseName'
                );

            const quantity =
                document.getElementById('quantity');

            const uom =
                document.getElementById('uom');

            const quantityHint =
                document.getElementById('labelQuantityHint');

            const warehouseHint =
                document.getElementById('labelWarehouseHint');

            const builderIntro =
                document.getElementById('labelBuilderIntro');

            const secureNote =
                document.getElementById('labelSecureNote');

            const impact =
                document.getElementById(
                    'labelConsignmentImpact'
                );

            const recipientHint =
                document.getElementById('labelRecipientHint');

            const previewStockTip =
                document.getElementById(
                    'labelPreviewStockTip'
                );

            /*
            |--------------------------------------------------------------------------
            | ELEMEN KONTRAK CONSIGNMENT
            |--------------------------------------------------------------------------
            */

            const productId =
                document.getElementById('productId');

            const contractPanel =
                document.getElementById('labelContractPanel');

            const contractSelect =
                document.getElementById(
                    'consignmentContractItem'
                );

            const contractSummary =
                document.getElementById(
                    'labelContractSummary'
                );

            const contractRequired =
                document.getElementById(
                    'labelContractRequired'
                );

            const contractShipped =
                document.getElementById(
                    'labelContractShipped'
                );

            const contractUsed =
                document.getElementById(
                    'labelContractUsed'
                );

            const contractMeta =
                document.getElementById(
                    'labelContractMeta'
                );

            const contractProjection =
                document.getElementById(
                    'labelContractProjection'
                );

            const contractMessage =
                document.getElementById(
                    'labelContractMessage'
                );

            const contractUnits =
                document.querySelectorAll(
                    '[data-contract-unit]'
                );

            if (
                !form ||
                !warehouse ||
                !destination ||
                !destinationPanel ||
                !productId
            ) {
                return;
            }

            const contractItems =
                @json($consignmentContractItems);

            const oldContractItemId =
                @json(old('consignment_contract_item_id'));

            const prefillContract =
                @json($prefillContractItem);

            const hasOldInput =
                @json(session()->hasOldInput());

            const requestedContractItemId =
                @json($requestedContractItemId);

            let initialContractRestored = false;

            let consignmentSubmitting = false;

            let prefillPending =
                Boolean(prefillContract && !hasOldInput);

            /*
            |--------------------------------------------------------------------------
            | IDENTIFIKASI GUDANG CONSIGNMENT
            |--------------------------------------------------------------------------
            */

            function isConsignmentWaf() {

                const selectedWarehouse =
                    warehouse.options[
                        warehouse.selectedIndex
                    ];

                return selectedWarehouse
                    &&
                    selectedWarehouse.dataset.warehouseType
                        === 'consignment_waf';
            }

            function formatQuantity(value) {

                return new Intl.NumberFormat(
                    'id-ID',
                    {
                        maximumFractionDigits: 4
                    }
                ).format(value);
            }

            function formatContractQuantity(value) {

                return new Intl.NumberFormat(
                    'id-ID',
                    {
                        minimumFractionDigits: 0,
                        maximumFractionDigits: 4
                    }
                ).format(
                    Number(value) || 0
                );
            }

            /*
            |--------------------------------------------------------------------------
            | CUSTOMER TUJUAN
            |--------------------------------------------------------------------------
            */

            function getDestinationCustomerId() {

                const selectedDestination =
                    destination.options[
                        destination.selectedIndex
                    ];

                if (
                    !destination.value ||
                    !selectedDestination
                ) {
                    return '';
                }

                return String(
                    selectedDestination.dataset.customerId
                    || ''
                );
            }

            /*
            |--------------------------------------------------------------------------
            | FILTER KONTRAK
            |--------------------------------------------------------------------------
            */

            function getMatchingContracts() {

                if (
                    !isConsignmentWaf() ||
                    !destination.value ||
                    !productId ||
                    !productId.value
                ) {
                    return [];
                }

                const currentCustomerId =
                    getDestinationCustomerId();

                const currentProductId =
                    String(productId.value);

                if (!currentCustomerId) {
                    return [];
                }

                return contractItems.filter(
                    function (item) {

                        return (
                            String(item.customer_id)
                                === currentCustomerId
                            &&
                            String(item.product_id)
                                === currentProductId
                        );

                    }
                );
            }

            function getSelectedContract() {

                if (
                    !contractSelect ||
                    !contractSelect.value ||
                    contractSelect.disabled
                ) {
                    return null;
                }

                return getMatchingContracts().find(
                    function (item) {

                        return String(item.id)
                            === String(contractSelect.value);

                    }
                ) || null;
            }

            function showContractMessage(message) {

                if (!contractMessage) {
                    return;
                }

                contractMessage.textContent =
                    message || '';

                contractMessage.hidden =
                    !message;
            }

            function resetContractSummary() {

                if (!contractSummary) {
                    return;
                }

                contractSummary.hidden = true;

                contractRequired.textContent = '0';

                contractShipped.textContent = '0';

                contractUsed.textContent = '0';

                contractMeta.textContent = '';

                contractProjection.textContent = '';
            }

            /*
            |--------------------------------------------------------------------------
            | PROYEKSI QTY DIKIRIM
            |--------------------------------------------------------------------------
            */

            function updateContractProjection() {

                const selectedContract =
                    getSelectedContract();

                if (!selectedContract) {
                    return;
                }

                const currentShipped =
                    Number(
                        selectedContract.shipped_quantity
                        || 0
                    );

                const qty =
                    Number(quantity.value || 0);

                const unit =
                    selectedContract.unit
                    || uom.value
                    || 'PCS';

                if (
                    Number.isInteger(qty) &&
                    qty > 0 &&
                    qty <= 99999999
                ) {

                    const projectedShipped =
                        Math.round(
                            (currentShipped + qty)
                            * 10000
                        ) / 10000;

                    contractProjection.textContent =

                        'Setelah label berhasil dibuat, '

                        + 'Qty Dikirim pada kontrak '

                        + 'akan bertambah dari '

                        + formatContractQuantity(
                            currentShipped
                        )

                        + ' '

                        + unit

                        + ' menjadi '

                        + formatContractQuantity(
                            projectedShipped
                        )

                        + ' '

                        + unit

                        + '.';

                } else {

                    contractProjection.textContent =

                        'Masukkan quantity pengiriman '

                        + 'untuk melihat perkiraan '

                        + 'Qty Dikirim setelah transaksi.';
                }
            }

            /*
            |--------------------------------------------------------------------------
            | RINGKASAN KONTRAK
            |--------------------------------------------------------------------------
            */

            function updateContractSummary() {

                const selectedContract =
                    getSelectedContract();

                if (!selectedContract) {

                    resetContractSummary();

                    if (
                        !contractSelect.disabled
                        && getMatchingContracts().length > 0
                    ) {

                        showContractMessage(

                            'Terdapat kontrak aktif yang sesuai. '

                            + 'Pilih kontrak apabila pengiriman '

                            + 'ini terkait kontrak tersebut. '

                            + 'Pengiriman tanpa kontrak tidak '

                            + 'akan menambah Qty Dikirim '

                            + 'pada histori kontrak.'

                        );
                    }

                    return;
                }

                showContractMessage('');

                contractRequired.textContent =
                    formatContractQuantity(
                        selectedContract.required_quantity
                    );

                contractShipped.textContent =
                    formatContractQuantity(
                        selectedContract.shipped_quantity
                    );

                contractUsed.textContent =
                    formatContractQuantity(
                        selectedContract.used_quantity
                    );

                const unit =
                    selectedContract.unit
                    || uom.value
                    || 'PCS';

                contractUnits.forEach(
                    function (element) {
                        element.textContent = unit;
                    }
                );

                contractMeta.textContent =

                    'Kontrak: '

                    + selectedContract.contract_number

                    + ' | Tanggal: '

                    + selectedContract.contract_date

                    + ' | WAF No: '

                    + selectedContract.part_number;

                contractSummary.hidden = false;

                updateContractProjection();
            }

            /*
            |--------------------------------------------------------------------------
            | UPDATE PILIHAN KONTRAK
            |--------------------------------------------------------------------------
            */

            function updateContractChoices() {

                if (
                    !contractPanel ||
                    !contractSelect ||
                    !productId
                ) {
                    return;
                }

                const currentSelection =
                    String(contractSelect.value || '');

                const consignment =
                    isConsignmentWaf();

                contractPanel.hidden =
                    !consignment;

                if (!consignment) {

                    contractSelect.value = '';

                    contractSelect.disabled = true;

                    resetContractSummary();

                    showContractMessage('');

                    return;
                }

                contractSelect.replaceChildren();

                const emptyOption =
                    document.createElement('option');

                emptyOption.value = '';

                emptyOption.textContent =
                    '-- Tanpa Kontrak --';

                contractSelect.appendChild(
                    emptyOption
                );

                if (
                    !destination.value ||
                    !productId.value
                ) {

                    contractSelect.disabled = true;

                    resetContractSummary();

                    showContractMessage(

                        'Pilih produk inventory dan gudang '

                        + 'customer tujuan terlebih dahulu '

                        + 'untuk menampilkan kontrak '

                        + 'yang sesuai.'

                    );

                    return;
                }

                const matchingContracts =
                    getMatchingContracts();

                if (matchingContracts.length === 0) {

                    contractSelect.disabled = true;

                    resetContractSummary();

                    showContractMessage(

                        'Tidak ada kontrak Consignment aktif '

                        + 'yang sesuai dengan customer '

                        + 'dan produk ini. '

                        + 'Pengiriman tetap dapat dilakukan '

                        + 'menggunakan mekanisme sebelumnya, '

                        + 'tanpa pencatatan Qty Dikirim '

                        + 'pada kontrak.'

                    );

                    return;
                }

                matchingContracts.forEach(

                    function (item) {

                        const option =
                            document.createElement('option');

                        option.value =
                            String(item.id);

                        option.textContent =

                            item.contract_number

                            + ' - '

                            + item.contract_date

                            + ' ('

                            + item.part_number

                            + ')';

                        contractSelect.appendChild(
                            option
                        );

                    }

                );

                contractSelect.disabled = false;

                let desiredSelection =
                    currentSelection;

                if (!initialContractRestored) {

                    if (
                        oldContractItemId !== null
                        && oldContractItemId !== ''
                    ) {

                        desiredSelection =
                            String(oldContractItemId);

                    } else if (
                        prefillPending
                        && prefillContract
                    ) {

                        desiredSelection =
                            String(prefillContract.id);
                    }
                }

                const selectionIsValid =
                    matchingContracts.some(

                        function (item) {

                            return String(item.id)
                                === desiredSelection;

                        }

                    );

                if (selectionIsValid) {

                    contractSelect.value =
                        desiredSelection;

                    initialContractRestored = true;

                } else {

                    contractSelect.value = '';

                    if (!prefillPending) {
                        initialContractRestored = true;
                    }
                }

                updateContractSummary();
            }

            /*
            |--------------------------------------------------------------------------
            | DAMPAK TRANSAKSI STOCK
            |--------------------------------------------------------------------------
            */

            function updateStockImpact() {

                if (!isConsignmentWaf()) {
                    return;
                }

                const qty =
                    Number(quantity.value);

                const unit =
                    uom.value || 'PCS';

                const sourceOption =
                    warehouse.options[
                        warehouse.selectedIndex
                    ];

                const destinationOption =
                    destination.options[
                        destination.selectedIndex
                    ];

                const sourceName =
                    sourceOption?.dataset.warehouseName
                    || 'Consignment WAF';

                const destinationName =
                    destinationOption?.dataset.warehouseName
                    || 'Gudang Customer';

                if (
                    Number.isFinite(qty) &&
                    qty > 0
                ) {

                    const formattedQty =
                        formatQuantity(qty);

                    impact.textContent =

                        'Stock '
                        + sourceName
                        + ' berkurang '
                        + formattedQty
                        + ' '
                        + unit
                        + '. Stock '
                        + destinationName
                        + ' bertambah '
                        + formattedQty
                        + ' '
                        + unit
                        + '. Total Master Stock tetap.';

                } else {

                    impact.textContent =

                        'Stok WAF berkurang, stok customer '

                        + 'bertambah, dan total Master Stock '

                        + 'tidak berubah.';
                }

                updateContractProjection();
            }

            /*
            |--------------------------------------------------------------------------
            | INFORMASI CUSTOMER TUJUAN
            |--------------------------------------------------------------------------
            */

            function updateDestinationInfo() {

                if (
                    !isConsignmentWaf() ||
                    !destination.value
                ) {

                    customerInfo.hidden = true;

                    customerName.textContent = '-';

                    customerCode.textContent = '-';

                    customerAddress.textContent = '-';

                    destinationWarehouseName.textContent = '-';

                    updateContractChoices();

                    updateStockImpact();

                    return;
                }

                const selectedDestination =
                    destination.options[
                        destination.selectedIndex
                    ];

                customerName.textContent =
                    selectedDestination.dataset.customerName
                    || '-';

                customerCode.textContent =
                    selectedDestination.dataset.customerCode
                    || '-';

                customerAddress.textContent =
                    selectedDestination.dataset.customerAddress
                    || '-';

                const warehouseCode =
                    selectedDestination.dataset.warehouseCode
                    || '';

                const warehouseName =
                    selectedDestination.dataset.warehouseName
                    || '';

                destinationWarehouseName.textContent =
                    [warehouseCode, warehouseName]
                        .filter(Boolean)
                        .join(' - ')
                    || '-';

                customerInfo.hidden = false;

                updateContractChoices();

                updateStockImpact();
            }

            /*
            |--------------------------------------------------------------------------
            | MODE GUDANG
            |--------------------------------------------------------------------------
            */

            function updateWarehouseMode() {

                const consignment =
                    isConsignmentWaf();

                destinationPanel.hidden =
                    !consignment;

                destination.disabled =
                    !consignment;

                destination.required =
                    consignment;

                recipientHint.hidden =
                    !consignment;

                if (consignment) {

                    builderIntro.textContent =

                        'Pilih part dan gudang customer tujuan. '

                        + 'Qty label akan dipindahkan dari '

                        + 'Consignment WAF ke gudang customer.';

                    quantityHint.textContent =

                        'Qty ini akan dipindahkan ke '

                        + 'gudang customer tujuan.';

                    warehouseHint.textContent =

                        'Stok akan dikurangi dari gudang WAF '

                        + 'dan ditambahkan ke gudang customer.';

                    secureNote.textContent =

                        'ⓘ Generate label consignment akan '

                        + 'memindahkan stok WAF ke customer. '

                        + 'Cetak ulang tidak memindahkan stok lagi.';

                    previewStockTip.textContent =

                        'Qty label menjadi perpindahan '

                        + 'Stock Consignment';

                    updateDestinationInfo();

                } else {

                    destination.value = '';

                    customerInfo.hidden = true;

                    builderIntro.textContent =

                        'Pilih part dari inventory. '

                        + 'Qty label akan otomatis dicatat '

                        + 'sebagai stock keluar.';

                    quantityHint.textContent =

                        'Qty ini akan otomatis mengurangi '

                        + 'stock inventory.';

                    warehouseHint.textContent =

                        'Stock akan dikurangi dari '

                        + 'gudang yang dipilih.';

                    secureNote.textContent =

                        'ⓘ Saat label dibuat, Qty akan '

                        + 'otomatis dicatat sebagai Stock Keluar. '

                        + 'Cetak ulang tidak mengurangi stock lagi.';

                    previewStockTip.textContent =

                        'Qty label otomatis menjadi Stock Keluar';

                    updateContractChoices();
                }
            }

            /*
            |--------------------------------------------------------------------------
            | PREFILL DARI DETAIL KONTRAK
            |--------------------------------------------------------------------------
            */

            function getPrefillSourceOptions() {

                return Array.from(
                    warehouse.options
                ).filter(function (option) {

                    return (
                        option.value
                        &&
                        option.dataset.warehouseType
                            === 'consignment_waf'
                    );

                });
            }

            function getPrefillDestinationOptions() {

                if (!prefillContract) {
                    return [];
                }

                return Array.from(
                    destination.options
                ).filter(function (option) {

                    return (
                        option.value
                        &&
                        String(option.dataset.customerId)
                            ===
                        String(prefillContract.customer_id)
                    );

                });
            }

            function fillPrefillRecipientAddress() {

                const recipientAddress =
                    document.getElementById(
                        'recipientAddress'
                    );

                const selectedDestination =
                    destination.options[
                        destination.selectedIndex
                    ];

                if (
                    !recipientAddress
                    || !selectedDestination
                    || recipientAddress.value.trim()
                    || hasOldInput
                ) {
                    return;
                }

                recipientAddress.value = [

                    selectedDestination.dataset.customerName,

                    selectedDestination.dataset.customerAddress

                ]
                    .filter(Boolean)
                    .join('\n');

                recipientAddress.dispatchEvent(

                    new Event('input', {
                        bubbles: true
                    })

                );

                recipientAddress.dispatchEvent(

                    new Event('change', {
                        bubbles: true
                    })

                );
            }

            function finishContractPrefill() {

                if (
                    !prefillPending
                    || !prefillContract
                    || hasOldInput
                ) {
                    return;
                }

                if (
                    String(productId.value)
                    !==
                    String(prefillContract.product_id)
                ) {
                    return;
                }

                if (!isConsignmentWaf()) {
                    return;
                }

                const availableDestinations =
                    getPrefillDestinationOptions();

                if (!destination.value) {

                    if (availableDestinations.length === 1) {

                        destination.value =
                            availableDestinations[0].value;

                        destination.dispatchEvent(

                            new Event('change', {
                                bubbles: true
                            })

                        );

                    } else {
                        return;
                    }
                }

                if (
                    getDestinationCustomerId()
                    !==
                    String(prefillContract.customer_id)
                ) {
                    return;
                }

                const matchingContract =
                    getMatchingContracts().find(

                        function (item) {

                            return (
                                String(item.id)
                                ===
                                String(prefillContract.id)
                            );

                        }

                    );

                if (!matchingContract) {
                    return;
                }

                updateContractChoices();

                if (contractSelect.disabled) {
                    return;
                }

                contractSelect.value =
                    String(prefillContract.id);

                initialContractRestored = true;

                prefillPending = false;

                fillPrefillRecipientAddress();

                updateContractSummary();

                updateStockImpact();
            }

            function applyContractPrefill() {

                if (
                    !prefillContract
                    || hasOldInput
                ) {
                    return;
                }

                if (
                    String(productId.value)
                    !==
                    String(prefillContract.product_id)
                ) {
                    return;
                }

                const availableSources =
                    getPrefillSourceOptions();

                Array.from(
                    warehouse.options
                ).forEach(function (option) {

                    if (
                        option.value
                        &&
                        option.dataset.warehouseType
                            !== 'consignment_waf'
                    ) {

                        option.hidden = true;

                        option.disabled = true;
                    }

                });

                Array.from(
                    destination.options
                ).forEach(function (option) {

                    if (
                        option.value
                        &&
                        String(option.dataset.customerId)
                            !==
                        String(prefillContract.customer_id)
                    ) {

                        option.hidden = true;

                        option.disabled = true;
                    }

                });

                if (availableSources.length === 1) {

                    warehouse.value =
                        availableSources[0].value;

                } else {

                    warehouse.value = '';
                }

                warehouse.dispatchEvent(

                    new Event('change', {
                        bubbles: true
                    })

                );

                finishContractPrefill();
            }

            /*
            |--------------------------------------------------------------------------
            | EVENT LISTENER
            |--------------------------------------------------------------------------
            */

            warehouse.addEventListener(

                'change',

                function () {

                    updateWarehouseMode();

                    finishContractPrefill();

                }

            );

            destination.addEventListener(

                'change',

                function () {

                    updateDestinationInfo();

                    finishContractPrefill();

                }

            );

            quantity.addEventListener(
                'input',
                updateStockImpact
            );

            uom.addEventListener(
                'input',
                updateStockImpact
            );

            uom.addEventListener(
                'change',
                updateStockImpact
            );

            if (contractSelect) {

                contractSelect.addEventListener(

                    'change',

                    function () {

                        prefillPending = false;

                        initialContractRestored = true;

                        updateContractSummary();

                    }

                );
            }

            function handleProductChange() {

                updateContractChoices();

                finishContractPrefill();
            }

            if (productId) {

                productId.addEventListener(
                    'change',
                    handleProductChange
                );

                productId.addEventListener(
                    'input',
                    handleProductChange
                );

                const productObserver =
                    new MutationObserver(

                        function () {

                            handleProductChange();

                        }

                    );

                productObserver.observe(

                    productId,

                    {
                        attributes: true,
                        attributeFilter: ['value']
                    }

                );
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDASI SEBELUM SUBMIT
            |--------------------------------------------------------------------------
            */

            form.addEventListener(

                'submit',

                function (event) {

                    if (
                        requestedContractItemId > 0
                        && !prefillContract
                    ) {

                        event.preventDefault();

                        alert(

                            'Kontrak yang dipilih tidak tersedia. '

                            + 'Silakan kembali ke Detail Kontrak '

                            + 'dan periksa status kontrak.'

                        );

                        return;
                    }

                    if (
                        prefillContract
                        && !hasOldInput
                    ) {

                        if (!isConsignmentWaf()) {

                            event.preventDefault();

                            alert(

                                'Pengiriman dari Detail Kontrak '

                                + 'harus menggunakan gudang '

                                + 'Consignment WAF.'

                            );

                            warehouse.focus();

                            return;
                        }

                        if (
                            String(productId.value)
                            !==
                            String(prefillContract.product_id)
                        ) {

                            event.preventDefault();

                            alert(

                                'Produk yang dipilih tidak sesuai '

                                + 'dengan item kontrak. '

                                + 'Silakan pilih produk yang benar '

                                + 'atau buka Label Barcode '

                                + 'melalui menu utama.'

                            );

                            return;
                        }

                        if (
                            getDestinationCustomerId()
                            !==
                            String(prefillContract.customer_id)
                        ) {

                            event.preventDefault();

                            alert(

                                'Gudang tujuan tidak sesuai '

                                + 'dengan customer pemilik kontrak.'

                            );

                            destination.focus();

                            return;
                        }

                        if (

                            !contractSelect

                            || contractSelect.disabled

                            || String(contractSelect.value)

                                !==

                                String(prefillContract.id)

                        ) {

                            event.preventDefault();

                            alert(

                                'Pilih kontrak yang sesuai '

                                + 'dengan Detail Kontrak pengiriman.'

                            );

                            if (contractSelect) {
                                contractSelect.focus();
                            }

                            return;
                        }
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | LABEL NORMAL
                    |--------------------------------------------------------------------------
                    */

                    if (!isConsignmentWaf()) {

                        if (contractSelect) {

                            contractSelect.value = '';

                            contractSelect.disabled = true;

                        }

                        return;
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | PENGAMAN SUBMIT GANDA
                    |--------------------------------------------------------------------------
                    */

                    if (consignmentSubmitting) {

                        event.preventDefault();

                        return;
                    }

                    if (!destination.value) {

                        event.preventDefault();

                        destination.focus();

                        destination.reportValidity();

                        return;
                    }

                    const qty =
                        Number(quantity.value);

                    if (
                        !Number.isInteger(qty)
                        ||
                        qty <= 0
                    ) {

                        event.preventDefault();

                        alert(

                            'Quantity harus berupa '

                            + 'bilangan bulat lebih dari nol.'

                        );

                        quantity.focus();

                        return;
                    }

                    if (
                        !productId ||
                        !productId.value
                    ) {

                        event.preventDefault();

                        alert(

                            'Silakan pilih produk inventory '

                            + 'terlebih dahulu.'

                        );

                        return;
                    }

                    const selectedContractId =
                        contractSelect

                            ? String(contractSelect.value || '')

                            : '';

                    const selectedContract =
                        getSelectedContract();

                    if (
                        selectedContractId
                        && !selectedContract
                    ) {

                        event.preventDefault();

                        updateContractChoices();

                        alert(

                            'Kontrak yang dipilih tidak sesuai '

                            + 'dengan produk atau customer tujuan. '

                            + 'Silakan pilih ulang kontrak.'

                        );

                        return;
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | KONFIRMASI PENGIRIMAN CONSIGNMENT
                    |--------------------------------------------------------------------------
                    */

                    const selectedDestination =
                        destination.options[
                            destination.selectedIndex
                        ];

                    const destinationName =
                        selectedDestination.dataset.warehouseName
                        || 'Gudang Customer';

                    const selectedWarehouse =
                        warehouse.options[
                            warehouse.selectedIndex
                        ];

                    const sourceName =
                        selectedWarehouse.dataset.warehouseName
                        || 'Consignment WAF';

                    const unit =
                        uom.value || 'PCS';

                    let contractConfirmation = '';

                    if (selectedContract) {

                        contractConfirmation =

                            'Kontrak: '

                            + selectedContract.contract_number

                            + '\n'

                            + 'Qty Dikirim sebelumnya: '

                            + formatContractQuantity(
                                selectedContract.shipped_quantity
                            )

                            + ' '

                            + unit

                            + '\n'

                            + 'Qty Dikirim setelah transaksi: '

                            + formatContractQuantity(

                                Number(
                                    selectedContract.shipped_quantity
                                    || 0
                                )

                                + qty

                            )

                            + ' '

                            + unit

                            + '\n\n';

                    } else {

                        contractConfirmation =

                            'Kontrak: Tanpa Kontrak\n\n'

                            + 'Pengiriman ini tidak akan '

                            + 'menambah Qty Dikirim '

                            + 'pada kontrak Consignment.\n\n';
                    }

                    const confirmed =
                        window.confirm(

                            'Konfirmasi Pengiriman Consignment\n\n'

                            + 'Gudang asal: '
                            + sourceName
                            + '\n'

                            + 'Gudang tujuan: '
                            + destinationName
                            + '\n'

                            + 'Quantity: '
                            + formatQuantity(qty)
                            + ' '
                            + unit
                            + '\n\n'

                            + contractConfirmation

                            + 'Pastikan barang memang akan '

                            + 'dipindahkan ke gudang customer. '

                            + 'Jangan mencatat pengiriman '

                            + 'yang sama dua kali.\n\n'

                            + 'Lanjutkan Generate Label?'

                        );

                    if (!confirmed) {

                        event.preventDefault();

                        return;
                    }

                    if (!event.defaultPrevented) {

                        consignmentSubmitting = true;

                        Promise.resolve().then(

                            function () {

                                if (event.defaultPrevented) {

                                    consignmentSubmitting = false;

                                }

                            }

                        );
                    }

                },

                true

            );

            /*
            |--------------------------------------------------------------------------
            | RESET STATUS SUBMIT
            |--------------------------------------------------------------------------
            */

            window.addEventListener(

                'pageshow',

                function (event) {

                    if (event.persisted) {

                        consignmentSubmitting = false;

                    }

                }

            );

            /*
            |--------------------------------------------------------------------------
            | INITIAL STATE
            |--------------------------------------------------------------------------
            */

            updateWarehouseMode();

            applyContractPrefill();

        }
    );

</script>

@endsection