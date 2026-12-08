@extends('layouts.app')

@section('title', 'Pembelian & Biaya')
@section('eyebrow', 'OPERASIONAL')
@section('heading', 'Pembelian & Biaya')

@section('content')

<style>
    /*
    |--------------------------------------------------------------------------
    | NAVIGASI OPERASIONAL
    |--------------------------------------------------------------------------
    */

    .operational-tabs {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 24px;
        padding: 6px;
        background: #f3f4f6;
        border-radius: 12px;
    }

    .operational-tab {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 12px 16px;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        color: #374151;
        transition: background .2s, color .2s;
    }

    .operational-tab:hover {
        background: #e5e7eb;
        color: #111827;
    }

    .operational-tab.active {
        background: #fff;
        color: #111827;
        box-shadow: 0 1px 4px rgba(0, 0, 0, .08);
    }

    /*
    |--------------------------------------------------------------------------
    | INFORMASI HALAMAN
    |--------------------------------------------------------------------------
    */

    .om-page-intro {
        margin-bottom: 22px;
    }

    .om-page-intro h2 {
        margin: 0 0 6px;
        font-size: 22px;
        font-weight: 700;
        color: #111827;
    }

    .om-page-intro p {
        margin: 0;
        font-size: 13px;
        line-height: 1.7;
        color: #6b7280;
    }

    .om-notice {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        margin-bottom: 24px;
        padding: 14px 16px;
        border: 1px solid #fde68a;
        border-radius: 10px;
        background: #fffbeb;
        color: #92400e;
        font-size: 12px;
        line-height: 1.7;
    }

    .om-notice-icon {
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        height: 22px;
        border: 1px solid #d97706;
        border-radius: 50%;
        font-size: 12px;
        font-weight: 700;
    }

    /*
    |--------------------------------------------------------------------------
    | SUMMARY CARDS
    |--------------------------------------------------------------------------
    */

    .om-summary-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }

    .om-summary-card {
        min-width: 0;
        padding: 18px;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        background: #fff;
    }

    .om-summary-label {
        margin-bottom: 12px;
        color: #6b7280;
        font-size: 12px;
        font-weight: 600;
    }

    .om-summary-total {
        margin-bottom: 14px;
        font-size: 30px;
        line-height: 1;
        font-weight: 750;
        color: #111827;
    }

    .om-summary-detail {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px 14px;
        font-size: 11px;
        color: #6b7280;
    }

    .om-summary-detail span {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .om-dot {
        display: inline-block;
        width: 7px;
        height: 7px;
        flex-shrink: 0;
        border-radius: 50%;
    }

    .om-dot.active {
        background: #16a34a;
    }

    .om-dot.inactive {
        background: #9ca3af;
    }

    /*
    |--------------------------------------------------------------------------
    | GRID MASTER DATA
    |--------------------------------------------------------------------------
    */

    .operational-master-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
        align-items: start;
    }

    .operational-master-card {
        min-width: 0;
        overflow: hidden;
    }

    .om-panel-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .om-panel-heading h3 {
        margin-bottom: 0;
    }

    .om-panel-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 6px 10px;
        border-radius: 20px;
        background: #f3f4f6;
        color: #374151;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }

    .operational-master-body {
        padding: 20px;
        min-width: 0;
    }

    /*
    |--------------------------------------------------------------------------
    | FORM TAMBAH DATA
    |--------------------------------------------------------------------------
    */

    .om-create-box {
        min-width: 0;
        padding: 16px;
        margin-bottom: 24px;
        background: #f9fafb;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
    }

    .om-create-title {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0 0 16px;
        font-size: 13px;
        font-weight: 700;
        color: #111827;
    }

    .om-create-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 23px;
        height: 23px;
        border-radius: 6px;
        background: #fef3c7;
        color: #92400e;
        font-size: 17px;
        line-height: 1;
    }

    .operational-master-form {
        display: grid;
        gap: 14px;
    }

    .operational-master-field {
        display: flex;
        flex-direction: column;
        gap: 7px;
        min-width: 0;
    }

    .operational-master-field label {
        font-weight: 600;
        font-size: 12px;
        color: #374151;
    }

    .om-required {
        color: #dc2626;
    }

    .operational-master-field input,
    .operational-master-field select {
        display: block;
        width: 100%;
        min-width: 0;
        max-width: 100%;
        box-sizing: border-box;
        padding: 11px 12px;
        border: 1px solid #d8dde5;
        border-radius: 8px;
        background: #fff;
        color: #111827;
        font: inherit;
        font-size: 13px;
        transition: border-color .2s, box-shadow .2s;
    }

    .operational-master-field input:focus,
    .operational-master-field select:focus {
        outline: none;
        border-color: #ca8a04;
        box-shadow: 0 0 0 3px rgba(234, 179, 8, .12);
    }

    .operational-master-field input::placeholder {
        color: #9ca3af;
    }

    .om-field-help {
        margin: 0;
        font-size: 11px;
        line-height: 1.6;
        color: #6b7280;
    }

    .om-field-error {
        margin: 0;
        color: #dc2626;
        font-size: 11px;
        line-height: 1.5;
    }

    .operational-master-field .om-invalid {
        border-color: #ef4444;
        background: #fffafa;
    }

    .operational-master-form > .button {
        justify-self: start;
    }

    .om-fields-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .om-field-full {
        grid-column: 1 / -1;
    }

    /*
    |--------------------------------------------------------------------------
    | PENCARIAN DATA
    |--------------------------------------------------------------------------
    */

    .om-list-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 12px;
    }

    .om-list-heading h4 {
        margin: 0;
        font-size: 14px;
        font-weight: 700;
        color: #111827;
    }

    .om-visible-count {
        font-size: 11px;
        color: #6b7280;
    }

    .om-list-tools {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 115px;
        gap: 10px;
        margin-bottom: 16px;
    }

    .om-search-wrap {
        position: relative;
        min-width: 0;
    }

    .om-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        display: flex;
        color: #9ca3af;
        pointer-events: none;
    }

    .om-search-input,
    .om-status-filter {
        width: 100%;
        max-width: 100%;
        min-width: 0;
        box-sizing: border-box;
        padding: 10px 12px;
        background: #fff;
        border: 1px solid #d8dde5;
        border-radius: 8px;
        font: inherit;
        font-size: 12px;
        color: #374151;
    }

    .om-search-input {
        padding-left: 35px;
    }

    .om-search-input:focus,
    .om-status-filter:focus {
        outline: none;
        border-color: #ca8a04;
        box-shadow: 0 0 0 3px rgba(234, 179, 8, .12);
    }

    /*
    |--------------------------------------------------------------------------
    | DAFTAR MASTER DATA
    |--------------------------------------------------------------------------
    */

    .operational-master-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
        max-height: 640px;
        overflow-y: auto;
        overflow-x: hidden;
        padding: 2px 5px 2px 2px;
        scrollbar-width: thin;
        scrollbar-color: #d1d5db transparent;
    }

    .operational-master-record {
        min-width: 0;
        padding: 16px;
        border: 1px solid #e5e7eb;
        border-radius: 11px;
        background: #fff;
        transition: border-color .2s, background .2s;
    }

    .operational-master-record:hover {
        border-color: #d1d5db;
    }

    .operational-master-record.is-inactive {
        background: #f9fafb;
    }

    .operational-master-record.has-error {
        border-color: #fca5a5;
    }

    .om-record-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 15px;
    }

    .om-record-information {
        flex: 1;
        min-width: 0;
    }

    .om-record-name {
        margin: 0;
        font-size: 13px;
        line-height: 1.6;
        color: #111827;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .om-record-code {
        display: inline-block;
        margin-bottom: 5px;
        padding: 3px 7px;
        background: #f3f4f6;
        color: #4b5563;
        border-radius: 5px;
        font-size: 10px;
        font-weight: 600;
        max-width: 100%;
        overflow-wrap: anywhere;
        box-sizing: border-box;
    }

    .om-record-category {
        margin: 4px 0 0;
        font-size: 11px;
        color: #6b7280;
        overflow-wrap: anywhere;
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS DATA
    |--------------------------------------------------------------------------
    */

    .om-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        flex-shrink: 0;
        padding: 5px 9px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 600;
        white-space: nowrap;
    }

    .om-status.is-active {
        color: #166534;
        background: #dcfce7;
    }

    .om-status.is-inactive {
        color: #6b7280;
        background: #e5e7eb;
    }

    /*
    |--------------------------------------------------------------------------
    | FORM EDIT DATA
    |--------------------------------------------------------------------------
    */

    .om-edit-form {
        display: grid;
        gap: 12px;
    }

    .operational-master-record-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        padding-top: 12px;
        border-top: 1px solid #e5e7eb;
    }

    .operational-master-record-actions .button {
        font-size: 12px;
        white-space: nowrap;
    }

    /*
    |--------------------------------------------------------------------------
    | CUSTOM CHECKBOX
    |--------------------------------------------------------------------------
    */

    .om-check {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        position: relative;
        font-size: 12px;
        font-weight: 600;
        color: #374151;
        cursor: pointer;
        user-select: none;
    }

    .om-check input[type="checkbox"] {
        position: absolute !important;
        width: 20px !important;
        height: 20px !important;
        left: 0;
        top: 50%;
        transform: translateY(-50%);
        opacity: 0;
        margin: 0 !important;
        padding: 0 !important;
        cursor: pointer;
    }

    .om-check-visual {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 19px;
        height: 19px;
        flex-shrink: 0;
        border: 1.5px solid #cbd5e1;
        border-radius: 5px;
        background: #fff;
        box-sizing: border-box;
        transition: background .2s, border-color .2s;
    }

    .om-check-visual svg {
        display: block;
        width: 13px;
        height: 13px;
        color: #fff;
        opacity: 0;
    }

    .om-check input:checked + .om-check-visual {
        border-color: #16a34a;
        background: #16a34a;
    }

    .om-check input:checked + .om-check-visual svg {
        opacity: 1;
    }

    .om-check input:focus-visible + .om-check-visual {
        outline: 3px solid rgba(22, 163, 74, .2);
        outline-offset: 2px;
    }

    /*
    |--------------------------------------------------------------------------
    | EMPTY STATE
    |--------------------------------------------------------------------------
    */

    .operational-master-empty {
        padding: 24px 14px;
        border: 1px dashed #d1d5db;
        border-radius: 10px;
        color: #6b7280;
        font-size: 12px;
        line-height: 1.7;
        text-align: center;
    }

    .om-empty-title {
        display: block;
        margin-bottom: 5px;
        color: #374151;
        font-size: 13px;
        font-weight: 600;
    }

    .om-hidden {
        display: none !important;
    }

    /*
    |--------------------------------------------------------------------------
    | HISTORI KATEGORI NONAKTIF
    |--------------------------------------------------------------------------
    */

    .om-category-history {
        display: block;
        padding: 9px 11px;
        border: 1px solid #fde68a;
        border-radius: 7px;
        color: #92400e;
        background: #fffbeb;
        font-size: 11px;
        line-height: 1.6;
    }

    /*
    |--------------------------------------------------------------------------
    | ERROR VALIDASI
    |--------------------------------------------------------------------------
    */

    .om-error-box {
        margin-bottom: 20px;
        padding: 14px 16px;
        border: 1px solid #fecaca;
        border-radius: 10px;
        background: #fef2f2;
        color: #991b1b;
        font-size: 13px;
        line-height: 1.6;
    }

    .om-error-box ul {
        margin: 8px 0 0;
        padding-left: 20px;
    }

    /*
    |--------------------------------------------------------------------------
    | RESPONSIVE
    |--------------------------------------------------------------------------
    */

    @media (max-width: 1200px) {
        .om-summary-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 900px) {
        .operational-master-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .operational-master-list {
            max-height: 560px;
        }
    }

    @media (max-width: 500px) {
        .om-summary-grid {
            gap: 10px;
        }

        .om-summary-card {
            padding: 13px;
        }

        .om-summary-total {
            font-size: 25px;
        }

        .om-summary-detail {
            gap: 6px;
            flex-direction: column;
            align-items: flex-start;
        }

        .om-fields-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .operational-master-body {
            padding: 14px;
        }

        .om-create-box,
        .operational-master-record {
            padding: 13px;
        }

        .om-list-tools {
            grid-template-columns: minmax(0, 1fr);
        }

        .operational-tab {
            width: 100%;
            box-sizing: border-box;
        }

        .operational-master-record-actions {
            align-items: flex-start;
        }
    }
