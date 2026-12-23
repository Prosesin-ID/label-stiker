<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="utf-8">

    <style>

        /*
        |--------------------------------------------------------------------------
        | UKURAN HALAMAN SHIPPING STICKER
        |--------------------------------------------------------------------------
        */

        @page {
            size: 150mm 100mm;
            margin: 0;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            color: #050505;
            font-family: Helvetica, Arial, sans-serif;
        }

        /*
        |--------------------------------------------------------------------------
        | HALAMAN STICKER
        |--------------------------------------------------------------------------
        */

        .shipping-page {
            position: relative;
            width: 150mm;
            height: 99mm;
            margin: 0;
            padding: 0;
            page-break-inside: avoid;
        }

        .shipping-page + .shipping-page {
            page-break-before: always;
        }

        /*
        |--------------------------------------------------------------------------
        | BORDER SHIPPING STICKER
        |--------------------------------------------------------------------------
        */

        .shipping-card {
            position: absolute;
            top: 5mm;
            left: 9mm;
            width: 131.1mm;
            height: 89.1mm;
            border: 0.45mm solid #172f3c;
            border-radius: 15mm;
            overflow: hidden;
            page-break-inside: avoid;
        }

        /*
        |--------------------------------------------------------------------------
        | BAGIAN PENGIRIM DAN PENERIMA
        |--------------------------------------------------------------------------
        */

        .shipping-section {
            position: absolute;
            left: 13mm;
            right: 13mm;
            page-break-inside: avoid;
        }

        .shipping-section.sender {
            top: 6mm;
        }

        .shipping-section.recipient {
            top: 40mm;
        }

        /*
        |--------------------------------------------------------------------------
        | JUDUL PENGIRIM DAN PENERIMA
        |--------------------------------------------------------------------------
        */

        .shipping-section h1 {
            margin: 0;
            padding: 0;
            font-size: 12pt;
            font-weight: 700;
            line-height: 1.15;
            letter-spacing: 0.6pt;
        }

        /*
        |--------------------------------------------------------------------------
        | GARIS PUTUS-PUTUS
        |--------------------------------------------------------------------------
        */

        .shipping-divider {
            width: 100%;
            height: 0;
            border-top: 0.45mm dashed #050505;
            margin-top: 1.5mm;
            margin-bottom: 2mm;
        }

        /*
        |--------------------------------------------------------------------------
        | INFORMASI ALAMAT
        |--------------------------------------------------------------------------
        */

        .shipping-section p {
            margin: 0;
            padding: 0;
            font-size: 8pt;
            font-weight: 700;
            letter-spacing: 0.3pt;
            line-height: 1.2;
            white-space: pre-line;
            word-wrap: break-word;
        }

        .shipping-section p.company {
            font-size: 9.5pt;
            font-weight: 700;
            margin-bottom: 1mm;
        }

        /*
        |--------------------------------------------------------------------------
        | INFORMASI GUDANG
        |--------------------------------------------------------------------------
        */

        .warehouse-info {
            margin-top: 1.7mm;
            font-size: 8pt;
            line-height: 1.2;
            font-weight: 700;
            word-wrap: break-word;
        }

        /*
        |--------------------------------------------------------------------------
        | INFORMASI NOMOR DO DAN QTY
        |--------------------------------------------------------------------------
        */

        .shipping-footer {
            position: absolute;
            top: 75mm;
            left: 13mm;
            right: 13mm;
            border-top: 0.4mm dashed #050505;
            padding-top: 2mm;
        }

        .shipping-footer-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .shipping-footer-table td {
            padding: 0;
            vertical-align: top;
            word-wrap: break-word;
        }

        .shipping-footer-table td:first-child {
            width: 53%;
        }

        .shipping-footer-table td:last-child {
            width: 47%;
        }

        .footer-label {
            display: block;
            margin-bottom: 1mm;
            font-size: 7.5pt;
            font-weight: 700;
            letter-spacing: 0.3pt;
        }

        .footer-value {
            display: block;
            font-size: 10pt;
            font-weight: 700;
            line-height: 1.1;
        }

        .footer-value.small {
            font-size: 8pt;
        }

    </style>

</head>

