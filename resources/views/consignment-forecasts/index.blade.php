@extends('layouts.app')

@section('title', 'Forecast vs Actual Usage')
@section('eyebrow', 'CONSIGNMENT')
@section('heading', 'Forecast vs Actual Usage')

@section('content')

@php

    $formatQty = static function ($value) {

        if ($value === null) {
            return '-';
        }

        return rtrim(
            rtrim(number_format((float) $value, 4, ',', '.'), '0'),
            ','
        );
    };

    $formatPercentage = static function ($value) {

        if ($value === null) {
            return '-';
        }

        return rtrim(
            rtrim(number_format((float) $value, 2, ',', '.'), '0'),
            ','
        ) . '%';
    };

    $statusLabels = [
        'NO_FORECAST' => 'Belum Ada Forecast',
        'NO_TARGET' => 'Tanpa Target',
        'ABOVE_FORECAST' => 'Melebihi Forecast',
        'ON_TARGET' => 'Sesuai Forecast',
        'BELOW_FORECAST' => 'Di Bawah Forecast',
    ];

    $activeCustomers = $customers->filter(
        fn ($customer) =>
            $customer->is_active
            && !$customer->deleted_at
    );

    $activeProducts = $products->filter(
        fn ($product) =>
            $product->is_active
            && $product->track_inventory
            && !$product->deleted_at
    );

    $registeredProducts = $consignmentItems
        ->groupBy('customer_id')
        ->map(function ($items) {

            return $items
                ->pluck('product_id')
                ->map(fn ($id) => (string) $id)
                ->unique()
                ->values();
        });

@endphp

<style>

    /*
    |--------------------------------------------------------------------------
    | FORECAST VS ACTUAL USAGE
    |--------------------------------------------------------------------------
    */

    .cf-content {
        padding: 24px;
    }

    .cf-section {
        margin-bottom: 22px;
        border: 1px solid #d9e1ea;
        border-radius: 12px;
        background: #ffffff;
        overflow: hidden;
    }

    .cf-section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        padding: 17px 20px;
        background: #f8fafc;
        border-bottom: 1px solid #d9e1ea;
        border-left: 4px solid #ffc400;
    }

    .cf-section-header h3 {
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        color: #172033;
    }

    .cf-section-body {
        padding: 20px;
    }

    .cf-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    .cf-filter-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 15px;
    }

    .cf-full {
        grid-column: 1 / -1;
    }

    .cf-label {
        display: block;
        margin-bottom: 8px;
        font-size: 13px;
        font-weight: 700;
        color: #334155;
    }

    .cf-control {
        display: block;
        width: 100%;
        min-height: 44px;
        padding: 10px 12px;
        box-sizing: border-box;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #ffffff;
        color: #172033;
        font-size: 14px;
        line-height: 1.5;
    }

    .cf-control:focus {
        outline: none;
        border-color: #eab308;
        box-shadow: 0 0 0 3px rgba(234,179,8,.15);
    }

    .cf-control:disabled {
        background: #f1f5f9;
        color: #94a3b8;
        cursor: not-allowed;
    }

    .cf-help {
        display: block;
        margin-top: 7px;
        font-size: 12px;
        line-height: 1.6;
        color: #64748b;
    }

    .cf-notice {
        padding: 14px 16px;
        margin-bottom: 18px;
        border: 1px solid #fde68a;
        border-radius: 8px;
        background: #fffbeb;
        color: #854d0e;
        font-size: 13px;
        line-height: 1.7;
    }

    .cf-success {
        padding: 14px 16px;
        margin-bottom: 18px;
        border: 1px solid #86efac;
        border-radius: 8px;
        background: #f0fdf4;
        color: #166534;
        font-size: 13px;
    }

    .cf-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 20px;
    }

    .cf-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .cf-table {
        width: 100%;
        min-width: 980px;
        border-collapse: collapse;
    }

    .cf-table th {
        padding: 13px 14px;
        border: 1px solid #dce3ec;
        background: #f8fafc;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
        text-align: left;
        white-space: nowrap;
    }

    .cf-table td {
        padding: 13px 14px;
        border: 1px solid #e2e8f0;
        color: #334155;
        background: #ffffff;
        font-size: 13px;
        vertical-align: middle;
    }

    .cf-table tbody tr:hover td {
        background: #fffdf3;
    }

    .cf-table td strong {
        display: block;
        color: #172033;
    }

    .cf-table td small {
        display: block;
        margin-top: 5px;
        font-size: 12px;
        color: #64748b;
        overflow-wrap: anywhere;
    }

    .cf-number {
        text-align: right !important;
        white-space: nowrap;
    }

    .cf-status {
        display: inline-block;
        padding: 6px 10px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }

    .cf-status-green {
        background: #dcfce7;
        color: #166534;
    }

    .cf-status-yellow {
        background: #fef3c7;
        color: #92400e;
    }

    .cf-status-blue {
        background: #dbeafe;
        color: #1e40af;
    }

    .cf-status-gray {
        background: #f1f5f9;
        color: #64748b;
    }

    .cf-progress-track {
        width: 100%;
        min-width: 85px;
        height: 7px;
        margin-top: 8px;
        background: #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
    }

    .cf-progress-fill {
        height: 100%;
        background: #eab308;
        border-radius: 10px;
    }

    .cf-progress-fill.is-complete {
        background: #16a34a;
    }

    .cf-empty {
        padding: 24px !important;
        text-align: center;
        color: #64748b;
    }

    .cf-period-description {
        color: #64748b;
        font-size: 12px;
        line-height: 1.6;
        padding: 12px 20px;
    }

    @media (max-width: 768px) {

        .cf-content {
            padding: 16px;
        }

        .cf-grid,
        .cf-filter-grid {
            grid-template-columns: 1fr;
        }

        .cf-section-body,
        .cf-section-header {
            padding: 16px;
        }

        .cf-actions .button {
            width: 100%;
        }

    }