</style>

@php
    /*
    |--------------------------------------------------------------------------
    | IDENTITAS FORM YANG GAGAL VALIDASI
    |--------------------------------------------------------------------------
    */

    $failedForm = old('_operational_form');

    /*
    |--------------------------------------------------------------------------
    | HELPER NILAI INPUT
    |--------------------------------------------------------------------------
    */

    $getFieldValue = function (
        string $formKey,
        string $field,
        $default = ''
    ) use ($failedForm) {
        $value = $failedForm === $formKey
            ? old($field, $default)
            : $default;

        return is_scalar($value)
            ? (string) $value
            : '';
    };

    /*
    |--------------------------------------------------------------------------
    | KONFIGURASI MASTER DATA
    |--------------------------------------------------------------------------
    */

    $masterPanels = [
        [
            'key' => 'need',
            'title' => 'Kebutuhan Operasional',
            'short_title' => 'Kebutuhan',
            'eyebrow' => 'MASTER KEBUTUHAN',
            'records' => $needs,
            'store_route' => 'operational-masters.needs.store',
            'update_route' => 'operational-masters.needs.update',
            'search_placeholder' => 'Cari kebutuhan...',
            'empty_message' => 'Belum ada kebutuhan operasional.',
            'fields' => [
                [
                    'name' => 'name',
                    'label' => 'Nama kebutuhan',
                    'maxlength' => 150,
                    'placeholder' => 'Contoh: PACKAGING',
                    'required' => true,
                    'full' => true,
                ],
            ],
        ],

        [
            'key' => 'category',
            'title' => 'Kategori Operasional',
            'short_title' => 'Kategori',
            'eyebrow' => 'MASTER KATEGORI',
            'records' => $categories,
            'store_route' => 'operational-masters.categories.store',
            'update_route' => 'operational-masters.categories.update',
            'search_placeholder' => 'Cari kategori...',
            'empty_message' => 'Belum ada kategori operasional.',
            'fields' => [
                [
                    'name' => 'name',
                    'label' => 'Nama kategori',
                    'maxlength' => 150,
                    'placeholder' => 'Contoh: CONSUMABLE',
                    'required' => true,
                    'full' => true,
                ],
            ],
        ],

        [
            'key' => 'location',
            'title' => 'Lokasi Operasional',
            'short_title' => 'Lokasi',
            'eyebrow' => 'MASTER LOKASI',
            'records' => $locations,
            'store_route' => 'operational-masters.locations.store',
            'update_route' => 'operational-masters.locations.update',
            'search_placeholder' => 'Cari kode atau lokasi...',
            'empty_message' => 'Belum ada lokasi operasional.',
            'fields' => [
                [
                    'name' => 'code',
                    'label' => 'Kode lokasi',
                    'maxlength' => 30,
                    'placeholder' => 'MGK',
                    'required' => true,
                    'full' => false,
                ],
                [
                    'name' => 'name',
                    'label' => 'Nama lokasi',
                    'maxlength' => 150,
                    'placeholder' => 'MGK JAKARTA',
                    'required' => true,
                    'full' => false,
                ],
                [
                    'name' => 'address',
                    'label' => 'Alamat',
                    'maxlength' => 500,
                    'placeholder' => 'Alamat lokasi (opsional)',
                    'required' => false,
                    'full' => true,
                ],
            ],
        ],

        [
            'key' => 'item',
            'title' => 'Item Operasional',
            'short_title' => 'Item',
            'eyebrow' => 'MASTER ITEM',
            'records' => $items,
            'store_route' => 'operational-masters.items.store',
            'update_route' => 'operational-masters.items.update',
            'search_placeholder' => 'Cari kode, item, atau kategori...',
            'empty_message' => 'Belum ada item operasional.',
            'fields' => [
                [
                    'name' => 'code',
                    'label' => 'Kode item',
                    'maxlength' => 50,
                    'placeholder' => '078',
                    'required' => true,
                    'full' => false,
                ],
                [
                    'name' => 'name',
                    'label' => 'Nama item',
                    'maxlength' => 200,
                    'placeholder' => 'PLASTIK WREAPING',
                    'required' => true,
                    'full' => false,
                ],
            ],
        ],
    ];

    /*
    |--------------------------------------------------------------------------
    | KATEGORI AKTIF
    |--------------------------------------------------------------------------
    */

    $activeCategories = $categories
        ->where('is_active', true)
        ->values();
