@extends('layouts.app')

@section('title', 'Buat Consignment')
@section('eyebrow', 'INVENTORY')
@section('heading', 'Buat Consignment')

@section('content')

@php

    $initialItems = old('items', [
        [
            'product_id' => '',
            'required_quantity' => '',
            'notes' => '',
        ],
    ]);

    if (!is_array($initialItems) || empty($initialItems)) {

        $initialItems = [
            [
                'product_id' => '',
                'required_quantity' => '',
                'notes' => '',
            ],
        ];
    }

    $initialItems = array_slice(
        array_values($initialItems),
        0,
        100
    );

    $productData = $products->map(
        fn ($product) => [
            'id' => $product->id,
            'sku' => $product->sku,
            'name' => $product->name,
            'customer_part_no' => $product->customer_part_no,
            'uom' => $product->uom,
        ]
    )->values();

@endphp

<style>

    /*
    |--------------------------------------------------------------------------
    | BUAT KONTRAK CONSIGNMENT
    |--------------------------------------------------------------------------
    |
    | Styling khusus halaman ini.
    | Tidak mengubah styling halaman lainnya.
    |
    */

    .cct-content {
        padding: 24px;
    }

    .cct-section {
        margin-bottom: 24px;
        border: 1px solid #d9e1ea;
        border-radius: 12px;
        background: #ffffff;
        overflow: hidden;
    }

    .cct-section-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding: 18px 20px;
        background: #f8fafc;
        border-bottom: 1px solid #d9e1ea;
        border-left: 4px solid #ffc400;
    }

    .cct-section-header h3 {
        margin: 0;
        color: #172033;
        font-size: 16px;
        font-weight: 700;
    }

    .cct-section-description {
        margin: 6px 0 0;
        color: #64748b;
        font-size: 13px;
        line-height: 1.5;
    }

    .cct-section-body {
        padding: 20px;
    }

    .cct-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }

    .cct-field {
        min-width: 0;
    }

    .cct-full {
        grid-column: 1 / -1;
    }

    .cct-label {
        display: block;
        color: #334155;
        font-size: 13px;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .cct-required {
        color: #dc2626;
    }

    .cct-control {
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

    .cct-control:focus {
        outline: none;
        border-color: #eab308;
        box-shadow: 0 0 0 3px rgba(234, 179, 8, .15);
    }

    .cct-control[readonly] {
        background: #f8fafc;
        color: #475569;
    }

    textarea.cct-control {
        resize: vertical;
    }

    .cct-help {
        display: block;
        margin-top: 7px;
        color: #64748b;
        font-size: 12px;
        line-height: 1.5;
    }

    .cct-error {
        display: block;
        margin-top: 7px;
        color: #dc2626;
        font-size: 12px;
    }

    /*
    |--------------------------------------------------------------------------
    | UPLOAD DOKUMEN KONTRAK
    |--------------------------------------------------------------------------
    */

    .cct-upload {
        padding: 18px;
        background: #fbfcfe;
        border: 1px dashed #94a3b8;
        border-radius: 10px;
    }

    .cct-file-input {
        display: block;
        width: 100%;
        font-size: 13px;
        color: #334155;
    }

    .cct-file-input::file-selector-button {
        padding: 10px 16px;
        margin-right: 12px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        background: #ffffff;
        color: #172033;
        font-weight: 700;
        cursor: pointer;
    }

    .cct-file-input::file-selector-button:hover {
        background: #f1f5f9;
    }

    .cct-file-name {
        margin-top: 12px;
        color: #166534;
        font-size: 13px;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    /*
    |--------------------------------------------------------------------------
    | DAFTAR ITEM PARTS
    |--------------------------------------------------------------------------
    */

    .cct-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .cct-table {
        width: 100%;
        min-width: 1100px;
        border-collapse: collapse;
    }

    .cct-table th {
        padding: 13px 10px;
        border: 1px solid #dce3ec;
        background: #f8fafc;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        text-align: left;
        white-space: nowrap;
    }

    .cct-table td {
        padding: 12px 10px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        vertical-align: top;
        font-size: 13px;
        color: #334155;
    }

    .cct-table .cct-control {
        min-height: 40px;
        padding: 9px 10px;
        font-size: 13px;
    }

    .cct-number {
        width: 48px;
        text-align: center !important;
    }

    .cct-product-column {
        min-width: 260px;
    }

    .cct-part-column {
        min-width: 140px;
    }

    .cct-quantity-column {
        min-width: 120px;
    }

    .cct-unit-column {
        min-width: 85px;
    }

    .cct-notes-column {
        min-width: 170px;
    }

    .cct-remove-column {
        width: 65px;
        text-align: center !important;
    }

    .cct-row-number {
        display: block;
        padding-top: 11px;
        font-weight: 700;
        text-align: center;
    }

    .cct-add-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 40px;
        padding: 10px 16px;
        border: 1px solid #ffc400;
        border-radius: 8px;
        background: #ffc400;
        color: #111827;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
    }

    .cct-add-button:hover {
        background: #edb600;
    }

    .cct-add-button:disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    .cct-remove-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        border: 1px solid #fecaca;
        border-radius: 8px;
        background: #fff5f5;
        color: #dc2626;
        font-size: 20px;
        font-weight: 700;
        cursor: pointer;
    }

    .cct-remove-button:hover {
        background: #fee2e2;
    }

    .cct-remove-button:disabled {
        opacity: .4;
        cursor: not-allowed;
    }

    /*
    |--------------------------------------------------------------------------
    | RINGKASAN ITEM
    |--------------------------------------------------------------------------
    */

    .cct-summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 18px;
        padding: 15px 16px;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        background: #f8fafc;
        color: #334155;
        font-size: 13px;
    }

    .cct-summary strong {
        color: #172033;
        font-size: 17px;
    }

    /*
    |--------------------------------------------------------------------------
    | INFORMASI DAN TOMBOL AKSI
    |--------------------------------------------------------------------------
    */

    .cct-information {
        padding: 15px 18px;
        margin-bottom: 20px;
        border: 1px solid #fde68a;
        border-radius: 9px;
        background: #fffdf2;
        color: #785e13;
        font-size: 13px;
        line-height: 1.7;
    }

    .cct-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        padding-top: 20px;
        border-top: 1px solid #e2e8f0;
    }

    .cct-validation {
        margin-bottom: 20px;
        padding: 16px 20px;
        border: 1px solid #fecaca;
        border-radius: 9px;
        background: #fef2f2;
        color: #991b1b;
        font-size: 13px;
    }

    .cct-validation ul {
        margin: 10px 0 0;
        padding-left: 20px;
        line-height: 1.7;
    }

    .cct-empty-warning {
        padding: 16px;
        margin-bottom: 20px;
        background: #fff7ed;
        border: 1px solid #fed7aa;
        border-radius: 9px;
        color: #9a3412;
        font-size: 13px;
        line-height: 1.6;
    }

    @media (max-width: 768px) {

        .cct-content {
            padding: 16px;
        }

        .cct-grid {
            grid-template-columns: 1fr;
        }

        .cct-section-body {
            padding: 16px;
        }

        .cct-section-header {
            padding: 16px;
        }

        .cct-actions .button {
            width: 100%;
            text-align: center;
        }
    }

