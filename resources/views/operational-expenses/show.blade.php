
@extends('layouts.app')

@section('title', 'Detail Biaya ' . $expense->document_number)
@section('eyebrow', 'PEMBELIAN & BIAYA')
@section('heading', 'Detail Biaya Oprsional')

@section('content')

@php
    /*
    |--------------------------------------------------------------------------
    | LOGO PT WAF UNTUK DOKUMEN BIO
    |--------------------------------------------------------------------------
    */

    $bioLogoPath = public_path('logo1.png');

    $bioLogoSrc = null;
    $bioLogoOriginal = false;

    if (is_file($bioLogoPath)) {

        $bioLogoSrc = asset('logo1.png');
        $bioLogoOriginal = true;

        if (
            function_exists('imagecreatefrompng') &&
            function_exists('imagecrop')
        ) {
            try {

                $sourceImage = imagecreatefrompng($bioLogoPath);

                if ($sourceImage !== false) {

                    $imageWidth = imagesx($sourceImage);
                    $imageHeight = imagesy($sourceImage);

                    $cropArea = [
                        'x' => (int) round(
                            $imageWidth * (480 / 2800)
                        ),

                        'y' => (int) round(
                            $imageHeight * (260 / 2100)
                        ),

                        'width' => (int) round(
                            $imageWidth * (1780 / 2800)
                        ),

                        'height' => (int) round(
                            $imageHeight * (1170 / 2100)
                        ),
                    ];

                    $croppedImage = imagecrop(
                        $sourceImage,
                        $cropArea
                    );

                    if ($croppedImage !== false) {

                        ob_start();

                        imagepng($croppedImage);

                        $croppedData = ob_get_clean();

                        if (
                            is_string($croppedData) &&
                            $croppedData !== ''
                        ) {

                            $bioLogoSrc =
                                'data:image/png;base64,' .
                                base64_encode($croppedData);

                            $bioLogoOriginal = false;
                        }

                        imagedestroy($croppedImage);
                    }

                    imagedestroy($sourceImage);
                }

            } catch (\Throwable $exception) {
                // Gunakan logo asli jika crop gagal.
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | FORMAT ANGKA RUPIAH
    |--------------------------------------------------------------------------
    */

    $bioFormatMoney = static function ($value) {

        $amount = (float) $value;

        $decimalPlaces = abs($amount - round($amount)) < 0.00001
            ? 0
            : 2;

        return number_format(
            $amount,
            $decimalPlaces,
            ',',
            '.'
        );
    };
@endphp

<style>

    /*
    |--------------------------------------------------------------------------
    | HALAMAN DETAIL BIO
    |--------------------------------------------------------------------------
    */

    .bio-detail-page {
        display: grid;
        gap: 20px;
        min-width: 0;
    }

    /*
    |--------------------------------------------------------------------------
    | NAVIGASI MODUL
    |--------------------------------------------------------------------------
    */

    .bio-detail-tabs {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        padding: 6px;
        background: #f3f4f6;
        border-radius: 12px;
    }

    .bio-detail-tab {
        padding: 11px 14px;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        color: #374151;
    }

    .bio-detail-tab.active {
        background: #ffffff;
        color: #111827;
        box-shadow: 0 1px 4px rgba(0, 0, 0, .08);
    }

    /*
    |--------------------------------------------------------------------------
    | TOOLBAR
    |--------------------------------------------------------------------------
    */

    .bio-detail-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .bio-detail-toolbar-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    /*
    |--------------------------------------------------------------------------
    | AREA PREVIEW
    |--------------------------------------------------------------------------
    */

    .bio-paper-wrapper {
        width: 100%;
        min-width: 0;
        overflow-x: auto;
    }

    /*
    |--------------------------------------------------------------------------
    | KERTAS A4
    |--------------------------------------------------------------------------
    */

    .bio-paper {
        width: 210mm;
        min-height: 297mm;

        margin: 0 auto;
        padding: 15mm 12mm 12mm;

        box-sizing: border-box;

        display: flex;
        flex-direction: column;

        background: #ffffff;
        color: #111111;

        font-family: Arial, Helvetica, sans-serif;
        font-size: 10pt;
        line-height: 1.35;

        box-shadow: 0 4px 25px rgba(0, 0, 0, .08);
    }

    .bio-paper * {
        box-sizing: border-box;
    }

    /*
    |--------------------------------------------------------------------------
    | HEADER DOKUMEN
    |--------------------------------------------------------------------------
    */

    .bio-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 20px;
        width: 100%;
    }

    /*
    |--------------------------------------------------------------------------
    | IDENTITAS PERUSAHAAN
    |--------------------------------------------------------------------------
    */

    .bio-company {
        display: flex;
        align-items: flex-start;
        gap: 2mm;

        flex: 1;
        min-width: 0;
    }

    /*
    |--------------------------------------------------------------------------
    | LOGO WAF
    |--------------------------------------------------------------------------
    */

    .bio-logo-frame {
        position: relative;

        width: 28mm;
        height: 19mm;

        margin: 0;
        padding: 0;

        overflow: hidden;
        flex: 0 0 28mm;
    }

    .bio-logo-image {
        display: block;

        width: 28mm;
        max-width: 28mm;
        height: auto;

        margin: 0;
        padding: 0;
    }

    .bio-logo-image.is-original {
        position: relative;

        width: 44mm;
        max-width: none;
        height: auto;

        left: -7.5mm;
        top: -4.1mm;
    }

    /*
    |--------------------------------------------------------------------------
    | NAMA PERUSAHAAN
    |--------------------------------------------------------------------------
    */

    .bio-company-name {
        margin: 0;
        padding: 0;

        font-family: Arial, Helvetica, sans-serif;
        font-size: 14pt;
        font-weight: 800;
        line-height: 1.08;

        color: #111111;
        text-transform: uppercase;
    }

    /*
    |--------------------------------------------------------------------------
    | JUDUL DAN IDENTITAS DOKUMEN
    |--------------------------------------------------------------------------
    |
    | REVISI:
    | BIAYA OPRASIONAL menjadi satu baris.
    | Ukuran font 14pt agar sesuai referensi.
    |--------------------------------------------------------------------------
    */

    .bio-document-meta {
        width: 46%;
        text-align: right;
        flex-shrink: 0;
    }

    .bio-document-meta h2 {
        margin: 0 0 5mm;
        padding: 0;

        font-family: Arial, Helvetica, sans-serif;
        font-size: 14pt;
        font-weight: 800;
        line-height: 1.15;

        color: #111111;
        text-transform: uppercase;
        text-align: right;
        white-space: nowrap;
    }

    .bio-meta-label {
        display: block;
        margin-top: 2mm;

        color: #111111;

        font-size: 9pt;
        font-weight: 800;
    }

    .bio-meta-value {
        display: block;
        margin-top: .8mm;

        color: #111111;

        font-size: 9pt;
        font-weight: 400;
    }

    /*
    |--------------------------------------------------------------------------
    | PENERIMA DOKUMEN
    |--------------------------------------------------------------------------
    */

    .bio-recipient {
        margin-top: 7mm;
        margin-bottom: 24mm;
        min-height: 12mm;

        text-transform: uppercase;
    }

    .bio-recipient-title {
        display: block;
        margin-bottom: 1.5mm;

        color: #111111;

        font-size: 9pt;
        font-weight: 400;
    }

    .bio-recipient-name {
        display: block;

        color: #111111;

        font-size: 9pt;
        font-weight: 700;

        white-space: pre-line;
        overflow-wrap: break-word;
    }

    /*
    |--------------------------------------------------------------------------
    | TABEL BIO
    |--------------------------------------------------------------------------
    */

    .bio-document-table {
        width: 100%;

        border-collapse: collapse;
        border-spacing: 0;
        table-layout: fixed;

        margin: 0;

        font-size: 9pt;
    }

    .bio-document-table thead th {
        padding: 3mm 1mm;

        background: #ffc400;
        color: #111111;

        border: 1px solid #111111;

        font-size: 9pt;
        font-weight: 800;
        line-height: 1.2;

        text-align: center;
        vertical-align: middle;
    }

    .bio-document-table tbody td {
        padding: 2.6mm 1mm;

        background: #ffffff;
        color: #111111;

        border: 1px solid #111111;

        font-size: 9pt;
        line-height: 1.3;

        text-align: center;
        vertical-align: middle;

        overflow-wrap: anywhere;
    }

    .bio-document-table .align-left {
        text-align: left;
    }

    .bio-document-table .align-right {
        text-align: right;
    }

    .bio-document-table .nowrap {
        white-space: nowrap;
    }

    /*
    |--------------------------------------------------------------------------
    | WARNA DATA
    |--------------------------------------------------------------------------
    */

    .bio-paper .bio-red,
    .bio-paper .bio-document-table tbody td.bio-red {
        color: #ee2424;
    }

    /*
    |--------------------------------------------------------------------------
    | TABEL KEBUTUHAN, KATEGORI, LOKASI
    |--------------------------------------------------------------------------
    */

    .bio-information-table th:nth-child(1) {
        width: 30%;
    }

    .bio-information-table th:nth-child(2) {
        width: 35%;
    }

    .bio-information-table th:nth-child(3) {
        width: 35%;
    }

    .bio-information-table tbody td {
        padding-top: 2mm;
        padding-bottom: 2mm;

        font-size: 10pt;
    }

    /*
    |--------------------------------------------------------------------------
    | TABEL ITEM BIAYA
    |--------------------------------------------------------------------------
    */

    .bio-detail-items {
        margin-top: 3.5mm;
    }

    .bio-detail-items tbody td {
        padding-top: 2.7mm;
        padding-bottom: 2.7mm;
    }

    /*
    |--------------------------------------------------------------------------
    | DESCRIPTION DAN TOTAL
    |--------------------------------------------------------------------------
    */

    .bio-summary-layout {
        display: grid;

        grid-template-columns:
            minmax(0, 61fr)
            minmax(0, 37fr);

        column-gap: 4%;

        align-items: start;
        margin-top: 12mm;
    }

    /*
    |--------------------------------------------------------------------------
    | KOTAK DESCRIPTION
    |--------------------------------------------------------------------------
    */

    .bio-description-box {
        width: 100%;
        min-width: 0;
    }

    .bio-description-heading {
        display: block;

        padding: 2.5mm 1mm;

        background: #ffc400;
        color: #111111;

        border: 1px solid #111111;

        font-size: 9pt;
        font-weight: 800;
        text-align: center;
    }

    .bio-description-content {
        display: block;

        min-height: 10mm;

        margin: 0;
        padding: 2mm;

        background: #ffffff;
        color: #111111;

        border: 1px solid #111111;
        border-top: none;

        font-size: 9pt;
        line-height: 1.4;

        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    /*
    |--------------------------------------------------------------------------
    | TABEL TOTAL
    |--------------------------------------------------------------------------
    */

    .bio-summary-table {
        width: 100%;

        border-collapse: collapse;
        border-spacing: 0;
        table-layout: fixed;

        font-size: 9pt;
    }

    .bio-summary-table td {
        padding: 2mm 1mm;

        border: 1px solid #111111;

        vertical-align: middle;
        line-height: 1.2;
    }

    .bio-summary-table .bio-summary-label {
        width: 70%;

        background: #ffc400;
        color: #111111;

        font-size: 8.5pt;
        font-weight: 800;
        text-align: left;
    }

    .bio-summary-table .bio-summary-value {
        width: 30%;

        background: #ffffff;
        color: #111111;

        font-size: 9pt;
        font-weight: 400;
        text-align: center;

        overflow-wrap: anywhere;
    }

    /*
    |--------------------------------------------------------------------------
    | AREA TANDA TANGAN
    |--------------------------------------------------------------------------
    */

    .bio-signatures {
        display: grid;

        grid-template-columns:
            repeat(3, minmax(0, 1fr));

        gap: 12mm;

        width: 100%;

        margin-top: auto;
        padding-top: 25mm;

        text-align: center;

        page-break-inside: avoid;
        break-inside: avoid;
    }

    .bio-signature-heading {
        font-size: 9pt;
        font-weight: 800;

        color: #111111;

        white-space: nowrap;
    }

    .bio-signature-space {
        height: 27mm;
    }

    .bio-signature-line {
        width: 73%;
        max-width: 42mm;

        margin: 0 auto 1.5mm;

        border-top: 1px solid #111111;
    }

    .bio-signature-name {
        min-height: 5mm;

        font-size: 9pt;
        color: #111111;

        overflow-wrap: anywhere;
    }

    /*
    |--------------------------------------------------------------------------
    | CATATAN HALAMAN
    |--------------------------------------------------------------------------
    */

    .bio-detail-note {
        max-width: 210mm;
        margin: 0 auto;

        color: #6b7280;

        font-size: 12px;
        line-height: 1.6;
    }

    /*
    |--------------------------------------------------------------------------
    | RESPONSIVE
    |--------------------------------------------------------------------------
    */

    @media screen and (max-width: 820px) {

        .bio-paper {
            margin: 0;
        }

        .bio-detail-tabs {
            gap: 6px;
        }

        .bio-detail-tab {
            font-size: 12px;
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
            width: 100% !important;
            height: auto !important;

            margin: 0 !important;
            padding: 0 !important;

            background: #ffffff !important;
        }

        /*
        |--------------------------------------------------------------------------
        | SEMBUNYIKAN NAVIGASI SAAT CETAK
        |--------------------------------------------------------------------------
        */

        .sidebar,
        .topbar,
        .bio-detail-tabs,
        .bio-detail-toolbar,
        .bio-detail-note,
        .toast-success {
            display: none !important;
        }

        /*
        |--------------------------------------------------------------------------
        | NETRALISASI LAYOUT APLIKASI
        |--------------------------------------------------------------------------
        */

        .app-shell,
        .main-area,
        .page-content,
        .bio-detail-page,
        .bio-paper-wrapper {
            display: block !important;

            width: 100% !important;
            min-width: 0 !important;
            max-width: none !important;

            height: auto !important;
            min-height: 0 !important;

            margin: 0 !important;
            padding: 0 !important;

            overflow: visible !important;
            background: #ffffff !important;
        }

        /*
        |--------------------------------------------------------------------------
        | KERTAS DOKUMEN
        |--------------------------------------------------------------------------
        */

        .bio-paper {
            display: flex !important;
            flex-direction: column !important;

            width: 100% !important;
            min-width: 0 !important;
            max-width: none !important;

            min-height: 273mm !important;

            margin: 0 !important;
            padding: 3mm 0 0 !important;

            background: #ffffff !important;
            color: #111111 !important;

            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
        }

        /*
        |--------------------------------------------------------------------------
        | PERTAHANKAN WARNA SAAT CETAK
        |--------------------------------------------------------------------------
        */

        .bio-paper,
        .bio-paper * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .bio-document-table thead th,
        .bio-description-heading,
        .bio-summary-table .bio-summary-label {
            background: #ffc400 !important;
            color: #111111 !important;
        }

        .bio-paper .bio-red,
        .bio-paper .bio-document-table tbody td.bio-red {
            color: #ee2424 !important;
        }

        /*
        |--------------------------------------------------------------------------
        | PENGATURAN TABEL
        |--------------------------------------------------------------------------
        */

        .bio-document-table thead {
            display: table-header-group;
        }

        .bio-document-table tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .bio-header,
        .bio-summary-layout,
        .bio-signatures {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        /*
        |--------------------------------------------------------------------------
        | TANDA TANGAN
        |--------------------------------------------------------------------------
        */

        .bio-signatures {
            margin-top: auto !important;
        }

        a {
            color: inherit !important;
            text-decoration: none !important;
        }
    }

</style>

<div class="bio-detail-page">

    {{-- NAVIGASI MODUL --}}
    <nav class="bio-detail-tabs">

        <a
            class="bio-detail-tab"
            href="{{ route('operational-masters.index') }}"
        >
            Data Tempat, Lokasi, Item DLL
        </a>

        <a
            class="bio-detail-tab"
            href="{{ route('operational-purchases.index') }}"
        >
            Pembelian Kebutuhan Oprasional
        </a>

        <a
            class="bio-detail-tab active"
            href="{{ route('operational-expenses.index') }}"
        >
            Biaya Oprsional
        </a>

    </nav>

    {{-- TOOLBAR --}}
    <div class="bio-detail-toolbar">

        <a
            class="button button-ghost"
            href="{{ route('operational-expenses.index') }}"
        >
            &larr; Kembali ke Daftar Biaya
        </a>

        <div class="bio-detail-toolbar-actions">

            <button
                type="button"
                class="button button-primary"
                onclick="window.print()"
            >
                Cetak / Simpan PDF
            </button>

        </div>

    </div>

    {{-- PREVIEW DOKUMEN A4 --}}
    <div class="bio-paper-wrapper">

        <article
            id="bioPrintableDocument"
            class="bio-paper"
        >

            {{-- HEADER DOKUMEN --}}
            <div class="bio-header">

                {{-- LOGO DAN NAMA PERUSAHAAN --}}
                <div class="bio-company">

                    @if($bioLogoSrc)

                        <div class="bio-logo-frame">

                            <img
                                src="{{ $bioLogoSrc }}"
                                alt="Logo PT WAF"
                                class="bio-logo-image {{ $bioLogoOriginal ? 'is-original' : '' }}"
                            >

                        </div>

                    @endif

                    <div class="bio-company-name">
                        PT.WAF<br>
                        INTERNASIONAL<br>
                        INDONESIA
                    </div>

                </div>

                {{-- JUDUL DAN IDENTITAS DOKUMEN --}}
                <div class="bio-document-meta">

                    {{-- REVISI: JUDUL SATU BARIS --}}
                    <h2>BIAYA OPRASIONAL</h2>

                    <span class="bio-meta-label">
                        DOC NO
                    </span>

                    <span class="bio-meta-value">
                        {{ $expense->document_number }}
                    </span>

                    <span class="bio-meta-label">
                        DATE
                    </span>

                    <span class="bio-meta-value">
                        {{ $expense->document_date?->locale('id')->translatedFormat('d F Y') }}
                    </span>

                </div>

            </div>

            {{-- INFORMASI PENERIMA --}}
            <div class="bio-recipient">

                <span class="bio-recipient-title">
                    TO.
                </span>

                <span class="bio-recipient-name">
                    {{ $expense->recipient_name }}
                </span>

            </div>

            {{-- TABEL KEBUTUHAN, KATEGORI, LOKASI --}}
            <table class="bio-document-table bio-information-table">

                <thead>
                    <tr>
                        <th>KEBUTUHAN</th>
                        <th>KATAGORI</th>
                        <th>LOKASI</th>
                    </tr>
                </thead>

                <tbody>
                    <tr>

                        <td>
                            {{ $expense->need?->name ?? '-' }}
                        </td>

                        <td>
                            {{ $expense->category?->name ?? '-' }}
                        </td>

                        <td>
                            {{ $expense->location?->code ?? '-' }}
                        </td>

                    </tr>
                </tbody>

            </table>

            {{-- TABEL RINCIAN BIAYA --}}
            <table class="bio-document-table bio-detail-items">

                <colgroup>
                    <col style="width:8%">
                    <col style="width:37%">
                    <col style="width:18%">
                    <col style="width:19%">
                    <col style="width:18%">
                </colgroup>

                <thead>
                    <tr>
                        <th>ITEM</th>
                        <th>ITEM NAME</th>
                        <th>BIAYA RP.</th>
                        <th>TOTAL RP.</th>
                        <th>REMARK</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($expense->items as $item)

                        <tr>

                            <td>
                                {{ $item->line_number }}
                            </td>

                            <td class="bio-red">
                                {{ $item->item_name }}
                            </td>

                            <td>
                                {{ $bioFormatMoney($item->expense_amount) }}
                            </td>

                            <td>
                                {{ $bioFormatMoney($item->total_amount) }}
                            </td>

                            <td>
                                {{ $item->remark ?: '-' }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="5">
                                Tidak ada rincian biaya.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

            {{-- DESCRIPTION DAN GRAND TOTAL --}}
            <div class="bio-summary-layout">

                {{-- DESCRIPTION --}}
                <div class="bio-description-box">

                    <div class="bio-description-heading">
                        DESCRIPTION
                    </div>

                    <div class="bio-description-content">{{ $expense->description ?? '' }}</div>

                </div>

                {{-- TOTAL --}}
                <div>

                    <table class="bio-summary-table">

                        <tbody>

                            <tr>

                                <td class="bio-summary-label">
                                    TOTAL ITEM
                                </td>

                                <td class="bio-summary-value">
                                    {{ number_format(
                                        $expense->total_items,
                                        0,
                                        ',',
                                        '.'
                                    ) }}
                                </td>

                            </tr>

                            <tr>

                                <td class="bio-summary-label">
                                    GRAND TOTAL RP.
                                </td>

                                <td class="bio-summary-value">
                                    {{ $bioFormatMoney($expense->grand_total) }}
                                </td>

                            </tr>

                        </tbody>

                    </table>

                </div>

            </div>

            {{-- AREA TANDA TANGAN --}}
            <div class="bio-signatures">

                {{-- APPROVED BY --}}
                <div>

                    <div class="bio-signature-heading">
                        APPROVED BY
                    </div>

                    <div class="bio-signature-space"></div>

                    <div class="bio-signature-line"></div>

                    <div class="bio-signature-name">
                        {{ $expense->approved_by ?: '' }}
                    </div>

                </div>

                {{-- PREPARED BY --}}
                <div>

                    <div class="bio-signature-heading">
                        PREPARED BY
                    </div>

                    <div class="bio-signature-space"></div>

                    <div class="bio-signature-line"></div>

                    <div class="bio-signature-name">
                        {{ $expense->prepared_by ?: '' }}
                    </div>

                </div>

                {{-- RECEIVED BY --}}
                <div>

                    <div class="bio-signature-heading">
                        RECEIVED BY
                    </div>

                    <div class="bio-signature-space"></div>

                    <div class="bio-signature-line"></div>

                    <div class="bio-signature-name">
                        {{ $expense->received_by ?: '' }}
                    </div>

                </div>

            </div>

        </article>

    </div>

    {{-- CATATAN KHUSUS LAYAR --}}
    <p class="bio-detail-note">
        Dokumen menggunakan ukuran A4 portrait.
        Klik Cetak / Simpan PDF untuk mencetak atau
        menyimpan dokumen biaya operasional.
    </p>

</div>

@endsection