@endphp

{{-- =========================================================
     NAVIGASI PEMBELIAN & BIAYA
========================================================= --}}

<div class="operational-tabs">

    <a
        href="{{ route('operational-masters.index') }}"
        class="operational-tab active"
        aria-current="page"
    >
        Master Data Operasional
    </a>

    <a
        href="{{ route('operational-purchases.index') }}"
        class="operational-tab"
    >
        Pembelian Operasional
    </a>

    <a
        href="{{ route('operational-expenses.index') }}"
        class="operational-tab"
    >
        Biaya Operasional
    </a>

</div>

{{-- =========================================================
     INFORMASI HALAMAN
========================================================= --}}

<div class="om-page-intro">

    <h2>Master Data Operasional</h2>

    <p>
        Kelola kebutuhan, kategori, lokasi, dan item yang
        digunakan dalam transaksi Pembelian Operasional
        dan Biaya Operasional.
    </p>

</div>

{{-- =========================================================
     ERROR VALIDASI
========================================================= --}}

@if($errors->any())

    <div class="om-error-box" role="alert">

        <strong>
            Data belum berhasil disimpan.
        </strong>

        <ul>
            @foreach($errors->all() as $error)

                <li>{{ $error }}</li>

            @endforeach
        </ul>

    </div>

@endif