</style>

<div class="panel">

    {{-- HEADER HALAMAN --}}

    <div class="panel-heading">

        <div>

            <p class="eyebrow">
                CONSIGNMENT CUSTOMER
            </p>

            <h3>
                Buat Consignment
            </h3>

            <p class="cct-section-description">

                Daftarkan kontrak kerja sama dan
                kebutuhan item parts pelanggan.

            </p>

        </div>

    </div>

    <div class="cct-content">

        {{-- PESAN VALIDASI --}}

        @if($errors->any())

            <div class="cct-validation" role="alert">

                <strong>
                    Periksa kembali data berikut:
                </strong>

                <ul>

                    @foreach($errors->all() as $error)

                        <li>{{ $error }}</li>

                    @endforeach

                </ul>

            </div>

        @endif

        @if($customers->isEmpty())

            <div class="cct-empty-warning">

                Belum ada pelanggan aktif.

                Silakan daftarkan pelanggan terlebih dahulu.

            </div>

        @endif

        @if($products->isEmpty())

            <div class="cct-empty-warning">

                Belum ada produk aktif yang menggunakan
                tracking inventory.

                Silakan lengkapi data melalui menu Inventory.

            </div>

        @endif

        <form
            method="POST"
            action="{{ route('consignment-contracts.store') }}"
            enctype="multipart/form-data"
            id="cctContractForm"
        >

            @csrf

            {{--
            |--------------------------------------------------------------------------
            | 01. INFORMASI KONTRAK
            |--------------------------------------------------------------------------
            --}}

            <section class="cct-section">

                <div class="cct-section-header">

                    <div>

                        <h3>
                            01. Informasi Kontrak
                        </h3>

                        <p class="cct-section-description">

                            Lengkapi identitas kontrak
                            kerja sama dengan pelanggan.

                        </p>

                    </div>

                </div>

                <div class="cct-section-body">

                    <div class="cct-grid">

                        {{-- NOMOR KONTRAK --}}

                        <div class="cct-field">

                            <label
                                for="contract_number"
                                class="cct-label"
                            >

                                Nomor Kontrak

                                <span class="cct-required">*</span>

                            </label>

                            <input
                                type="text"
                                name="contract_number"
                                id="contract_number"
                                class="cct-control"
                                value="{{ old('contract_number') }}"
                                maxlength="150"
                                placeholder="Masukkan nomor kontrak"
                                autocomplete="off"
                                required
                            >

                            @error('contract_number')

                                <small class="cct-error">
                                    {{ $message }}
                                </small>

                            @enderror

                        </div>

                        {{-- TANGGAL KONTRAK --}}

                        <div class="cct-field">

                            <label
                                for="contract_date"
                                class="cct-label"
                            >

                                Tanggal Kontrak

                                <span class="cct-required">*</span>

                            </label>

                            <input
                                type="date"
                                name="contract_date"
                                id="contract_date"
                                class="cct-control"
                                value="{{ old(
                                    'contract_date',
                                    now()->toDateString()
                                ) }}"
                                required
                            >

                            @error('contract_date')

                                <small class="cct-error">
                                    {{ $message }}
                                </small>

                            @enderror

                        </div>

                        {{-- NAMA PELANGGAN --}}

                        <div class="cct-field cct-full">

                            <label
                                for="cctCustomer"
                                class="cct-label"
                            >

                                Nama Pelanggan

                                <span class="cct-required">*</span>

                            </label>

                            <select
                                name="customer_id"
                                id="cctCustomer"
                                class="cct-control"
                                required
                            >

                                <option value="">
                                    -- Pilih Pelanggan --
                                </option>

                                @foreach($customers as $customer)

                                    <option
                                        value="{{ $customer->id }}"
                                        data-address="{{ $customer->address }}"
                                        @selected(
                                            (string) old(
                                                'customer_id',
                                                $selectedCustomerId
                                            ) === (string) $customer->id
                                        )
                                    >

                                        {{ $customer->name }}
                                        ({{ $customer->code }})

                                    </option>

                                @endforeach

                            </select>

                            @error('customer_id')

                                <small class="cct-error">
                                    {{ $message }}
                                </small>

                            @enderror

                        </div>

                        {{-- ALAMAT PELANGGAN --}}

                        <div class="cct-field cct-full">

                            <label
                                for="cctCustomerAddress"
                                class="cct-label"
                            >

                                Alamat Pelanggan

                            </label>

                            <textarea
                                id="cctCustomerAddress"
                                class="cct-control"
                                rows="3"
                                placeholder="Alamat tampil otomatis"
                                readonly
                            ></textarea>

                        </div>

                        {{-- UPLOAD KONTRAK --}}

                        <div class="cct-field cct-full">

                            <label
                                for="cctContractFile"
                                class="cct-label"
                            >

                                Upload Dokumen Kontrak

                                <span class="cct-required">*</span>

                            </label>

                            <div class="cct-upload">

                                <input
                                    type="file"
                                    name="contract_file"
                                    id="cctContractFile"
                                    class="cct-file-input"
                                    accept=".pdf,application/pdf"
                                    required
                                >

                                <small class="cct-help">

                                    Format PDF.

                                    Ukuran maksimal 10 MB.

                                </small>

                                <div
                                    id="cctFileName"
                                    class="cct-file-name"
                                    aria-live="polite"
                                ></div>

                            </div>

                            @error('contract_file')

                                <small class="cct-error">
                                    {{ $message }}
                                </small>

                            @enderror

                        </div>

                        {{-- CATATAN KONTRAK --}}

                        <div class="cct-field cct-full">

                            <label
                                for="contract_notes"
                                class="cct-label"
                            >

                                Catatan Kontrak

                            </label>

                            <textarea
                                name="notes"
                                id="contract_notes"
                                class="cct-control"
                                rows="3"
                                maxlength="5000"
                                placeholder="Catatan tambahan jika diperlukan"
                            >{{ old('notes') }}</textarea>

                            @error('notes')

                                <small class="cct-error">
                                    {{ $message }}
                                </small>

                            @enderror

                        </div>

                    </div>

                </div>

            </section>

            {{--
            |--------------------------------------------------------------------------
            | 02. DAFTAR ITEM PARTS
            |--------------------------------------------------------------------------
            --}}

            <section class="cct-section">

                <div class="cct-section-header">

                    <div>

                        <h3>
                            02. Daftar Item Parts
                        </h3>

                        <p class="cct-section-description">

                            Tambahkan seluruh item parts
                            sesuai dokumen kontrak.

                        </p>

                    </div>

                    <button
                        type="button"
                        class="cct-add-button"
                        id="cctAddItem"
                    >

                        + Tambah Item Parts

                    </button>

                </div>

                <div class="cct-section-body">

                    <div class="cct-table-wrap">

                        <table class="cct-table">

                            <thead>

                                <tr>

                                    <th class="cct-number">
                                        No
                                    </th>

                                    <th class="cct-product-column">
                                        Item Parts *
                                    </th>

                                    <th class="cct-part-column">
                                        Customer No
                                    </th>

                                    <th class="cct-part-column">
                                        WAF No
                                    </th>

                                    <th class="cct-quantity-column">
                                        Qty Kebutuhan *
                                    </th>

                                    <th class="cct-unit-column">
                                        Unit
                                    </th>

                                    <th class="cct-notes-column">
                                        Catatan
                                    </th>

                                    <th class="cct-remove-column">
                                        Aksi
                                    </th>

                                </tr>

                            </thead>

                            <tbody id="cctItemsBody"></tbody>

                        </table>

                    </div>

                    <small class="cct-help">

                        Pilih produk dari Inventory.
                        Customer No, WAF No, dan unit
                        akan terisi secara otomatis.

                        Produk yang sama tidak boleh
                        dimasukkan dua kali dalam satu kontrak.

                    </small>

                    <div class="cct-summary">

                        <span>
                            Jumlah jenis item parts
                        </span>

                        <strong id="cctItemCount">
                            0
                        </strong>

                    </div>

                </div>

            </section>

            {{-- INFORMASI PERSEDIAAN --}}

            <div class="cct-information">

                <strong>Informasi:</strong>

                Pembuatan kontrak hanya mencatat
                kebutuhan barang pelanggan.

                Saldo Stock Consignment WAF,
                Stock Consignment Customer dan
                Master Stock tidak berubah.

                Qty pengiriman dicatat melalui
                proses pengiriman barang.

            </div>

            {{-- TOMBOL AKSI --}}

            <div class="cct-actions">

                <a
                    href="{{ route('consignment-customer.index') }}"
                    class="button button-ghost"
                >

                    Batal

                </a>

                <button
                    type="submit"
                    id="cctSubmitButton"
                    class="button button-primary"
                    @disabled(
                        $customers->isEmpty()
                        || $products->isEmpty()
                    )
                >

                    Simpan Consignment

                </button>

            </div>

        </form>

    </div>