</style>

{{-- PESAN BERHASIL --}}

@if(session('success'))

    <div class="cf-success">

        <strong>Berhasil!</strong>

        {{ session('success') }}

    </div>

@endif

{{-- PESAN VALIDASI --}}

@if($errors->any())

    <div class="error-box access-error">

        <strong>Periksa data berikut:</strong>

        <ul>

            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach

        </ul>

    </div>

@endif

<div class="panel">

    <div class="panel-heading">

        <div>

            <p class="eyebrow">CONSIGNMENT REPORT</p>

            <h3>Forecast vs Actual Usage</h3>

        </div>

        <a
            href="{{ route('consignment-customer.index') }}"
            class="button button-ghost"
        >
            &larr; Kembali ke Stock Consignment
        </a>

    </div>

    <div class="cf-content">

        {{-- FILTER LAPORAN --}}

        <section class="cf-section">

            <div class="cf-section-header">

                <h3>Filter Laporan</h3>

            </div>

            <div class="cf-section-body">

                <form
                    method="GET"
                    action="{{ route('consignment-forecasts.index') }}"
                >

                    <div class="cf-filter-grid">

                        <div>

                            <label class="cf-label" for="filterCustomer">
                                Customer
                            </label>

                            <select
                                name="customer_id"
                                id="filterCustomer"
                                class="cf-control"
                            >

                                <option value="">Semua Customer</option>

                                @foreach($customers as $customer)

                                    <option
                                        value="{{ $customer->id }}"
                                        @selected(
                                            (int) $customerId === (int) $customer->id
                                        )
                                    >
                                        {{ $customer->name }}
                                        ({{ $customer->code }})
                                    </option>

                                @endforeach

                            </select>

                        </div>

                        <div>

                            <label class="cf-label" for="filterProduct">
                                Item Parts
                            </label>

                            <select
                                name="product_id"
                                id="filterProduct"
                                class="cf-control"
                            >

                                <option value="">Semua Item Parts</option>

                                @foreach($products as $product)

                                    <option
                                        value="{{ $product->id }}"
                                        @selected(
                                            (int) $productId === (int) $product->id
                                        )
                                    >
                                        {{ $product->sku }} - {{ $product->name }}
                                    </option>

                                @endforeach

                            </select>

                        </div>

                        <div>

                            <label class="cf-label" for="filterPeriod">
                                Bulan Awal
                            </label>

                            <input
                                type="month"
                                name="period_month"
                                id="filterPeriod"
                                class="cf-control"
                                value="{{ $periodMonth }}"
                                required
                            >

                        </div>

                        <div>

                            <label class="cf-label" for="filterDuration">
                                Periode Laporan
                            </label>

                            <select
                                name="duration"
                                id="filterDuration"
                                class="cf-control"
                            >

                                <option
                                    value="1"
                                    @selected($duration === 1)
                                >
                                    Bulanan (1 Bulan)
                                </option>

                                <option
                                    value="3"
                                    @selected($duration === 3)
                                >
                                    Triwulanan (3 Bulan)
                                </option>

                                <option
                                    value="6"
                                    @selected($duration === 6)
                                >
                                    Semester (6 Bulan)
                                </option>

                                <option
                                    value="12"
                                    @selected($duration === 12)
                                >
                                    Tahunan (12 Bulan)
                                </option>

                            </select>

                        </div>

                    </div>

                    <div class="cf-actions">

                        <button
                            type="submit"
                            class="button button-primary"
                        >
                            Tampilkan Laporan
                        </button>

                        <a
                            href="{{ route('consignment-forecasts.index') }}"
                            class="button button-ghost"
                        >
                            Reset Filter
                        </a>

                    </div>

                </form>

            </div>

        </section>

        {{-- FORM TAMBAH FORECAST --}}

        @if($canManage)

            <section class="cf-section">

                <div class="cf-section-header">

                    <h3>Input Forecast Awal</h3>

                </div>

                <div class="cf-section-body">

                    <div class="cf-notice">

                        Forecast awal disimpan sebagai acuan
                        pemakaian setiap bulan.

                        Data yang telah disimpan tidak dapat
                        ditimpa oleh pemakaian aktual.

                    </div>

                    <form
                        method="POST"
                        action="{{ route('consignment-forecasts.store') }}"
                        id="cfForecastForm"
                    >

                        @csrf

                        <div class="cf-grid">

                            <div>

                                <label
                                    for="cfCustomer"
                                    class="cf-label"
                                >
                                    Customer *
                                </label>

                                <select
                                    name="customer_id"
                                    id="cfCustomer"
                                    class="cf-control"
                                    required
                                >

                                    <option value="">
                                        -- Pilih Customer --
                                    </option>

                                    @foreach($activeCustomers as $customer)

                                        <option
                                            value="{{ $customer->id }}"
                                            @selected(
                                                (string) old('customer_id', $customerId)
                                                    === (string) $customer->id
                                            )
                                        >
                                            {{ $customer->name }}
                                            ({{ $customer->code }})
                                        </option>

                                    @endforeach

                                </select>

                            </div>

                            <div>

                                <label
                                    for="cfProduct"
                                    class="cf-label"
                                >
                                    Item Parts *
                                </label>

                                <select
                                    name="product_id"
                                    id="cfProduct"
                                    class="cf-control"
                                    required
                                >

                                    <option value="">
                                        -- Pilih Item Parts --
                                    </option>

                                    @foreach($activeProducts as $product)

                                        <option
                                            value="{{ $product->id }}"
                                            data-unit="{{ $product->uom }}"
                                            @selected(
                                                (string) old('product_id', $productId)
                                                    === (string) $product->id
                                            )
                                        >
                                            {{ $product->sku }} -
                                            {{ $product->name }}
                                        </option>

                                    @endforeach

                                </select>

                                <small
                                    class="cf-help"
                                    id="cfProductHint"
                                >
                                    Pilih customer terlebih dahulu.
                                </small>

                            </div>

                            <div>

                                <label
                                    for="cfPeriod"
                                    class="cf-label"
                                >
                                    Bulan Forecast *
                                </label>

                                <input
                                    type="month"
                                    name="period_month"
                                    id="cfPeriod"
                                    class="cf-control"
                                    value="{{ old('period_month', $periodMonth) }}"
                                    required
                                >

                            </div>

                            <div>

                                <label
                                    for="cfQuantity"
                                    class="cf-label"
                                >
                                    Quantity Forecast Awal *
                                </label>

                                <input
                                    type="number"
                                    name="forecast_quantity"
                                    id="cfQuantity"
                                    class="cf-control"
                                    value="{{ old('forecast_quantity') }}"
                                    min="0"
                                    max="99999999"
                                    step="0.0001"
                                    placeholder="Contoh: 100"
                                    required
                                >

                                <small
                                    class="cf-help"
                                    id="cfUnit"
                                >
                                    Satuan: -
                                </small>

                            </div>

                            <div class="cf-full">

                                <label
                                    for="cfNotes"
                                    class="cf-label"
                                >
                                    Catatan / Referensi Forecast
                                </label>

                                <textarea
                                    name="notes"
                                    id="cfNotes"
                                    class="cf-control"
                                    rows="3"
                                    maxlength="5000"
                                    placeholder="Nomor kontrak atau referensi forecast customer"
                                >{{ old('notes') }}</textarea>

                            </div>

                        </div>

                        <div class="cf-actions">

                            <button
                                type="submit"
                                class="button button-primary"
                                id="cfSubmit"
                            >
                                Simpan Forecast Awal
                            </button>

                        </div>

                    </form>

                </div>

            </section>

        @endif

        {{-- LAPORAN --}}

        <section class="cf-section">

            <div class="cf-section-header">

                <h3>Detail Forecast vs Actual Bulanan</h3>

                <span class="cf-help" style="margin:0;">

                    {{ $startDate->translatedFormat('F Y') }}

                    -

                    {{ $endDate->translatedFormat('F Y') }}

                </span>

            </div>

            <div class="cf-table-wrap">

                <table class="cf-table">

                    <thead>

                        <tr>

                            <th>No</th>

                            <th>Customer</th>

                            <th>Item Parts</th>

                            <th>Periode</th>

                            <th class="cf-number">Forecast Awal</th>

                            <th class="cf-number">Actual Usage</th>

                            <th class="cf-number">Selisih</th>

                            <th>Unit</th>

                            <th>Realisasi</th>

                            <th>Status</th>

                            <th>Catatan</th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse($rows as $row)

                            @php

                                $percentage =
                                    $row['realization_percentage'];

                                $statusClass = match($row['status']) {

                                    'ON_TARGET' => 'cf-status-green',

                                    'ABOVE_FORECAST' => 'cf-status-blue',

                                    'BELOW_FORECAST' => 'cf-status-yellow',

                                    default => 'cf-status-gray',
                                };

                            @endphp

                            <tr>

                                <td>{{ $loop->iteration }}</td>

                                <td>

                                    <strong>
                                        {{ $row['customer_name'] }}
                                    </strong>

                                    <small>
                                        {{ $row['customer_code'] }}
                                    </small>

                                </td>

                                <td>

                                    <strong>
                                        {{ $row['part_name'] }}
                                    </strong>

                                    <small>
                                        {{ $row['part_number'] }}
                                    </small>

                                </td>

                                <td>

                                    {{ $row['period_label'] }}

                                </td>

                                <td class="cf-number">

                                    <strong>
                                        {{ $formatQty($row['forecast_quantity']) }}
                                    </strong>

                                </td>

                                <td class="cf-number">

                                    <strong>
                                        {{ $formatQty($row['actual_quantity']) }}
                                    </strong>

                                </td>

                                <td class="cf-number">

                                    @if(
                                        $row['difference_quantity'] !== null
                                        && $row['difference_quantity'] > 0
                                    )
                                        +
                                    @endif

                                    {{ $formatQty($row['difference_quantity']) }}

                                </td>

                                <td>

                                    {{ $row['uom'] }}

                                </td>

                                <td>

                                    <strong>
                                        {{ $formatPercentage($percentage) }}
                                    </strong>

                                    @if($percentage !== null)

                                        <div class="cf-progress-track">

                                            <div
                                                class="cf-progress-fill {{ $percentage >= 100 ? 'is-complete' : '' }}"
                                                style="width:{{ min(100, max(0, $percentage)) }}%;"
                                            ></div>

                                        </div>

                                    @endif

                                </td>

                                <td>

                                    <span class="cf-status {{ $statusClass }}">

                                        {{ $statusLabels[$row['status']] ?? '-' }}

                                    </span>

                                </td>

                                <td>

                                    {{ $row['notes'] ?: '-' }}

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="11" class="cf-empty">

                                    Belum ada forecast atau pemakaian
                                    aktual pada periode yang dipilih.

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            <div class="cf-period-description">

                Actual Usage diambil dari akumulasi Berita Acara
                Pemakaian pada bulan terkait.

                Selisih dihitung dari Actual Usage dikurangi
                Forecast Awal.

            </div>

        </section>

        {{-- RINGKASAN PERIODE --}}

        <section class="cf-section">

            <div class="cf-section-header">

                <h3>Ringkasan Realisasi Periode</h3>

                <span class="cf-help" style="margin:0;">

                    {{ $duration }} bulan

                </span>

            </div>

            <div class="cf-table-wrap">

                <table class="cf-table">

                    <thead>

                        <tr>

                            <th>No</th>

                            <th>Customer</th>

                            <th>Item Parts</th>

                            <th>Total Forecast</th>

                            <th>Total Actual Usage</th>

                            <th>Unit</th>

                            <th>Kelengkapan Forecast</th>

                            <th>Realisasi</th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse($periodSummaries as $summary)

                            <tr>

                                <td>{{ $loop->iteration }}</td>

                                <td>

                                    {{ $summary['customer_name'] }}

                                </td>

                                <td>

                                    <strong>
                                        {{ $summary['part_name'] }}
                                    </strong>

                                    <small>
                                        {{ $summary['part_number'] }}
                                    </small>

                                </td>

                                <td class="cf-number">

                                    {{ $formatQty($summary['forecast_quantity']) }}

                                </td>

                                <td class="cf-number">

                                    {{ $formatQty($summary['actual_quantity']) }}

                                </td>

                                <td>

                                    {{ $summary['uom'] }}

                                </td>

                                <td>

                                    {{ $summary['forecast_months'] }}

                                    /

                                    {{ $summary['total_months'] }} bulan

                                    @if(!$summary['forecast_complete'])

                                        <small>
                                            Forecast belum lengkap
                                        </small>

                                    @endif

                                </td>

                                <td>

                                    <strong>

                                        {{ $formatPercentage(
                                            $summary['realization_percentage']
                                        ) }}

                                    </strong>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="8" class="cf-empty">

                                    Belum ada data ringkasan periode.

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            <div class="cf-period-description">

                Persentase realisasi periode dihitung dengan
                membagi total pemakaian aktual dengan
                total forecast awal dikali 100%.

                Persentase gabungan hanya ditampilkan
                apabila forecast seluruh bulan tersedia
                dan total forecast lebih dari nol.

            </div>

        </section>

    </div>