{{-- =========================================================
     RINGKASAN MASTER DATA
========================================================= --}}

<div class="om-summary-grid">

    @foreach($masterPanels as $panel)

        @php
            $totalRecords = $panel['records']->count();

            $activeRecords = $panel['records']
                ->where('is_active', true)
                ->count();

            $inactiveRecords = $totalRecords - $activeRecords;
        @endphp

        <div class="om-summary-card">

            <div class="om-summary-label">
                Total {{ $panel['short_title'] }}
            </div>

            <div class="om-summary-total">
                {{ number_format($totalRecords, 0, ',', '.') }}
            </div>

            <div class="om-summary-detail">

                <span>
                    <i class="om-dot active"></i>
                    {{ $activeRecords }} aktif
                </span>

                <span>
                    <i class="om-dot inactive"></i>
                    {{ $inactiveRecords }} nonaktif
                </span>

            </div>

        </div>

    @endforeach

</div>

{{-- =========================================================
     INFORMASI PERLINDUNGAN DATA
========================================================= --}}

<div class="om-notice">

    <span class="om-notice-icon">i</span>

    <div>

        <strong>Informasi Master Data</strong>

        <div>
            Master data yang tidak digunakan lagi dapat
            dinonaktifkan melalui pengaturan status.
            Penghapusan permanen tidak disediakan untuk
            menjaga referensi data transaksi.
        </div>

    </div>

</div>

{{-- =========================================================
     MASTER DATA PANELS
========================================================= --}}