</div>

{{--
|--------------------------------------------------------------------------
| TEMPLATE BARIS ITEM PARTS
|--------------------------------------------------------------------------
--}}

<template id="cctItemTemplate">

    <tr class="cct-item-row">

        <td>

            <span
                class="cct-row-number"
                data-cct-number
            >

                1

            </span>

        </td>

        <td>

            <select
                class="cct-control"
                data-cct-product
                required
                aria-label="Item Parts"
            >

                <option value="">
                    -- Pilih Item Parts --
                </option>

                @foreach($products as $product)

                    <option value="{{ $product->id }}">

                        {{ $product->name }}
                        ({{ $product->sku }})

                    </option>

                @endforeach

            </select>

        </td>

        <td>

            <input
                type="text"
                class="cct-control"
                data-cct-customer-part
                aria-label="Customer No"
                readonly
            >

        </td>

        <td>

            <input
                type="text"
                class="cct-control"
                data-cct-waf-part
                aria-label="WAF No"
                readonly
            >

        </td>

        <td>

            <input
                type="number"
                class="cct-control"
                data-cct-quantity
                min="0.0001"
                max="99999999"
                step="0.0001"
                placeholder="0"
                aria-label="Qty Kebutuhan"
                required
            >

        </td>

        <td>

            <input
                type="text"
                class="cct-control"
                data-cct-unit
                aria-label="Unit"
                readonly
            >

        </td>

        <td>

            <input
                type="text"
                class="cct-control"
                data-cct-notes
                maxlength="1000"
                placeholder="Opsional"
                aria-label="Catatan item"
            >

        </td>

        <td class="cct-remove-column">

            <button
                type="button"
                class="cct-remove-button"
                data-cct-remove
                title="Hapus item"
                aria-label="Hapus item"
            >

                &times;

            </button>

        </td>

    </tr>

