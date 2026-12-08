@extends('layouts.app')

@section('title', 'Tambah Outstanding Parts')
@section('eyebrow', 'STOCK CONSIGNMENT & NORMAL')
@section('heading', 'Tambah Permintaan Parts')

@section('content')

@php
    $isContractOutstanding = isset($contractItem)
        && isset($contract)
        && $contractItem
        && $contract;

    $formatContractQty = static function ($value) {
        return rtrim(
            rtrim(
                number_format((float) $value, 4, ',', '.'),
                '0'
            ),
            ','
        );
    };
@endphp

<style>
    .out-create-page {
        display: grid;
        gap: 20px;
        max-width: 1150px;
        margin: 0 auto;
    }

    .out-create-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 14px;
    }

    .out-create-header h3 {
        margin: 0 0 6px;
        font-size: 20px;
    }

    .out-create-header p {
        font-size: 13px;
        color: #6b7280;
        margin: 0;
        line-height: 1.6;
    }

    .out-form-section {
        padding: 24px;
    }

    .out-section-title {
        margin: 0 0 8px;
        font-size: 16px;
        font-weight: 700;
        color: #111827;
    }

    .out-section-description {
        margin: 0 0 20px;
        font-size: 12px;
        line-height: 1.6;
        color: #6b7280;
    }

    .out-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0,1fr));
        gap: 18px;
    }

    .out-form-field {
        display: flex;
        flex-direction: column;
        gap: 8px;
        min-width: 0;
    }

    .out-form-field.full {
        grid-column: 1 / -1;
    }

    .out-form-field label {
        font-size: 13px;
        color: #374151;
        font-weight: 600;
    }

    .out-form-field input,
    .out-form-field select,
    .out-form-field textarea {
        box-sizing: border-box;
        width: 100%;
        min-width: 0;
        padding: 12px 13px;
        font: inherit;
        color: #111827;
        border: 1px solid #d1d5db;
        border-radius: 9px;
        background: #fff;
    }

    .out-form-field input:focus,
    .out-form-field select:focus,
    .out-form-field textarea:focus {
        outline: 2px solid rgba(37,99,235,.18);
        border-color: #2563eb;
    }

    .out-form-field input[readonly] {
        background: #f9fafb;
        color: #6b7280;
    }

    .out-form-field textarea {
        resize: vertical;
    }

    .out-field-help {
        font-size: 11px;
        color: #6b7280;
        line-height: 1.5;
    }

    .out-required {
        color: #dc2626;
    }

    .out-information {
        border: 1px solid #bfdbfe;
        background: #eff6ff;
        color: #1e40af;
        border-radius: 10px;
        padding: 15px 17px;
        font-size: 12px;
        line-height: 1.7;
    }

    .out-form-actions {
        display: flex;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 12px;
    }

    .out-errors {
        background: #fef2f2;
        color: #991b1b;
        border: 1px solid #fecaca;
        padding: 16px 20px;
        border-radius: 10px;
        font-size: 13px;
    }

    .out-errors ul {
        padding-left: 18px;
        margin: 8px 0 0;
    }

    .out-form-preview {
        padding: 20px;
    }

    .out-form-preview-title {
        color: #6b7280;
        font-size: 12px;
        margin-bottom: 10px;
    }

    .out-form-preview-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0,1fr));
        gap: 14px;
    }

    .out-form-preview-item {
        border-right: 1px solid #e5e7eb;
    }

    .out-form-preview-item:last-child {
        border-right: none;
    }

    .out-form-preview-item small {
        display: block;
        color: #6b7280;
        font-size: 11px;
        margin-bottom: 7px;
    }

    .out-form-preview-item strong {
        display: block;
        color: #111827;
        font-weight: 800;
        font-size: 22px;
    }

    /*
    |--------------------------------------------------------------------------
    | TAMPILAN KHUSUS OUTSTANDING CONSIGNMENT
    |--------------------------------------------------------------------------
    |
    | CSS tambahan hanya digunakan pada form
    | Outstanding yang terhubung dengan kontrak.
    |
    */

    .out-contract-badge {
        display: inline-flex;
        align-items: center;
        width: fit-content;
        margin-bottom: 10px;
        padding: 6px 10px;
        border: 1px solid #ead18a;
        border-radius: 6px;
        background: #fffdf2;
        color: #854d0e;
        font-size: 11px;
        font-weight: 700;
    }

    .out-contract-summary-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0,1fr));
        gap: 14px;
    }

    .out-contract-stat {
        padding: 16px;
        min-width: 0;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        background: #f9fafb;
    }

    .out-contract-stat small {
        display: block;
        margin-bottom: 8px;
        color: #6b7280;
        font-size: 12px;
        line-height: 1.5;
    }

    .out-contract-stat strong {
        display: block;
        color: #111827;
        font-size: 23px;
        font-weight: 800;
        line-height: 1.4;
        overflow-wrap: anywhere;
    }

    .out-contract-stat span {
        display: block;
        margin-top: 4px;
        color: #6b7280;
        font-size: 11px;
    }

    .out-contract-stock {
        border-color: #bbf7d0;
        background: #f0fdf4;
    }

    .out-contract-stock strong {
        color: #166534;
    }

    .out-contract-existing {
        border-color: #fde68a;
        background: #fffbeb;
    }

    .out-contract-existing strong {
        color: #92400e;
    }

    .out-contract-shortage {
        border-color: #fecaca;
        background: #fef2f2;
    }

    .out-contract-shortage strong {
        color: #b91c1c;
    }

    .out-contract-result {
        padding: 20px;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        background: #fff;
    }

    .out-contract-result.is-shortage {
        border-color: #fecaca;
        background: #fffafa;
    }

    .out-contract-result.is-covered {
        border-color: #bbf7d0;
        background: #f0fdf4;
    }

    .out-contract-result-label {
        margin: 0 0 7px;
        color: #6b7280;
        font-size: 12px;
        font-weight: 600;
    }

    .out-contract-result-value {
        display: block;
        margin-bottom: 8px;
        color: #111827;
        font-size: 32px;
        font-weight: 800;
        overflow-wrap: anywhere;
    }

    .out-contract-result.is-shortage
    .out-contract-result-value {
        color: #b91c1c;
    }

    .out-contract-result.is-covered
    .out-contract-result-value {
        color: #166534;
    }

    .out-contract-result-text {
        margin: 0;
        color: #4b5563;
        font-size: 12px;
        line-height: 1.7;
    }

    .out-contract-calculation {
        display: grid;
        gap: 12px;
        margin: 18px 0;
        padding: 16px;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        background: #f9fafb;
    }

    .out-contract-calculation-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 15px;
        color: #4b5563;
        font-size: 13px;
    }

    .out-contract-calculation-row strong {
        color: #111827;
        font-weight: 700;
        text-align: right;
        overflow-wrap: anywhere;
    }

    .out-contract-calculation-row.total {
        padding-top: 12px;
        border-top: 1px solid #d1d5db;
        color: #111827;
        font-weight: 700;
    }

    .out-contract-warehouse-list {
        display: flex;
        flex-wrap: wrap;
        gap: 7px;
        margin-top: 12px;
    }

    .out-contract-warehouse-item {
        display: inline-flex;
        padding: 6px 10px;
        border: 1px solid #d1d5db;
        border-radius: 6px;
        background: #fff;
        color: #4b5563;
        font-size: 11px;
        overflow-wrap: anywhere;
    }

    .out-contract-confirmation {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 15px;
        border: 1px solid #e5e7eb;
        border-radius: 9px;
        background: #fff;
        color: #374151;
        font-size: 12px;
        line-height: 1.7;
        cursor: pointer;
    }

    .out-contract-confirmation input {
        flex: 0 0 16px;
        width: 16px;
        height: 16px;
        margin: 3px 0 0;
        accent-color: #2563eb;
    }

    #saveContractOutstanding:disabled {
        opacity: .55;
        cursor: not-allowed;
    }

    @media(max-width:700px) {
        .out-form-grid {
            grid-template-columns: 1fr;
        }

        .out-form-section {
            padding: 18px;
        }

        .out-form-preview-grid {
            grid-template-columns: 1fr;
        }

        .out-form-preview-item {
            border-right: 0;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 12px;
        }

        .out-form-preview-item:last-child {
            border-bottom: none;
        }

        .out-contract-summary-grid {
            grid-template-columns: 1fr;
        }

        .out-contract-stat {
            padding: 14px;
        }

        .out-contract-result-value {
            font-size: 26px;
        }

        .out-contract-calculation-row {
            font-size: 12px;
        }
    }