<div class="operational-master-grid">

    @foreach($masterPanels as $panel)

        @php
            $panelKey = $panel['key'];

            $createFormKey = $panelKey . '-create';

            $createHasError = $failedForm === $createFormKey
                && $errors->any();
        @endphp

        <section
            class="panel operational-master-card"
            data-master-panel="{{ $panelKey }}"
        >

            {{-- PANEL HEADING --}}

            <div class="panel-heading om-panel-heading">

                <div>
                    <p class="eyebrow">
                        {{ $panel['eyebrow'] }}
                    </p>

                    <h3>{{ $panel['title'] }}</h3>
                </div>

                <span class="om-panel-count">
                    {{ $panel['records']->count() }} data
                </span>

            </div>

            <div class="operational-master-body">

                {{-- =========================================
                     FORM TAMBAH DATA
                ========================================= --}}

                <div class="om-create-box">

                    <h4 class="om-create-title">

                        <span class="om-create-icon">+</span>

                        Tambah {{ $panel['short_title'] }} Baru

                    </h4>

                    <form
                        method="POST"
                        action="{{ route($panel['store_route']) }}"
                        class="operational-master-form"
                        data-form-key="{{ $createFormKey }}"
                    >

                        @csrf

                        <input
                            type="hidden"
                            name="_operational_form"
                            value="{{ $createFormKey }}"
                        >

                        <div class="om-fields-grid">

                            @foreach($panel['fields'] as $field)

                                @php
                                    $fieldName = $field['name'];

                                    $fieldId = $createFormKey
                                        . '-'
                                        . $fieldName;

                                    $fieldHasError = $createHasError
                                        && $errors->has($fieldName);
                                @endphp

                                <div
                                    class="operational-master-field
                                    {{ $field['full'] ? 'om-field-full' : '' }}"
                                >

                                    <label for="{{ $fieldId }}">

                                        {{ $field['label'] }}

                                        @if($field['required'])
                                            <span class="om-required">*</span>
                                        @endif

                                    </label>

                                    <input
                                        id="{{ $fieldId }}"
                                        type="text"
                                        name="{{ $fieldName }}"
                                        maxlength="{{ $field['maxlength'] }}"
                                        placeholder="{{ $field['placeholder'] }}"
                                        value="{{ $getFieldValue(
                                            $createFormKey,
                                            $fieldName
                                        ) }}"
                                        class="{{ $fieldHasError ? 'om-invalid' : '' }}"
                                        @if($fieldName === 'code')
                                            data-uppercase
                                        @endif
                                        @if($fieldHasError)
                                            aria-invalid="true"
                                        @endif
                                        @required($field['required'])
                                    >

                                    @if($fieldHasError)

                                        <p class="om-field-error">
                                            {{ $errors->first($fieldName) }}
                                        </p>

                                    @endif

                                </div>

                            @endforeach

                        </div>

                        {{-- KATEGORI ITEM BARU --}}

                        @if($panelKey === 'item')

                            @php
                                $categoryHasError = $createHasError
                                    && $errors->has('category_id');

                                $selectedCategory = $getFieldValue(
                                    $createFormKey,
                                    'category_id'
                                );

                                $categoryUnavailable =
                                    $selectedCategory !== ''
                                    && !$activeCategories->contains(
                                        fn ($category) =>
                                            (string) $category->id
                                            === $selectedCategory
                                    );
                            @endphp

                            <div class="operational-master-field">

                                <label for="item-create-category_id">
                                    Kategori operasional
                                </label>

                                <select
                                    id="item-create-category_id"
                                    name="category_id"
                                    class="{{ $categoryHasError ? 'om-invalid' : '' }}"
                                    data-category-select
                                >

                                    @if($categoryUnavailable)

                                        <option
                                            value=""
                                            disabled
                                            selected
                                            data-unavailable
                                        >
                                            Kategori tidak tersedia — pilih ulang
                                        </option>

                                    @endif

                                    <option
                                        value=""
                                        @selected(
                                            $selectedCategory === ''
                                            && !$categoryUnavailable
                                        )
                                    >
                                        -- Tanpa kategori --
                                    </option>

                                    @foreach($activeCategories as $category)

                                        <option
                                            value="{{ $category->id }}"
                                            @selected(
                                                $selectedCategory
                                                === (string) $category->id
                                            )
                                        >
                                            {{ $category->name }}
                                        </option>

                                    @endforeach

                                </select>

                                @if($categoryHasError)

                                    <p class="om-field-error">
                                        {{ $errors->first('category_id') }}
                                    </p>

                                @endif

                                @if($activeCategories->isEmpty())

                                    <p class="om-field-help">
                                        Belum ada kategori aktif.
                                        Item tetap dapat ditambahkan
                                        tanpa kategori.
                                    </p>

                                @else

                                    <p class="om-field-help">
                                        Hanya kategori aktif yang
                                        tersedia untuk item baru.
                                    </p>

                                @endif

                            </div>

                        @endif

                        <button
                            type="submit"
                            class="button button-primary"
                        >
                            + Tambah {{ $panel['short_title'] }}
                        </button>

                    </form>

                </div>

                {{-- =========================================
                     DAFTAR DATA
                ========================================= --}}

                <div class="om-list-heading">

                    <h4>
                        Daftar {{ $panel['short_title'] }}
                    </h4>

                    <span
                        class="om-visible-count"
                        data-visible-count
                        aria-live="polite"
                    >
                        {{ $panel['records']->count() }}
                        dari
                        {{ $panel['records']->count() }}
                        data
                    </span>

                </div>

                {{-- SEARCH DAN FILTER STATUS --}}

                <div class="om-list-tools">

                    <div class="om-search-wrap">

                        <span class="om-search-icon">

                            <svg
                                width="15"
                                height="15"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <circle cx="11" cy="11" r="7"/>
                                <path d="m20 20-4-4"/>
                            </svg>

                        </span>

                        <input
                            type="search"
                            class="om-search-input"
                            placeholder="{{ $panel['search_placeholder'] }}"
                            data-master-search
                            autocomplete="off"
                            aria-label="Cari {{ $panel['short_title'] }}"
                        >

                    </div>

                    <select
                        class="om-status-filter"
                        data-master-status
                        aria-label="Filter status {{ $panel['short_title'] }}"
                    >
                        <option value="all">
                            Semua status
                        </option>

                        <option value="active">
                            Aktif
                        </option>

                        <option value="inactive">
                            Nonaktif
                        </option>
                    </select>

                </div>

                {{-- =========================================
                     RECORD LIST
                ========================================= --}}

                <div class="operational-master-list">

                    @forelse($panel['records'] as $record)

                        @php
                            $editFormKey = $panelKey
                                . '-edit-'
                                . $record->id;

                            $editHasError =
                                $failedForm === $editFormKey
                                && $errors->any();

                            $isActive = (bool) $record->is_active;

                            $editActive = $getFieldValue(
                                $editFormKey,
                                'is_active',
                                $isActive ? '1' : '0'
                            ) === '1';

                            $searchText = implode(' ', [
                                $record->name ?? '',
                                $record->code ?? '',
                                $record->address ?? '',
                                $panelKey === 'item'
                                    ? ($record->category?->name ?? '')
                                    : '',
                            ]);
                        @endphp

                        <div
                            class="operational-master-record
                            {{ !$isActive ? 'is-inactive' : '' }}
                            {{ $editHasError ? 'has-error' : '' }}"
                            data-master-record
                            data-search-text="{{ $searchText }}"
                            data-record-status="{{ $isActive ? 'active' : 'inactive' }}"
                        >

                            {{-- RECORD HEADING --}}

                            <div class="om-record-header">

                                <div class="om-record-information">

                                    @if(in_array(
                                        $panelKey,
                                        ['location', 'item'],
                                        true
                                    ))

                                        <span class="om-record-code">
                                            {{ $record->code }}
                                        </span>

                                    @endif

                                    <p class="om-record-name">
                                        {{ $record->name }}
                                    </p>

                                    @if($panelKey === 'item')

                                        <p class="om-record-category">

                                            Kategori:

                                            {{ $record->category?->name
                                                ?? 'Tanpa kategori' }}

                                            @if(
                                                $record->category
                                                && !$record->category->is_active
                                            )
                                                (Nonaktif)
                                            @endif

                                        </p>

                                    @endif

                                </div>

                                <span
                                    class="om-status
                                    {{ $isActive ? 'is-active' : 'is-inactive' }}"
                                >

                                    <i
                                        class="om-dot
                                        {{ $isActive ? 'active' : 'inactive' }}"
                                    ></i>

                                    {{ $isActive ? 'Aktif' : 'Nonaktif' }}

                                </span>

                            </div>

                            {{-- =================================
                                 FORM EDIT
                            ================================= --}}

                            <form
                                method="POST"
                                action="{{ route(
                                    $panel['update_route'],
                                    $record
                                ) }}"
                                class="om-edit-form"
                                data-form-key="{{ $editFormKey }}"
                            >

                                @csrf
                                @method('PUT')

                                <input
                                    type="hidden"
                                    name="_operational_form"
                                    value="{{ $editFormKey }}"
                                >

                                <div class="om-fields-grid">

                                    @foreach($panel['fields'] as $field)

                                        @php
                                            $fieldName = $field['name'];

                                            $fieldId = $editFormKey
                                                . '-'
                                                . $fieldName;

                                            $fieldHasError = $editHasError
                                                && $errors->has($fieldName);

                                            $fieldValue = $getFieldValue(
                                                $editFormKey,
                                                $fieldName,
                                                $record->{$fieldName} ?? ''
                                            );
                                        @endphp

                                        <div
                                            class="operational-master-field
                                            {{ $field['full'] ? 'om-field-full' : '' }}"
                                        >

                                            <label for="{{ $fieldId }}">

                                                {{ $field['label'] }}

                                                @if($field['required'])

                                                    <span class="om-required">
                                                        *
                                                    </span>

                                                @endif

                                            </label>

                                            <input
                                                id="{{ $fieldId }}"
                                                type="text"
                                                name="{{ $fieldName }}"
                                                value="{{ $fieldValue }}"
                                                maxlength="{{ $field['maxlength'] }}"
                                                class="{{ $fieldHasError ? 'om-invalid' : '' }}"
                                                @if($fieldName === 'code')
                                                    data-uppercase
                                                @endif
                                                @if($fieldHasError)
                                                    aria-invalid="true"
                                                @endif
                                                @required($field['required'])
                                            >

                                            @if($fieldHasError)

                                                <p class="om-field-error">
                                                    {{ $errors->first(
                                                        $fieldName
                                                    ) }}
                                                </p>

                                            @endif

                                        </div>

                                    @endforeach

                                </div>

                                {{-- =============================
                                     KATEGORI ITEM
                                ============================= --}}

                                @if($panelKey === 'item')

                                    @php
                                        /*
                                        | Kategori aktif selalu tersedia.
                                        | Kategori nonaktif hanya tersedia
                                        | jika sudah terhubung dengan item.
                                        */

                                        $availableCategories = $categories
                                            ->filter(function ($category)
                                                use ($record) {

                                                return $category->is_active
                                                    || (
                                                        (string) $record->category_id
                                                        === (string) $category->id
                                                    );
                                            })
                                            ->values();

                                        $selectedCategory = $getFieldValue(
                                            $editFormKey,
                                            'category_id',
                                            $record->category_id ?? ''
                                        );

                                        $categoryHasError = $editHasError
                                            && $errors->has('category_id');

                                        $categoryUnavailable =
                                            $selectedCategory !== ''
                                            && !$availableCategories->contains(
                                                fn ($category) =>
                                                    (string) $category->id
                                                    === $selectedCategory
                                            );
                                    @endphp

                                    <div class="operational-master-field">

                                        <label
                                            for="{{ $editFormKey }}-category_id"
                                        >
                                            Kategori operasional
                                        </label>

                                        <select
                                            id="{{ $editFormKey }}-category_id"
                                            name="category_id"
                                            class="{{ $categoryHasError ? 'om-invalid' : '' }}"
                                            data-item-category
                                            data-category-select
                                        >

                                            @if($categoryUnavailable)

                                                <option
                                                    value=""
                                                    disabled
                                                    selected
                                                    data-unavailable
                                                >
                                                    Kategori tidak tersedia — pilih ulang
                                                </option>

                                            @endif

                                            <option
                                                value=""
                                                @selected(
                                                    $selectedCategory === ''
                                                    && !$categoryUnavailable
                                                )
                                            >
                                                -- Tanpa kategori --
                                            </option>

                                            @foreach(
                                                $availableCategories
                                                as $category
                                            )

                                                <option
                                                    value="{{ $category->id }}"
                                                    data-category-active="{{ $category->is_active ? '1' : '0' }}"
                                                    @selected(
                                                        $selectedCategory
                                                        === (string) $category->id
                                                    )
                                                >

                                                    {{ $category->name }}

                                                    @if(!$category->is_active)
                                                        (Nonaktif - Data Lama)
                                                    @endif

                                                </option>

                                            @endforeach

                                        </select>

                                        @if($categoryHasError)

                                            <p class="om-field-error">
                                                {{ $errors->first(
                                                    'category_id'
                                                ) }}
                                            </p>

                                        @endif

                                        <div
                                            class="om-category-history om-hidden"
                                            data-category-history
                                        >
                                            Kategori ini sudah nonaktif,
                                            tetapi tetap dapat dipertahankan
                                            karena sebelumnya telah
                                            terhubung dengan item ini.
                                        </div>

                                    </div>

                                @endif

                                {{-- =============================
                                     STATUS DAN TOMBOL SIMPAN
                                ============================= --}}

                                <div class="operational-master-record-actions">

                                    <label class="om-check">

                                        <input
                                            type="hidden"
                                            name="is_active"
                                            value="0"
                                        >

                                        <input
                                            type="checkbox"
                                            name="is_active"
                                            value="1"
                                            @checked($editActive)
                                        >

                                        <span class="om-check-visual">

                                            <svg
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="3"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                aria-hidden="true"
                                            >
                                                <path d="m5 12 4 4L19 6"/>
                                            </svg>

                                        </span>

                                        <span>Aktif</span>

                                    </label>

                                    <button
                                        type="submit"
                                        class="button button-ghost"
                                    >
                                        Simpan Perubahan
                                    </button>

                                </div>

                                @if(
                                    $editHasError
                                    && $errors->has('is_active')
                                )

                                    <p class="om-field-error">
                                        {{ $errors->first('is_active') }}
                                    </p>

                                @endif

                            </form>

                        </div>

                    @empty

                        <div class="operational-master-empty">

                            <span class="om-empty-title">
                                Belum ada data
                            </span>

                            {{ $panel['empty_message'] }}

                            Silakan tambahkan data melalui form di atas.

                        </div>

                    @endforelse

                    {{-- HASIL PENCARIAN KOSONG --}}

                    <div
                        class="operational-master-empty om-hidden"
                        data-search-empty
                    >

                        <span class="om-empty-title">
                            Data tidak ditemukan
                        </span>

                        Coba gunakan kata kunci atau
                        filter status yang berbeda.

                    </div>

                </div>

            </div>

        </section>

    @endforeach

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        /*
        |--------------------------------------------------------------------------
        | SEARCH DAN FILTER MASTER DATA
        |--------------------------------------------------------------------------
        */

        document
            .querySelectorAll('[data-master-panel]')
            .forEach(function (panel) {

                const searchInput = panel.querySelector(
                    '[data-master-search]'
                );

                const statusFilter = panel.querySelector(
                    '[data-master-status]'
                );

                const records = Array.from(
                    panel.querySelectorAll('[data-master-record]')
                );

                const visibleCount = panel.querySelector(
                    '[data-visible-count]'
                );

                const emptyState = panel.querySelector(
                    '[data-search-empty]'
                );

                function applyFilters() {

                    const keyword = searchInput.value
                        .trim()
                        .toLowerCase();

                    const selectedStatus = statusFilter.value;

                    let visible = 0;

                    records.forEach(function (record) {

                        const searchText = (
                            record.dataset.searchText || ''
                        ).toLowerCase();

                        const recordStatus =
                            record.dataset.recordStatus;

                        const matchesKeyword =
                            keyword === ''
                            || searchText.includes(keyword);

                        const matchesStatus =
                            selectedStatus === 'all'
                            || selectedStatus === recordStatus;

                        const shouldShow =
                            matchesKeyword && matchesStatus;

                        record.classList.toggle(
                            'om-hidden',
                            !shouldShow
                        );

                        if (shouldShow) {
                            visible++;
                        }
                    });

                    visibleCount.textContent =
                        visible
                        + ' dari '
                        + records.length
                        + ' data';

                    emptyState.classList.toggle(
                        'om-hidden',
                        visible !== 0 || records.length === 0
                    );
                }

                searchInput.addEventListener(
                    'input',
                    applyFilters
                );

                statusFilter.addEventListener(
                    'change',
                    applyFilters
                );

                applyFilters();
            });

        /*
        |--------------------------------------------------------------------------
        | UPPERCASE KODE
        |--------------------------------------------------------------------------
        */

        document
            .querySelectorAll('[data-uppercase]')
            .forEach(function (input) {

                input.addEventListener('input', function () {

                    const selectionStart = input.selectionStart;
                    const selectionEnd = input.selectionEnd;

                    input.value = input.value.toUpperCase();

                    if (
                        selectionStart !== null
                        && selectionEnd !== null
                    ) {
                        input.setSelectionRange(
                            selectionStart,
                            selectionEnd
                        );
                    }
                });
            });

        /*
        |--------------------------------------------------------------------------
        | INFORMASI KATEGORI NONAKTIF
        |--------------------------------------------------------------------------
        */

        document
            .querySelectorAll('[data-item-category]')
            .forEach(function (select) {

                const field = select.closest(
                    '.operational-master-field'
                );

                const historyNotice = field.querySelector(
                    '[data-category-history]'
                );

                function updateCategoryInformation() {

                    const selectedOption =
                        select.options[select.selectedIndex];

                    const isInactiveCategory =
                        selectedOption
                        && selectedOption.value !== ''
                        && selectedOption.dataset.categoryActive === '0';

                    historyNotice.classList.toggle(
                        'om-hidden',
                        !isInactiveCategory
                    );
                }

                select.addEventListener(
                    'change',
                    updateCategoryInformation
                );

                updateCategoryInformation();
            });

        /*
        |--------------------------------------------------------------------------
        | PERLINDUNGAN KATEGORI TIDAK TERSEDIA
        |--------------------------------------------------------------------------
        |
        | Jika kategori sebelumnya ditolak saat validasi,
        | pengguna harus menentukan pilihan kategori kembali.
        |
        */

        document
            .querySelectorAll('[data-category-select]')
            .forEach(function (select) {

                function validateCategorySelection() {

                    const selectedOption =
                        select.options[select.selectedIndex];

                    const unavailable =
                        selectedOption
                        && selectedOption.hasAttribute(
                            'data-unavailable'
                        );

                    select.setCustomValidity(
                        unavailable
                            ? 'Silakan pilih kembali kategori operasional.'
                            : ''
                    );
                }

                select.addEventListener(
                    'change',
                    validateCategorySelection
                );

                validateCategorySelection();
            });

        /*
        |--------------------------------------------------------------------------
        | FOKUS PADA FORM YANG GAGAL VALIDASI
        |--------------------------------------------------------------------------
        */

        const failedFormKey = @json($failedForm);

        if (
            typeof failedFormKey === 'string'
            && failedFormKey
        ) {

            const failedForm = Array.from(
                document.querySelectorAll('[data-form-key]')
            ).find(function (form) {

                return form.dataset.formKey === failedFormKey;
            });

            if (failedForm) {

                const invalidField = failedForm.querySelector(
                    '.om-invalid'
                );

                if (invalidField) {

                    invalidField.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });

                    invalidField.focus({
                        preventScroll: true
                    });

                } else {

                    failedForm.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                }
            }
        }
    });
</script>

@endsection