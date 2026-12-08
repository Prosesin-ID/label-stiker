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
        |
        | Ukuran halaman : 150 x 100 mm
        | Ukuran border  : 132 x 90 mm
        |
        | Margin kiri dan kanan : 9 mm
        | Margin atas dan bawah : 5 mm
        |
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
            top: 8mm;
        }

        .shipping-section.recipient {
            top: 47mm;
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

            margin-top: 2mm;
            margin-bottom: 3mm;
        }

        /*
        |--------------------------------------------------------------------------
        | INFORMASI ALAMAT
        |--------------------------------------------------------------------------
        */

        .shipping-section p {
            margin: 0;
            padding: 0;

            font-size: 8.5pt;
            font-weight: 700;

            letter-spacing: 0.6pt;
            line-height: 1.35;

            white-space: pre-line;
            word-wrap: break-word;
        }

        .shipping-section p.company {
            font-size: 9.5pt;
            font-weight: 700;
        }

    </style>

</head>

<body>

    @foreach($deliveryOrders as $deliveryOrder)

        @php

            /*
            |--------------------------------------------------------------------------
            | DATA PENGIRIM
            |--------------------------------------------------------------------------
            */

            $senderLines = array_filter([
                $company['address'],

                $company['city_line'],

                $company['phone']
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

        @endphp

        <div class="shipping-page">

            <div class="shipping-card">

                {{-- =========================================
                     BAGIAN PENGIRIM
                ========================================= --}}

                <section class="shipping-section sender">

                    <h1>PENGIRIM</h1>

                    <div class="shipping-divider"></div>

                    <p class="company">
                        {{ $company['name'] }}
                    </p>

                    <p>{{ implode("\n", $senderLines) }}</p>

                </section>

                {{-- =========================================
                     BAGIAN PENERIMA
                ========================================= --}}

                <section class="shipping-section recipient">

                    <h1>PENERIMA</h1>

                    <div class="shipping-divider"></div>

                    <p class="company">
                        {{ $deliveryOrder->ship_to_company }}
                    </p>

                    <p>{{ implode("\n", $recipientLines) }}</p>

                </section>

            </div>

        </div>

    @endforeach

</body>

</html>