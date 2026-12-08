
@extends('layouts.app')

@section('title', 'Tambah Biaya Oprsional')
@section('eyebrow', 'PEMBELIAN & BIAYA')
@section('heading', 'Tambah Biaya Oprsional')

@section('content')

<style>
    .bio-form-page {
        display: grid;
        gap: 20px;
        min-width: 0;
    }

    .bio-form-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        background: #f3f4f6;
        padding: 6px;
        border-radius: 12px;
    }

    .bio-form-tab {
        padding: 11px 14px;
        border-radius: 9px;
        color: #374151;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
    }

    .bio-form-tab.active {
        background: #fff;
        color: #111827;
        box-shadow: 0 1px 4px rgba(0,0,0,.08);
    }

    .bio-form-section {
        padding: 22px;
    }

    .bio-form-section h3 {
        margin: 0 0 18px;
        font-size: 16px;
    }

    .bio-form-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0,1fr));
        gap: 16px;
    }

    .bio-form-field {
        display: flex;
        flex-direction: column;
        gap: 7px;
        min-width: 0;
    }

    .bio-form-field label {
        font-size: 13px;
        font-weight: 600;
    }

    .bio-form-field input,
    .bio-form-field select,
    .bio-form-field textarea {
        width: 100%;
        min-width: 0;
        padding: 11px 12px;
        box-sizing: border-box;
        border: 1px solid #d1d5db;
        border-radius: 9px;
        background: #fff;
        color: #111827;
        font: inherit;
    }

    .bio-form-field textarea {
        resize: vertical;
    }

    .bio-form-full {
        grid-column: 1 / -1;
    }

    .bio-items-wrap {
        overflow-x: auto;
    }

    .bio-items-table {
        width: 100%;
        min-width: 900px;
        border-collapse: collapse;
    }

    .bio-items-table th {
        background: #facc15;
        color: #111827;
        padding: 12px 10px;
        font-size: 12px;
        text-align: left;
    }

    .bio-items-table td {
        padding: 10px;
        border-bottom: 1px solid #e5e7eb;
        vertical-align: middle;
    }

    .bio-items-table input,
    .bio-items-table select {
        width: 100%;
        box-sizing: border-box;
        padding: 10px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        background: #fff;
        color: #111827;
        font: inherit;
    }

    /*
    |--------------------------------------------------------------------------
    | INPUT RUPIAH - FITUR BARU
    |--------------------------------------------------------------------------
    |
    | Pengguna melihat format Indonesia, contoh:
    | Rp 300.000
    |
    | Nilai yang dikirim ke Laravel tetap:
    | 300000.00
    |
    */

    .bio-money-input {
        display: flex;
        align-items: center;
        min-width: 0;
        width: 100%;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        background: #fff;
        overflow: hidden;
    }

    .bio-money-input:focus-within {
        border-color: #eab308;
        box-shadow: 0 0 0 3px rgba(234, 179, 8, .14);
    }

    .bio-money-prefix {
        padding: 10px 9px;
        color: #475569;
        background: #f8fafc;
        font-size: 13px;
        font-weight: 700;
        border-right: 1px solid #e5e7eb;
        white-space: nowrap;
    }

    .bio-items-table .bio-expense-amount-display {
        width: 100%;
        min-width: 0;
        border: 0;
        border-radius: 0;
        padding: 10px 8px;
        text-align: right;
        outline: none;
        box-shadow: none;
        font-variant-numeric: tabular-nums;
    }

    .bio-money-help {
        display: block;
        margin-top: 5px;
        font-size: 11px;
        line-height: 1.45;
        color: #64748b;
    }

    .bio-line-total {
        text-align: right;
        font-weight: 700;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .bio-remove-row {
        border: 1px solid #fecaca;
        background: #fff5f5;
        color: #b91c1c;
        border-radius: 8px;
        padding: 9px 12px;
        cursor: pointer;
    }

    .bio-add-row {
        margin-top: 16px;
    }

    .bio-form-summary {
        max-width: 350px;
        margin: 24px 0 0 auto;
        display: grid;
        gap: 12px;
    }

    .bio-summary-row {
        display: flex;
        justify-content: space-between;
        gap: 15px;
        padding-bottom: 12px;
        border-bottom: 1px solid #e5e7eb;
    }

    .bio-summary-row.grand {
        font-weight: 800;
        font-size: 17px;
    }

    .bio-form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 12px;
        flex-wrap: wrap;
    }

    .bio-form-note {
        font-size: 12px;
        color: #6b7280;
        line-height: 1.6;
    }

    .bio-form-warning {
        margin-top: 12px;
        padding: 12px 14px;
        border: 1px solid #fde68a;
        border-radius: 9px;
        background: #fffbeb;
        color: #854d0e;
        font-size: 12px;
        line-height: 1.6;
    }

    @media(max-width: 850px) {
        .bio-form-grid {
            grid-template-columns: repeat(2,minmax(0,1fr));
        }
    }

    @media(max-width: 560px) {
        .bio-form-grid {
            grid-template-columns: 1fr;
        }

        .bio-form-section {
            padding: 16px;
        }

        .bio-form-tab {
            width: 100%;
        }
    }
