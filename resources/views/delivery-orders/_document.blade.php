
@php
    /*
    |--------------------------------------------------------------------------
    | DATA DELIVERY ORDER
    |--------------------------------------------------------------------------
    | Sumber data dan perhitungan tetap mengikuti sistem sebelumnya.
    */

    $totalQuantity = $deliveryOrder->items->sum(
        fn ($item) => (float) $item->quantity
    );

    $weights = $deliveryOrder->items
        ->pluck('weight')
        ->filter(fn ($weight) => ! is_null($weight));

    $totalWeight = $weights->isNotEmpty()
        ? $weights->sum(fn ($weight) => (float) $weight)
        : null;

    $number = fn ($value) => rtrim(
        rtrim(number_format((float) $value, 4, '.', ''), '0'),
        '.'
    );

    /*
    |--------------------------------------------------------------------------
    | LOGO WAF KHUSUS PDF DELIVERY ORDER
    |--------------------------------------------------------------------------
    |
    | Logo diambil dari logo1.png.
    | Bagian tulisan SPARE PARTS disembunyikan.
    | Tidak mengubah file logo asli.
    |
    */

    $wafLogoPath = public_path('logo1.png');

    $documentLogoDataUri = $logoDataUri ?? null;

    $logoCropApplied = false;
    $logoUsesOriginalImage = false;

    if (is_file($wafLogoPath)) {

        if (
            function_exists('imagecreatefrompng') &&
            function_exists('imagecrop')
        ) {
            try {
                $sourceImage = imagecreatefrompng($wafLogoPath);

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

                        $croppedImageData = ob_get_clean();

                        if (
                            is_string($croppedImageData) &&
                            $croppedImageData !== ''
                        ) {
                            $documentLogoDataUri =
                                'data:image/png;base64,' .
                                base64_encode($croppedImageData);

                            $logoCropApplied = true;
                        }

                        imagedestroy($croppedImage);
                    }

                    imagedestroy($sourceImage);
                }

            } catch (\Throwable $exception) {
                $logoCropApplied = false;
            }
        }

        if (! $logoCropApplied) {
            $documentLogoDataUri =
                'data:image/png;base64,' .
                base64_encode(file_get_contents($wafLogoPath));

            $logoUsesOriginalImage = true;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | JENIS DELIVERY ORDER
    |--------------------------------------------------------------------------
    | Tidak mengubah data atau menebak jenis transaksi.
    */

    $documentType = trim((string) (
        data_get($deliveryOrder, 'do_type')
        ?? data_get($deliveryOrder, 'order_type')
        ?? ''
    ));
@endphp

@once
<style>

    /*
    |--------------------------------------------------------------------------
    | DELIVERY ORDER - DESAIN PT WAF
    |--------------------------------------------------------------------------
    */

    .do-page.do-waf {
        width: 100%;
        color: #111111;
        background: #ffffff;
        font-family: Helvetica, Arial, sans-serif;
        font-size: 9pt;
        line-height: 1.35;
        overflow: visible;
        page-break-inside: auto;
    }

    .do-page.do-waf * {
        box-sizing: border-box;
    }

    /*
    |--------------------------------------------------------------------------
    | HEADER DOKUMEN
    |--------------------------------------------------------------------------
    */

    .do-page.do-waf .do-header {
        width: 100%;
        margin-top: 3mm;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .do-page.do-waf .do-brand {
        width: 55%;
        padding: 0;
        vertical-align: top;
    }

    /*
    |--------------------------------------------------------------------------
    | REVISI - POSISI LOGO DAN NAMA PERUSAHAAN
    |--------------------------------------------------------------------------
    |
    | Menggunakan lebar otomatis agar tulisan
    | berada lebih dekat dengan logo WAF.
    |
    */

    .do-page.do-waf .do-brand-inner {
        width: auto;
        border-collapse: collapse;
        table-layout: auto;
    }

    /*
    |--------------------------------------------------------------------------
    | LOGO WAF
    |--------------------------------------------------------------------------
    */

    .do-page.do-waf .do-logo-cell {
        width: 28mm;
        padding: 0;
        text-align: left;
        vertical-align: top;
    }

    .do-page.do-waf .do-logo-frame {
        position: relative;
        width: 28mm;
        height: 19mm;
        margin: 0;
        padding: 0;
        overflow: hidden;
    }

    .do-page.do-waf .do-logo-image {
        display: block;
        width: 28mm;
        max-width: 28mm;
        max-height: none;
        height: auto;
        margin: 0;
        padding: 0;
    }

    /*
    | Fallback apabila gambar belum dipotong oleh PHP.
    */

    .do-page.do-waf .do-logo-image.is-original {
        position: relative;
        left: -8mm;
        top: -4.4mm;
        width: 45mm;
        max-width: none;
        max-height: none;
        height: auto;
    }

    /*
    |--------------------------------------------------------------------------
    | NAMA PERUSAHAAN - LEBIH RAPAT DENGAN LOGO
    |--------------------------------------------------------------------------
    */

    .do-page.do-waf .do-name-cell {
        width: auto;
        padding: 0 0 0 2mm;
        vertical-align: top;
        text-align: left;
    }

    .do-page.do-waf .do-company-name {
        display: block;
        margin: 0;
        padding: 0;
        color: #111111;
        font-family: Helvetica, Arial, sans-serif;
        font-size: 13pt;
        font-weight: 700;
        line-height: 1.1;
        text-align: left;
    }

    /*
    |--------------------------------------------------------------------------
    | JUDUL DELIVERY ORDER
    |--------------------------------------------------------------------------
    */

    .do-page.do-waf .do-title {
        width: 45%;
        padding: 0;
        text-align: right;
        vertical-align: top;
    }

    .do-page.do-waf .do-title h1 {
        margin: 0 0 5mm;
        padding: 0;
        color: #111111;
        font-family: Helvetica, Arial, sans-serif;
        font-size: 17pt;
        font-weight: 700;
        line-height: 1.1;
    }

    .do-page.do-waf .do-title strong {
        display: block;
        margin-top: 2mm;
        font-size: 9pt;
        font-weight: 700;
    }

    .do-page.do-waf .do-title span {
        display: block;
        margin-top: .5mm;
        font-size: 9pt;
    }

    /*
    |--------------------------------------------------------------------------
    | ALAMAT TO DAN SITE
    |--------------------------------------------------------------------------
    */

    .do-page.do-waf .do-addresses {
        width: 100%;
        margin-top: 7mm;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .do-page.do-waf .do-addresses td {
        width: 50%;
        padding: 0;
        font-size: 9pt;
        line-height: 1.55;
        vertical-align: top;
    }

    .do-page.do-waf .do-addresses td:last-child {
        text-align: right;
    }

    .do-page.do-waf .do-address-label {
        display: block;
        margin-bottom: 1mm;
        color: #111111;
        font-weight: 400;
    }

    .do-page.do-waf .do-address-value {
        display: block;
        color: #000000;
        font-weight: 700;
        overflow-wrap: break-word;
    }

    .do-page.do-waf .do-address-detail {
        margin-top: 0;
        color: #000000;
        font-size: 9pt;
        line-height: 1.5;
        overflow-wrap: break-word;
    }

    /*
    |--------------------------------------------------------------------------
    | TABEL INFORMASI PENGIRIMAN DAN ITEM
    |--------------------------------------------------------------------------
    */

    .do-page.do-waf .do-shipping,
    .do-page.do-waf .do-items {
        width: 100%;
        border-collapse: collapse;
        border-spacing: 0;
        table-layout: fixed;
    }

    .do-page.do-waf .do-shipping {
        margin-top: 8mm;
    }

    .do-page.do-waf .do-items {
        margin-top: 6mm;
    }

    .do-page.do-waf .do-shipping th,
    .do-page.do-waf .do-items th {
        padding: 3mm 1mm;
        background: #ffc400;
        color: #111111;
        border: .3mm solid #111111;
        font-size: 9pt;
        font-weight: 700;
        text-align: center;
        vertical-align: middle;
    }

    .do-page.do-waf .do-shipping td,
    .do-page.do-waf .do-items td {
        padding: 2.5mm 1mm;
        background: #ffffff;
        color: #111111;
        border: .3mm solid #111111;
        font-size: 9pt;
        text-align: center;
        vertical-align: middle;
        overflow-wrap: break-word;
    }

    .do-page.do-waf .do-red,
    .do-page.do-waf .do-shipping td.do-red,
    .do-page.do-waf .do-items td.do-red {
        color: #000000;
    }

    /*
    |--------------------------------------------------------------------------
    | LEBAR KOLOM INFORMASI PENGIRIMAN
    |--------------------------------------------------------------------------
    */

    .do-page.do-waf .do-shipping th:nth-child(1) {
        width: 22%;
    }

    .do-page.do-waf .do-shipping th:nth-child(2) {
        width: 26%;
    }

    .do-page.do-waf .do-shipping th:nth-child(3) {
        width: 18%;
    }

    .do-page.do-waf .do-shipping th:nth-child(4) {
        width: 17%;
    }

    .do-page.do-waf .do-shipping th:nth-child(5) {
        width: 17%;
    }

    /*
    |--------------------------------------------------------------------------
    | LEBAR KOLOM ITEM
    |--------------------------------------------------------------------------
    */

    .do-page.do-waf .do-items .no,
.do-page.do-waf .do-items th:nth-child(1) {
    width: 10%;
}

.do-page.do-waf .do-items .item,
.do-page.do-waf .do-items th:nth-child(2) {
    width: 39%;
}

.do-page.do-waf .do-items .customer,
.do-page.do-waf .do-items th:nth-child(3) {
    width: 16%;
}

.do-page.do-waf .do-items .waf,
.do-page.do-waf .do-items th:nth-child(4) {
    width: 16%;
}

.do-page.do-waf .do-items .qty,
.do-page.do-waf .do-items th:nth-child(5) {
    width: 11%;
}

.do-page.do-waf .do-items .unit,
.do-page.do-waf .do-items th:nth-child(6) {
    width: 8%;
}

    /*
    |--------------------------------------------------------------------------
    | DESCRIPTION DAN TOTAL
    |--------------------------------------------------------------------------
    */

    .do-page.do-waf .do-bottom {
        width: 100%;
        margin-top: 5mm;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .do-page.do-waf .do-description {
        width: 61%;
        padding: 0;
        vertical-align: top;
    }

    .do-page.do-waf .do-description strong {
        display: block;
        padding: 3mm 1mm;
        background: #ffc400;
        color: #111111;
        border: .3mm solid #111111;
        text-align: center;
        font-size: 9pt;
        font-weight: 700;
    }

    .do-page.do-waf .do-description div {
        min-height: 10mm;
        padding: 2mm;
        background: #ffffff;
        border: .3mm solid #111111;
        border-top: 0;
        font-size: 9pt;
        line-height: 1.4;
    }

    .do-page.do-waf .do-totals {
        width: 39%;
        padding: 0 0 0 8mm;
        vertical-align: top;
    }

    .do-page.do-waf .do-totals table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .do-page.do-waf .do-totals th {
        width: 72%;
        padding: 1.6mm 1mm;
        background: #ffc400;
        color: #111111;
        border: .3mm solid #111111;
        font-size: 9pt;
        font-weight: 700;
        text-align: left;
    }

    .do-page.do-waf .do-totals td {
        width: 28%;
        padding: 1.6mm 1mm;
        background: #ffffff;
        color: #111111;
        border: .3mm solid #111111;
        font-size: 9pt;
        text-align: center;
    }

    /*
    |--------------------------------------------------------------------------
    | AREA TANDA TANGAN
    |--------------------------------------------------------------------------
    */

    .do-page.do-waf .do-signatures {
        width: 100%;
        margin-top: 58mm;
        border-collapse: collapse;
        page-break-inside: avoid;
    }

    .do-page.do-waf .do-signatures td {
        width: 33.333%;
        padding: 0;
        text-align: center;
        vertical-align: top;
    }

    .do-page.do-waf .do-signatures strong {
        display: block;
        color: #111111;
        font-size: 9pt;
        font-weight: 700;
    }

    .do-page.do-waf .do-signatures span {
        display: block;
        width: 42mm;
        height: 22mm;
        margin: 0 auto;
        border-bottom: .3mm solid #111111;
    }

</style>
@endonce

<div class="do-page do-waf {{ ($pageBreak ?? false) ? 'do-page-break' : '' }}">

    {{-- HEADER DELIVERY ORDER --}}
    <table class="do-header" role="presentation">

        <tr>

            {{-- LOGO DAN IDENTITAS PERUSAHAAN --}}
            <td class="do-brand">

                <table class="do-brand-inner" role="presentation">

                    <tr>

                        <td class="do-logo-cell">

                            @if($documentLogoDataUri)

                                <div class="do-logo-frame">

                                    <img
                                        src="{{ $documentLogoDataUri }}"
                                        alt="Logo PT WAF"
                                        class="do-logo-image {{ $logoUsesOriginalImage ? 'is-original' : '' }}"
                                    >

                                </div>

                            @endif

                        </td>

                        <td class="do-name-cell">

                            <strong class="do-company-name">
                                PT.WAF<br>
                                INTERNASIONAL<br>
                                INDONESIA
                            </strong>

                        </td>

                    </tr>

                </table>

            </td>

            {{-- JUDUL DAN NOMOR DOKUMEN --}}
            <td class="do-title">

                <h1>DELIVERY ORDER</h1>

                <strong>DELIVERY NO</strong>

                <span>
                    {{ $deliveryOrder->number }}
                </span>

                <strong>DATE</strong>

                <span>
                    {{ $deliveryOrder->delivery_date->translatedFormat('d F Y') }}
                </span>

            </td>

        </tr>

    </table>

    {{-- ALAMAT PENERIMA DAN SITE --}}
    <table class="do-addresses" role="presentation">

        <tr>

            <td>

                <span class="do-address-label">
                    TO.
                </span>

                <strong class="do-address-value">
                    {{ $deliveryOrder->to_company }}
                </strong>

                @if($deliveryOrder->to_project_site)

                    <strong class="do-address-value">
                        {{ $deliveryOrder->to_project_site }}
                    </strong>

                @endif

                <div class="do-address-detail">
                    {!! nl2br(e($deliveryOrder->to_address)) !!}
                </div>

            </td>

            <td>

                <span class="do-address-label">
                    SITE.
                </span>

                <strong class="do-address-value">
                    {{ $deliveryOrder->ship_to_company }}
                </strong>

                @if($deliveryOrder->ship_to_project_site)

                    <strong class="do-address-value">
                        {{ $deliveryOrder->ship_to_project_site }}
                    </strong>

                @endif

                <div class="do-address-detail">
                    {!! nl2br(e($deliveryOrder->ship_to_address)) !!}
                </div>

            </td>

        </tr>

    </table>

    {{-- TABEL INFORMASI PENGIRIMAN --}}
    <table class="do-shipping">

        <thead>
            <tr>
                <th>PO</th>
                <th>PO NUMBER</th>
                <th>FOB</th>
                <th>SHIP VIA</th>
                <th>PACKAGES</th>
            </tr>
        </thead>

        <tbody>
            <tr>

                <td class="do-red">
                    {{ $documentType !== '' ? strtoupper($documentType) : '-' }}
                </td>

                <td>
                    {{ $deliveryOrder->purchase_order_no ?: '-' }}
                </td>

                <td class="do-red">
                    {{ $deliveryOrder->fob ?: '-' }}
                </td>

                <td>
                    {{ $deliveryOrder->ship_via ?: '-' }}
                </td>

                <td>
                    {{ $deliveryOrder->packages ?: '-' }}
                </td>

            </tr>
        </tbody>

    </table>

    {{-- TABEL ITEM DELIVERY ORDER --}}
    <table class="do-items">

        <colgroup>
            <col class="no">
            <col class="item">
            <col class="customer">
            <col class="waf">
            <col class="qty">
            <col class="unit">
        </colgroup>

        <thead>
            <tr>
                <th>ITEM</th>
                <th>ITEM NAME</th>
                <th>CUSTOMER NO</th>
                <th>WAF NO</th>
                <th>QTY</th>
                <th>UNIT</th>
            </tr>
        </thead>

        <tbody>

            @foreach($deliveryOrder->items as $item)

                <tr>

                    <td>
                        {{ $item->line_number }}
                    </td>

                    <td class="do-red">
                        {{ $item->item_name }}
                    </td>

                    <td class="do-red">
                        {{ $item->customer_part_no ?: '-' }}
                    </td>

                    <td class="do-red">
                        {{ $item->waf_part_no ?: '-' }}
                    </td>

                    <td>
                        {{ $number($item->quantity) }}
                    </td>

                    <td>
                        {{ $item->unit }}
                    </td>

                </tr>

            @endforeach

        </tbody>

    </table>

    {{-- DESCRIPTION DAN TOTAL --}}
    <table class="do-bottom" role="presentation">

        <tr>

            <td class="do-description">

                <strong>
                    DESCRIPTION
                </strong>

                <div>
                    {!! nl2br(e($deliveryOrder->description ?? '')) !!}
                </div>

            </td>

            <td class="do-totals">

                <table>

                    <tbody>

                        <tr>
                            <th>TOTAL ITEM</th>
                            <td>
                                {{ $deliveryOrder->items->count() }}
                            </td>
                        </tr>

                        <tr>
                            <th>TOTAL QTY</th>
                            <td>
                                {{ $number($totalQuantity) }}
                            </td>
                        </tr>

                        <tr>
                            <th>TOTAL WEIGHT (KG)</th>
                            <td>
                                {{ is_null($totalWeight) ? '-' : $number($totalWeight) }}
                            </td>
                        </tr>

                    </tbody>

                </table>

            </td>

        </tr>

    </table>

    {{-- TANDA TANGAN --}}
    <table class="do-signatures" role="presentation">

        <tr>

            <td>
                <strong>APPROVED BY</strong>
                <span></span>
            </td>

            <td>
                <strong>PREPARED BY</strong>
                <span></span>
            </td>

            <td>
                <strong>RECEIVED BY</strong>
                <span></span>
            </td>

        </tr>

    </table>

</div>
