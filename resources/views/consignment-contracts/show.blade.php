@extends('layouts.app')

@section('title', 'Detail Kontrak Consignment')
@section('eyebrow', 'INVENTORY')
@section('heading', 'Detail Kontrak Consignment')

@section('content')

@php

    /*
    |--------------------------------------------------------------------------
    | FORMAT QUANTITY
    |--------------------------------------------------------------------------
    */

    $formatQty = static function ($value) {
        return rtrim(
            rtrim(
                number_format(
                    (float) $value,
                    4,
                    '.',
                    ','
                ),
                '0'
            ),
            '.'
        );
    };

    /*
    |--------------------------------------------------------------------------
    | DATA HISTORI PENGIRIMAN
    |--------------------------------------------------------------------------
    */

    $shipments = $contract->items
        ->flatMap(
            fn ($item) => $item->shipments->map(
                fn ($shipment) => [
                    'item' => $item,
                    'shipment' => $shipment,
                ]
            )
        )
        ->sortByDesc(
            fn ($row) => $row['shipment']
                ->shipment_date
                ?->format('Y-m-d') ?? ''
        )
        ->values();

    /*
    |--------------------------------------------------------------------------
    | DATA HISTORI PEMAKAIAN
    |--------------------------------------------------------------------------
    */

    $usages = $contract->usages
        ->sortByDesc('usage_date')
        ->values();

    /*
    |--------------------------------------------------------------------------
    | STATUS KONTRAK
    |--------------------------------------------------------------------------
    */

    $statusClass = match ($contract->status) {
        'active' => 'ccd-status-active',
        'completed' => 'ccd-status-completed',
        'cancelled' => 'ccd-status-cancelled',
        default => 'ccd-status-unknown',
    };

    /*
    |--------------------------------------------------------------------------
    | DATA STOCK DAN OUTSTANDING
    |--------------------------------------------------------------------------
    */

    $contractItemSummaries = $contractItemSummaries ?? [];

    $outstandingParts = $outstandingParts ?? collect();

    $outstandingByItem = $outstandingByItem ?? collect();

    $openOutstandingParts = $openOutstandingParts ?? collect();

    $customerWarehouses = $customerWarehouses ?? collect();

    $wafWarehouses = $wafWarehouses ?? collect();

    $outOfStockItemsCount = $outOfStockItemsCount ?? 0;

    $replenishmentAvailableCount =
        $replenishmentAvailableCount ?? 0;

    /*
    |--------------------------------------------------------------------------
    | STATUS KETERSEDIAAN STOCK
    |--------------------------------------------------------------------------
    */

    $stockStatusClasses = [
        'AVAILABLE' => 'ccd-status-active',
        'REPLENISHMENT_AVAILABLE' => 'ccd-status-warning',
        'WAF_OUT_OF_STOCK' => 'ccd-status-warning',
        'OUT_OF_STOCK' => 'ccd-status-cancelled',
        'CONTRACT_UNAVAILABLE' => 'ccd-status-unknown',
        'PRODUCT_UNAVAILABLE' => 'ccd-status-cancelled',
        'UNIT_MISMATCH' => 'ccd-status-cancelled',
        'NO_CUSTOMER_WAREHOUSE' => 'ccd-status-warning',
    ];

@endphp