</template>

{{--
|--------------------------------------------------------------------------
| JAVASCRIPT KHUSUS FORM CONSIGNMENT
|--------------------------------------------------------------------------
--}}

<script>

    document.addEventListener(
        'DOMContentLoaded',
        function () {

            const form = document.getElementById(
                'cctContractForm'
            );

            const customer = document.getElementById(
                'cctCustomer'
            );

            const customerAddress = document.getElementById(
                'cctCustomerAddress'
            );

            const contractFile = document.getElementById(
                'cctContractFile'
            );

            const fileName = document.getElementById(
                'cctFileName'
            );

            const itemsBody = document.getElementById(
                'cctItemsBody'
            );

            const itemTemplate = document.getElementById(
                'cctItemTemplate'
            );

            const addButton = document.getElementById(
                'cctAddItem'
            );

            const submitButton = document.getElementById(
                'cctSubmitButton'
            );

            const itemCount = document.getElementById(
                'cctItemCount'
            );

            if (!form || !itemsBody || !itemTemplate) {

                return;
            }

            const products = {{ \Illuminate\Support\Js::from($productData) }};

            const initialItems = {{ \Illuminate\Support\Js::from($initialItems) }};

            const productMap = new Map(

                products.map(function (product) {

                    return [
                        String(product.id),
                        product
                    ];

                })

            );

            let submitting = false;

            /*
            |--------------------------------------------------------------------------
            | ALAMAT PELANGGAN
            |--------------------------------------------------------------------------
            */

            function updateCustomerAddress() {

                const selected =
                    customer.options[
                        customer.selectedIndex
                    ];

                customerAddress.value =
                    selected?.dataset.address || '';

            }

            customer.addEventListener(
                'change',
                updateCustomerAddress
            );

            updateCustomerAddress();

            /*
            |--------------------------------------------------------------------------
            | VALIDASI FILE KONTRAK
            |--------------------------------------------------------------------------
            */

            contractFile.addEventListener(
                'change',
                function () {

                    const file =
                        contractFile.files[0];

                    contractFile.setCustomValidity('');

                    fileName.textContent = '';

                    if (!file) {

                        return;
                    }

                    const isPdf =
                        file.name
                            .toLowerCase()
                            .endsWith('.pdf');

                    if (!isPdf) {

                        contractFile.setCustomValidity(
                            'File kontrak harus berformat PDF.'
                        );

                        contractFile.reportValidity();

                        return;
                    }

                    if (file.size > 10 * 1024 * 1024) {

                        contractFile.setCustomValidity(
                            'Ukuran file kontrak maksimal 10 MB.'
                        );

                        contractFile.reportValidity();

                        return;
                    }

                    fileName.textContent =
                        'File dipilih: ' + file.name;

                }
            );

            /*
            |--------------------------------------------------------------------------
            | AMBIL SELURUH BARIS ITEM
            |--------------------------------------------------------------------------
            */

            function getRows() {

                return Array.from(

                    itemsBody.querySelectorAll(
                        '.cct-item-row'
                    )

                );
            }

            /*
            |--------------------------------------------------------------------------
            | UPDATE INFORMASI PRODUK
            |--------------------------------------------------------------------------
            */

            function updateProduct(row) {

                const select = row.querySelector(
                    '[data-cct-product]'
                );

                const product = productMap.get(
                    String(select.value)
                );

                row.querySelector(
                    '[data-cct-customer-part]'
                ).value =
                    product?.customer_part_no || '-';

                row.querySelector(
                    '[data-cct-waf-part]'
                ).value =
                    product?.sku || '-';

                row.querySelector(
                    '[data-cct-unit]'
                ).value =
                    product?.uom || '-';

            }

            /*
            |--------------------------------------------------------------------------
            | VALIDASI PRODUK DUPLIKAT
            |--------------------------------------------------------------------------
            */

            function updateProductOptions() {

                const rows = getRows();

                const selectedValues = rows.map(
                    function (row) {

                        return row.querySelector(
                            '[data-cct-product]'
                        ).value;

                    }
                ).filter(Boolean);

                rows.forEach(function (row) {

                    const select = row.querySelector(
                        '[data-cct-product]'
                    );

                    const ownValue = select.value;

                    const duplicate =
                        ownValue !== ''
                        && selectedValues.filter(
                            value => value === ownValue
                        ).length > 1;

                    select.setCustomValidity(

                        duplicate
                            ? 'Produk ini sudah dipilih pada baris lain.'
                            : ''

                    );

                    Array.from(select.options).forEach(
                        function (option) {

                            option.disabled =
                                option.value !== ''
                                && option.value !== ownValue
                                && selectedValues.includes(
                                    option.value
                                );

                        }
                    );

                });

                itemCount.textContent =
                    new Set(selectedValues).size;

                addButton.disabled =

                    rows.length >= 100

                    || rows.length >= products.length;

            }

            /*
            |--------------------------------------------------------------------------
            | UPDATE NOMOR DAN NAMA FIELD
            |--------------------------------------------------------------------------
            */

            function updateRowIndexes() {

                const rows = getRows();

                rows.forEach(function (row, index) {

                    row.querySelector(
                        '[data-cct-number]'
                    ).textContent =
                        index + 1;

                    row.querySelector(
                        '[data-cct-product]'
                    ).name =
                        'items[' + index + '][product_id]';

                    row.querySelector(
                        '[data-cct-quantity]'
                    ).name =
                        'items[' + index + '][required_quantity]';

                    row.querySelector(
                        '[data-cct-notes]'
                    ).name =
                        'items[' + index + '][notes]';

                    row.querySelector(
                        '[data-cct-remove]'
                    ).disabled =
                        rows.length <= 1;

                });

                updateProductOptions();

            }

            /*
            |--------------------------------------------------------------------------
            | TAMBAH ITEM PARTS
            |--------------------------------------------------------------------------
            */

            function addItem(item = {}) {

                if (getRows().length >= 100) {

                    return;
                }

                const fragment =
                    itemTemplate.content.cloneNode(true);

                const row = fragment.querySelector(
                    '.cct-item-row'
                );

                const product = row.querySelector(
                    '[data-cct-product]'
                );

                const quantity = row.querySelector(
                    '[data-cct-quantity]'
                );

                const notes = row.querySelector(
                    '[data-cct-notes]'
                );

                const removeButton = row.querySelector(
                    '[data-cct-remove]'
                );

                product.value =
                    item?.product_id == null
                        ? ''
                        : String(item.product_id);

                quantity.value =
                    item?.required_quantity ?? '';

                notes.value =
                    item?.notes ?? '';

                product.addEventListener(
                    'change',
                    function () {

                        updateProduct(row);

                        updateProductOptions();

                    }
                );

                removeButton.addEventListener(
                    'click',
                    function () {

                        if (getRows().length <= 1) {

                            return;
                        }

                        row.remove();

                        updateRowIndexes();

                    }
                );

                itemsBody.appendChild(fragment);

                updateProduct(row);

                updateRowIndexes();

            }

            addButton.addEventListener(
                'click',
                function () {

                    addItem();

                }
            );

            /*
            |--------------------------------------------------------------------------
            | RESTORE DATA JIKA VALIDASI GAGAL
            |--------------------------------------------------------------------------
            */

            if (
                Array.isArray(initialItems)
                && initialItems.length > 0
            ) {

                initialItems.forEach(
                    function (item) {

                        addItem(item);

                    }
                );

            } else {

                addItem();

            }

            /*
            |--------------------------------------------------------------------------
            | VALIDASI SEBELUM SIMPAN KONTRAK
            |--------------------------------------------------------------------------
            */

            form.addEventListener(
                'submit',
                function (event) {

                    if (submitting) {

                        event.preventDefault();

                        return;
                    }

                    updateProductOptions();

                    if (!form.checkValidity()) {

                        event.preventDefault();

                        form.reportValidity();

                        return;
                    }

                    const rows = getRows();

                    if (rows.length < 1) {

                        event.preventDefault();

                        alert(
                            'Tambahkan minimal satu item parts.'
                        );

                        return;
                    }

                    const selectedProducts =
                        new Set();

                    for (const row of rows) {

                        const product = row.querySelector(
                            '[data-cct-product]'
                        );

                        const quantity = Number(

                            row.querySelector(
                                '[data-cct-quantity]'
                            ).value

                        );

                        if (!product.value) {

                            event.preventDefault();

                            alert(
                                'Silakan lengkapi item parts.'
                            );

                            product.focus();

                            return;
                        }

                        if (
                            selectedProducts.has(
                                product.value
                            )
                        ) {

                            event.preventDefault();

                            alert(
                                'Item parts tidak boleh duplikat.'
                            );

                            product.focus();

                            return;
                        }

                        selectedProducts.add(
                            product.value
                        );

                        if (
                            !Number.isFinite(quantity)
                            || quantity <= 0
                            || quantity > 99999999
                        ) {

                            event.preventDefault();

                            alert(
                                'Pastikan Qty Kebutuhan valid dan lebih dari nol.'
                            );

                            return;
                        }
                    }

                    const confirmed = window.confirm(

                        'Simpan kontrak Consignment dengan '

                        + rows.length

                        + ' jenis item parts?\n\n'

                        + 'Pembuatan kontrak tidak mengubah saldo stok.'

                    );

                    if (!confirmed) {

                        event.preventDefault();

                        return;
                    }

                    submitting = true;

                    submitButton.disabled = true;

                    submitButton.textContent =
                        'Menyimpan Consignment...';

                }
            );

        }
    );

</script>

@endsection