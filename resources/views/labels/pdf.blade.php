<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">

    <style>

        /*
        |--------------------------------------------------------------------------
        | FONT LABEL PT WAF
        |--------------------------------------------------------------------------
        */

        @font-face {
            font-family: "Anton";
            font-style: normal;
            font-weight: 400;
            src: url("{{ str_replace('\\', '/', public_path('fonts/anton/Anton-Regular.ttf')) }}") format("truetype");
        }

        @font-face {
            font-family: "Anton";
            font-style: normal;
            font-weight: 700;
            src: url("{{ str_replace('\\', '/', public_path('fonts/anton/Anton-Regular.ttf')) }}") format("truetype");
        }

        /*
        |--------------------------------------------------------------------------
        | UKURAN PDF - 100 X 100 MM
        |--------------------------------------------------------------------------
        */

        @page {
            size: 100mm 100mm;
            margin: 0;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            width: 100mm;

            margin: 0;
            padding: 0;

            background: #ffffff;
            color: #111111;

            font-family: "Anton", "Arial Narrow", Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.1;
        }

        /*
        |--------------------------------------------------------------------------
        | HALAMAN LABEL
        |--------------------------------------------------------------------------
        */

        .sticker-page {
            position: relative;

            width: 100mm;
            height: 99mm;

            margin: 0;
            padding: 0;

            background: #ffffff;

            overflow: hidden;
        }

        .sticker-page + .sticker-page {
            page-break-before: always;
        }

        /*
        |--------------------------------------------------------------------------
        | BINGKAI LUAR
        |--------------------------------------------------------------------------
        */

        .sticker-body {
            position: absolute;

            top: 2.5mm;
            left: 2.5mm;

            width: 95mm;
            height: 95mm;

            margin: 0;
            padding: 0;

            border: 0.22mm solid #64727d;
            border-radius: 8mm;

            background: #ffffff;

            overflow: hidden;
        }

        /*
        |--------------------------------------------------------------------------
        | PANEL KONTEN
        |--------------------------------------------------------------------------
        */

        .sticker-panel {
            position: absolute;

            top: 6mm;
            left: 4.5mm;

            width: 85mm;
            height: 83mm;

            margin: 0;
            padding: 0;

            background: #ffffff;
        }

        /*
        |--------------------------------------------------------------------------
        | PENGATURAN TABEL DATA
        |--------------------------------------------------------------------------
        */

        .sticker-fields,
        .sticker-barcodes {
            width: 85mm;

            border-collapse: collapse;
            border-spacing: 0;

            table-layout: fixed;

            margin: 0;
            padding: 0;
        }

        /*
        |--------------------------------------------------------------------------
        | HEADER - PERBAIKAN LOGO
        |--------------------------------------------------------------------------
        |
        | Header tidak lagi menggunakan pembagian
        | kolom tabel untuk menentukan ukuran logo.
        |
        | Logo dan description memiliki posisi
        | masing-masing yang dikunci.
        |
        */

        .sticker-header {
            display: block !important;

            position: absolute;

            top: 0;
            left: 0;

            width: 85mm;
            height: 22mm;

            margin: 0;
            padding: 0;

            border: 0;

            background: transparent;
        }

        .sticker-header colgroup,
        .sticker-header col {
            display: none !important;
        }

        .sticker-header tbody,
        .sticker-header tr {
            display: block !important;

            width: 85mm;
            height: 22mm;

            margin: 0;
            padding: 0;

            border: 0;
        }

        /*
        |--------------------------------------------------------------------------
        | AREA LOGO - UKURAN TETAP 22 X 22 MM
        |--------------------------------------------------------------------------
        |
        | Kotak logo tidak lagi bergantung
        | pada lebar kolom tabel DomPDF.
        |
        */

        .sticker-logo {
            display: block !important;

            position: absolute !important;

            top: 0 !important;
            left: 0 !important;

            width: 22mm !important;
            height: 22mm !important;

            min-width: 22mm !important;
            max-width: 22mm !important;

            min-height: 22mm !important;
            max-height: 22mm !important;

            margin: 0 !important;
            padding: 0 !important;

            border: 0 !important;

            background: #000000 !important;
            color: #ffffff;

            text-align: center;

            overflow: hidden;
        }

        /*
        |--------------------------------------------------------------------------
        | GAMBAR LOGO
        |--------------------------------------------------------------------------
        |
        | Ukuran gambar disesuaikan dengan
        | kotak hitam berbentuk persegi.
        |
        */

        .sticker-logo-image,
        .sticker-logo img {
            display: block !important;

            position: absolute !important;

            top: 0 !important;
            left: 0 !important;

            width: 22mm !important;
            height: 22mm !important;

            max-width: 22mm !important;
            max-height: 22mm !important;

            margin: 0 !important;
            padding: 0 !important;

            border: 0 !important;
        }

        /*
        |--------------------------------------------------------------------------
        | LOGO FALLBACK
        |--------------------------------------------------------------------------
        */

        .sticker-logo strong,
        .sticker-logo small {
            display: block;
            color: #ffffff;
        }

        .sticker-logo strong {
            margin-top: 5mm;

            font-size: 12pt;
        }

        .sticker-logo small {
            font-size: 4pt;
        }

        /*
        |--------------------------------------------------------------------------
        | DESCRIPTION - POSISI DIKUNCI
        |--------------------------------------------------------------------------
        |
        | Logo        : 22 mm
        | Jarak       :  4 mm
        | Description : 59 mm
        |
        | Total       : 85 mm
        |
        */

        .sticker-description {
            display: block !important;

            position: absolute !important;

            top: 0 !important;
            left: 26mm !important;

            width: 59mm !important;
            height: 22mm !important;

            max-width: 59mm !important;

            margin: 0 !important;
            padding: 1mm 0 0 0 !important;

            border: 0;

            background: #ffffff;
            color: #111111;

            text-align: left;

            overflow: hidden;
        }

        .sticker-description-label {
            display: block;

            margin-bottom: 3.2mm;

            font-family: Helvetica, Arial, sans-serif;
            font-size: 8pt;
            font-weight: 700;

            line-height: 1.1;
            letter-spacing: .9pt;
        }

        .sticker-description strong {
            display: block;

            font-family: "Anton", "Arial Narrow", Arial, sans-serif;
            font-size: 20pt;
            font-weight: 700;

            line-height: 1;
            letter-spacing: .1pt;

            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sticker-description strong.is-long {
            font-size: 15pt;
        }

        /*
        |--------------------------------------------------------------------------
        | PENGATURAN DATA LABEL
        |--------------------------------------------------------------------------
        */

        .sticker-fields {
            position: absolute;

            left: 0;

            width: 85mm;

            border-top: .5mm dashed #222222;
        }

        .sticker-fields td {
            overflow: hidden;

            background: transparent;
            color: #111111;

            text-align: left;
            vertical-align: middle;
        }

        /*
        |--------------------------------------------------------------------------
        | JUDUL FIELD
        |--------------------------------------------------------------------------
        */

        .field-titles td {
            height: 5.5mm;

            padding: 1.5mm .8mm 0;

            font-family: Helvetica, Arial, sans-serif;
            font-size: 8pt;
            font-weight: 700;

            letter-spacing: .6pt;

            text-align: left;
            white-space: nowrap;
        }

        /*
        |--------------------------------------------------------------------------
        | NILAI FIELD
        |--------------------------------------------------------------------------
        */

        .field-values td {
            height: 11.2mm;

            padding: .2mm .8mm 1.5mm;

            border: 0;

            font-family: "Anton", "Arial Narrow", Arial, sans-serif;
            font-size: 18pt;
            font-weight: 700;

            line-height: 1.05;

            text-align: left;

            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .field-values td.value-po {
            font-size: 18pt;
        }

        /*
        |--------------------------------------------------------------------------
        | BAGIAN 2: CUSTOMER NO. DAN P.O NO.
        |--------------------------------------------------------------------------
        */

        .sticker-fields-top {
            position: absolute;

            top: 24.5mm;
            left: 0;

            width: 85mm;
            height: 20mm;

            margin: 0;
        }

        /*
        |--------------------------------------------------------------------------
        | BAGIAN 3: WAF NO. DAN QTY.
        |--------------------------------------------------------------------------
        */

        .sticker-fields-bottom {
            position: absolute;

            top: 44.5mm;
            left: 0;

            width: 85mm;
            height: 20mm;

            margin: 0;
        }

        /*
        |--------------------------------------------------------------------------
        | BAGIAN 4: SERTIFIKASI DAN QR
        |--------------------------------------------------------------------------
        */

        .sticker-barcodes {
            position: absolute;

            top: 64.5mm;
            left: 0;

            width: 85mm;
            height: 18.5mm;

            margin: 0;
            padding: 0;

            border-top: .5mm dashed #222222;

            background: #ffffff;
        }

        .sticker-barcodes td {
            height: 18.5mm;

            padding: 1mm .8mm 0;

            border: 0;

            background: #ffffff;

            text-align: left;
            vertical-align: top;
        }

        .sticker-barcodes td:last-child {
            text-align: right;
        }

        /*
        |--------------------------------------------------------------------------
        | TEKS SERTIFIKASI
        |--------------------------------------------------------------------------
        */

        .barcode-standard {
            width: 100%;

            margin: 0;
            padding: 0;

            font-family: Helvetica, Arial, sans-serif;
            font-size: 8pt;
            font-weight: 700;

            line-height: 1.15;
            letter-spacing: -.2pt;

            color: #111111;

            text-align: left;
        }

        .barcode-standard span {
            display: block;

            white-space: nowrap;
        }

        /*
        |--------------------------------------------------------------------------
        | QR CODE
        |--------------------------------------------------------------------------
        */

        .sticker-barcode-canvas {
            margin: 0;
            padding: 0;
        }

        .pdf-qr {
            display: inline-block;

            width: 17mm;
            height: 17mm;

            margin: 0;
            padding: 0;
        }

    </style>
</head>

<body>

    @foreach($pages as $index => $page)

        @php
            $label = $page['label'];

            $catalogQrDataUri =
                $page['catalogQrDataUri'];

            $logoDataUri =
                $page['logoDataUri'];
        @endphp

        @include('labels._label_pdf')

    @endforeach

</body>

</html>