<style>

    /*
    |--------------------------------------------------------------------------
    | DETAIL KONTRAK CONSIGNMENT
    |--------------------------------------------------------------------------
    */

    .ccd-content {
        padding: 24px;
    }

    .ccd-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
    }

    .ccd-header-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .ccd-description {
        margin: 6px 0 0;
        color: #64748b;
        font-size: 13px;
        line-height: 1.6;
    }

    /*
    |--------------------------------------------------------------------------
    | RINGKASAN KONTRAK
    |--------------------------------------------------------------------------
    */

    .ccd-summary {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }

    .ccd-summary-card {
        padding: 20px;
        border: 1px solid #d9e1ea;
        border-radius: 12px;
        background: #ffffff;
        box-shadow: 0 2px 6px rgba(15, 23, 42, .035);
        min-width: 0;
    }

    .ccd-summary-label {
        display: block;
        margin-bottom: 10px;
        color: #64748b;
        font-size: 12px;
        font-weight: 600;
    }

    .ccd-summary-value {
        display: block;
        color: #172033;
        font-size: 27px;
        font-weight: 700;
        line-height: 1.3;
        overflow-wrap: anywhere;
    }

    .ccd-summary-note {
        display: block;
        margin-top: 8px;
        color: #64748b;
        font-size: 12px;
        line-height: 1.5;
    }

    .ccd-summary-value-danger {
        color: #b91c1c;
    }

    .ccd-summary-value-success {
        color: #166534;
    }

    .ccd-summary-value-warning {
        color: #b45309;
    }

    /*
    |--------------------------------------------------------------------------
    | SECTION
    |--------------------------------------------------------------------------
    */

    .ccd-section {
        margin-bottom: 24px;
        border: 1px solid #d9e1ea;
        border-radius: 12px;
        background: #ffffff;
        overflow: hidden;
    }

    .ccd-section-header {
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

    .ccd-section-header h3 {
        margin: 0;
        color: #172033;
        font-size: 16px;
        font-weight: 700;
    }

    .ccd-section-body {
        padding: 20px;
    }

    /*
    |--------------------------------------------------------------------------
    | INFORMASI KONTRAK
    |--------------------------------------------------------------------------
    */

    .ccd-info-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 24px;
    }

    .ccd-info-field {
        min-width: 0;
    }

    .ccd-full {
        grid-column: 1 / -1;
    }

    .ccd-label {
        display: block;
        margin-bottom: 8px;
        color: #64748b;
        font-size: 12px;
        font-weight: 600;
    }

    .ccd-value {
        display: block;
        color: #172033;
        font-size: 15px;
        font-weight: 700;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .ccd-value-normal {
        font-weight: 400;
        white-space: pre-line;
    }

    .ccd-document-box {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        padding: 16px;
        border: 1px solid #dce3ec;
        border-radius: 9px;
        background: #f8fafc;
    }

    .ccd-document-name {
        display: block;
        color: #172033;
        font-size: 13px;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .ccd-document-type {
        display: block;
        margin-top: 5px;
        color: #64748b;
        font-size: 12px;
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS
    |--------------------------------------------------------------------------
    */

    .ccd-status {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 7px 13px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .ccd-status-active {
        color: #166534;
        background: #dcfce7;
        border: 1px solid #bbf7d0;
    }

    .ccd-status-completed {
        color: #1d4ed8;
        background: #dbeafe;
        border: 1px solid #bfdbfe;
    }

    .ccd-status-cancelled {
        color: #991b1b;
        background: #fee2e2;
        border: 1px solid #fecaca;
    }

    .ccd-status-unknown {
        color: #475569;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
    }

    .ccd-status-warning {
        color: #92400e;
        background: #fffbeb;
        border: 1px solid #fde68a;
    }

    /*
    |--------------------------------------------------------------------------
    | TABEL
    |--------------------------------------------------------------------------
    */

    .ccd-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .ccd-table {
        width: 100%;
        min-width: 850px;
        border-collapse: collapse;
    }

    .ccd-table th {
        padding: 13px 12px;
        background: #f8fafc;
        border-bottom: 1px solid #dce3ec;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        text-align: left;
        white-space: nowrap;
    }

    .ccd-table td {
        padding: 15px 12px;
        border-bottom: 1px solid #e2e8f0;
        background: #ffffff;
        color: #334155;
        font-size: 13px;
        line-height: 1.6;
        vertical-align: middle;
    }

    .ccd-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .ccd-table tbody tr:hover td {
        background: #fffdf5;
    }

    .ccd-table td strong {
        display: block;
        color: #172033;
        overflow-wrap: anywhere;
    }

    .ccd-table td small {
        display: block;
        margin-top: 4px;
        color: #64748b;
        font-size: 12px;
        overflow-wrap: anywhere;
    }

    .ccd-center {
        text-align: center !important;
    }

    .ccd-right {
        text-align: right !important;
    }

    .ccd-qty-required {
        color: #172033;
        font-weight: 700;
    }

    .ccd-qty-shipped {
        color: #1d4ed8;
        font-weight: 700;
    }

    .ccd-qty-used {
        color: #b45309;
        font-weight: 700;
    }

    .ccd-qty-danger {
        color: #b91c1c !important;
        font-weight: 700;
    }

    .ccd-qty-success {
        color: #166534 !important;
        font-weight: 700;
    }

    .ccd-qty-warning {
        color: #b45309 !important;
        font-weight: 700;
    }

    /*
    |--------------------------------------------------------------------------
    | ACTION DAFTAR ITEM PARTS
    |--------------------------------------------------------------------------
    */

    .ccd-item-table {
        min-width: 1200px;
    }

    .ccd-item-actions {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        white-space: nowrap;
    }

    .ccd-item-actions .ccd-action-button,
    .ccd-item-actions .ccd-action-outline {
        min-height: 34px;
        padding: 7px 12px;
        font-size: 12px;
        white-space: nowrap;
    }

    .ccd-item-actions .ccd-outstanding-link {
        font-size: 12px;
    }

    .ccd-item-action-empty {
        color: #94a3b8;
    }

    /*
    |--------------------------------------------------------------------------
    | CARD KETERSEDIAAN PARTS
    |--------------------------------------------------------------------------
    */

    .ccd-stock-items {
        display: grid;
        gap: 18px;
    }

    .ccd-stock-card {
        border: 1px solid #dce3ec;
        border-radius: 12px;
        overflow: hidden;
        background: #ffffff;
    }

    .ccd-stock-card-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 12px;
        padding: 17px 20px;
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
    }

    .ccd-stock-card-name {
        margin: 0 0 5px;
        font-size: 16px;
        color: #172033;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .ccd-stock-card-part {
        margin: 0;
        color: #64748b;
        font-size: 12px;
        line-height: 1.6;
    }

    .ccd-stock-card-body {
        padding: 20px;
    }

    .ccd-stock-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }

    .ccd-stock-metric {
        padding: 15px;
        min-width: 0;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        background: #f8fafc;
    }

    .ccd-stock-metric-label {
        display: block;
        margin-bottom: 8px;
        font-size: 12px;
        color: #64748b;
        line-height: 1.5;
    }

    .ccd-stock-metric-value {
        display: block;
        font-size: 22px;
        font-weight: 700;
        color: #172033;
        overflow-wrap: anywhere;
    }

    .ccd-stock-metric-unit {
        display: block;
        margin-top: 4px;
        font-size: 11px;
        color: #64748b;
    }

    .ccd-stock-metric-green {
        border-color: #bbf7d0;
        background: #f0fdf4;
    }

    .ccd-stock-metric-red {
        border-color: #fecaca;
        background: #fef2f2;
    }

    .ccd-stock-metric-yellow {
        border-color: #fde68a;
        background: #fffbeb;
    }

    .ccd-stock-card-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        padding: 15px 20px;
        border-top: 1px solid #e2e8f0;
        background: #ffffff;
    }

    .ccd-stock-hint {
        padding: 12px 14px;
        margin-top: 14px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #f8fafc;
        color: #64748b;
        font-size: 12px;
        line-height: 1.7;
    }

    .ccd-stock-hint-danger {
        border-color: #fecaca;
        background: #fef2f2;
        color: #991b1b;
    }

    .ccd-stock-hint-warning {
        border-color: #fde68a;
        background: #fffbeb;
        color: #92400e;
    }

    /*
    |--------------------------------------------------------------------------
    | DETAIL SALDO PER GUDANG
    |--------------------------------------------------------------------------
    */

    .ccd-warehouse-details {
        margin-top: 16px;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        overflow: hidden;
    }

    .ccd-warehouse-details summary {
        padding: 13px 15px;
        background: #f8fafc;
        color: #334155;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
    }

    .ccd-warehouse-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px;
        padding: 16px;
    }

    .ccd-warehouse-heading {
        margin: 0 0 12px;
        color: #172033;
        font-size: 13px;
        font-weight: 700;
    }

    .ccd-warehouse-list {
        display: grid;
        gap: 8px;
    }

    .ccd-warehouse-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        padding: 10px 12px;
        border: 1px solid #e2e8f0;
        border-radius: 7px;
        background: #ffffff;
        font-size: 12px;
    }

    .ccd-warehouse-row strong {
        display: block;
        color: #172033;
        overflow-wrap: anywhere;
    }

    .ccd-warehouse-row small {
        display: block;
        margin-top: 3px;
        color: #64748b;
    }

    .ccd-warehouse-qty {
        font-weight: 700;
        white-space: nowrap;
    }

    .ccd-warehouse-empty {
        padding: 12px;
        border-radius: 7px;
        background: #f8fafc;
        color: #64748b;
        font-size: 12px;
        line-height: 1.6;
    }

    /*
    |--------------------------------------------------------------------------
    | HISTORI BERITA ACARA
    |--------------------------------------------------------------------------
    */

    .ccd-usage-card {
        margin-bottom: 18px;
        border: 1px solid #dce3ec;
        border-radius: 10px;
        overflow: hidden;
    }

    .ccd-usage-card:last-child {
        margin-bottom: 0;
    }

    .ccd-usage-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
        padding: 16px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }

    .ccd-usage-title {
        margin: 0 0 6px;
        color: #172033;
        font-size: 15px;
        font-weight: 700;
    }

    .ccd-usage-description {
        margin: 3px 0;
        color: #64748b;
        font-size: 12px;
        line-height: 1.6;
    }

    .ccd-usage-footer {
        padding: 14px 16px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        color: #64748b;
        font-size: 12px;
        line-height: 1.6;
    }

    .ccd-usage-footer p {
        margin: 5px 0;
        white-space: pre-line;
        overflow-wrap: anywhere;
    }

    /*
    |--------------------------------------------------------------------------
    | OUTSTANDING PARTS
    |--------------------------------------------------------------------------
    */

    .ccd-outstanding-progress {
        min-width: 100px;
        height: 7px;
        margin-top: 8px;
        border-radius: 20px;
        background: #e2e8f0;
        overflow: hidden;
    }

    .ccd-outstanding-progress-bar {
        height: 100%;
        border-radius: 20px;
        background: #16a34a;
    }

    .ccd-outstanding-link {
        color: #1d4ed8;
        font-weight: 700;
        text-decoration: none;
    }

    .ccd-outstanding-link:hover {
        text-decoration: underline;
    }

    /*
    |--------------------------------------------------------------------------
    | TOMBOL
    |--------------------------------------------------------------------------
    */

    .ccd-document-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 10px 14px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #ffffff;
        color: #334155;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
    }

    .ccd-document-button:hover {
        background: #f1f5f9;
        color: #172033;
    }

    .ccd-action-button {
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
        text-decoration: none;
    }

    .ccd-action-button:hover {
        background: #edb600;
        color: #111827;
    }

    .ccd-action-button:disabled {
        background: #e2e8f0;
        border-color: #cbd5e1;
        color: #64748b;
        cursor: not-allowed;
    }

    .ccd-action-outline {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 40px;
        padding: 10px 16px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #ffffff;
        color: #334155;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none;
    }

    .ccd-action-outline:hover {
        background: #f1f5f9;
        color: #172033;
    }

    .ccd-action-outline:disabled {
        background: #f1f5f9;
        color: #94a3b8;
        cursor: not-allowed;
    }

    /*
    |--------------------------------------------------------------------------
    | EMPTY STATE
    |--------------------------------------------------------------------------
    */

    .ccd-empty {
        padding: 36px 20px !important;
        text-align: center;
    }

    .ccd-empty-title {
        display: block;
        margin-bottom: 8px;
        color: #334155;
        font-size: 14px;
        font-weight: 700;
    }

    .ccd-empty-description {
        display: block;
        color: #64748b;
        font-size: 13px;
        line-height: 1.6;
    }

    /*
    |--------------------------------------------------------------------------
    | NOTIFIKASI
    |--------------------------------------------------------------------------
    */

    .ccd-success {
        padding: 15px 18px;
        margin-bottom: 20px;
        border: 1px solid #86efac;
        border-radius: 9px;
        background: #f0fdf4;
        color: #166534;
        font-size: 13px;
    }

    .ccd-error {
        padding: 15px 18px;
        margin-bottom: 20px;
        border: 1px solid #fecaca;
        border-radius: 9px;
        background: #fef2f2;
        color: #991b1b;
        font-size: 13px;
    }

    .ccd-information {
        padding: 15px 18px;
        margin-bottom: 20px;
        border: 1px solid #fde68a;
        border-radius: 9px;
        background: #fffdf2;
        color: #785e13;
        font-size: 13px;
        line-height: 1.7;
    }

    .ccd-section-note {
        padding: 13px 18px;
        border-top: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #64748b;
        font-size: 12px;
        line-height: 1.7;
    }

    /*
    |--------------------------------------------------------------------------
    | RESPONSIVE
    |--------------------------------------------------------------------------
    */

    @media (max-width: 1100px) {

        .ccd-summary {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

    }

    @media (max-width: 768px) {

        .ccd-content {
            padding: 16px;
        }

        .ccd-summary {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .ccd-summary-card {
            padding: 15px;
        }

        .ccd-summary-value {
            font-size: 22px;
        }

        .ccd-info-grid {
            grid-template-columns: 1fr;
            gap: 18px;
        }

        .ccd-section-body {
            padding: 16px;
        }

        .ccd-section-header {
            padding: 16px;
        }

        .ccd-header-actions {
            width: 100%;
        }

        .ccd-header-actions .button {
            flex: 1;
            text-align: center;
        }

        .ccd-stock-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .ccd-stock-card-body {
            padding: 14px;
        }

        .ccd-stock-metric {
            padding: 12px;
        }

        .ccd-stock-metric-value {
            font-size: 20px;
        }

        .ccd-stock-card-actions {
            padding: 14px;
        }

        .ccd-stock-card-actions a,
        .ccd-stock-card-actions button {
            flex: 1;
            text-align: center;
        }

        .ccd-warehouse-grid {
            grid-template-columns: 1fr;
        }

        .ccd-stock-card-header .ccd-status {
            white-space: normal;
            text-align: center;
        }

    }

</style>

{{-- NOTIFIKASI BERHASIL --}}

@if(session('success'))

    <div class="ccd-success" role="status">

        <strong>Berhasil!</strong>

        {{ session('success') }}

    </div>

@endif

{{-- NOTIFIKASI ERROR --}}

@if($errors->any())

    <div class="ccd-error" role="alert">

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

<div class="panel">

    {{-- HEADER HALAMAN --}}

    <div class="panel-heading ccd-header">

        <div>

            <p class="eyebrow">
                CONSIGNMENT CUSTOMER
            </p>

            <h3>
                Detail Kontrak Consignment
            </h3>

            <p class="ccd-description">

                {{ $contract->contract_number }}

                &mdash;

                {{ $contract->customer?->name ?? '-' }}

            </p>

        </div>

        <div class="ccd-header-actions">

            <a
                href="{{ route('consignment-contracts.index') }}"
                class="button button-ghost"
            >
                Kembali ke Daftar Kontrak
            </a>

            @if($contract->contract_file_path)

                <a
                    href="{{ route(
                        'consignment-contracts.download',
                        $contract
                    ) }}"
                    class="button button-primary"
                >
                    Unduh Kontrak
                </a>

            @endif

        </div>

    </div>

    <div class="ccd-content">

        {{--
        |--------------------------------------------------------------------------
        | RINGKASAN KONTRAK
        |--------------------------------------------------------------------------
        --}}

        <div class="ccd-summary">

            <div class="ccd-summary-card">

                <span class="ccd-summary-label">
                    Status Kontrak
                </span>

                <span class="ccd-status {{ $statusClass }}">
                    {{ $contract->status_label }}
                </span>

                <small class="ccd-summary-note">
                    Status kerja sama pelanggan.
                </small>

            </div>

            <div class="ccd-summary-card">

                <span class="ccd-summary-label">
                    Jumlah Jenis Parts
                </span>

                <strong class="ccd-summary-value">
                    {{ $contract->items->count() }}
                </strong>

                <small class="ccd-summary-note">
                    Item dalam kontrak.
                </small>

            </div>

            <div class="ccd-summary-card">

                <span class="ccd-summary-label">
                    Catatan Pengiriman
                </span>

                <strong class="ccd-summary-value">
                    {{ $shipments->count() }}
                </strong>

                <small class="ccd-summary-note">
                    Baris histori pengiriman parts.
                </small>

            </div>

            <div class="ccd-summary-card">

                <span class="ccd-summary-label">
                    Berita Acara
                </span>

                <strong class="ccd-summary-value">
                    {{ $usages->count() }}
                </strong>

                <small class="ccd-summary-note">
                    Laporan pemakaian pelanggan.
                </small>

            </div>

            <div class="ccd-summary-card">

                <span class="ccd-summary-label">
                    Stok Customer Habis
                </span>

                <strong class="ccd-summary-value
                    {{ $outOfStockItemsCount > 0
                        ? 'ccd-summary-value-danger'
                        : '' }}"
                >
                    {{ $outOfStockItemsCount }}
                </strong>

                <small class="ccd-summary-note">
                    Item dengan saldo customer nol
                    atau kurang.
                </small>

            </div>

            <div class="ccd-summary-card">

                <span class="ccd-summary-label">
                    Dapat Dikirim Ulang
                </span>

                <strong class="ccd-summary-value ccd-summary-value-success">
                    {{ $replenishmentAvailableCount }}
                </strong>

                <small class="ccd-summary-note">
                    Item yang stok aktif customer habis
                    dan stok WAF masih tersedia,
                    sesuai akses pengguna.
                </small>

            </div>

            <div class="ccd-summary-card">

                <span class="ccd-summary-label">
                    Outstanding Terbuka
                </span>

                <strong class="ccd-summary-value
                    {{ $openOutstandingParts->count() > 0
                        ? 'ccd-summary-value-warning'
                        : '' }}"
                >
                    {{ $openOutstandingParts->count() }}
                </strong>

                <small class="ccd-summary-note">
                    Permintaan Pending dan Partial.
                </small>

            </div>

            <div class="ccd-summary-card">

                <span class="ccd-summary-label">
                    Outstanding Selesai
                </span>

                <strong class="ccd-summary-value ccd-summary-value-success">

                    {{ $outstandingParts
                        ->filter(
                            fn ($part) =>
                                $part->fulfillment_status === 'COMPLETED'
                        )
                        ->count() }}

                </strong>

                <small class="ccd-summary-note">
                    Permintaan yang sudah dipenuhi.
                </small>

            </div>

        </div>

        {{--
        |--------------------------------------------------------------------------
        | 01. INFORMASI KONTRAK
        |--------------------------------------------------------------------------
        --}}

        <section class="ccd-section">

            <div class="ccd-section-header">

                <div>

                    <h3>
                        01. Informasi Kontrak
                    </h3>

                    <p class="ccd-description">
                        Identitas kontrak kerja sama
                        PT WAF dengan pelanggan.
                    </p>

                </div>

            </div>

            <div class="ccd-section-body">

                <div class="ccd-info-grid">

                    <div class="ccd-info-field">

                        <span class="ccd-label">
                            Nomor Kontrak
                        </span>

                        <strong class="ccd-value">
                            {{ $contract->contract_number }}
                        </strong>

                    </div>

                    <div class="ccd-info-field">

                        <span class="ccd-label">
                            Tanggal Kontrak
                        </span>

                        <strong class="ccd-value">
                            {{ $contract->contract_date
                                ?->format('d/m/Y') ?? '-' }}
                        </strong>

                    </div>

                    <div class="ccd-info-field">

                        <span class="ccd-label">
                            Nama Pelanggan
                        </span>

                        <strong class="ccd-value">
                            {{ $contract->customer?->name ?? '-' }}
                        </strong>

                    </div>

                    <div class="ccd-info-field">

                        <span class="ccd-label">
                            Kode Pelanggan
                        </span>

                        <strong class="ccd-value">
                            {{ $contract->customer?->code ?? '-' }}
                        </strong>

                    </div>

                    <div class="ccd-info-field ccd-full">

                        <span class="ccd-label">
                            Alamat Pelanggan
                        </span>

                        <span class="ccd-value ccd-value-normal">{{ $contract->customer?->address ?? '-' }}</span>

                    </div>

                    <div class="ccd-info-field">

                        <span class="ccd-label">
                            Dibuat Oleh
                        </span>

                        <strong class="ccd-value">
                            {{ $contract->creator?->name ?? '-' }}
                        </strong>

                    </div>

                    <div class="ccd-info-field">

                        <span class="ccd-label">
                            Tanggal Input
                        </span>

                        <strong class="ccd-value">
                            {{ $contract->created_at
                                ?->format('d/m/Y H:i') ?? '-' }}
                        </strong>

                    </div>

                    <div class="ccd-info-field ccd-full">

                        <span class="ccd-label">
                            Catatan Kontrak
                        </span>

                        <span class="ccd-value ccd-value-normal">{{ $contract->notes ?: '-' }}</span>

                    </div>

                    <div class="ccd-info-field ccd-full">

                        <span class="ccd-label">
                            Dokumen Kontrak
                        </span>

                        <div class="ccd-document-box">

                            <div>

                                <strong class="ccd-document-name">

                                    {{ $contract->contract_file_name
                                        ?? 'Dokumen Kontrak' }}

                                </strong>

                                <small class="ccd-document-type">
                                    Dokumen kerja sama pelanggan
                                </small>

                            </div>

                            @if($contract->contract_file_path)

                                <a
                                    href="{{ route(
                                        'consignment-contracts.download',
                                        $contract
                                    ) }}"
                                    class="ccd-document-button"
                                >
                                    Unduh Dokumen
                                </a>

                            @endif

                        </div>

                    </div>

                </div>

            </div>

        </section>

        {{--
        |--------------------------------------------------------------------------
        | 02. DAFTAR ITEM PARTS
        |--------------------------------------------------------------------------
        --}}

        <section class="ccd-section">

            <div class="ccd-section-header">

                <div>

                    <h3>
                        02. Daftar Item Parts
                    </h3>

                    <p class="ccd-description">
                        Kebutuhan parts, histori pengiriman,
                        jumlah pemakaian dan Outstanding pelanggan.
                    </p>

                </div>

                @if($contract->isActive())

                    @if(
                        \Illuminate\Support\Facades\Route::has(
                            'consignment-contracts.usages.create'
                        )
                    )

                        @if(auth()->user()->canAccess('inventory.stock_out'))

                            <a
                                href="{{ route(
                                    'consignment-contracts.usages.create',
                                    $contract
                                ) }}"
                                class="ccd-action-button"
                            >
                                + Penggunaan Parts
                            </a>

                        @endif

                    @else

                        <button
                            type="button"
                            class="ccd-action-button"
                            disabled
                            title="Fitur penggunaan parts belum diaktifkan"
                        >
                            + Penggunaan Parts
                        </button>

                    @endif

                @endif

            </div>

            <div class="ccd-table-wrap">

                <table class="ccd-table ccd-item-table">

                    <thead>

                        <tr>

                            <th class="ccd-center">No</th>

                            <th>Item Parts</th>

                            <th>Customer No</th>

                            <th>WAF No</th>

                            <th class="ccd-right">Qty Kebutuhan</th>

                            <th class="ccd-right">Qty Dikirim</th>

                            <th class="ccd-right">Qty Terpakai</th>

                            <th class="ccd-right">Qty Outstanding</th>

                            <th class="ccd-center">Unit</th>

                            <th>Catatan</th>

                            <th class="ccd-center">Action</th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse($contract->items as $item)

                            @php

                                /*
                                |--------------------------------------------------------------------------
                                | HISTORI PENGIRIMAN DAN PEMAKAIAN
                                |--------------------------------------------------------------------------
                                */

                                $shippedQuantity =
                                    $item->shipments->sum('quantity');

                                $usedQuantity =
                                    $item->usageItems->sum('quantity');

                                /*
                                |--------------------------------------------------------------------------
                                | DATA OUTSTANDING PER ITEM
                                |--------------------------------------------------------------------------
                                |
                                | Menggunakan data Controller yang sama
                                | dengan bagian Ketersediaan Stock.
                                |
                                |--------------------------------------------------------------------------
                                */

                                $itemSummary =
                                    $contractItemSummaries[$item->id]
                                        ?? null;

                                $itemOutstandingRemaining =
                                    $itemSummary['outstanding_remaining']
                                        ?? null;

                                $itemCanCreateOutstanding =
                                    (bool) (
                                        $itemSummary['can_create_outstanding']
                                            ?? false
                                    );

                                $itemOutstandingCount =
                                    (int) (
                                        $itemSummary['outstanding_count']
                                            ?? 0
                                    );

                                $itemWafStock =
                                    (float) (
                                        $itemSummary['waf_stock_available']
                                            ?? 0
                                    );

                                $showOutstandingAction =
                                    $contract->isActive()
                                    && auth()->user()->canAccess('inventory.manage')
                                    && $itemCanCreateOutstanding
                                    && \Illuminate\Support\Facades\Route::has(
                                        'outstanding-parts.create'
                                    );

                            @endphp

                            <tr>

                                <td class="ccd-center">
                                    {{ $loop->iteration }}
                                </td>

                                <td>

                                    <strong>
                                        {{ $item->part_name }}
                                    </strong>

                                </td>

                                <td>
                                    {{ $item->customer_part_number ?: '-' }}
                                </td>

                                <td>
                                    {{ $item->part_number }}
                                </td>

                                {{-- QTY KEBUTUHAN --}}

                                <td class="ccd-right ccd-qty-required">

                                    {{ $formatQty(
                                        $item->required_quantity
                                    ) }}

                                </td>

                                {{-- QTY DIKIRIM --}}

                                <td class="ccd-right ccd-qty-shipped">

                                    {{ $formatQty(
                                        $shippedQuantity
                                    ) }}

                                </td>

                                {{-- QTY TERPAKAI --}}

                                <td class="ccd-right ccd-qty-used">

                                    {{ $formatQty(
                                        $usedQuantity
                                    ) }}

                                </td>

                                {{-- QTY OUTSTANDING --}}

                                <td class="ccd-right">

                                    @if($itemOutstandingRemaining !== null)

                                        <span class="{{ $itemOutstandingRemaining > 0
                                            ? 'ccd-qty-warning'
                                            : 'ccd-qty-required' }}">

                                            {{ $formatQty(
                                                $itemOutstandingRemaining
                                            ) }}

                                        </span>

                                    @else

                                        <span title="Data Outstanding belum tersedia">
                                            -
                                        </span>

                                    @endif

                                </td>

                                {{-- UNIT --}}

                                <td class="ccd-center">

                                    {{ $item->unit ?: '-' }}

                                </td>

                                {{-- CATATAN --}}

                                <td>

                                    {{ $item->notes ?: '-' }}

                                </td>

                                {{-- ACTION OUTSTANDING --}}

                                <td class="ccd-center">

                                    <div class="ccd-item-actions">

                                        @if($showOutstandingAction)

                                            <a
                                                href="{{ route(
                                                    'outstanding-parts.create',
                                                    [
                                                        'consignment_contract_item_id' => $item->id,
                                                    ]
                                                ) }}"
                                                class="{{ $itemWafStock <= 0
                                                    ? 'ccd-action-button'
                                                    : 'ccd-action-outline' }}"
                                                title="Buat Outstanding untuk {{ $item->part_number }}"
                                            >
                                                + Outstanding
                                            </a>

                                        @endif

                                        @if($itemOutstandingCount > 0)

                                            <a
                                                href="#ccd-outstanding-parts"
                                                class="ccd-outstanding-link"
                                            >
                                                Lihat Outstanding
                                            </a>

                                        @elseif(!$showOutstandingAction)

                                            <span class="ccd-item-action-empty">
                                                -
                                            </span>

                                        @endif

                                    </div>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="11" class="ccd-empty">

                                    <span class="ccd-empty-title">
                                        Belum ada item parts
                                    </span>

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            <div class="ccd-section-note">

                Qty Dikirim dihitung berdasarkan histori
                pengiriman yang tercatat dalam kontrak.

                Qty Terpakai dihitung berdasarkan histori
                Berita Acara Pemakaian pelanggan.

                Qty Outstanding merupakan jumlah permintaan
                Outstanding yang belum terpenuhi untuk
                masing-masing item kontrak.

                Ketiga angka tersebut bukan saldo aktual
                persediaan gudang.

            </div>

        </section>

        {{--
        |--------------------------------------------------------------------------
        | 03. KETERSEDIAAN STOCK DAN PENGIRIMAN ULANG
        |--------------------------------------------------------------------------
        --}}

        <section class="ccd-section">

            <div class="ccd-section-header">

                <div>

                    <h3>
                        03. Ketersediaan Stock
                    </h3>

                    <p class="ccd-description">

                        Pantau stok aktual customer,
                        stok Consignment WAF dan kebutuhan
                        pemenuhan Outstanding Parts.

                    </p>

                </div>

                <a
                    href="{{ route(
                        'consignment-customer.index',
                        [
                            'customer_id' => $contract->customer_id,
                        ]
                    ) }}"
                    class="ccd-document-button"
                >
                    Lihat Stock Customer
                </a>

            </div>

            <div class="ccd-section-body">

                <div class="ccd-stock-items">

                    @forelse($contract->items as $item)

                        @php

                            $summary =
                                $contractItemSummaries[$item->id]
                                    ?? null;

                            $unit =
                                $summary['unit']
                                    ?? ($item->unit ?: '-');

                            $customerStock =
                                (float) (
                                    $summary['customer_stock'] ?? 0
                                );

                            $activeCustomerStock =
                                (float) (
                                    $summary['active_customer_stock'] ?? 0
                                );

                            $wafStock =
                                (float) (
                                    $summary['waf_stock_available'] ?? 0
                                );

                            $outstandingRemaining =
                                (float) (
                                    $summary['outstanding_remaining'] ?? 0
                                );

                            $stockStatus =
                                $summary['stock_status']
                                    ?? 'UNKNOWN';

                            $stockStatusLabel =
                                $summary['stock_status_label']
                                    ?? 'Data Stok Belum Tersedia';

                            $stockStatusClass =
                                $stockStatusClasses[$stockStatus]
                                    ?? 'ccd-status-unknown';

                            $canShip =
                                (bool) (
                                    $summary['can_ship'] ?? false
                                );

                            $canCreateOutstanding =
                                (bool) (
                                    $summary['can_create_outstanding']
                                        ?? false
                                );

                            $customerStockRows =
                                $summary['customer_warehouses']
                                    ?? [];

                            $wafStockRows =
                                $summary['waf_warehouses']
                                    ?? [];

                        @endphp

                        <article class="ccd-stock-card">

                            <div class="ccd-stock-card-header">

                                <div>

                                    <h4 class="ccd-stock-card-name">
                                        {{ $item->part_name }}
                                    </h4>

                                    <p class="ccd-stock-card-part">

                                        WAF No:
                                        {{ $item->part_number }}

                                        &nbsp;|&nbsp;

                                        Customer No:
                                        {{ $item->customer_part_number ?: '-' }}

                                    </p>

                                </div>

                                <span class="ccd-status {{ $stockStatusClass }}">
                                    {{ $stockStatusLabel }}
                                </span>

                            </div>

                            <div class="ccd-stock-card-body">

                                @if($summary === null)

                                    <div class="ccd-stock-hint ccd-stock-hint-warning">

                                        Data ketersediaan stok belum tersedia.
                                        Aksi pengiriman dan Outstanding
                                        tidak dapat dilakukan dari bagian ini.

                                    </div>

                                @else

                                    <div class="ccd-stock-grid">

                                        {{-- QTY KEBUTUHAN --}}

                                        <div class="ccd-stock-metric">

                                            <span class="ccd-stock-metric-label">
                                                Qty Kebutuhan
                                            </span>

                                            <strong class="ccd-stock-metric-value">

                                                {{ $formatQty(
                                                    $summary['required_quantity']
                                                ) }}

                                            </strong>

                                            <small class="ccd-stock-metric-unit">
                                                {{ $unit }}
                                            </small>

                                        </div>

                                        {{-- QTY DIKIRIM --}}

                                        <div class="ccd-stock-metric">

                                            <span class="ccd-stock-metric-label">
                                                Qty Dikirim
                                            </span>

                                            <strong class="ccd-stock-metric-value ccd-qty-shipped">

                                                {{ $formatQty(
                                                    $summary['shipped_quantity']
                                                ) }}

                                            </strong>

                                            <small class="ccd-stock-metric-unit">
                                                {{ $unit }}
                                            </small>

                                        </div>

                                        {{-- QTY TERPAKAI --}}

                                        <div class="ccd-stock-metric">

                                            <span class="ccd-stock-metric-label">
                                                Qty Terpakai
                                            </span>

                                            <strong class="ccd-stock-metric-value ccd-qty-used">

                                                {{ $formatQty(
                                                    $summary['used_quantity']
                                                ) }}

                                            </strong>

                                            <small class="ccd-stock-metric-unit">
                                                {{ $unit }}
                                            </small>

                                        </div>

                                        {{-- SALDO AKTUAL CUSTOMER --}}

                                        <div class="ccd-stock-metric
                                            {{ $customerStock <= 0
                                                ? 'ccd-stock-metric-red'
                                                : 'ccd-stock-metric-green' }}"
                                        >

                                            <span class="ccd-stock-metric-label">
                                                Stok Aktual Customer
                                            </span>

                                            <strong class="ccd-stock-metric-value
                                                {{ $customerStock <= 0
                                                    ? 'ccd-qty-danger'
                                                    : 'ccd-qty-success' }}"
                                            >

                                                {{ $formatQty(
                                                    $customerStock
                                                ) }}

                                            </strong>

                                            <small class="ccd-stock-metric-unit">
                                                {{ $unit }}
                                            </small>

                                        </div>

                                        {{-- STOCK WAF --}}

                                        <div class="ccd-stock-metric
                                            {{ $wafStock <= 0
                                                ? 'ccd-stock-metric-red'
                                                : 'ccd-stock-metric-green' }}"
                                        >

                                            <span class="ccd-stock-metric-label">
                                                Stok WAF Tersedia
                                            </span>

                                            <strong class="ccd-stock-metric-value
                                                {{ $wafStock <= 0
                                                    ? 'ccd-qty-danger'
                                                    : 'ccd-qty-success' }}"
                                            >

                                                {{ $formatQty(
                                                    $wafStock
                                                ) }}

                                            </strong>

                                            <small class="ccd-stock-metric-unit">
                                                {{ $unit }}
                                            </small>

                                        </div>

                                        {{-- OUTSTANDING --}}

                                        <div class="ccd-stock-metric
                                            {{ $outstandingRemaining > 0
                                                ? 'ccd-stock-metric-yellow'
                                                : '' }}"
                                        >

                                            <span class="ccd-stock-metric-label">
                                                Sisa Outstanding
                                            </span>

                                            <strong class="ccd-stock-metric-value
                                                {{ $outstandingRemaining > 0
                                                    ? 'ccd-qty-warning'
                                                    : '' }}"
                                            >

                                                {{ $formatQty(
                                                    $outstandingRemaining
                                                ) }}

                                            </strong>

                                            <small class="ccd-stock-metric-unit">

                                                {{ $unit }}

                                                @if(
                                                    ($summary['open_outstanding_count'] ?? 0) > 0
                                                )

                                                    &mdash;

                                                    {{ $summary['open_outstanding_count'] }}
                                                    permintaan terbuka

                                                @endif

                                            </small>

                                        </div>

                                    </div>

                                    {{-- INFORMASI KETERSEDIAAN --}}

                                    @if(
                                        $stockStatus === 'OUT_OF_STOCK'
                                    )

                                        <div class="ccd-stock-hint ccd-stock-hint-danger">

                                            Stok aktif customer dan stok WAF
                                            tidak tersedia.

                                            Apabila terdapat kebutuhan
                                            pengiriman berikutnya, catat
                                            kekurangannya melalui Outstanding Parts.

                                        </div>

                                    @elseif(
                                        $stockStatus === 'REPLENISHMENT_AVAILABLE'
                                    )

                                        <div class="ccd-stock-hint">

                                            Stok pada gudang aktif customer
                                            sudah habis.

                                            WAF masih memiliki stok yang
                                            dapat digunakan untuk pengiriman ulang.

                                        </div>

                                    @elseif(
                                        $stockStatus === 'WAF_OUT_OF_STOCK'
                                    )

                                        <div class="ccd-stock-hint ccd-stock-hint-warning">

                                            Stok Consignment WAF tidak tersedia.

                                            Jika diperlukan pengiriman tambahan,
                                            buat Outstanding Parts berdasarkan
                                            kebutuhan aktual.

                                        </div>

                                    @elseif(
                                        $stockStatus === 'NO_CUSTOMER_WAREHOUSE'
                                    )

                                        <div class="ccd-stock-hint ccd-stock-hint-warning">

                                            Belum ada gudang Consignment
                                            customer yang aktif.

                                            Aktifkan atau buat gudang tujuan
                                            melalui Master Gudang terlebih dahulu
                                            sebelum melakukan pengiriman.

                                        </div>

                                    @elseif(
                                        $stockStatus === 'UNIT_MISMATCH'
                                    )

                                        <div class="ccd-stock-hint ccd-stock-hint-danger">

                                            Satuan produk tidak sesuai
                                            dengan satuan item kontrak.

                                            Periksa data produk terlebih dahulu.

                                        </div>

                                    @elseif(
                                        $stockStatus === 'PRODUCT_UNAVAILABLE'
                                    )

                                        <div class="ccd-stock-hint ccd-stock-hint-danger">

                                            Produk tidak aktif atau
                                            tidak menggunakan tracking inventory.

                                            Pengiriman dan pencatatan Outstanding
                                            tidak tersedia untuk item ini.

                                        </div>

                                    @elseif(
                                        $stockStatus === 'CONTRACT_UNAVAILABLE'
                                    )

                                        <div class="ccd-stock-hint ccd-stock-hint-warning">

                                            Kontrak belum dapat digunakan
                                            untuk pengiriman baru.

                                            Periksa status kontrak, tanggal kontrak,
                                            dan status customer.

                                        </div>

                                    @else

                                        <div class="ccd-stock-hint">

                                            Stok tersedia.

                                            Pengiriman tambahan tetap dapat
                                            dilakukan sesuai kebutuhan customer.

                                        </div>

                                    @endif

                                    {{-- DETAIL SALDO PER GUDANG --}}

                                    <details class="ccd-warehouse-details">

                                        <summary>
                                            Lihat Rincian Stock per Gudang
                                        </summary>

                                        <div class="ccd-warehouse-grid">

                                            {{-- GUDANG CUSTOMER --}}

                                            <div>

                                                <h5 class="ccd-warehouse-heading">
                                                    Gudang Consignment Customer
                                                </h5>

                                                <div class="ccd-warehouse-list">

                                                    @forelse($customerStockRows as $warehouseRow)

                                                        <div class="ccd-warehouse-row">

                                                            <div>

                                                                <strong>

                                                                    {{ $warehouseRow['warehouse_code'] }}

                                                                    &mdash;

                                                                    {{ $warehouseRow['warehouse_name'] }}

                                                                </strong>

                                                                <small>

                                                                    {{ $warehouseRow['is_active']
                                                                        ? 'Aktif'
                                                                        : 'Nonaktif' }}

                                                                </small>

                                                            </div>

                                                            <span class="ccd-warehouse-qty
                                                                {{ $warehouseRow['quantity'] <= 0
                                                                    ? 'ccd-qty-danger'
                                                                    : 'ccd-qty-success' }}"
                                                            >

                                                                {{ $formatQty(
                                                                    $warehouseRow['quantity']
                                                                ) }}

                                                                {{ $unit }}

                                                            </span>

                                                        </div>

                                                    @empty

                                                        <div class="ccd-warehouse-empty">

                                                            Belum ada gudang
                                                            Consignment customer.

                                                        </div>

                                                    @endforelse

                                                </div>

                                                <div class="ccd-stock-hint">

                                                    Stok positif pada gudang
                                                    customer yang aktif:

                                                    <strong>

                                                        {{ $formatQty(
                                                            $activeCustomerStock
                                                        ) }}

                                                        {{ $unit }}

                                                    </strong>

                                                </div>

                                            </div>

                                            {{-- GUDANG WAF --}}

                                            <div>

                                                <h5 class="ccd-warehouse-heading">
                                                    Gudang Consignment WAF
                                                </h5>

                                                <div class="ccd-warehouse-list">

                                                    @forelse($wafStockRows as $warehouseRow)

                                                        <div class="ccd-warehouse-row">

                                                            <div>

                                                                <strong>

                                                                    {{ $warehouseRow['warehouse_code'] }}

                                                                    &mdash;

                                                                    {{ $warehouseRow['warehouse_name'] }}

                                                                </strong>

                                                                <small>
                                                                    Gudang WAF aktif
                                                                </small>

                                                            </div>

                                                            <span class="ccd-warehouse-qty
                                                                {{ $warehouseRow['quantity'] <= 0
                                                                    ? 'ccd-qty-danger'
                                                                    : 'ccd-qty-success' }}"
                                                            >

                                                                {{ $formatQty(
                                                                    $warehouseRow['quantity']
                                                                ) }}

                                                                {{ $unit }}

                                                            </span>

                                                        </div>

                                                    @empty

                                                        <div class="ccd-warehouse-empty">

                                                            Belum ada gudang
                                                            Consignment WAF aktif.

                                                        </div>

                                                    @endforelse

                                                </div>

                                                <div class="ccd-stock-hint">

                                                    Total stok tersedia:

                                                    <strong>

                                                        {{ $formatQty(
                                                            $wafStock
                                                        ) }}

                                                        {{ $unit }}

                                                    </strong>

                                                </div>

                                            </div>

                                        </div>

                                    </details>

                                @endif

                            </div>

                            {{-- TOMBOL AKSI ITEM --}}

                            @if($contract->isActive())

                                <div class="ccd-stock-card-actions">

                                    {{-- PENGIRIMAN ULANG --}}

                                    @if(auth()->user()->canAccess('labels.create'))

                                        @if(
                                            $canShip
                                            && \Illuminate\Support\Facades\Route::has(
                                                'labels.create'
                                            )
                                        )

                                            <a
                                                href="{{ route(
                                                    'labels.create',
                                                    [
                                                        'consignment_contract_item_id' => $item->id,
                                                        'product_id' => $item->product_id,
                                                        'customer_id' => $contract->customer_id,
                                                    ]
                                                ) }}"
                                                class="ccd-action-button"
                                                title="Buka Label Barcode untuk pengiriman Consignment"
                                            >
                                                Pengiriman Ulang
                                            </a>

                                        @else

                                            <button
                                                type="button"
                                                class="ccd-action-button"
                                                disabled
                                                title="Pengiriman belum tersedia. Periksa stok, kontrak, produk dan gudang."
                                            >
                                                Pengiriman Ulang
                                            </button>

                                        @endif

                                    @endif

                                    {{-- BUAT OUTSTANDING --}}

                                    @if(
                                        $canCreateOutstanding
                                        && \Illuminate\Support\Facades\Route::has(
                                            'outstanding-parts.create'
                                        )
                                    )

                                        <a
                                            href="{{ route(
                                                'outstanding-parts.create',
                                                [
                                                    'consignment_contract_item_id' => $item->id,
                                                ]
                                            ) }}"
                                            class="{{ $wafStock <= 0
                                                ? 'ccd-action-button'
                                                : 'ccd-action-outline' }}"
                                        >
                                            + Buat Outstanding
                                        </a>

                                    @endif

                                    {{-- LIHAT OUTSTANDING --}}

                                    @if(
                                        ($summary['outstanding_count'] ?? 0) > 0
                                    )

                                        <a
                                            href="#ccd-outstanding-parts"
                                            class="ccd-action-outline"
                                        >
                                            Lihat Outstanding
                                        </a>

                                    @endif

                                </div>

                            @endif

                        </article>

                    @empty

                        <div class="ccd-empty">

                            <span class="ccd-empty-title">
                                Belum ada item parts
                            </span>

                            <span class="ccd-empty-description">
                                Tambahkan item parts pada kontrak
                                untuk menampilkan ketersediaan stok.
                            </span>

                        </div>

                    @endforelse

                </div>

            </div>

            <div class="ccd-section-note">

                <strong>Catatan stok:</strong>

                Stok customer merupakan saldo aktual produk
                pada seluruh gudang Consignment milik customer
                yang tercatat, termasuk gudang nonaktif yang
                belum dihapus.

                Stok tersebut bukan alokasi eksklusif untuk
                satu kontrak dan dapat mencakup persediaan lama.

                Stok WAF tersedia dihitung dari saldo positif
                gudang Consignment WAF aktif dan belum
                merupakan reservasi untuk kontrak ini.

                Pembuatan Outstanding tidak mengubah saldo stok.

            </div>

        </section>

        {{--
        |--------------------------------------------------------------------------
        | 04. HISTORI PENGIRIMAN
        |--------------------------------------------------------------------------
        --}}

        <section class="ccd-section">

            <div class="ccd-section-header">

                <div>

                    <h3>
                        04. Histori Pengiriman Parts
                    </h3>

                    <p class="ccd-description">

                        Riwayat pengiriman barang
                        dari gudang PT WAF ke gudang pelanggan.

                    </p>

                </div>

            </div>

            <div class="ccd-table-wrap">

                <table class="ccd-table">

                    <thead>

                        <tr>

                            <th class="ccd-center">No</th>

                            <th>Tanggal</th>

                            <th>Item Parts</th>

                            <th>Gudang Asal</th>

                            <th>Gudang Tujuan</th>

                            <th class="ccd-right">Qty Dikirim</th>

                            <th>Referensi</th>

                            <th>Catatan</th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse($shipments as $row)

                            @php

                                $shipment = $row['shipment'];

                                $item = $row['item'];

                            @endphp

                            <tr>

                                <td class="ccd-center">
                                    {{ $loop->iteration }}
                                </td>

                                <td>

                                    {{ $shipment->shipment_date
                                        ?->format('d/m/Y') ?? '-' }}

                                </td>

                                <td>

                                    <strong>
                                        {{ $item->part_name }}
                                    </strong>

                                    <small>
                                        {{ $item->part_number }}
                                    </small>

                                </td>

                                <td>

                                    <strong>

                                        {{ $shipment->sourceWarehouse
                                            ?->name ?? '-' }}

                                    </strong>

                                    <small>

                                        {{ $shipment->sourceWarehouse
                                            ?->code ?? '-' }}

                                    </small>

                                </td>

                                <td>

                                    <strong>

                                        {{ $shipment->destinationWarehouse
                                            ?->name ?? '-' }}

                                    </strong>

                                    <small>

                                        {{ $shipment->destinationWarehouse
                                            ?->code ?? '-' }}

                                    </small>

                                </td>

                                <td class="ccd-right">

                                    <strong>

                                        {{ $formatQty(
                                            $shipment->quantity
                                        ) }}

                                        {{ $item->unit }}

                                    </strong>

                                </td>

                                <td>

                                    {{ $shipment->reference_number ?: '-' }}

                                    @if($shipment->delivery_order_id)

                                        <small>

                                            DO:

                                            {{ $shipment->deliveryOrder
                                                ?->number
                                                ?? $shipment->delivery_order_id }}

                                        </small>

                                    @endif

                                    @if($shipment->label_print_id)

                                        <small>

                                            Label ID:

                                            {{ $shipment->label_print_id }}

                                        </small>

                                    @endif

                                </td>

                                <td>
                                    {{ $shipment->notes ?: '-' }}
                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="8" class="ccd-empty">

                                    <span class="ccd-empty-title">
                                        Belum ada histori pengiriman
                                    </span>

                                    <span class="ccd-empty-description">

                                        Pengiriman yang terhubung dengan
                                        kontrak ini akan ditampilkan
                                        pada bagian ini.

                                    </span>

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </section>

        {{--
        |--------------------------------------------------------------------------
        | 05. HISTORI PENGGUNAAN PARTS
        |--------------------------------------------------------------------------
        --}}

        <section class="ccd-section">

            <div class="ccd-section-header">

                <div>

                    <h3>
                        05. Histori Penggunaan Parts
                    </h3>

                    <p class="ccd-description">

                        Berita Acara Pemakaian barang
                        yang diberikan oleh pelanggan.

                    </p>

                </div>

            </div>

            <div class="ccd-section-body">

                @forelse($usages as $usage)

                    <div class="ccd-usage-card">

                        <div class="ccd-usage-header">

                            <div>

                                <h4 class="ccd-usage-title">

                                    {{ $usage->reference_number
                                        ?: 'Berita Acara Pemakaian' }}

                                </h4>

                                <p class="ccd-usage-description">

                                    Tanggal Pemakaian:

                                    {{ $usage->usage_date
                                        ?->format('d/m/Y') ?? '-' }}

                                </p>

                                <p class="ccd-usage-description">

                                    Gudang:

                                    {{ $usage->warehouse?->name ?? '-' }}

                                </p>

                                <p class="ccd-usage-description">

                                    Jumlah jenis parts:

                                    {{ $usage->items->count() }}

                                </p>

                            </div>

                            @if(
                                $usage->document_path
                                && \Illuminate\Support\Facades\Route::has(
                                    'consignment-contracts.usages.download'
                                )
                            )

                                <a
                                    href="{{ route(
                                        'consignment-contracts.usages.download',
                                        [
                                            'contract' => $contract,
                                            'usage' => $usage,
                                        ]
                                    ) }}"
                                    class="ccd-document-button"
                                >
                                    Unduh Berita Acara
                                </a>

                            @endif

                        </div>

                        <div class="ccd-table-wrap">

                            <table class="ccd-table">

                                <thead>

                                    <tr>

                                        <th class="ccd-center">No</th>

                                        <th>Item Parts</th>

                                        <th>Customer No</th>

                                        <th>WAF No</th>

                                        <th class="ccd-right">
                                            Qty Terpakai
                                        </th>

                                        <th class="ccd-center">Unit</th>

                                    </tr>

                                </thead>

                                <tbody>

                                    @forelse($usage->items as $usageItem)

                                        <tr>

                                            <td class="ccd-center">
                                                {{ $loop->iteration }}
                                            </td>

                                            <td>

                                                <strong>

                                                    {{ $usageItem->contractItem
                                                        ?->part_name ?? '-' }}

                                                </strong>

                                            </td>

                                            <td>

                                                {{ $usageItem->contractItem
                                                    ?->customer_part_number ?? '-' }}

                                            </td>

                                            <td>

                                                {{ $usageItem->contractItem
                                                    ?->part_number ?? '-' }}

                                            </td>

                                            <td class="ccd-right ccd-qty-used">

                                                {{ $formatQty(
                                                    $usageItem->quantity
                                                ) }}

                                            </td>

                                            <td class="ccd-center">

                                                {{ $usageItem->contractItem
                                                    ?->unit ?? '-' }}

                                            </td>

                                        </tr>

                                    @empty

                                        <tr>

                                            <td colspan="6" class="ccd-empty">
                                                Belum ada detail pemakaian.
                                            </td>

                                        </tr>

                                    @endforelse

                                </tbody>

                            </table>

                        </div>

                        <div class="ccd-usage-footer">

                            <p>

                                <strong>Dokumen:</strong>

                                {{ $usage->document_name ?? '-' }}

                            </p>

                            <p>

                                <strong>Dicatat oleh:</strong>

                                {{ $usage->creator?->name ?? '-' }}

                            </p>

                            @if($usage->notes)

                                <p>

                                    <strong>Catatan:</strong>

                                    {{ $usage->notes }}

                                </p>

                            @endif

                        </div>

                    </div>

                @empty

                    <div class="ccd-empty">

                        <span class="ccd-empty-title">
                            Belum ada Berita Acara Pemakaian
                        </span>

                        <span class="ccd-empty-description">

                            Riwayat penggunaan parts pelanggan
                            akan ditampilkan pada bagian ini.

                        </span>

                    </div>

                @endforelse

            </div>

        </section>

        {{--
        |--------------------------------------------------------------------------
        | 06. OUTSTANDING PARTS
        |--------------------------------------------------------------------------
        --}}

        <section
            class="ccd-section"
            id="ccd-outstanding-parts"
        >

            <div class="ccd-section-header">

                <div>

                    <h3>
                        06. Outstanding Parts
                    </h3>

                    <p class="ccd-description">

                        Pemantauan kebutuhan barang pelanggan
                        yang belum dapat dipenuhi PT WAF.

                    </p>

                </div>

                @if(
                    \Illuminate\Support\Facades\Route::has(
                        'outstanding-parts.index'
                    )
                )

                    <a
                        href="{{ route(
                            'outstanding-parts.index',
                            [
                                'search' => $contract->contract_number,
                                'supply_type' => 'CONSIGNMENT',
                            ]
                        ) }}"
                        class="ccd-document-button"
                    >
                        Buka Outstanding Parts
                    </a>

                @endif

            </div>

            <div class="ccd-table-wrap">

                <table class="ccd-table">

                    <thead>

                        <tr>

                            <th class="ccd-center">No</th>

                            <th>Tanggal Permintaan</th>

                            <th>Item Parts</th>

                            <th class="ccd-right">Qty Requested</th>

                            <th class="ccd-right">Qty Supplied</th>

                            <th class="ccd-right">Sisa Outstanding</th>

                            <th>Status</th>

                            <th>Target Supply</th>

                            <th>Aksi</th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse($outstandingParts as $part)

                            @php

                                $requested =
                                    (float) $part->requested_quantity;

                                $supplied =
                                    (float) $part->supplied_quantity;

                                $remaining = max(
                                    0,
                                    $requested - $supplied
                                );

                                $fulfillmentStatus =
                                    $part->fulfillment_status;

                                $fulfillmentStatusClass =
                                    match ($fulfillmentStatus) {

                                        'COMPLETED' =>
                                            'ccd-status-active',

                                        'PARTIAL' =>
                                            'ccd-status-warning',

                                        'PENDING' =>
                                            'ccd-status-cancelled',

                                        default =>
                                            'ccd-status-unknown',

                                    };

                                $progress =
                                    $requested > 0

                                        ? min(
                                            100,
                                            max(
                                                0,
                                                ($supplied / $requested) * 100
                                            )
                                        )

                                        : 0;

                                $partUnit =
                                    $part->contractItem?->unit
                                        ?: '-';

                            @endphp

                            <tr>

                                <td class="ccd-center">
                                    {{ $loop->iteration }}
                                </td>

                                <td>

                                    {{ $part->request_date
                                        ?->format('d/m/Y') ?? '-' }}

                                    <small>
                                        #{{ $part->id }}
                                    </small>

                                </td>

                                <td>

                                    <strong>
                                        {{ $part->part_name }}
                                    </strong>

                                    <small>
                                        {{ $part->part_number }}
                                    </small>

                                </td>

                                <td class="ccd-right">

                                    {{ $formatQty($requested) }}

                                    <small>
                                        {{ $partUnit }}
                                    </small>

                                </td>

                                <td class="ccd-right">

                                    <span class="ccd-qty-success">
                                        {{ $formatQty($supplied) }}
                                    </span>

                                    <small>
                                        {{ $partUnit }}
                                    </small>

                                </td>

                                <td class="ccd-right
                                    {{ $remaining > 0
                                        ? 'ccd-qty-warning'
                                        : 'ccd-qty-success' }}"
                                >

                                    {{ $formatQty($remaining) }}

                                    <small>
                                        {{ $partUnit }}
                                    </small>

                                </td>

                                <td>

                                    <span class="ccd-status {{ $fulfillmentStatusClass }}">

                                        {{ $fulfillmentStatus }}

                                    </span>

                                    <div
                                        class="ccd-outstanding-progress"
                                        role="progressbar"
                                        aria-valuemin="0"
                                        aria-valuemax="100"
                                        aria-valuenow="{{ round($progress) }}"
                                        aria-label="Persentase pemenuhan"
                                    >

                                        <div
                                            class="ccd-outstanding-progress-bar"
                                            style="width:{{ $progress }}%;"
                                        ></div>

                                    </div>

                                    <small>

                                        {{ $formatQty(
                                            round($progress, 1)
                                        ) }}% terpenuhi

                                    </small>

                                </td>

                                <td>

                                    {{ $part->due_date
                                        ?->format('d/m/Y') ?? '-' }}

                                </td>

                                <td>

                                    @if(
                                        \Illuminate\Support\Facades\Route::has(
                                            'outstanding-parts.show'
                                        )
                                    )

                                        <a
                                            href="{{ route(
                                                'outstanding-parts.show',
                                                $part
                                            ) }}"
                                            class="ccd-document-button"
                                        >
                                            Detail
                                        </a>

                                    @else

                                        -

                                    @endif

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="9" class="ccd-empty">

                                    <span class="ccd-empty-title">
                                        Belum ada Outstanding Parts
                                    </span>

                                    <span class="ccd-empty-description">

                                        Apabila stok WAF tidak mencukupi
                                        kebutuhan pengiriman berikutnya,
                                        gunakan tombol + Outstanding
                                        pada Daftar Item Parts atau tombol
                                        Buat Outstanding pada bagian
                                        Ketersediaan Stock.

                                    </span>

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            <div class="ccd-section-note">

                Outstanding Parts yang terhubung dengan
                kontrak akan dipenuhi melalui histori
                pengiriman Consignment pada item yang sama.

                Sistem menggunakan urutan permintaan
                terlama terlebih dahulu.

                Pencatatan pemenuhan Outstanding tidak
                membuat transaksi stok tambahan.

            </div>

        </section>

        {{-- INFORMASI SISTEM --}}

        <div class="ccd-information">

            <strong>Informasi:</strong>

            Halaman ini menampilkan pencatatan kontrak,
            histori pengiriman, penggunaan parts,
            saldo aktual customer dan Outstanding Parts.

            Saldo aktual persediaan tetap mengikuti
            transaksi pada sistem Stock Consignment
            dan Master Stock.

            Pembuatan kontrak dan Outstanding Parts
            tidak mengubah saldo gudang.

            Pengiriman melalui Label Barcode
            memindahkan stok WAF ke customer.

            Penggunaan Parts berdasarkan Berita Acara
            mengurangi saldo stok customer.

            Pembuatan atau pencetakan ulang Delivery Order
            tidak mengubah saldo stok.

        </div>

        <div class="ccd-header-actions">

            <a
                href="{{ route('consignment-contracts.index') }}"
                class="button button-ghost"
            >
                Kembali ke Daftar Kontrak
            </a>

            <a
                href="{{ route(
                    'consignment-customer.index',
                    [
                        'customer_id' => $contract->customer_id,
                    ]
                ) }}"
                class="button button-ghost"
            >
                Lihat Stock Customer
            </a>

        </div>

    </div>

</div>

@endsection