</style>

@php
    /*
    |--------------------------------------------------------------------------
    | DATA AWAL DAN PEMULIHAN FORM
    |--------------------------------------------------------------------------
    */

    $initialExpenseItems = old('items') ?: [[
        'operational_item_id' => '',
        'item_name' => '',
        'expense_amount' => 0,
        'remark' => '',
    ]];
@endphp

<div class="bio-form-page">

    {{-- NAVIGASI MODUL --}}
    <div class="bio-form-tabs">

        <a
            class="bio-form-tab"
            href="{{ route('operational-masters.index') }}"
        >
            Data Tempat, Lokasi, Item DLL
        </a>

        <a
            class="bio-form-tab"
            href="{{ route('operational-purchases.index') }}"
        >
            Pembelian Kebutuhan Oprasional
        </a>

        <a
            class="bio-form-tab active"
            href="{{ route('operational-expenses.index') }}"
        >
            Biaya Oprsional
        </a>

    </div>

    {{-- PESAN VALIDASI --}}
    @if($errors->any())
        <div
            style="
                padding:16px;
                border:1px solid #fca5a5;
                border-radius:10px;
                background:#fef2f2;
                color:#991b1b;
            "
        >
            <strong>Periksa data berikut:</strong>

            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        id="bioExpenseForm"
        method="POST"
        action="{{ route('operational-expenses.store') }}"
        class="bio-form-page"
    >
        @csrf

        {{-- HEADER DOKUMEN --}}
        <section class="panel bio-form-section">

            <p class="eyebrow">
                PT WAF INTERNASIONAL INDONESIA
            </p>

            <h3>Dokumen Biaya Oprsional</h3>

            <div class="bio-form-grid">

                <div class="bio-form-field">

                    <label>Doc No</label>

                    <input
                        type="text"
                        value="Otomatis setelah disimpan (BIO)"
                        disabled
                    >

                </div>

                <div class="bio-form-field">

                    <label for="bio_date">Date *</label>

                    <input
                        id="bio_date"
                        type="date"
                        name="document_date"
                        value="{{ old('document_date', now()->toDateString()) }}"
                        required
                    >

                </div>

                <div class="bio-form-field">

                    <label for="bio_recipient">TO *</label>

                    <input
                        id="bio_recipient"
                        type="text"
                        name="recipient_name"
                        maxlength="200"
                        value="{{ old('recipient_name', 'PT.WAF INTERNASIONAL INDONESIA') }}"
                        required
                    >

                </div>

            </div>

        </section>

        {{-- INFORMASI MASTER --}}
        <section class="panel bio-form-section">

            <h3>Informasi Biaya Operasional</h3>

            <div class="bio-form-grid">

                <div class="bio-form-field">

                    <label for="bio_need">
                        Kebutuhan *
                    </label>

                    <select
                        id="bio_need"
                        name="need_id"
                        required
                    >
                        <option value="">
                            -- Pilih Kebutuhan --
                        </option>

                        @foreach($needs as $need)
                            <option
                                value="{{ $need->id }}"
                                @selected(
                                    (string)old('need_id')
                                    === (string)$need->id
                                )
                            >
                                {{ $need->name }}
                            </option>
                        @endforeach
                    </select>

                </div>

                <div class="bio-form-field">

                    <label for="bio_category">
                        Katagori *
                    </label>

                    <select
                        id="bio_category"
                        name="category_id"
                        required
                    >
                        <option value="">
                            -- Pilih Katagori --
                        </option>

                        @foreach($categories as $category)
                            <option
                                value="{{ $category->id }}"
                                @selected(
                                    (string)old('category_id')
                                    === (string)$category->id
                                )
                            >
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>

                </div>

                <div class="bio-form-field">

                    <label for="bio_location">
                        Lokasi *
                    </label>

                    <select
                        id="bio_location"
                        name="location_id"
                        required
                    >
                        <option value="">
                            -- Pilih Lokasi --
                        </option>

                        @foreach($locations as $location)
                            <option
                                value="{{ $location->id }}"
                                @selected(
                                    (string)old('location_id')
                                    === (string)$location->id
                                )
                            >
                                {{ $location->code }} - {{ $location->name }}
                            </option>
                        @endforeach
                    </select>

                </div>

            </div>

        </section>

        {{-- DETAIL BIAYA --}}
        <section class="panel bio-form-section">

            <h3>Detail Biaya Oprsional</h3>

            <p class="bio-form-note">
                Pilih item dari master atau isi nama item secara
                manual. Masukkan nominal dalam rupiah.
                Total biaya dihitung otomatis.
            </p>

            <div class="bio-items-wrap">

                <table class="bio-items-table">

                    <thead>
                        <tr>
                            <th style="width:55px;">
                                ITEM
                            </th>

                            <th style="min-width:180px;">
                                PILIH MASTER
                            </th>

                            <th style="min-width:200px;">
                                ITEM NAME
                            </th>

                            <th style="min-width:165px;">
                                BIAYA RP.
                            </th>

                            <th style="min-width:145px;">
                                TOTAL RP.
                            </th>

                            <th style="min-width:160px;">
                                REMARK
                            </th>

                            <th style="width:65px;">
                                AKSI
                            </th>
                        </tr>
                    </thead>

                    <tbody id="bioItemsBody"></tbody>

                </table>

            </div>

            <button
                type="button"
                id="bioAddItem"
                class="button button-ghost bio-add-row"
            >
                + Tambah Baris Biaya
            </button>

            {{-- INFORMASI INPUT RUPIAH --}}
            <div class="bio-form-warning">
                <strong>Petunjuk nominal:</strong>
                Ketik 300000 untuk Rp300.000 atau
                300.000,50 untuk Rp300.000,50.
                Titik digunakan sebagai pemisah ribuan
                dan koma sebagai pemisah desimal.
                Periksa Grand Total sebelum menyimpan.
            </div>

            {{-- RINGKASAN --}}
            <div class="bio-form-summary">

                <div class="bio-summary-row">
                    <span>Total Item</span>
                    <strong id="bioTotalItems">0</strong>
                </div>

                <div class="bio-summary-row grand">
                    <span>Grand Total Rp.</span>
                    <strong id="bioGrandTotal">Rp 0</strong>
                </div>

            </div>

        </section>

        {{-- DESCRIPTION DAN PERSETUJUAN --}}
        <section class="panel bio-form-section">

            <h3>Description & Persetujuan</h3>

            <div class="bio-form-grid">

                <div class="bio-form-field bio-form-full">

                    <label for="bio_description">
                        Description
                    </label>

                    <textarea
                        id="bio_description"
                        name="description"
                        maxlength="5000"
                        rows="3"
                        placeholder="Keterangan biaya operasional"
                    >{{ old('description') }}</textarea>

                </div>

                <div class="bio-form-field">

                    <label for="bio_approved">
                        Approved By
                    </label>

                    <input
                        id="bio_approved"
                        type="text"
                        name="approved_by"
                        maxlength="150"
                        value="{{ old('approved_by') }}"
                    >

                </div>

                <div class="bio-form-field">

                    <label for="bio_prepared">
                        Prepared By
                    </label>

                    <input
                        id="bio_prepared"
                        type="text"
                        name="prepared_by"
                        maxlength="150"
                        value="{{ old('prepared_by') }}"
                    >

                </div>

                <div class="bio-form-field">

                    <label for="bio_received">
                        Received By
                    </label>

                    <input
                        id="bio_received"
                        type="text"
                        name="received_by"
                        maxlength="150"
                        value="{{ old('received_by') }}"
                    >

                </div>

            </div>

        </section>

        {{-- AKSI FORM --}}
        <div class="bio-form-actions">

            <a
                class="button button-ghost"
                href="{{ route('operational-expenses.index') }}"
            >
                Batal
            </a>

            <button
                id="bioSaveButton"
                type="submit"
                class="button button-primary"
            >
                Simpan Biaya Operasional
            </button>

        </div>

    </form>