</div>

<script>

    document.addEventListener('DOMContentLoaded', function () {

        const form = document.getElementById('cfForecastForm');

        if (!form) {
            return;
        }

        const customer = document.getElementById('cfCustomer');

        const product = document.getElementById('cfProduct');

        const productHint = document.getElementById('cfProductHint');

        const unit = document.getElementById('cfUnit');

        const submitButton = document.getElementById('cfSubmit');

        const registeredProducts = @json($registeredProducts);

        let submitting = false;

        /*
        |--------------------------------------------------------------------------
        | FILTER ITEM BERDASARKAN CUSTOMER
        |--------------------------------------------------------------------------
        */

        function updateProducts() {

            const selectedCustomer = customer.value;

            const acceptedProducts =
                registeredProducts[selectedCustomer] || [];

            let availableCount = 0;

            Array.from(product.options)
                .forEach(function (option) {

                    if (!option.value) {
                        return;
                    }

                    const allowed =
                        !!selectedCustomer
                        && acceptedProducts.includes(
                            String(option.value)
                        );

                    option.hidden = !allowed;

                    option.disabled = !allowed;

                    if (allowed) {

                        availableCount++;

                    } else if (option.selected) {

                        product.value = '';

                    }

                });

            product.disabled =
                !selectedCustomer
                || availableCount === 0;

            submitButton.disabled =
                !selectedCustomer
                || availableCount === 0;

            if (!selectedCustomer) {

                productHint.textContent =
                    'Pilih customer terlebih dahulu.';

            } else if (availableCount === 0) {

                productHint.textContent =
                    'Customer belum memiliki item consignment aktif.';

            } else {

                productHint.textContent =
                    availableCount
                    + ' item consignment tersedia.';

            }

            updateUnit();

        }

        function updateUnit() {

            const option =
                product.options[product.selectedIndex];

            unit.textContent =
                'Satuan: '
                + (option?.dataset.unit || '-');

        }

        customer.addEventListener('change', function () {

            product.value = '';

            updateProducts();

        });

        product.addEventListener('change', updateUnit);

        /*
        |--------------------------------------------------------------------------
        | KONFIRMASI SIMPAN FORECAST
        |--------------------------------------------------------------------------
        */

        form.addEventListener('submit', function (event) {

            if (submitting) {

                event.preventDefault();

                return;
            }

            if (!window.confirm(
                'Simpan forecast awal?\n\n'
                + 'Forecast ini akan menjadi nilai acuan '
                + 'pemakaian aktual dan tidak dapat ditimpa.'
            )) {

                event.preventDefault();

                return;
            }

            submitting = true;

            submitButton.disabled = true;

            submitButton.textContent = 'Menyimpan Forecast...';

        });

        updateProducts();

    });

</script>

@endsection