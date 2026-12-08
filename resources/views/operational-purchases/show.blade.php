
@extends('layouts.app')

@section('title', 'Detail Pembelian ' . $purchase->document_number)
@section('eyebrow', 'PEMBELIAN & BIAYA')
@section('heading', 'Detail Pembelian Operasional')

@section('content')

@php
    /*
    |--------------------------------------------------------------------------
    | LOGO PT WAF UNTUK DOKUMEN PMB
    |--------------------------------------------------------------------------
    |
    | Menggunakan public/logo1.png yang sudah ada.
    | Logo hanya ditampilkan simbol WAF tanpa tulisan SPARE PARTS.
    | File gambar asli tidak diubah.
    |
    */

    $pmbLogoPath = public_path('logo1.png');

    $pmbLogoSrc = null;
    $pmbLogoOriginal = false;

    if (is_file($pmbLogoPath)) {

        $pmbLogoSrc = asset('logo1.png');
        $pmbLogoOriginal = true;

        if (
            function_exists('imagecreatefrompng') &&
            function_exists('imagecrop')
        ) {
            try {
                $sourceImage = imagecreatefrompng($pmbLogoPath);

                if ($sourceImage !== false) {

                    $imageWidth = imagesx($sourceImage);
                    $imageHeight = imagesy($sourceImage);

                    $cropArea = [
                        'x' => (int) round($imageWidth * (480 / 2800)),
                        'y' => (int) round($imageHeight * (260 / 2100)),
                        'width' => (int) round($imageWidth * (1780 / 2800)),
                        'height' => (int) round($imageHeight * (1170 / 2100)),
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
                            $pmbLogoSrc =
                                'data:image/png;base64,' .
                                base64_encode($croppedData);

                            $pmbLogoOriginal = false;
                        }

                        imagedestroy($croppedImage);
                    }

                    imagedestroy($sourceImage);
                }
            } catch (\Throwable $exception) {
                // Gunakan gambar asli jika proses crop gagal.
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | FORMAT ANGKA
    |--------------------------------------------------------------------------
    |
    | Nilai perhitungan tidak diubah.
    | Hanya format tampilan dokumen.
    |
    */

    $pmbFormatQty = static function ($value) {
        return rtrim(
            rtrim(
                number_format((float) $value, 4, '.', ''),
                '0'
            ),
            '.'
        );
    };

    $pmbFormatMoney = static function ($value) {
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
    | HALAMAN PMB
    |--------------------------------------------------------------------------
    */

    .pmb-page {
        display: grid;
        gap: 18px;
        min-width: 0;
    }

    /*
    |--------------------------------------------------------------------------
    | TOOLBAR
    |--------------------------------------------------------------------------
    */

    .pmb-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }

    .pmb-toolbar-buttons {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    /*
    |--------------------------------------------------------------------------
    | AREA PREVIEW
    |--------------------------------------------------------------------------
    */

    .pmb-paper-wrapper {
        width: 100%;
        min-width: 0;
        overflow-x: auto;
    }

    /*
    |--------------------------------------------------------------------------
    | LEMBAR A4
    |--------------------------------------------------------------------------
    */

    .pmb-paper {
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

    .pmb-paper * {
        box-sizing: border-box;
    }

    /*
    |--------------------------------------------------------------------------
    | HEADER PERUSAHAAN
    |--------------------------------------------------------------------------
    */

    .pmb-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 20px;
        width: 100%;
    }

    .pmb-company {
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

    .pmb-logo-frame {
        position: relative;
        width: 28mm;
        height: 19mm;
        padding: 0;
        margin: 0;
        overflow: hidden;
        flex: 0 0 28mm;
    }

    .pmb-logo-image {
        display: block;
        width: 28mm;
        max-width: 28mm;
        height: auto;
        margin: 0;
        padding: 0;
    }

    /*
    | Fallback bila PHP GD tidak tersedia.
    | Menyembunyikan tulisan SPARE PARTS melalui cropping visual.
    */

    .pmb-logo-image.is-original {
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

    .pmb-company-name {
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
    | IDENTITAS DOKUMEN
    |--------------------------------------------------------------------------
    */

    .pmb-meta {
        width: 46%;
        text-align: right;
        flex-shrink: 0;
    }

    .pmb-meta h2 {
        margin: 0 0 5mm;
        padding: 0;
        font-size: 16pt;
        font-weight: 800;
        line-height: 1.18;
        color: #111111;
        text-transform: uppercase;
    }

    .pmb-meta-label {
        display: block;
        margin-top: 2mm;
        font-size: 9pt;
        font-weight: 800;
        color: #111111;
    }

    .pmb-meta-value {
        display: block;
        margin-top: 0.8mm;
        font-size: 9pt;
        font-weight: 400;
        color: #111111;
    }

    /*
    |--------------------------------------------------------------------------
    | PENERIMA DOKUMEN
    |--------------------------------------------------------------------------
    */

    .pmb-to {
        margin-top: 7mm;
        margin-bottom: 24mm;
        min-height: 12mm;
        text-transform: uppercase;
    }

    .pmb-to-title {
        display: block;
        margin-bottom: 1.5mm;
        font-size: 9pt;
        font-weight: 400;
        color: #111111;
    }

    .pmb-to-company {
        font-size: 9pt;
        font-weight: 700;
        color: #111111;
        white-space: pre-line;
        overflow-wrap: break-word;
    }

    /*
    |--------------------------------------------------------------------------
    | TABEL PMB
    |--------------------------------------------------------------------------
    |
    | Header kuning.
    | Garis vertikal dan horizontal hitam.
    | Sel data putih.
    |
    */

    .pmb-table {
        width: 100%;
        border-collapse: collapse;
        border-spacing: 0;
        table-layout: fixed;
        margin: 0;
        font-size: 9pt;
    }

    .pmb-table thead th {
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

    .pmb-table tbody td {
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

    .pmb-table .left {
        text-align: left;
    }

    .pmb-table .right {
        text-align: right;
    }

    .pmb-table .nowrap {
        white-space: nowrap;
    }

    /*
    |--------------------------------------------------------------------------
    | WARNA TEKS SESUAI CONTOH PT WAF
    |--------------------------------------------------------------------------
    */

    .pmb-paper .pmb-red,
    .pmb-paper .pmb-table tbody td.pmb-red {
        color: #ee2424;
    }

    /*
    |--------------------------------------------------------------------------
    | TABEL KEBUTUHAN, KATEGORI, LOKASI
    |--------------------------------------------------------------------------
    */

    .pmb-information-table th:nth-child(1) {
        width: 30%;
    }

    .pmb-information-table th:nth-child(2) {
        width: 35%;
    }

    .pmb-information-table th:nth-child(3) {
        width: 35%;
    }

    .pmb-information-table tbody td {
        padding-top: 2mm;
        padding-bottom: 2mm;
        font-size: 10pt;
    }

    /*
    |--------------------------------------------------------------------------
    | TABEL ITEM PEMBELIAN
    |--------------------------------------------------------------------------
    */

    .pmb-item-table {
        margin-top: 3.5mm;
    }

    .pmb-item-table tbody td {
        min-height: 9mm;
        padding-top: 2.7mm;
        padding-bottom: 2.7mm;
    }

    /*
    |--------------------------------------------------------------------------
    | SUMMARY
    |--------------------------------------------------------------------------
    */

    .pmb-summary {
        display: grid;
        grid-template-columns: minmax(0, 61fr) minmax(0, 37fr);
        column-gap: 4%;
        align-items: start;
        margin-top: 12mm;
    }

    /*
    |--------------------------------------------------------------------------
    | KOTAK DESCRIPTION
    |--------------------------------------------------------------------------
    */

    .pmb-description-box {
        width: 100%;
        min-width: 0;
    }

    .pmb-description-heading {
        display: block;
        padding: 2.5mm 1mm;
        background: #ffc400;

        border: 1px solid #111111;

        color: #111111;
        font-size: 9pt;
        font-weight: 800;
        text-align: center;
    }

    .pmb-description-text {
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

    .pmb-summary-table {
        width: 100%;
        border-collapse: collapse;
        border-spacing: 0;
        table-layout: fixed;
        font-size: 9pt;
    }

    .pmb-summary-table td {
        padding: 2mm 1mm;
        border: 1px solid #111111;
        vertical-align: middle;
        line-height: 1.2;
    }

    .pmb-summary-table .label-cell {
        width: 70%;
        background: #ffc400;
        color: #111111;
        font-size: 8.5pt;
        font-weight: 800;
        text-align: left;
    }

    .pmb-summary-table .value-cell {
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
    | TANDA TANGAN
    |--------------------------------------------------------------------------
    */

    .pmb-signatures {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12mm;
        width: 100%;
        margin-top: auto;
        padding-top: 25mm;
        text-align: center;

        page-break-inside: avoid;
        break-inside: avoid;
    }

    .pmb-signature-heading {
        font-size: 9pt;
        font-weight: 800;
        color: #111111;
        white-space: nowrap;
    }

    .pmb-signature-space {
        height: 27mm;
    }

    .pmb-signature-line {
        width: 73%;
        max-width: 42mm;
        margin: 0 auto 1.5mm;
        border-top: 1px solid #111111;
    }

    .pmb-signature-name {
        min-height: 5mm;
        color: #111111;
        font-size: 9pt;
        overflow-wrap: anywhere;
    }

    /*
    |--------------------------------------------------------------------------
    | CATATAN DI LAYAR
    |--------------------------------------------------------------------------
    */

    .pmb-screen-note {
        max-width: 210mm;
        margin: 0 auto;
        color: #6b7280;
        font-size: 12px;
        line-height: 1.6;
    }

    /*
    |--------------------------------------------------------------------------
    | LAYAR KECIL
    |--------------------------------------------------------------------------
    |
    | Dokumen A4 tetap memiliki proporsi yang sesuai.
    | Pengguna dapat menggeser pratinjau secara horizontal.
    |
    */

    @media screen and (max-width: 820px) {
        .pmb-paper {
            margin: 0;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PENGATURAN CETAK A4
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
        | Sembunyikan elemen sistem yang tidak perlu dicetak.
        */

        .sidebar,
        .topbar,
        .pmb-toolbar,
        .pmb-screen-note,
        .toast-success {
            display: none !important;
        }

        /*
        | Netralisasi area layout aplikasi.
        */

        .app-shell,
        .main-area,
        .page-content,
        .pmb-page,
        .pmb-paper-wrapper {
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
        | Lembar dokumen tanpa shadow dan padding layar.
        */

        .pmb-paper {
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
        | Pertahankan warna kuning dan merah ketika dicetak.
        */

        .pmb-paper,
        .pmb-paper * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .pmb-table thead th,
        .pmb-description-heading,
        .pmb-summary-table .label-cell {
            background: #ffc400 !important;
            color: #111111 !important;
        }

        .pmb-paper .pmb-red,
        .pmb-paper .pmb-table tbody td.pmb-red {
            color: #ee2424 !important;
        }

        /*
        | Jangan memisahkan bagian tabel secara sembarangan.
        */

        .pmb-table thead {
            display: table-header-group;
        }

        .pmb-table tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .pmb-header,
        .pmb-summary,
        .pmb-signatures {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        /*
        | Tanda tangan tetap berada di bagian bawah
        | apabila konten dokumen tidak terlalu panjang.
        */

        .pmb-signatures {
            margin-top: auto !important;
        }

        a {
            color: inherit !important;
            text-decoration: none !important;
        }
    }
</style>

<div class="pmb-page">

    {{-- TOOLBAR - TIDAK IKUT DICETAK --}}
    <div class="pmb-toolbar">

        <a
            href="{{ route('operational-purchases.index') }}"
            class="button button-ghost"
        >
            &larr; Kembali ke Daftar Pembelian
        </a>

        <div class="pmb-toolbar-buttons">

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
    <div class="pmb-paper-wrapper">

        <article class="pmb-paper">

            {{--
            |--------------------------------------------------------------------------
            | HEADER DOKUMEN
            |--------------------------------------------------------------------------
            --}}

            <div class="pmb-header">

                {{-- LOGO DAN NAMA PERUSAHAAN --}}
                <div class="pmb-company">

                    @if($pmbLogoSrc)

                        <div class="pmb-logo-frame">

                            <img
                                src="{{ $pmbLogoSrc }}"
                                alt="Logo PT WAF"
                                class="pmb-logo-image {{ $pmbLogoOriginal ? 'is-original' : '' }}"
                            >

                        </div>

                    @endif

                    <div class="pmb-company-name">
                        PT.WAF<br>
                        INTERNASIONAL<br>
                        INDONESIA
                    </div>

                </div>

                {{-- JUDUL DAN IDENTITAS DOKUMEN --}}
                <div class="pmb-meta">

                    <h2>
                        PEMBELIAN<br>
                        OPRASIONAL
                    </h2>

                    <span class="pmb-meta-label">
                        DOC NO
                    </span>

                    <span class="pmb-meta-value">
                        {{ $purchase->document_number }}
                    </span>

                    <span class="pmb-meta-label">
                        DATE
                    </span>

                    <span class="pmb-meta-value">
                        {{ $purchase->document_date?->locale('id')->translatedFormat('d F Y') }}
                    </span>

                </div>

            </div>

            {{--
            |--------------------------------------------------------------------------
            | INFORMASI PENERIMA
            |--------------------------------------------------------------------------
            --}}

            <div class="pmb-to">

                <span class="pmb-to-title">
                    TO.
                </span>

                <div class="pmb-to-company">
                    {{ $purchase->recipient_name }}
                </div>

            </div>

            {{--
            |--------------------------------------------------------------------------
            | TABEL KEBUTUHAN, KATEGORI, LOKASI
            |--------------------------------------------------------------------------
            --}}

            <table class="pmb-table pmb-information-table">

                <thead>
                    <tr>
                        <th>KEBUTUHAN</th>
                        <th>KATAGORI</th>
                        <th>LOKASI</th>
                    </tr>
                </thead>

                <tbody>
                    <tr>

                        <td class="pmb-red">
                            {{ $purchase->need?->name ?? '-' }}
                        </td>

                        <td class="pmb-red">
                            {{ $purchase->category?->name ?? '-' }}
                        </td>

                        <td class="pmb-red">
                            {{ $purchase->location?->code ?? '-' }}
                        </td>

                    </tr>
                </tbody>

            </table>

            {{--
            |--------------------------------------------------------------------------
            | TABEL ITEM PEMBELIAN
            |--------------------------------------------------------------------------
            --}}

            <table class="pmb-table pmb-item-table">

                <colgroup>
                    <col style="width:6%">
                    <col style="width:28%">
                    <col style="width:10%">
                    <col style="width:9%">
                    <col style="width:15%">
                    <col style="width:17%">
                    <col style="width:15%">
                </colgroup>

                <thead>
                    <tr>
                        <th>ITEM</th>
                        <th>ITEM NAME</th>
                        <th>KODE</th>
                        <th>QTY</th>
                        <th>PRICE RP.</th>
                        <th>TOTAL RP.</th>
                        <th>REMARK</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($purchase->items as $item)

                        <tr>

                            <td class="pmb-red">
                                {{ $item->line_number }}
                            </td>

                            <td class="pmb-red">
                                {{ $item->item_name }}
                            </td>

                            <td class="pmb-red">
                                {{ $item->item_code }}
                            </td>

                            <td>
                                {{ $pmbFormatQty($item->quantity) }}
                            </td>

                            <td class="nowrap">
                                {{ $pmbFormatMoney($item->unit_price) }}
                            </td>

                            <td class="nowrap">
                                {{ $pmbFormatMoney($item->total_price) }}
                            </td>

                            <td>
                                {{ $item->remark ?: '-' }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7">
                                Tidak ada item pembelian.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

            {{--
            |--------------------------------------------------------------------------
            | DESCRIPTION DAN TOTAL PEMBELIAN
            |--------------------------------------------------------------------------
            --}}

            <div class="pmb-summary">

                {{-- DESCRIPTION --}}
                <div class="pmb-description-box">

                    <div class="pmb-description-heading">
                        DESCRIPTION
                    </div>

                    <div class="pmb-description-text">{{ $purchase->description }}</div>

                </div>

                {{-- TOTAL --}}
                <div>

                    <table class="pmb-summary-table">

                        <tbody>

                            <tr>
                                <td class="label-cell">
                                    TOTAL ITEM
                                </td>

                                <td class="value-cell">
                                    {{ number_format($purchase->total_items, 0, ',', '.') }}
                                </td>
                            </tr>

                            <tr>
                                <td class="label-cell">
                                    TOTAL QTY
                                </td>

                                <td class="value-cell">
                                    {{ $pmbFormatQty($purchase->total_quantity) }}
                                </td>
                            </tr>

                            <tr>
                                <td class="label-cell">
                                    GRAND TOTAL RP.
                                </td>

                                <td class="value-cell">
                                    {{ $pmbFormatMoney($purchase->grand_total) }}
                                </td>
                            </tr>

                        </tbody>

                    </table>

                </div>

            </div>

            {{--
            |--------------------------------------------------------------------------
            | AREA TANDA TANGAN
            |--------------------------------------------------------------------------
            --}}

            <div class="pmb-signatures">

                {{-- APPROVED BY --}}
                <div>

                    <div class="pmb-signature-heading">
                        APPROVED BY
                    </div>

                    <div class="pmb-signature-space"></div>

                    <div class="pmb-signature-line"></div>

                    <div class="pmb-signature-name">
                        {{ $purchase->approved_by }}
                    </div>

                </div>

                {{-- PREPARED BY --}}
                <div>

                    <div class="pmb-signature-heading">
                        PREPARED BY
                    </div>

                    <div class="pmb-signature-space"></div>

                    <div class="pmb-signature-line"></div>

                    <div class="pmb-signature-name">
                        {{ $purchase->prepared_by }}
                    </div>

                </div>

                {{-- RECEIVED BY --}}
                <div>

                    <div class="pmb-signature-heading">
                        RECEIVED BY
                    </div>

                    <div class="pmb-signature-space"></div>

                    <div class="pmb-signature-line"></div>

                    <div class="pmb-signature-name">
                        {{ $purchase->received_by }}
                    </div>

                </div>

            </div>

        </article>

    </div>

    {{-- CATATAN KHUSUS LAYAR --}}
    <p class="pmb-screen-note">
        Dokumen menggunakan ukuran A4 portrait.
        Klik Cetak / Simpan PDF untuk mencetak atau menyimpan
        dokumen pembelian operasional.
    </p>

</div>

@endsection
