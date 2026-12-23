<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">

    <title>Outstanding PO</title>

    <style>
        @page {
            size: A4 portrait;
            margin: 22mm 12mm 18mm;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            color: #111827;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #222;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }

        .company-name {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .report-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 6px;
        }

        .report-date {
            font-size: 9px;
            color: #555;
        }

        .report-info {
            margin-bottom: 12px;
            line-height: 1.6;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        thead {
            display: table-header-group;
        }

        tr {
            page-break-inside: avoid;
        }

        th,
        td {
            border: 1px solid #777;
            padding: 7px 5px;
            vertical-align: middle;
            overflow-wrap: break-word;
            word-wrap: break-word;
        }

        th {
            background: #eaeaea;
            font-weight: bold;
            text-align: center;
            font-size: 8px;
        }

        td {
            line-height: 1.5;
        }

        .center {
            text-align: center;
        }

        .right {
            text-align: right;
        }

        .remaining {
            font-weight: bold;
            color: #9a3412;
        }

        .muted {
            font-size: 8px;
            color: #555;
        }

        .empty {
            text-align: center;
            padding: 20px;
        }

        .footer {
            margin-top: 16px;
            font-size: 8px;
            color: #555;
            line-height: 1.6;
        }
    </style>

</head>

<body>

    @php
        $formatQty = static function ($value) {
            return rtrim(
                rtrim(
                    number_format((float) $value, 4, ',', '.'),
                    '0'
                ),
                ','
            );
        };
    @endphp

    <div class="header">

        <div class="company-name">
            PT WAF
        </div>

        <div class="report-title">
            OUTSTANDING PO
        </div>

        <div class="report-date">
            Laporan Purchase Order Consignment
        </div>

    </div>

    <div class="report-info">

        <strong>Tanggal cetak:</strong>
        {{ $printedAt->format('d/m/Y H:i') }}

        @if(!empty($search))

            <br>

            <strong>Filter:</strong>
            {{ $search }}

        @endif

        <br>

        <strong>Jumlah item PO belum selesai:</strong>
        {{ $orders->count() }}

    </div>

    <table>

        <colgroup>
            <col style="width:4%">
            <col style="width:15%">
            <col style="width:14%">
            <col style="width:16%">
            <col style="width:9%">
            <col style="width:9%">
            <col style="width:10%">
            <col style="width:23%">
        </colgroup>

        <thead>

            <tr>
                <th>No.</th>
                <th>Nomor PO</th>
                <th>Customer</th>
                <th>Part Number / Description</th>
                <th>Qty PO</th>
                <th>Qty Dikirim</th>
                <th>Outstanding</th>
                <th>Estimasi Pemenuhan / Catatan</th>
            </tr>

        </thead>

        <tbody>

            @forelse($orders as $order)

                <tr>

                    <td class="center">
                        {{ $loop->iteration }}
                    </td>

                    <td>

                        <strong>
                            {{ $order->purchase_order_no }}
                        </strong>

                        <div class="muted">
                            {{ \Illuminate\Support\Carbon::parse(
                                $order->order_date
                            )->format('d/m/Y') }}
                        </div>

                    </td>

                    <td>

                        {{ $order->customer_name }}

                        <div class="muted">
                            {{ $order->contract_number }}
                        </div>

                    </td>

                    <td>

                        <strong>
                            {{ $order->part_number }}
                        </strong>

                        <div>
                            {{ $order->part_name }}
                        </div>

                    </td>

                    <td class="center">

                        {{ $formatQty(
                            $order->ordered_quantity
                        ) }}

                        <div class="muted">
                            {{ $order->unit }}
                        </div>

                    </td>

                    <td class="center">

                        {{ $formatQty(
                            $order->shipped_quantity
                        ) }}

                        <div class="muted">
                            {{ $order->unit }}
                        </div>

                    </td>

                    <td class="center remaining">

                        {{ $formatQty(
                            $order->outstanding_quantity
                        ) }}

                        <div class="muted">
                            {{ $order->unit }}
                        </div>

                    </td>

                    <td>

                        <strong>
                            {{ $order->expected_fulfillment_date
                                ? \Illuminate\Support\Carbon::parse(
                                    $order->expected_fulfillment_date
                                )->format('d/m/Y')
                                : 'Belum ditentukan' }}
                        </strong>

                        @if(!empty($order->notes))

                            <div>
                                {{ $order->notes }}
                            </div>

                        @endif

                    </td>

                </tr>

            @empty

                <tr>
                    <td colspan="8" class="empty">
                        Tidak ada Outstanding PO.
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

    <div class="footer">

        <strong>Catatan:</strong>

        Outstanding PO dihitung berdasarkan jumlah pesanan
        dikurangi total kuantitas yang sudah dikirim.

        Laporan ini hanya menampilkan PO yang belum selesai dipenuhi.

        <br><br>

        Dokumen dihasilkan secara otomatis oleh sistem Labelin.

    </div>

</body>

</html>