</div>

{{-- TEMPLATE BARIS DINAMIS --}}
<template id="bioItemRowTemplate">

    <tr class="bio-item-row">

        <td class="bio-line-number">
            1
        </td>

        {{-- PILIH MASTER ITEM --}}
        <td>

            <select
                data-field="operational_item_id"
                class="bio-master-select"
            >
                <option value="">
                    -- Manual / Pilih Item --
                </option>

                @foreach($items as $item)
                    <option
                        value="{{ $item->id }}"
                        data-name="{{ $item->name }}"
                    >
                        {{ $item->name }}
                    </option>
                @endforeach

            </select>

        </td>

        {{-- NAMA ITEM --}}
        <td>

            <input
                type="text"
                data-field="item_name"
                class="bio-item-name"
                maxlength="200"
                placeholder="Nama item biaya"
                required
            >

        </td>

        {{-- INPUT NOMINAL RUPIAH --}}
        <td>

            <div class="bio-money-input">

                <span class="bio-money-prefix">
                    Rp
                </span>

                <input
                    type="text"
                    class="bio-expense-amount-display"
                    inputmode="decimal"
                    autocomplete="off"
                    placeholder="300.000"
                    value="0"
                    required
                    aria-label="Nominal biaya dalam rupiah"
                >

            </div>

            {{--
            | Nilai asli yang dikirim ke controller.
            | Contoh:
            | Tampilan : 300.000
            | Terkirim : 300000.00
            --}}

            <input
                type="hidden"
                data-field="expense_amount"
                class="bio-expense-amount"
                value="0.00"
            >

            <small class="bio-money-help">
                Contoh: 300.000
            </small>

        </td>

        {{-- TOTAL OTOMATIS --}}
        <td class="bio-line-total">
            Rp 0
        </td>

        {{-- KETERANGAN --}}
        <td>

            <input
                type="text"
                data-field="remark"
                class="bio-item-remark"
                maxlength="2000"
                placeholder="Keterangan"
            >

        </td>

        {{-- HAPUS BARIS --}}
        <td>

            <button
                type="button"
                class="bio-remove-row"
                title="Hapus baris"
            >
                &times;
            </button>

        </td>

    </tr>