<body>

    @foreach($deliveryOrders as $deliveryOrder)

        @php

            /*
            |--------------------------------------------------------------------------
            | DATA DELIVERY ORDER
            |--------------------------------------------------------------------------
            */

            $deliveryOrder->loadMissing([
                'items',
                'warehouse',
                'destinationWarehouse',
            ]);

            /*
            |--------------------------------------------------------------------------
            | DATA PENGIRIM
            |--------------------------------------------------------------------------
            */

            $senderLines = array_filter([
                $company['address'] ?? null,

                $company['city_line'] ?? null,

                !empty($company['phone'])
                    ? 'TLP. ' . $company['phone']
                    : null,
            ]);

            /*
            |--------------------------------------------------------------------------
            | DATA PENERIMA
            |--------------------------------------------------------------------------
            */

            $recipientLines = array_filter([
                $deliveryOrder->ship_to_project_site,

                $deliveryOrder->ship_to_address,

                $deliveryOrder->ship_to_phone
                    ? 'TLP. ' . $deliveryOrder->ship_to_phone
                    : null,
            ]);

            /*
            |--------------------------------------------------------------------------
            | DATA GUDANG ASAL
            |--------------------------------------------------------------------------
            */

            $sourceWarehouse = $deliveryOrder->warehouse;

            $sourceWarehouseName = $sourceWarehouse
                ? trim(
                    $sourceWarehouse->name
                    . (
                        $sourceWarehouse->code
                            ? ' (' . $sourceWarehouse->code . ')'
                            : ''
                    )
                )
                : '-';

            /*
            |--------------------------------------------------------------------------
            | DATA GUDANG TUJUAN
            |--------------------------------------------------------------------------
            */

            $destinationWarehouse =
                $deliveryOrder->destinationWarehouse;

            $destinationWarehouseName = $destinationWarehouse
                ? trim(
                    $destinationWarehouse->name
                    . (
                        $destinationWarehouse->code
                            ? ' (' . $destinationWarehouse->code . ')'
                            : ''
                    )
                )
                : null;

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
                            ',',
                            '.'
                        ),
                        '0'
                    ),
                    ','
                );
            };

            /*
            |--------------------------------------------------------------------------
            | TOTAL QTY BERDASARKAN SATUAN
            |--------------------------------------------------------------------------
            |
            | Kuantitas dengan satuan berbeda tidak
            | dijumlahkan menjadi satu angka.
            |
            */

            $quantityByUnit = $deliveryOrder->items

                ->groupBy(function ($item) {

                    return strtoupper(
                        trim((string) $item->unit)
                    ) ?: 'UNIT';

                })

                ->map(function ($items) {

                    return $items->sum('quantity');

                });

            $quantityText = $quantityByUnit

                ->map(function ($quantity, $unit) use ($formatQty) {

                    return $formatQty($quantity)
                        . ' '
                        . $unit;

                })

                ->implode(' / ');

            if ($quantityText === '') {

                $quantityText = '-';
            }

        @endphp

        <div class="shipping-page">

            <div class="shipping-card">

                {{-- BAGIAN PENGIRIM --}}

                <section class="shipping-section sender">

                    <h1>PENGIRIM</h1>

                    <div class="shipping-divider"></div>

                    <p class="company">

                        {{ $company['name'] }}

                    </p>

                    <p>{{ implode("\n", $senderLines) }}</p>

                    <div class="warehouse-info">

                        Gudang Asal: {{ $sourceWarehouseName }}

                    </div>

                </section>

                {{-- BAGIAN PENERIMA --}}

                <section class="shipping-section recipient">

                    <h1>PENERIMA</h1>

                    <div class="shipping-divider"></div>

                    <p class="company">

                        {{ $deliveryOrder->ship_to_company }}

                    </p>

                    <p>{{ implode("\n", $recipientLines) }}</p>

                    @if($destinationWarehouseName)

                        <div class="warehouse-info">

                            Gudang Tujuan:
                            {{ $destinationWarehouseName }}

                        </div>

                    @endif

                </section>

                {{-- BAGIAN NOMOR DO DAN TOTAL QTY --}}

                <div class="shipping-footer">

                    <table class="shipping-footer-table">

                        <tr>

                            <td>

                                <span class="footer-label">

                                    DELIVERY ORDER NO.

                                </span>

                                <strong class="footer-value {{
                                    mb_strlen($deliveryOrder->number) > 25
                                        ? 'small'
                                        : ''
                                }}">

                                    {{ $deliveryOrder->number }}

                                </strong>

                            </td>

                            <td>

                                <span class="footer-label">

                                    TOTAL QTY

                                </span>

                                <strong class="footer-value {{
                                    mb_strlen($quantityText) > 22
                                        ? 'small'
                                        : ''
                                }}">

                                    {{ $quantityText }}

                                </strong>

                            </td>

                        </tr>

                    </table>

                </div>

            </div>

        </div>

    @endforeach

</body>

</html>