</style>

@if($isContractOutstanding)

    {{--
    |--------------------------------------------------------------------------
    | FORM KHUSUS OUTSTANDING DARI KONTRAK CONSIGNMENT
    |--------------------------------------------------------------------------
    |
    | Form ini hanya ditampilkan apabila halaman dibuka
    | dengan consignment_contract_item_id.
    |
    | Form Outstanding Normal dan Consignment lama
    | tetap menggunakan kode sebelumnya.
    |
    --}}

    @php
        $contractUnit = $contractItem->unit
            ?: $contractItem->product?->uom
            ?: 'PCS';

        $availableWafStock = max(
            0,
            (float) ($consignmentStockAvailable ?? 0)
        );

        $openOutstanding = max(
            0,
            (float) ($existingOutstandingQuantity ?? 0)
        );

        $contractBackUrl = route(
            'consignment-contracts.show',
            $contract
        );

        $productAvailable = $contractItem->product
            && !$contractItem->product->trashed()
            && $contractItem->product->is_active
            && $contractItem->product->track_inventory;

        $customerAvailable = $contract->customer
            && !$contract->customer->trashed()
            && $contract->customer->is_active
            && $contract->customer->is_customer;

        $canCreateOutstanding =
            $productAvailable
            && $customerAvailable
            && $contract->isActive();
    @endphp

    <div class="out-create-page">

        {{-- HEADER CONSIGNMENT --}}

        <div class="out-create-header">

            <div>

                <span class="out-contract-badge">
                    CONSIGNMENT CONTRACT
                </span>

                <h3>
                    Outstanding Parts Consignment
                </h3>

                <p>
                    Catat kekurangan parts yang dibutuhkan
                    untuk pengiriman ke customer berdasarkan
                    kontrak Consignment.
                </p>

            </div>

            <a
                href="{{ $contractBackUrl }}"
                class="button button-ghost"
            >
                &larr; Kembali ke Kontrak
            </a>

        </div>

        {{-- VALIDASI --}}

        @if($errors->any())

            <div class="out-errors">

                <strong>
                    Data belum bisa disimpan:
                </strong>

                <ul>

                    @foreach($errors->all() as $error)

                        <li>{{ $error }}</li>

                    @endforeach

                </ul>

            </div>

        @endif

        @if(!$canCreateOutstanding)

            <div class="out-errors">

                <strong>
                    Outstanding belum dapat dibuat.
                </strong>

                <p>
                    Pastikan kontrak, customer, dan produk
                    masih aktif serta produk tercatat
                    sebagai inventory.
                </p>

            </div>

        @endif

        <form
            id="contractOutstandingForm"
            method="POST"
            action="{{ route('outstanding-parts.store') }}"
            class="out-create-page"
        >

            @csrf

            <input
                type="hidden"
                name="consignment_contract_item_id"
                value="{{ $contractItem->id }}"
            >

            {{-- INFORMASI KONTRAK --}}

            <section class="panel out-form-section">

                <h3 class="out-section-title">
                    Informasi Kontrak
                </h3>

                <p class="out-section-description">
                    Identitas kontrak dan customer diambil
                    langsung dari data kontrak yang dipilih.
                </p>

                <div class="out-form-grid">

                    <div class="out-form-field">

                        <label for="outContractNumber">
                            Nomor Kontrak
                        </label>

                        <input
                            id="outContractNumber"
                            type="text"
                            value="{{ $contract->contract_number }}"
                            readonly
                        >

                    </div>

                    <div class="out-form-field">

                        <label for="outContractDate">
                            Tanggal Kontrak
                        </label>

                        <input
                            id="outContractDate"
                            type="text"
                            value="{{ $contract->contract_date->format('d/m/Y') }}"
                            readonly
                        >

                    </div>

                    <div class="out-form-field">

                        <label for="outContractCustomer">
                            Nama Customer
                        </label>

                        <input
                            id="outContractCustomer"
                            type="text"
                            value="{{ $contract->customer?->name ?? '-' }}"
                            readonly
                        >

                    </div>

                    <div class="out-form-field">

                        <label for="outContractSupplyType">
                            Jenis Supply
                        </label>

                        <input
                            id="outContractSupplyType"
                            type="text"
                            value="CONSIGNMENT"
                            readonly
                        >

                    </div>

                    <div class="out-form-field full">

                        <label for="outContractCustomerAddress">
                            Alamat Customer
                        </label>

                        <textarea
                            id="outContractCustomerAddress"
                            rows="3"
                            readonly
                            style="background:#f9fafb;color:#6b7280;"
                        >{{ $contract->customer?->address ?? '-' }}</textarea>

                    </div>

                </div>

            </section>

            {{-- INFORMASI PART --}}

            <section class="panel out-form-section">

                <h3 class="out-section-title">
                    Informasi Parts
                </h3>

                <p class="out-section-description">
                    Produk diambil dari item kontrak Consignment
                    dan tidak dapat diganti melalui form ini.
                </p>

                <div class="out-form-grid">

                    <div class="out-form-field">

                        <label for="outContractPartNumber">
                            WAF Part Number
                        </label>

                        <input
                            id="outContractPartNumber"
                            type="text"
                            value="{{ $contractItem->part_number }}"
                            readonly
                        >

                    </div>

                    <div class="out-form-field">

                        <label for="outContractCustomerPart">
                            Customer Part Number
                        </label>

                        <input
                            id="outContractCustomerPart"
                            type="text"
                            value="{{ $contractItem->customer_part_number ?: '-' }}"
                            readonly
                        >

                    </div>

                    <div class="out-form-field full">

                        <label for="outContractPartName">
                            Part Name
                        </label>

                        <input
                            id="outContractPartName"
                            type="text"
                            value="{{ $contractItem->part_name }}"
                            readonly
                        >

                    </div>

                    <div class="out-form-field">

                        <label for="outContractRequired">
                            Qty Kebutuhan Kontrak
                        </label>

                        <input
                            id="outContractRequired"
                            type="text"
                            value="{{ $formatContractQty($contractItem->required_quantity) }} {{ $contractUnit }}"
                            readonly
                        >

                    </div>

                    <div class="out-form-field">

                        <label for="outContractUnit">
                            Satuan
                        </label>

                        <input
                            id="outContractUnit"
                            type="text"
                            value="{{ $contractUnit }}"
                            readonly
                        >

                    </div>

                </div>

            </section>

            {{-- KETERSEDIAAN STOK --}}

            <section class="panel out-form-section">

                <h3 class="out-section-title">
                    Ketersediaan Stock
                </h3>

                <p class="out-section-description">
                    Sistem menggunakan total saldo positif
                    produk dari seluruh gudang Consignment
                    WAF yang aktif.
                </p>

                <div class="out-contract-summary-grid">

                    <div class="out-contract-stat">

                        <small>
                            Qty Kebutuhan Kontrak
                        </small>

                        <strong>
                            {{ $formatContractQty($contractItem->required_quantity) }}
                        </strong>

                        <span>
                            {{ $contractUnit }}
                        </span>

                    </div>

                    <div class="out-contract-stat out-contract-stock">

                        <small>
                            Stok Consignment WAF Tersedia
                        </small>

                        <strong>
                            {{ $formatContractQty($availableWafStock) }}
                        </strong>

                        <span>
                            {{ $contractUnit }}
                        </span>

                    </div>

                    <div class="out-contract-stat out-contract-existing">

                        <small>
                            Outstanding Belum Terpenuhi
                        </small>

                        <strong>
                            {{ $formatContractQty($openOutstanding) }}
                        </strong>

                        <span>
                            {{ $contractUnit }}
                        </span>

                    </div>

                </div>

                @if(($wafWarehouses ?? collect())->isNotEmpty())

                    <p class="out-field-help" style="margin-top:16px;">

                        Gudang Consignment WAF yang
                        dimasukkan dalam perhitungan:

                    </p>

                    <div class="out-contract-warehouse-list">

                        @foreach($wafWarehouses as $warehouse)

                            <span class="out-contract-warehouse-item">

                                {{ $warehouse->code }}
                                -
                                {{ $warehouse->name }}

                            </span>

                        @endforeach

                    </div>

                @else

                    <div class="out-information" style="margin-top:16px;">

                        Belum ada gudang Consignment WAF
                        yang aktif. Stok tersedia dalam
                        perhitungan ini adalah nol.

                    </div>

                @endif

                <p class="out-field-help" style="margin-top:14px;">

                    Stok Normal dan stok yang berada
                    di gudang customer tidak termasuk
                    dalam perhitungan ini.

                    Informasi stok merupakan saldo saat
                    halaman dibuka dan bukan reservasi
                    barang untuk kontrak ini.

                </p>

            </section>

            {{-- KEBUTUHAN PENGIRIMAN --}}

            <section class="panel out-form-section">

                <h3 class="out-section-title">
                    Kebutuhan Pengiriman
                </h3>

                <p class="out-section-description">

                    Masukkan jumlah barang yang memang
                    dibutuhkan untuk pengiriman berikutnya.

                    Sistem akan menghitung jumlah kekurangan
                    setelah memperhitungkan stok WAF dan
                    Outstanding sebelumnya.

                </p>

                <div class="out-form-grid">

                    <div class="out-form-field">

                        <label for="contract_request_date">

                            Tanggal Permintaan

                            <span class="out-required">*</span>

                        </label>

                        <input
                            id="contract_request_date"
                            type="date"
                            name="request_date"
                            min="{{ $contract->contract_date->toDateString() }}"
                            max="{{ now()->toDateString() }}"
                            value="{{ old('request_date', now()->toDateString()) }}"
                            required
                        >

                    </div>

                    <div class="out-form-field">

                        <label for="contract_due_date">
                            Target Tanggal Supply
                        </label>

                        <input
                            id="contract_due_date"
                            type="date"
                            name="due_date"
                            value="{{ old('due_date') }}"
                        >

                        <small class="out-field-help">
                            Opsional. Target pemenuhan
                            kekurangan barang.
                        </small>

                    </div>

                    <div class="out-form-field full">

                        <label for="required_shipment_quantity">

                            Qty Pengiriman Dibutuhkan

                            <span class="out-required">*</span>

                        </label>

                        <input
                            id="required_shipment_quantity"
                            name="required_shipment_quantity"
                            type="number"
                            min="0.0001"
                            max="99999999"
                            step="0.0001"
                            value="{{ old('required_shipment_quantity') }}"
                            placeholder="Masukkan jumlah pengiriman"
                            required
                        >

                        <small class="out-field-help">

                            Masukkan jumlah kebutuhan pengiriman
                            dalam satuan {{ $contractUnit }}.

                            Jumlah ini tidak otomatis diambil dari
                            Qty Kebutuhan kontrak karena kebutuhan
                            pengiriman dapat berubah sesuai
                            pemakaian customer.

                        </small>

                    </div>

                    <div class="out-form-field full">

                        <label for="contract_outstanding_notes">
                            Catatan Tambahan
                        </label>

                        <textarea
                            id="contract_outstanding_notes"
                            name="notes"
                            rows="4"
                            maxlength="5000"
                            placeholder="Keterangan kebutuhan pengiriman atau informasi follow-up"
                        >{{ old('notes') }}</textarea>

                    </div>

                </div>

            </section>

            {{-- PERHITUNGAN OUTSTANDING --}}

            <section class="panel out-form-section">

                <h3 class="out-section-title">
                    Perhitungan Outstanding Parts
                </h3>

                <p class="out-section-description">

                    Sistem menghitung kekurangan barang
                    secara otomatis berdasarkan kebutuhan
                    pengiriman yang dimasukkan.

                </p>

                <div class="out-contract-calculation">

                    <div class="out-contract-calculation-row">

                        <span>
                            Qty Pengiriman Dibutuhkan
                        </span>

                        <strong id="contractPreviewRequired">
                            0 {{ $contractUnit }}
                        </strong>

                    </div>

                    <div class="out-contract-calculation-row">

                        <span>
                            Stok Consignment WAF Tersedia
                        </span>

                        <strong id="contractPreviewAvailable">

                            {{ $formatContractQty($availableWafStock) }}
                            {{ $contractUnit }}

                        </strong>

                    </div>

                    <div class="out-contract-calculation-row">

                        <span>
                            Total Kekurangan
                        </span>

                        <strong id="contractPreviewShortage">
                            0 {{ $contractUnit }}
                        </strong>

                    </div>

                    <div class="out-contract-calculation-row">

                        <span>
                            Outstanding Belum Terpenuhi
                        </span>

                        <strong id="contractPreviewExisting">

                            {{ $formatContractQty($openOutstanding) }}
                            {{ $contractUnit }}

                        </strong>

                    </div>

                    <div class="out-contract-calculation-row total">

                        <span>
                            Outstanding Baru
                        </span>

                        <strong id="contractPreviewNew">
                            0 {{ $contractUnit }}
                        </strong>

                    </div>

                </div>

                <div
                    class="out-contract-result"
                    id="contractOutstandingResult"
                    aria-live="polite"
                >

                    <p class="out-contract-result-label">
                        Qty Outstanding yang Akan Dicatat
                    </p>

                    <strong
                        class="out-contract-result-value"
                        id="contractOutstandingResultValue"
                    >
                        0 {{ $contractUnit }}
                    </strong>

                    <p
                        class="out-contract-result-text"
                        id="contractOutstandingResultText"
                    >

                        Masukkan Qty Pengiriman Dibutuhkan
                        untuk menghitung kekurangan barang.

                    </p>

                </div>

                <p class="out-field-help" style="margin-top:12px;">

                    Jumlah di atas merupakan pratinjau.
                    Sistem akan memeriksa kembali stok aktual
                    dan Outstanding yang masih terbuka ketika
                    permintaan disimpan.

                </p>

            </section>

            {{-- INFORMASI TRANSAKSI --}}

            <div class="out-information">

                <strong>
                    Informasi Outstanding Consignment
                </strong>

                <p style="margin:7px 0 0;">

                    Pencatatan Outstanding tidak mengurangi
                    atau menambah stok gudang.

                    Outstanding yang berhasil disimpan akan
                    terhubung dengan item kontrak Consignment
                    dan memiliki status PENDING.

                    Pemenuhan barang akan dicatat melalui
                    pengiriman Consignment yang sesuai.

                </p>

            </div>

            {{-- KONFIRMASI --}}

            <label class="out-contract-confirmation">

                <input
                    id="contractOutstandingConfirmed"
                    name="confirmed"
                    type="checkbox"
                    value="1"
                    required
                    @checked(old('confirmed'))
                    @disabled(!$canCreateOutstanding)
                >

                <span>

                    Saya telah memeriksa kebutuhan pengiriman
                    dan memastikan bahwa kekurangan barang
                    ini perlu dicatat sebagai Outstanding
                    Parts Consignment.

                </span>

            </label>

            {{-- ACTION --}}

            <div class="out-form-actions">

                <a
                    href="{{ $contractBackUrl }}"
                    class="button button-ghost"
                >
                    Batal
                </a>

                <button
                    id="saveContractOutstanding"
                    type="submit"
                    class="button button-primary"
                    disabled
                >
                    Simpan Outstanding Consignment
                </button>

            </div>

        </form>

    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {

        const form = document.getElementById(
            'contractOutstandingForm'
        );

        const requiredInput = document.getElementById(
            'required_shipment_quantity'
        );

        const requestDate = document.getElementById(
            'contract_request_date'
        );

        const dueDate = document.getElementById(
            'contract_due_date'
        );

        const confirmed = document.getElementById(
            'contractOutstandingConfirmed'
        );

        const submitButton = document.getElementById(
            'saveContractOutstanding'
        );

        const previewRequired = document.getElementById(
            'contractPreviewRequired'
        );

        const previewShortage = document.getElementById(
            'contractPreviewShortage'
        );

        const previewNew = document.getElementById(
            'contractPreviewNew'
        );

        const result = document.getElementById(
            'contractOutstandingResult'
        );

        const resultValue = document.getElementById(
            'contractOutstandingResultValue'
        );

        const resultText = document.getElementById(
            'contractOutstandingResultText'
        );

        if (
            !form ||
            !requiredInput ||
            !confirmed ||
            !submitButton
        ) {

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | DATA STOCK DARI CONTROLLER
        |--------------------------------------------------------------------------
        */

        const availableStock = Math.max(
            0,
            Number(@json($availableWafStock)) || 0
        );

        const existingOutstanding = Math.max(
            0,
            Number(@json($openOutstanding)) || 0
        );

        const unit = @json($contractUnit);

        const canCreateOutstanding =
            @json((bool) $canCreateOutstanding);

        let submitting = false;

        const quantityFormatter = new Intl.NumberFormat(
            'id-ID',
            {
                minimumFractionDigits: 0,
                maximumFractionDigits: 4
            }
        );

        /*
        |--------------------------------------------------------------------------
        | FORMAT DAN KONVERSI QUANTITY
        |--------------------------------------------------------------------------
        */

        function toScaledInteger(value) {

            const number = Number(value);

            if (!Number.isFinite(number)) {

                return 0;
            }

            return Math.round(number * 10000);
        }

        function formatQuantity(value) {

            return quantityFormatter.format(value)
                + ' '
                + unit;
        }

        /*
        |--------------------------------------------------------------------------
        | HITUNG OUTSTANDING
        |--------------------------------------------------------------------------
        |
        | Perhitungan menggunakan integer dengan skala
        | empat desimal untuk mengurangi kesalahan
        | pembulatan floating point.
        |
        */

        function calculateOutstanding() {

            const quantity = Number(
                requiredInput.value
            );

            const validInput =
                requiredInput.value !== ''
                && Number.isFinite(quantity)
                && quantity > 0
                && quantity <= 99999999
                && requiredInput.validity.valid;

            const required = validInput

                ? toScaledInteger(quantity)

                : 0;

            const available = Math.max(

                0,

                toScaledInteger(availableStock)

            );

            const existing = Math.max(

                0,

                toScaledInteger(existingOutstanding)

            );

            const shortage = Math.max(

                0,

                required - available

            );

            const newOutstanding = Math.max(

                0,

                shortage - existing

            );

            return {

                validInput: validInput,

                required: required / 10000,

                available: available / 10000,

                existing: existing / 10000,

                shortage: shortage / 10000,

                newOutstanding: newOutstanding / 10000

            };
        }

        /*
        |--------------------------------------------------------------------------
        | UPDATE TANGGAL TARGET SUPPLY
        |--------------------------------------------------------------------------
        */

        function updateDueDate() {

            if (!requestDate || !dueDate) {

                return;
            }

            dueDate.min = requestDate.value || '';

            if (

                dueDate.value

                && requestDate.value

                && dueDate.value < requestDate.value

            ) {

                dueDate.setCustomValidity(

                    'Target tanggal supply tidak boleh sebelum tanggal permintaan.'

                );

            } else {

                dueDate.setCustomValidity('');
            }
        }

        /*
        |--------------------------------------------------------------------------
        | UPDATE TOMBOL SIMPAN
        |--------------------------------------------------------------------------
        */

        function updateSubmitButton() {

            const calculation =
                calculateOutstanding();

            submitButton.disabled =

                !canCreateOutstanding

                || submitting

                || !calculation.validInput

                || calculation.newOutstanding <= 0

                || !confirmed.checked;
        }

        /*
        |--------------------------------------------------------------------------
        | TAMPILKAN HASIL PERHITUNGAN
        |--------------------------------------------------------------------------
        */

        function updatePreview() {

            const calculation =
                calculateOutstanding();

            previewRequired.textContent =
                formatQuantity(
                    calculation.required
                );

            previewShortage.textContent =
                formatQuantity(
                    calculation.shortage
                );

            previewNew.textContent =
                formatQuantity(
                    calculation.newOutstanding
                );

            resultValue.textContent =
                formatQuantity(
                    calculation.newOutstanding
                );

            result.classList.remove(

                'is-shortage',

                'is-covered'

            );

            if (!canCreateOutstanding) {

                resultText.textContent =

                    'Outstanding belum dapat dibuat karena kontrak, customer, atau produk tidak aktif.';

                updateSubmitButton();

                return;
            }

            if (!calculation.validInput) {

                resultText.textContent =

                    'Masukkan Qty Pengiriman Dibutuhkan yang valid untuk menghitung kekurangan barang.';

                updateSubmitButton();

                return;
            }

            /*
            |--------------------------------------------------------------------------
            | STOK WAF MASIH MENCUKUPI
            |--------------------------------------------------------------------------
            */

            if (calculation.shortage <= 0) {

                result.classList.add(
                    'is-covered'
                );

                resultText.textContent =

                    'Stok Consignment WAF masih mencukupi kebutuhan pengiriman. '

                    + 'Tidak perlu membuat Outstanding baru. '

                    + 'Silakan lakukan pengiriman melalui Label Barcode.';

            /*
            |--------------------------------------------------------------------------
            | KEKURANGAN SUDAH TERCATAT
            |--------------------------------------------------------------------------
            */

            } else if (

                calculation.newOutstanding <= 0

            ) {

                result.classList.add(
                    'is-covered'
                );

                resultText.textContent =

                    'Kekurangan barang sudah tercakup dalam Outstanding '

                    + 'yang masih terbuka. '

                    + 'Tidak perlu mencatat Outstanding yang sama dua kali.';

            /*
            |--------------------------------------------------------------------------
            | TERDAPAT KEKURANGAN BARU
            |--------------------------------------------------------------------------
            */

            } else {

                result.classList.add(
                    'is-shortage'
                );

                resultText.textContent =

                    'Terdapat kekurangan tambahan sebesar '

                    + formatQuantity(

                        calculation.newOutstanding

                    )

                    + '. Jumlah ini akan dicatat sebagai Outstanding '

                    + 'baru pada item kontrak Consignment.';

            }

            updateSubmitButton();
        }

        /*
        |--------------------------------------------------------------------------
        | EVENT INPUT QUANTITY
        |--------------------------------------------------------------------------
        */

        requiredInput.addEventListener(

            'input',

            function () {

                confirmed.checked = false;

                updatePreview();
            }

        );

        /*
        |--------------------------------------------------------------------------
        | EVENT TANGGAL
        |--------------------------------------------------------------------------
        */

        requestDate?.addEventListener(

            'change',

            function () {

                confirmed.checked = false;

                updateDueDate();

                updateSubmitButton();
            }

        );

        dueDate?.addEventListener(

            'change',

            function () {

                confirmed.checked = false;

                updateDueDate();

                updateSubmitButton();
            }

        );

        /*
        |--------------------------------------------------------------------------
        | EVENT KONFIRMASI
        |--------------------------------------------------------------------------
        */

        confirmed.addEventListener(

            'change',

            updateSubmitButton

        );

        /*
        |--------------------------------------------------------------------------
        | VALIDASI SEBELUM SUBMIT
        |--------------------------------------------------------------------------
        */

        form.addEventListener(

            'submit',

            function (event) {

                if (submitting) {

                    event.preventDefault();

                    return;
                }

                if (!canCreateOutstanding) {

                    event.preventDefault();

                    alert(

                        'Outstanding tidak dapat dibuat karena data kontrak, customer, atau produk tidak aktif.'

                    );

                    return;
                }

                updateDueDate();

                if (!form.checkValidity()) {

                    event.preventDefault();

                    form.reportValidity();

                    return;
                }

                const calculation =
                    calculateOutstanding();

                if (!calculation.validInput) {

                    event.preventDefault();

                    alert(

                        'Masukkan Qty Pengiriman Dibutuhkan yang valid.'

                    );

                    requiredInput.focus();

                    return;
                }

                if (calculation.newOutstanding <= 0) {

                    event.preventDefault();

                    alert(

                        'Tidak ada kekurangan tambahan yang perlu dicatat sebagai Outstanding baru.'

                    );

                    return;
                }

                if (!confirmed.checked) {

                    event.preventDefault();

                    alert(

                        'Silakan konfirmasi pencatatan Outstanding terlebih dahulu.'

                    );

                    confirmed.focus();

                    return;
                }

                const approved = window.confirm(

                    'Konfirmasi Outstanding Parts Consignment\n\n'

                    + 'Qty pengiriman dibutuhkan: '

                    + formatQuantity(

                        calculation.required

                    )

                    + '\n'

                    + 'Stok WAF tersedia: '

                    + formatQuantity(

                        calculation.available

                    )

                    + '\n'

                    + 'Outstanding sebelumnya: '

                    + formatQuantity(

                        calculation.existing

                    )

                    + '\n'

                    + 'Outstanding baru: '

                    + formatQuantity(

                        calculation.newOutstanding

                    )

                    + '\n\n'

                    + 'Sistem akan memeriksa ulang stok ketika disimpan.\n'

                    + 'Saldo stok tidak berubah.\n\n'

                    + 'Lanjutkan simpan Outstanding Parts?'

                );

                if (!approved) {

                    event.preventDefault();

                    return;
                }

                submitting = true;

                submitButton.disabled = true;

                submitButton.textContent =
                    'Menyimpan...';
            }

        );

        /*
        |--------------------------------------------------------------------------
        | INITIAL STATE
        |--------------------------------------------------------------------------
        */

        updateDueDate();

        updatePreview();

        window.addEventListener('pageshow', function (event) {

            if (event.persisted) {

                submitting = false;

                submitButton.textContent =
                    'Simpan Outstanding Consignment';

                updatePreview();
            }

        });

    });
    </script>