</template>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const body = document.getElementById('bioItemsBody');
    const template = document.getElementById('bioItemRowTemplate');
    const addButton = document.getElementById('bioAddItem');
    const form = document.getElementById('bioExpenseForm');

    const itemCountElement =
        document.getElementById('bioTotalItems');

    const grandTotalElement =
        document.getElementById('bioGrandTotal');

    const initialItems =
        {{ \Illuminate\Support\Js::from($initialExpenseItems) }};

    /*
    |--------------------------------------------------------------------------
    | FORMAT RUPIAH
    |--------------------------------------------------------------------------
    |
    | Menggunakan angka sen dalam BigInt agar kalkulasi
    | tidak bergantung pada pembulatan floating point.
    |
    | Contoh input:
    | 300000      => 300000.00
    | 300.000     => 300000.00
    | 300.000,50  => 300000.50
    | 0,03        => 0.03
    |
    | Nilai decimal database tetap menggunakan titik.
    |--------------------------------------------------------------------------
    */

    const MAX_AMOUNT_CENTS =
        99999999999999999n * 100n;

    function parseMoneyInput(rawValue) {

        const text = String(rawValue ?? '')
            .trim()
            .replace(/^rp\s*/i, '')
            .replace(/\s+/g, '');

        if (text === '') {
            return null;
        }

        if (/[^0-9.,]/.test(text)) {
            return null;
        }

        let integerPart = '';
        let decimalPart = '';

        /*
        | Input dengan koma sebagai desimal.
        */

        if (text.includes(',')) {

            const sections = text.split(',');

            if (sections.length !== 2) {
                return null;
            }

            const integerText = sections[0];
            decimalPart = sections[1];

            if (!/^\d{1,2}$/.test(decimalPart)) {
                return null;
            }

            const plainInteger = /^\d+$/.test(integerText);

            const groupedInteger =
                /^\d{1,3}(\.\d{3})+$/.test(integerText);

            if (!plainInteger && !groupedInteger) {
                return null;
            }

            integerPart = integerText.replace(/\./g, '');

        } else if (text.includes('.')) {

            /*
            | Titik sebagai pemisah ribuan:
            | 300.000
            | 1.250.000
            */

            if (/^\d{1,3}(\.\d{3})+$/.test(text)) {

                integerPart = text.replace(/\./g, '');

            /*
            | Format angka desimal dari database:
            | 300000.00
            | 0.03
            */

            } else if (/^\d+\.\d{1,2}$/.test(text)) {

                const sections = text.split('.');

                integerPart = sections[0];
                decimalPart = sections[1];

            } else {
                return null;
            }

        } else {

            if (!/^\d+$/.test(text)) {
                return null;
            }

            integerPart = text;
        }

        try {

            const wholeAmount = BigInt(integerPart);

            const fractionText =
                decimalPart.padEnd(2, '0') || '00';

            const fractionAmount = BigInt(fractionText);

            const cents =
                wholeAmount * 100n + fractionAmount;

            if (
                cents < 0n ||
                cents > MAX_AMOUNT_CENTS
            ) {
                return null;
            }

            return cents;

        } catch (error) {
            return null;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | UBAH CENTS KE NILAI DATABASE
    |--------------------------------------------------------------------------
    */

    function moneyToDatabase(cents) {

        const whole = cents / 100n;
        const fraction = cents % 100n;

        return (
            whole.toString() +
            '.' +
            fraction.toString().padStart(2, '0')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | FORMAT ANGKA RUPIAH
    |--------------------------------------------------------------------------
    */

    function groupThousands(value) {

        return value.toString().replace(
            /\B(?=(\d{3})+(?!\d))/g,
            '.'
        );
    }

    function formatRupiah(cents) {

        const whole = cents / 100n;
        const fraction = cents % 100n;

        let result = 'Rp ' + groupThousands(whole);

        if (fraction !== 0n) {
            result += ',' +
                fraction.toString().padStart(2, '0');
        }

        return result;
    }

    /*
    |--------------------------------------------------------------------------
    | FORMAT UNTUK KOLOM INPUT
    |--------------------------------------------------------------------------
    */

    function formatEditableMoney(cents) {

        const formatted = formatRupiah(cents);

        return formatted.replace(/^Rp\s*/, '');
    }

    /*
    |--------------------------------------------------------------------------
    | AMBIL SEMUA BARIS
    |--------------------------------------------------------------------------
    */

    function getRows() {

        return Array.from(
            body.querySelectorAll('.bio-item-row')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PERBARUI NOMOR DAN NAME INPUT
    |--------------------------------------------------------------------------
    |
    | Struktur request tetap:
    | items[0][item_name]
    | items[0][expense_amount]
    | items[0][remark]
    |
    */

    function updateNames() {

        getRows().forEach(function (row, index) {

            row.querySelector(
                '.bio-line-number'
            ).textContent = index + 1;

            row.querySelectorAll(
                '[data-field]'
            ).forEach(function (field) {

                field.name =
                    'items[' +
                    index +
                    '][' +
                    field.dataset.field +
                    ']';

            });
        });
    }

    /*
    |--------------------------------------------------------------------------
    | HITUNG TOTAL
    |--------------------------------------------------------------------------
    */

    function calculateTotals() {

        let grandTotalCents = 0n;

        const rows = getRows();

        rows.forEach(function (row) {

            const displayInput = row.querySelector(
                '.bio-expense-amount-display'
            );

            const hiddenInput = row.querySelector(
                '.bio-expense-amount'
            );

            const totalCell = row.querySelector(
                '.bio-line-total'
            );

            const cents = parseMoneyInput(
                displayInput.value
            );

            if (cents === null) {

                hiddenInput.value = '';

                totalCell.textContent = 'Rp -';

                return;
            }

            hiddenInput.value =
                moneyToDatabase(cents);

            totalCell.textContent =
                formatRupiah(cents);

            grandTotalCents += cents;
        });

        itemCountElement.textContent =
            rows.length;

        grandTotalElement.textContent =
            formatRupiah(grandTotalCents);
    }

    /*
    |--------------------------------------------------------------------------
    | TAMBAH BARIS
    |--------------------------------------------------------------------------
    */

    function addRow(data = {}) {

        if (getRows().length >= 100) {

            alert('Maksimal 100 baris biaya.');

            return;
        }

        const fragment =
            template.content.cloneNode(true);

        const row = fragment.querySelector(
            '.bio-item-row'
        );

        const masterSelect = row.querySelector(
            '.bio-master-select'
        );

        const itemName = row.querySelector(
            '.bio-item-name'
        );

        const displayAmount = row.querySelector(
            '.bio-expense-amount-display'
        );

        const hiddenAmount = row.querySelector(
            '.bio-expense-amount'
        );

        const remark = row.querySelector(
            '.bio-item-remark'
        );

        masterSelect.value =
            data.operational_item_id ?? '';

        itemName.value =
            data.item_name ?? '';

        remark.value =
            data.remark ?? '';

        /*
        | Data lama dari validasi Laravel memakai titik desimal.
        | Data tersebut dikonversi ke tampilan rupiah.
        */

        const initialCents = parseMoneyInput(
            data.expense_amount ?? '0'
        );

        if (initialCents !== null) {

            displayAmount.value =
                formatEditableMoney(initialCents);

            hiddenAmount.value =
                moneyToDatabase(initialCents);

        } else {

            displayAmount.value =
                data.expense_amount ?? '';

            hiddenAmount.value = '';
        }

        body.appendChild(fragment);

        updateNames();
        calculateTotals();
    }

    /*
    |--------------------------------------------------------------------------
    | TOMBOL TAMBAH ITEM
    |--------------------------------------------------------------------------
    */

    addButton.addEventListener(
        'click',
        function () {

            addRow();
        }
    );

    /*
    |--------------------------------------------------------------------------
    | PERUBAHAN PILIHAN MASTER
    |--------------------------------------------------------------------------
    */

    body.addEventListener(
        'change',
        function (event) {

            if (
                event.target.classList.contains(
                    'bio-master-select'
                )
            ) {

                const row = event.target.closest(
                    '.bio-item-row'
                );

                const option =
                    event.target.selectedOptions[0];

                const itemName = row.querySelector(
                    '.bio-item-name'
                );

                if (
                    option &&
                    option.value !== ''
                ) {

                    itemName.value =
                        option.dataset.name || '';
                }
            }

            calculateTotals();
        }
    );

    /*
    |--------------------------------------------------------------------------
    | INPUT NILAI RUPIAH
    |--------------------------------------------------------------------------
    |
    | Saat pengguna mengetik, Total langsung dihitung.
    |
    */

    body.addEventListener(
        'input',
        function (event) {

            if (
                event.target.classList.contains(
                    'bio-expense-amount-display'
                )
            ) {

                event.target.setCustomValidity('');

                calculateTotals();
            }

            if (
                event.target.classList.contains(
                    'bio-item-name'
                )
            ) {

                const row = event.target.closest(
                    '.bio-item-row'
                );

                const master = row.querySelector(
                    '.bio-master-select'
                );

                const selectedOption =
                    master.selectedOptions[0];

                if (
                    selectedOption &&
                    selectedOption.value !== '' &&
                    event.target.value !==
                        (selectedOption.dataset.name || '')
                ) {

                    master.value = '';
                }
            }
        }
    );

    /*
    |--------------------------------------------------------------------------
    | FORMAT SETELAH SELESAI MENGETIK
    |--------------------------------------------------------------------------
    |
    | Contoh:
    | 300000 -> 300.000
    |
    */

    body.addEventListener(
        'focusout',
        function (event) {

            if (
                !event.target.classList.contains(
                    'bio-expense-amount-display'
                )
            ) {
                return;
            }

            const cents = parseMoneyInput(
                event.target.value
            );

            if (cents !== null) {

                event.target.value =
                    formatEditableMoney(cents);
            }

            calculateTotals();
        }
    );

    /*
    |--------------------------------------------------------------------------
    | HAPUS BARIS BIAYA
    |--------------------------------------------------------------------------
    */

    body.addEventListener(
        'click',
        function (event) {

            const button = event.target.closest(
                '.bio-remove-row'
            );

            if (!button) {
                return;
            }

            if (getRows().length <= 1) {

                alert(
                    'Minimal harus ada satu baris biaya.'
                );

                return;
            }

            button.closest(
                '.bio-item-row'
            ).remove();

            updateNames();
            calculateTotals();
        }
    );

    /*
    |--------------------------------------------------------------------------
    | VALIDASI SAAT SUBMIT
    |--------------------------------------------------------------------------
    |
    | Pastikan setiap nilai sudah menjadi angka
    | dalam format yang sesuai dengan controller.
    |
    */

    form.addEventListener(
        'submit',
        function (event) {

            updateNames();
            calculateTotals();

            const rows = getRows();

            for (const row of rows) {

                const display = row.querySelector(
                    '.bio-expense-amount-display'
                );

                const hidden = row.querySelector(
                    '.bio-expense-amount'
                );

                const cents = parseMoneyInput(
                    display.value
                );

                if (cents === null) {

                    event.preventDefault();

                    display.setCustomValidity(
                        'Masukkan nominal rupiah yang benar. ' +
                        'Contoh: 300000 atau 300.000,50.'
                    );

                    display.reportValidity();
                    display.focus();

                    return;
                }

                display.setCustomValidity('');

                hidden.value =
                    moneyToDatabase(cents);
            }
        }
    );

    /*
    |--------------------------------------------------------------------------
    | PULIHKAN DATA AWAL
    |--------------------------------------------------------------------------
    */

    const restoredItems = Array.isArray(initialItems)
        ? initialItems
        : Object.values(initialItems || {});

    if (restoredItems.length > 0) {

        restoredItems.forEach(function (item) {
            addRow(item);
        });

    } else {

        addRow();
    }

});
</script>

@endsection
