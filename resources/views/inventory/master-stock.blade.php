@extends('layouts.app')

@section('title', $reportHeading)
@section('eyebrow', 'INVENTORY')
@section('heading', $reportHeading)

@section('content')

@php

    /*
    |--------------------------------------------------------------------------
    | LOGO PT WAF
    |--------------------------------------------------------------------------
    */

    $mstLogoPath = public_path('logo1.png');
    $mstLogoSrc = null;
    $mstLogoOriginal = false;

    if (is_file($mstLogoPath)) {

        $mstLogoSrc = asset('logo1.png');
        $mstLogoOriginal = true;

        if (
            function_exists('imagecreatefrompng') &&
            function_exists('imagecrop')
        ) {

            try {

                $source = imagecreatefrompng($mstLogoPath);

                if ($source !== false) {

                    $width = imagesx($source);
                    $height = imagesy($source);

                    $crop = imagecrop($source, [
                        'x' => (int) round($width * (480 / 2800)),
                        'y' => (int) round($height * (260 / 2100)),
                        'width' => (int) round($width * (1780 / 2800)),
                        'height' => (int) round($height * (1170 / 2100)),
                    ]);

                    if ($crop !== false) {

                        ob_start();

                        imagepng($crop);

                        $imageData = ob_get_clean();

                        if (
                            is_string($imageData) &&
                            $imageData !== ''
                        ) {

                            $mstLogoSrc =
                                'data:image/png;base64,' .
                                base64_encode($imageData);

                            $mstLogoOriginal = false;
                        }

                        imagedestroy($crop);
                    }

                    imagedestroy($source);
                }

            } catch (\Throwable $exception) {

                // Gunakan gambar asli jika crop gagal.
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | FORMAT QTY
    |--------------------------------------------------------------------------
    */

    $mstFormatQty = static function ($value) {

        $formatted = number_format(
            (float) $value,
            4,
            ',',
            '.'
        );

        return rtrim(
            rtrim($formatted, '0'),
            ','
        );
    };

    /*
    |--------------------------------------------------------------------------
    | TANGGAL LAPORAN
    |--------------------------------------------------------------------------
    */

    $mstDate = $reportDate
        ->copy()
        ->locale('id')
        ->translatedFormat('d F Y');

    /*
    |--------------------------------------------------------------------------
    | NOMOR DOKUMEN
    |--------------------------------------------------------------------------
    */

    $mstDocumentNumber = '-';

    /*
    |--------------------------------------------------------------------------
    | INFORMASI PERUSAHAAN
    |--------------------------------------------------------------------------
    */

    $mstCompanyName = $companyName
        ?? 'PT.WAF INTERNASIONAL INDONESIA';

    $mstCompanyAddress = $companyAddress ?? '';

    /*
    |--------------------------------------------------------------------------
    | INFORMASI JENIS LAPORAN
    |--------------------------------------------------------------------------
    */

    $mstReportDescription = match ($reportType) {

        'normal' =>
            'Rekap saldo stok terkini khusus gudang normal PT WAF Internasional Indonesia.',

        'consignment_waf' =>
            'Rekap saldo stok terkini khusus gudang Consignment WAF.',

        default =>
            'Rekap saldo stok terkini seluruh gudang PT WAF Internasional Indonesia.',
    };

@endphp

<style>

    /*
    |--------------------------------------------------------------------------
    | HALAMAN
    |--------------------------------------------------------------------------
    */

    .mst-page {
        display: grid;
        gap: 20px;
        min-width: 0;
    }

    .mst-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
    }

    .mst-toolbar h3 {
        margin: 0;
        font-size: 18px;
        font-weight: 700;
    }

    .mst-toolbar p {
        margin: 5px 0 0;
        color: #64748b;
        font-size: 13px;
    }

    .mst-toolbar-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER
    |--------------------------------------------------------------------------
    */

    .mst-filter-panel {
        padding: 22px;
    }

    .mst-filter-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        align-items: end;
    }

    .mst-field {
        display: flex;
        flex-direction: column;
        gap: 7px;
        min-width: 0;
    }

    .mst-field label {
        font-size: 13px;
        font-weight: 700;
        color: #334155;
    }

    .mst-field select {
        width: 100%;
        min-width: 0;
        padding: 11px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        background: #fff;
        color: #111827;
        font: inherit;
    }

    .mst-field select:disabled {
        background: #f1f5f9;
        color: #475569;
        cursor: not-allowed;
        opacity: 1;
    }

    .mst-filter-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        align-items: center;
    }

    .mst-checkbox {
        display: inline-flex;
        gap: 9px;
        align-items: center;
        margin-top: 17px;
        font-size: 13px;
        color: #475569;
        cursor: pointer;
    }

    .mst-checkbox input {
        width: 17px;
        height: 17px;
        accent-color: #eab308;
    }

    /*
    |--------------------------------------------------------------------------
    | RINGKASAN LAYAR
    |--------------------------------------------------------------------------
    */

    .mst-stat-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 12px;
    }

    .mst-stat {
        padding: 16px;
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        min-width: 0;
    }

    .mst-stat-label {
        font-size: 11px;
        color: #64748b;
        font-weight: 700;
        text-transform: uppercase;
        line-height: 1.5;
    }

    .mst-stat-value {
        margin-top: 8px;
        font-size: 21px;
        font-weight: 800;
        color: #0f172a;
        overflow-wrap: anywhere;
    }

    /*
    |--------------------------------------------------------------------------
    | KERTAS A4
    |--------------------------------------------------------------------------
    */

    .mst-paper-wrapper {
        width: 100%;
        min-width: 0;
        overflow-x: auto;
    }

    .mst-paper {
        width: 210mm;
        min-height: 297mm;

        margin: 0 auto;
        padding: 15mm 12mm 12mm;

        box-sizing: border-box;

        display: flex;
        flex-direction: column;

        background: #fff;
        color: #111;

        font-family: Arial, Helvetica, sans-serif;
        font-size: 10pt;
        line-height: 1.35;

        box-shadow: 0 4px 25px rgba(0, 0, 0, .08);
    }

    .mst-paper * {
        box-sizing: border-box;
    }

    /*
    |--------------------------------------------------------------------------
    | HEADER
    |--------------------------------------------------------------------------
    */

    .mst-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 20px;
    }

    .mst-company {
        display: flex;
        align-items: flex-start;
        gap: 2mm;
        flex: 1;
        min-width: 0;
    }

    .mst-logo-frame {
        position: relative;
        width: 28mm;
        height: 19mm;
        overflow: hidden;
        flex: 0 0 28mm;
    }

    .mst-logo-image {
        display: block;
        width: 28mm;
        max-width: 28mm;
        height: auto;
    }

    .mst-logo-image.is-original {
        position: relative;
        width: 44mm;
        max-width: none;
        left: -7.5mm;
        top: -4.1mm;
    }

    .mst-company-name {
        margin: 0;
        font-size: 14pt;
        font-weight: 800;
        line-height: 1.08;
        text-transform: uppercase;
        color: #111;
    }

    .mst-document-meta {
        width: 46%;
        flex-shrink: 0;
        text-align: right;
    }

    .mst-document-meta h2 {
        margin: 0 0 5mm;
        font-size: 14pt;
        font-weight: 800;
        line-height: 1.15;
        white-space: nowrap;
        text-align: right;
    }

    /*
    | Judul SCN lebih panjang.
    | Penyesuaian hanya berlaku untuk laporan Consignment.
    */

    .mst-paper-consignment .mst-document-meta h2 {
        white-space: normal;
    }

    .mst-meta-label {
        display: block;
        margin-top: 2mm;
        font-size: 9pt;
        font-weight: 800;
    }

    .mst-meta-value {
        display: block;
        margin-top: .8mm;
        font-size: 9pt;
        overflow-wrap: anywhere;
    }

    .mst-meta-location {
        color: #ee2424;
        font-weight: 500;
        text-transform: uppercase;
    }

    /*
    |--------------------------------------------------------------------------
    | TO / PENERIMA
    |--------------------------------------------------------------------------
    */

    .mst-recipient {
        margin-top: 7mm;
        margin-bottom: 9mm;
        min-height: 16mm;
        text-transform: uppercase;
    }

    .mst-recipient-title {
        display: block;
        margin-bottom: 1.5mm;
        font-size: 9pt;
    }

    .mst-recipient-name {
        display: block;
        font-size: 10pt;
        font-weight: 700;
        color: #ee2424;
    }

    .mst-recipient-address {
        display: block;
        margin-top: 1mm;
        font-size: 9pt;
        font-weight: 400;
        line-height: 1.45;
        color: #ee2424;
        white-space: pre-line;
        overflow-wrap: anywhere;
    }

    /*
    |--------------------------------------------------------------------------
    | TABEL MASTER STOCK
    |--------------------------------------------------------------------------
    */

    .mst-document-table {
        width: 100%;
        border-collapse: collapse;
        border-spacing: 0;
        table-layout: fixed;
        font-size: 9pt;
    }

    .mst-document-table th {
        padding: 3mm 1mm;
        border: 1px solid #111;
        background: #ffc400;
        color: #111;
        font-size: 9pt;
        font-weight: 800;
        text-align: center;
        vertical-align: middle;
    }

    .mst-document-table td {
        padding: 2.8mm 1.5mm;
        border: 1px solid #111;
        background: #fff;
        color: #111;
        text-align: center;
        vertical-align: middle;
        overflow-wrap: anywhere;
    }

    .mst-document-table .mst-red {
        color: #ee2424;
    }

    .mst-document-table .mst-left {
        text-align: left;
    }

    .mst-document-table .mst-empty {
        padding: 8mm 2mm;
        color: #64748b;
        font-style: italic;
    }

    /*
    |--------------------------------------------------------------------------
    | DESCRIPTION DAN TOTAL
    |--------------------------------------------------------------------------
    */

    .mst-summary {
        display: grid;
        grid-template-columns:
            minmax(0, 61fr)
            minmax(0, 37fr);

        column-gap: 4%;
        align-items: start;
        margin-top: 12mm;
    }

    .mst-description-heading {
        padding: 2.5mm 1mm;
        background: #ffc400;
        border: 1px solid #111;
        font-size: 9pt;
        font-weight: 800;
        text-align: center;
    }

    .mst-description-content {
        min-height: 10mm;
        padding: 2mm;
        background: #fff;
        border: 1px solid #111;
        border-top: 0;
        font-size: 9pt;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    .mst-summary-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        font-size: 9pt;
    }

    .mst-summary-table td {
        padding: 2mm 1mm;
        border: 1px solid #111;
        vertical-align: middle;
    }

    .mst-summary-label {
        width: 57%;
        background: #ffc400;
        color: #111;
        font-size: 8.5pt;
        font-weight: 800;
        text-align: left;
    }

    .mst-summary-value {
        width: 43%;
        background: #fff;
        text-align: center;
        font-size: 9pt;
    }

    /*
    |--------------------------------------------------------------------------
    | TANDA TANGAN
    |--------------------------------------------------------------------------
    */

    .mst-signatures {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12mm;

        width: 100%;
        margin-top: auto;
        padding-top: 25mm;

        text-align: center;

        break-inside: avoid;
        page-break-inside: avoid;
    }

    .mst-signature-title {
        font-size: 9pt;
        font-weight: 800;
        white-space: nowrap;
    }

    .mst-signature-space {
        height: 27mm;
    }

    .mst-signature-line {
        width: 73%;
        max-width: 42mm;
        margin: 0 auto 1.5mm;
        border-top: 1px solid #111;
    }

    .mst-signature-name {
        min-height: 5mm;
        font-size: 9pt;
    }

    .mst-screen-note {
        max-width: 210mm;
        margin: 0 auto;
        color: #64748b;
        font-size: 12px;
        line-height: 1.6;
    }

    /*
    |--------------------------------------------------------------------------
    | TOMBOL CETAK
    |--------------------------------------------------------------------------
    */

    #mstPrintButton:disabled {
        opacity: .65;
        cursor: wait;
    }

    /*
    |--------------------------------------------------------------------------
    | RESPONSIVE
    |--------------------------------------------------------------------------
    */

    @media screen and (max-width: 1050px) {

        .mst-stat-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media screen and (max-width: 800px) {

        .mst-filter-grid {
            grid-template-columns: 1fr;
        }

        .mst-paper {
            margin: 0;
        }
    }

    @media screen and (max-width: 560px) {

        .mst-stat-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    /*
    |--------------------------------------------------------------------------
    | CETAK A4
    |--------------------------------------------------------------------------
    */

    @page {
        size: A4 portrait;
        margin: 12mm;
    }

    @media print {

        html,
        body {
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
        }

        /*
        | Sembunyikan bagian aplikasi.
        */

        .sidebar,
        .topbar,
        .mst-toolbar,
        .mst-filter-panel,
        .mst-stat-grid,
        .mst-screen-note,
        .toast-success {
            display: none !important;
        }

        /*
        | Reset pembungkus halaman.
        */

        .app-shell,
        .main-area,
        .page-content,
        .mst-page,
        .mst-paper-wrapper {
            display: block !important;

            width: 100% !important;
            min-width: 0 !important;
            max-width: none !important;

            height: auto !important;
            min-height: 0 !important;

            margin: 0 !important;
            padding: 0 !important;

            overflow: visible !important;
            background: #fff !important;
        }

        /*
        | Kertas cetak.
        */

        .mst-paper {
            display: flex !important;
            flex-direction: column !important;

            width: 100% !important;
            min-width: 0 !important;
            max-width: none !important;
            min-height: 273mm !important;

            margin: 0 !important;
            padding: 3mm 0 0 !important;

            border: 0 !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            background: #fff !important;
        }

        /*
        | Pertahankan warna dokumen.
        */

        .mst-paper,
        .mst-paper * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .mst-document-table th,
        .mst-description-heading,
        .mst-summary-label {
            background: #ffc400 !important;
        }

        .mst-summary-label {
            color: #111 !important;
        }

        .mst-document-table .mst-red,
        .mst-recipient-name,
        .mst-recipient-address,
        .mst-meta-location {
            color: #ee2424 !important;
        }

        /*
        | Pengaturan pemisahan halaman.
        */

        .mst-document-table thead {
            display: table-header-group;
        }

        .mst-document-table tr,
        .mst-header,
        .mst-summary,
        .mst-signatures {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .mst-signatures {
            margin-top: auto !important;
        }
    }

</style>

<div class="mst-page">

    {{--
    |--------------------------------------------------------------------------
    | TOOLBAR
    |--------------------------------------------------------------------------
    --}}

    <div class="mst-toolbar">

        <div>

            <h3>Laporan {{ $reportHeading }}</h3>

            <p>

                {{ $mstReportDescription }}

            </p>

        </div>

        <div class="mst-toolbar-actions">

            <button
                type="button"
                id="mstPrintButton"
                class="button button-primary"
            >

                Cetak / Simpan PDF

            </button>

        </div>

    </div>

    {{--
    |--------------------------------------------------------------------------
    | FILTER LAPORAN PERSEDIAAN
    |--------------------------------------------------------------------------
    --}}

    <section class="panel mst-filter-panel">

        <form
            method="GET"
            action="{{ route('master-stock.index') }}"
        >

            {{-- PERTAHANKAN JENIS LAPORAN --}}

            <input
                type="hidden"
                name="report"
                value="{{ $reportType }}"
            >

            <div class="mst-filter-grid">

                {{-- JENIS GUDANG --}}

                <div class="mst-field">

                    <label for="mst_warehouse_type">

                        Jenis Gudang

                    </label>

                    <select
                        id="mst_warehouse_type"
                        name="warehouse_type"
                        @disabled($reportType !== 'all')
                    >

                        @if($reportType === 'all')

                            <option value="">

                                Semua Jenis Gudang

                            </option>

                        @endif

                        @foreach($warehouseTypes as $type => $label)

                            <option
                                value="{{ $type }}"
                                @selected($selectedType === $type)
                            >

                                {{ $label }}

                            </option>

                        @endforeach

                    </select>

                </div>

                {{-- LOKASI GUDANG --}}

                <div class="mst-field">

                    <label for="mst_warehouse_id">

                        Lokasi Gudang

                    </label>

                    <select
                        id="mst_warehouse_id"
                        name="warehouse_id"
                    >

                        <option value="">

                            Semua Lokasi

                        </option>

                        @foreach($warehouses as $warehouse)

                            <option
                                value="{{ $warehouse->id }}"
                                @selected(
                                    (string)$selectedWarehouseId
                                    === (string)$warehouse->id
                                )
                            >

                                {{ $warehouse->code }}
                                -
                                {{ $warehouse->name }}

                            </option>

                        @endforeach

                    </select>

                </div>

                {{-- TOMBOL FILTER --}}

                <div class="mst-field">

                    <label>

                        &nbsp;

                    </label>

                    <div class="mst-filter-actions">

                        <button
                            type="submit"
                            class="button button-primary"
                        >

                            Terapkan Filter

                        </button>

                        <a
                            href="{{ route('master-stock.index', $reportType === 'all' ? [] : ['report' => $reportType]) }}"
                            class="button button-ghost"
                        >

                            Reset

                        </a>

                    </div>

                </div>

            </div>

            {{-- TAMPILKAN SALDO NOL --}}

            <label class="mst-checkbox">

                <input
                    type="checkbox"
                    name="include_zero"
                    value="1"
                    @checked($includeZero)
                >

                Tampilkan juga produk dengan saldo stok nol

            </label>

        </form>

    </section>

    {{--
    |--------------------------------------------------------------------------
    | RINGKASAN DATA STOK
    |--------------------------------------------------------------------------
    --}}

    <div class="mst-stat-grid">

        <div class="mst-stat">

            <div class="mst-stat-label">

                Total Item

            </div>

            <div class="mst-stat-value">

                {{ number_format($totalItems, 0, ',', '.') }}

            </div>

        </div>

        <div class="mst-stat">

            <div class="mst-stat-label">

                Total Qty

            </div>

            <div class="mst-stat-value">

                {{ $mstFormatQty($totalQuantity) }}

            </div>

        </div>

        <div class="mst-stat">

            <div class="mst-stat-label">

                Stok Normal

            </div>

            <div class="mst-stat-value">

                {{ $mstFormatQty($totalNormal) }}

            </div>

        </div>

        <div class="mst-stat">

            <div class="mst-stat-label">

                Consignment WAF

            </div>

            <div class="mst-stat-value">

                {{ $mstFormatQty($totalConsignmentWaf) }}

            </div>

        </div>

        <div class="mst-stat">

            <div class="mst-stat-label">

                Consignment Customer

            </div>

            <div class="mst-stat-value">

                {{ $mstFormatQty($totalConsignmentCustomer) }}

            </div>

        </div>

    </div>

    {{--
    |--------------------------------------------------------------------------
    | PREVIEW DOKUMEN CETAK
    |--------------------------------------------------------------------------
    --}}

    <div class="mst-paper-wrapper">

        <article
            id="mstPrintableDocument"
            class="mst-paper {{ $showCustomerNo ? 'mst-paper-consignment' : '' }}"
        >

            {{--
            |--------------------------------------------------------------------------
            | HEADER
            |--------------------------------------------------------------------------
            --}}

            <div class="mst-header">

                {{-- LOGO DAN PERUSAHAAN --}}

                <div class="mst-company">

                    @if($mstLogoSrc)

                        <div class="mst-logo-frame">

                            <img
                                src="{{ $mstLogoSrc }}"
                                alt="Logo PT WAF"
                                class="mst-logo-image {{ $mstLogoOriginal ? 'is-original' : '' }}"
                            >

                        </div>

                    @endif

                    <div class="mst-company-name">

                        PT.WAF<br>
                        INTERNASIONAL<br>
                        INDONESIA

                    </div>

                </div>

                {{-- IDENTITAS LAPORAN --}}

                <div class="mst-document-meta">

                    <h2>

                        {{ $reportTitle }}

                    </h2>

                    <span class="mst-meta-label">

                        DOC NO

                    </span>

                    <span
                        id="mstDocumentNumber"
                        class="mst-meta-value"
                    >

                        {{ $mstDocumentNumber }}

                    </span>

                    <span class="mst-meta-label">

                        STOCK LOKASI

                    </span>

                    <span class="mst-meta-value mst-meta-location">

                        {{ $stockLocation }}

                    </span>

                    <span class="mst-meta-label">

                        DATE

                    </span>

                    <span
                        id="mstReportDate"
                        class="mst-meta-value"
                    >

                        {{ $mstDate }}

                    </span>

                </div>

            </div>

            {{--
            |--------------------------------------------------------------------------
            | TUJUAN DOKUMEN
            |--------------------------------------------------------------------------
            --}}

            <div class="mst-recipient">

                <span class="mst-recipient-title">

                    TO.

                </span>

                <span class="mst-recipient-name">

                    {{ $mstCompanyName }}

                </span>

                @if($mstCompanyAddress !== '')

                    <span class="mst-recipient-address">{{ $mstCompanyAddress }}</span>

                @endif

            </div>

            {{--
            |--------------------------------------------------------------------------
            | TABEL LAPORAN PERSEDIAAN
            |--------------------------------------------------------------------------
            |
            | Master Stock dan Stock Normal:
            | ITEM, ITEM NAME, WAF NO, QTY, UNIT
            |
            | Stock Consignment:
            | ITEM, ITEM NAME, CUSTOMER NO, WAF NO, QTY, UNIT
            |--------------------------------------------------------------------------
            --}}

            <table class="mst-document-table">

                <colgroup>

                    @if($showCustomerNo)

                        <col style="width:8%">
                        <col style="width:35%">
                        <col style="width:18%">
                        <col style="width:17%">
                        <col style="width:12%">
                        <col style="width:10%">

                    @else

                        <col style="width:8%">
                        <col style="width:49%">
                        <col style="width:20%">
                        <col style="width:12%">
                        <col style="width:11%">

                    @endif

                </colgroup>

                <thead>

                    <tr>

                        <th>ITEM</th>

                        <th>ITEM NAME</th>

                        @if($showCustomerNo)

                            <th>CUSTOMER NO</th>

                        @endif

                        <th>WAF NO</th>

                        <th>QTY</th>

                        <th>UNIT</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($stockItems as $item)

                        <tr>

                            <td class="mst-red">

                                {{ $loop->iteration }}

                            </td>

                            <td class="mst-red">

                                {{ $item->item_name }}

                            </td>

                            @if($showCustomerNo)

                                <td class="mst-red">

                                    {{ $item->customer_no ?: '-' }}

                                </td>

                            @endif

                            <td class="mst-red">

                                {{ $item->waf_no ?: '-' }}

                            </td>

                            <td>

                                {{ $mstFormatQty($item->quantity) }}

                            </td>

                            <td>

                                {{ $item->unit ?: '-' }}

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td
                                colspan="{{ $showCustomerNo ? 6 : 5 }}"
                                class="mst-empty"
                            >

                                Tidak ada saldo stok untuk filter
                                yang dipilih.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

            {{--
            |--------------------------------------------------------------------------
            | DESCRIPTION DAN TOTAL
            |--------------------------------------------------------------------------
            --}}

            <div class="mst-summary">

                {{-- DESCRIPTION --}}

                <div>

                    <div class="mst-description-heading">

                        DESCRIPTION

                    </div>

                    <div class="mst-description-content"></div>

                </div>

                {{-- REKAP --}}

                <div>

                    <table class="mst-summary-table">

                        <tbody>

                            <tr>

                                <td class="mst-summary-label">

                                    TOTAL ITEM

                                </td>

                                <td class="mst-summary-value">

                                    {{ number_format(
                                        $totalItems,
                                        0,
                                        ',',
                                        '.'
                                    ) }}

                                </td>

                            </tr>

                            <tr>

                                <td class="mst-summary-label">

                                    TOTAL QTY

                                </td>

                                <td class="mst-summary-value">

                                    {{ $mstFormatQty($totalQuantity) }}

                                </td>

                            </tr>

                        </tbody>

                    </table>

                </div>

            </div>

            {{--
            |--------------------------------------------------------------------------
            | TANDA TANGAN
            |--------------------------------------------------------------------------
            --}}

            <div class="mst-signatures">

                {{-- APPROVED BY --}}

                <div>

                    <div class="mst-signature-title">

                        APPROVED BY

                    </div>

                    <div class="mst-signature-space"></div>

                    <div class="mst-signature-line"></div>

                    <div class="mst-signature-name"></div>

                </div>

                {{-- PREPARED BY --}}

                <div>

                    <div class="mst-signature-title">

                        PREPARED BY

                    </div>

                    <div class="mst-signature-space"></div>

                    <div class="mst-signature-line"></div>

                    <div class="mst-signature-name"></div>

                </div>

                {{-- RECEIVED BY --}}

                <div>

                    <div class="mst-signature-title">

                        RECEIVED BY

                    </div>

                    <div class="mst-signature-space"></div>

                    <div class="mst-signature-line"></div>

                    <div class="mst-signature-name"></div>

                </div>

            </div>

        </article>

    </div>

    <p class="mst-screen-note">

        Laporan menggunakan saldo stok terkini dari database.
        Data pada laporan mengikuti jenis laporan dan filter
        gudang yang dipilih.
        Nomor dokumen {{ $reportHeading }} diterbitkan
        saat tombol Cetak / Simpan PDF ditekan.

    </p>

</div>

{{--
|--------------------------------------------------------------------------
| JAVASCRIPT CETAK LAPORAN PERSEDIAAN
|--------------------------------------------------------------------------
|
| Nomor diterbitkan ketika tombol cetak ditekan.
| Refresh halaman tidak menghasilkan nomor baru.
| Cetak ulang pada halaman yang sama menggunakan
| nomor yang sudah diterbitkan.
|
| Jenis nomor:
| all             = MST
| normal          = STN
| consignment_waf = SCN
|
--}}

<script>

    document.addEventListener('DOMContentLoaded', function () {

        const printButton =
            document.getElementById('mstPrintButton');

        const documentNumber =
            document.getElementById('mstDocumentNumber');

        const reportDate =
            document.getElementById('mstReportDate');

        const reportType = @json($reportType);

        let issuedNumber = null;
        let isProcessing = false;

        if (!printButton || !documentNumber || !reportDate) {

            return;
        }

        printButton.addEventListener('click', async function () {

            /*
            |--------------------------------------------------------------------------
            | CEGAH DOUBLE CLICK
            |--------------------------------------------------------------------------
            */

            if (isProcessing) {

                return;
            }

            /*
            |--------------------------------------------------------------------------
            | CETAK ULANG DENGAN NOMOR SAMA
            |--------------------------------------------------------------------------
            */

            if (issuedNumber) {

                window.print();

                return;
            }

            /*
            |--------------------------------------------------------------------------
            | PROSES PENERBITAN NOMOR
            |--------------------------------------------------------------------------
            */

            isProcessing = true;

            printButton.disabled = true;

            const originalText =
                printButton.textContent.trim();

            printButton.textContent =
                'Menyiapkan Dokumen...';

            try {

                const response = await fetch(
                    @json(route('master-stock.issue-number')),
                    {
                        method: 'POST',

                        credentials: 'same-origin',

                        headers: {

                            'Accept': 'application/json',

                            'Content-Type': 'application/json',

                            'X-CSRF-TOKEN': @json(csrf_token())
                        },

                        body: JSON.stringify({
                            report: reportType
                        })
                    }
                );

                if (!response.ok) {

                    throw new Error(
                        'Gagal menerbitkan nomor dokumen.'
                    );
                }

                const data = await response.json();

                if (!data.document_number) {

                    throw new Error(
                        'Nomor dokumen tidak ditemukan.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | VALIDASI JENIS LAPORAN
                |--------------------------------------------------------------------------
                */

                if (data.report_type !== reportType) {

                    throw new Error(
                        'Jenis nomor dokumen tidak sesuai dengan laporan.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | TAMPILKAN NOMOR DOKUMEN
                |--------------------------------------------------------------------------
                */

                issuedNumber = data.document_number;

                documentNumber.textContent =
                    issuedNumber;

                if (data.report_date) {

                    reportDate.textContent =
                        data.report_date;
                }

                /*
                |--------------------------------------------------------------------------
                | CETAK DOKUMEN
                |--------------------------------------------------------------------------
                */

                window.print();

            } catch (error) {

                console.error(error);

                alert(
                    error.message ||
                    'Terjadi kesalahan saat menyiapkan dokumen.'
                );

            } finally {

                isProcessing = false;

                printButton.disabled = false;

                printButton.textContent =
                    originalText;
            }

        });

    });

</script>

@endsection