@else

    {{--
    |--------------------------------------------------------------------------
    | FORM OUTSTANDING PARTS SEBELUMNYA
    |--------------------------------------------------------------------------
    |
    | Outstanding Normal dan Consignment lama.
    | Struktur, field, desain dan JavaScript
    | tetap menggunakan mekanisme sebelumnya.
    |
    --}}

<div class="out-create-page">

    {{-- HEADER --}}
    <div class="out-create-header">

        <div>
            <h3>Pencatatan Permintaan Customer</h3>

            <p>
                Catat parts yang diminta customer, termasuk
                jumlah permintaan dan jenis supply.
                Sisa outstanding akan dihitung otomatis.
            </p>
        </div>

        <a
            href="{{ route('outstanding-parts.index') }}"
            class="button button-ghost"
        >
            &larr; Kembali ke Daftar
        </a>

    </div>

    {{-- VALIDASI --}}
    @if($errors->any())

        <div class="out-errors">
            <strong>Data belum bisa disimpan:</strong>

            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>

    @endif

    <form
        id="outstandingPartForm"
        method="POST"
        action="{{ route('outstanding-parts.store') }}"
        class="out-create-page"
    >
        @csrf

        {{-- DATA PERMINTAAN --}}
        <section class="panel out-form-section">

            <h3 class="out-section-title">
                Informasi Permintaan
            </h3>

            <p class="out-section-description">
                Masukkan informasi customer dan referensi
                permintaan barang.
            </p>

            <div class="out-form-grid">

                <div class="out-form-field">

                    <label for="request_date">
                        Tanggal Permintaan
                        <span class="out-required">*</span>
                    </label>

                    <input
                        id="request_date"
                        type="date"
                        name="request_date"
                        value="{{ old('request_date', now()->toDateString()) }}"
                        required
                    >

                </div>

                <div class="out-form-field">

                    <label for="supply_type">
                        Jenis Supply
                        <span class="out-required">*</span>
                    </label>

                    <select
                        id="supply_type"
                        name="supply_type"
                        required
                    >
                        <option value="">
                            -- Pilih Jenis Supply --
                        </option>

                        <option
                            value="NORMAL"
                            @selected(old('supply_type') === 'NORMAL')
                        >
                            Normal
                        </option>

                        <option
                            value="CONSIGNMENT"
                            @selected(old('supply_type') === 'CONSIGNMENT')
                        >
                            Consignment
                        </option>

                    </select>

                </div>

                <div class="out-form-field">

                    <label for="customer_name">
                        Nama Customer
                        <span class="out-required">*</span>
                    </label>

                    <input
                        id="customer_name"
                        type="text"
                        name="customer_name"
                        maxlength="200"
                        value="{{ old('customer_name') }}"
                        placeholder="Contoh: PT ABC INDONESIA"
                        required
                    >

                </div>

                <div class="out-form-field">

                    <label for="customer_reference">
                        Nomor Referensi / PO Customer
                    </label>

                    <input
                        id="customer_reference"
                        type="text"
                        name="customer_reference"
                        maxlength="100"
                        value="{{ old('customer_reference') }}"
                        placeholder="Nomor PO atau permintaan customer"
                    >

                </div>

            </div>

        </section>

        {{-- INFORMASI PART --}}
        <section class="panel out-form-section">

            <h3 class="out-section-title">
                Informasi Parts
            </h3>

            <p class="out-section-description">
                Pilih dari Master Product untuk mengambil
                kode dan nama item otomatis, atau isi
                manual jika produk belum terdaftar.
            </p>

            <div class="out-form-grid">

                <div class="out-form-field full">

                    <label for="product_id">
                        Pilih Master Product
                    </label>

                    <select
                        id="product_id"
                        name="product_id"
                    >
                        <option value="">
                            -- Input Manual / Pilih Product --
                        </option>

                        @foreach($products as $product)

                            <option
                                value="{{ $product->id }}"
                                data-sku="{{ $product->sku }}"
                                data-name="{{ $product->name }}"
                                @selected((string) old('product_id') === (string) $product->id)
                            >
                                {{ $product->sku }}
                                - {{ $product->name }}
                            </option>

                        @endforeach

                    </select>

                    <small class="out-field-help">
                        Pilih produk untuk mengisi Part Number
                        dan Part Name secara otomatis.
                    </small>

                </div>

                <div class="out-form-field">

                    <label for="part_number">
                        Part Number
                        <span class="out-required">*</span>
                    </label>

                    <input
                        id="part_number"
                        type="text"
                        name="part_number"
                        maxlength="100"
                        value="{{ old('part_number') }}"
                        placeholder="Kode part / SKU"
                        required
                    >

                </div>

                <div class="out-form-field">

                    <label for="part_name">
                        Part Name
                        <span class="out-required">*</span>
                    </label>

                    <input
                        id="part_name"
                        type="text"
                        name="part_name"
                        maxlength="255"
                        value="{{ old('part_name') }}"
                        placeholder="Nama produk / parts"
                        required
                    >

                </div>

            </div>

        </section>

        {{-- QTY --}}
        <section class="panel out-form-section">

            <h3 class="out-section-title">
                Jumlah Permintaan
            </h3>

            <p class="out-section-description">
                Qty Supplied dimulai dari nol.
                Pemenuhan barang akan dicatat secara
                terpisah agar riwayatnya bisa ditelusuri.
            </p>

            <div class="out-form-grid">

                <div class="out-form-field">

                    <label for="requested_quantity">
                        Qty Requested
                        <span class="out-required">*</span>
                    </label>

                    <input
                        id="requested_quantity"
                        type="number"
                        name="requested_quantity"
                        min="0.0001"
                        max="9999999999"
                        step="0.0001"
                        value="{{ old('requested_quantity', 1) }}"
                        required
                    >

                    <small class="out-field-help">
                        Jumlah total barang yang diminta customer.
                    </small>

                </div>

                <div class="out-form-field">

                    <label for="due_date">
                        Target Tanggal Supply
                    </label>

                    <input
                        id="due_date"
                        type="date"
                        name="due_date"
                        value="{{ old('due_date') }}"
                    >

                    <small class="out-field-help">
                        Opsional. Tanggal target pemenuhan permintaan.
                    </small>

                </div>

                <div class="out-form-field full">

                    <label for="notes">
                        Catatan Tambahan
                    </label>

                    <textarea
                        id="notes"
                        name="notes"
                        maxlength="5000"
                        rows="4"
                        placeholder="Keterangan permintaan, kebutuhan customer, atau informasi follow-up"
                    >{{ old('notes') }}</textarea>

                </div>

            </div>

        </section>

        {{-- PREVIEW --}}
        <div class="panel out-form-preview">

            <div class="out-form-preview-title">
                Ringkasan Permintaan Baru
            </div>

            <div class="out-form-preview-grid">

                <div class="out-form-preview-item">
                    <small>Qty Requested</small>
                    <strong id="previewRequested">0</strong>
                </div>

                <div class="out-form-preview-item">
                    <small>Qty Supplied</small>
                    <strong>0</strong>
                </div>

                <div class="out-form-preview-item">
                    <small>Qty Outstanding</small>
                    <strong id="previewOutstanding">0</strong>
                </div>

            </div>

        </div>

        {{-- INFORMASI --}}
        <div class="out-information">
            Setelah disimpan, permintaan akan berstatus
            <strong>PENDING</strong>.
            Pencatatan ini belum membuat Delivery Order
            dan belum mengurangi stok gudang secara otomatis.
        </div>

        {{-- AKSI --}}
        <div class="out-form-actions">

            <a
                href="{{ route('outstanding-parts.index') }}"
                class="button button-ghost"
            >
                Batal
            </a>

            <button
                id="saveOutstandingPart"
                type="submit"
                class="button button-primary"
            >
                Simpan Permintaan Parts
            </button>

        </div>

    </form>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const productSelect = document.getElementById('product_id');
    const partNumber = document.getElementById('part_number');
    const partName = document.getElementById('part_name');

    const quantityInput = document.getElementById(
        'requested_quantity'
    );

    const previewRequested = document.getElementById(
        'previewRequested'
    );

    const previewOutstanding = document.getElementById(
        'previewOutstanding'
    );

    const quantityFormatter = new Intl.NumberFormat('id-ID', {
        maximumFractionDigits: 4
    });

    /*
    |--------------------------------------------------------------------------
    | MASTER PRODUCT
    |--------------------------------------------------------------------------
    */

    function syncMasterProduct(replaceValues) {

        const option = productSelect.selectedOptions[0];

        const selectedProduct = option && option.value !== '';

        if (selectedProduct) {

            if (replaceValues || partNumber.value.trim() === '') {
                partNumber.value = option.dataset.sku || '';
            }

            if (replaceValues || partName.value.trim() === '') {
                partName.value = option.dataset.name || '';
            }

            partNumber.readOnly = true;
            partName.readOnly = true;

        } else {

            partNumber.readOnly = false;
            partName.readOnly = false;

        }
    }

    productSelect.addEventListener('change', function () {

        syncMasterProduct(true);

    });

    /*
    |--------------------------------------------------------------------------
    | PREVIEW QTY
    |--------------------------------------------------------------------------
    */

    function updateQuantityPreview() {

        const quantity = Number(quantityInput.value);

        const requested = Number.isFinite(quantity) && quantity > 0
            ? quantity
            : 0;

        previewRequested.textContent =
            quantityFormatter.format(requested);

        previewOutstanding.textContent =
            quantityFormatter.format(requested);
    }

    quantityInput.addEventListener(
        'input',
        updateQuantityPreview
    );

    /*
    |--------------------------------------------------------------------------
    | INITIALIZE
    |--------------------------------------------------------------------------
    */

    syncMasterProduct(false);
    updateQuantityPreview();

});
</script>

@endif

@endsection