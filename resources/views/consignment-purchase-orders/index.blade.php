@extends('layouts.app')

@section('title', 'Outstanding PO')
@section('eyebrow', 'CONSIGNMENT')
@section('heading', 'Outstanding PO')

@section('content')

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

<style>
    .cpo-layout {
        display: grid;
        gap: 20px;
    }

    .cpo-body {
        padding: 20px;
    }

    .cpo-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 10px;
    }

    .cpo-filter {
        display: flex;
        align-items: flex-end;
        flex-wrap: wrap;
        gap: 12px;
        padding: 20px;
    }

    .cpo-filter .field {
        flex: 1;
        min-width: 180px;
    }

    .cpo-table {
        min-width: 1100px;
    }

    .cpo-table th,
    .cpo-table td {
        vertical-align: middle;
    }

    .cpo-remaining {
        color: #b45309;
        font-weight: 700;
    }

    .cpo-completed {
        color: #15803d;
        font-weight: 700;
    }

    .cpo-status {
        display: inline-block;
        border-radius: 6px;
        padding: 5px 9px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }

    .cpo-status-pending {
        background: #fff1f2;
        color: #be123c;
    }

    .cpo-status-partial {
        background: #fef3c7;
        color: #92400e;
    }

    .cpo-status-completed {
        background: #dcfce7;
        color: #166534;
    }

    .cpo-notes {
        max-width: 200px;
        white-space: normal;
        overflow-wrap: anywhere;
    }

    .cpo-pagination {
        padding: 16px 20px;
    }

    @media (max-width: 768px) {
        .cpo-body,
        .cpo-filter {
            padding: 15px;
        }

        .cpo-filter .field {
            flex-basis: 100%;
        }

        .cpo-actions {
            justify-content: flex-start;
        }
    }
</style>

<div class="cpo-layout">

    @if($errors->any())
        <div class="error-box">

            <strong>Periksa data berikut:</strong>

            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>

        </div>
    @endif

    {{-- FORM PURCHASE ORDER --}}

    @if($canManage)

        <form method="POST"
              action="{{ route('consignment-purchase-orders.store') }}"
              class="panel">

            @csrf

            <div class="panel-heading">

                <div>
                    <p class="eyebrow">PURCHASE ORDER</p>
                    <h3>Tambah PO Consignment</h3>
                </div>

            </div>

            <div class="cpo-body">

                <div class="form-grid">

                    <div class="field">

                        <label for="purchase_order_no">
                            Nomor PO <b>*</b>
                        </label>

                        <input
                            id="purchase_order_no"
                            name="purchase_order_no"
                            value="{{ old('purchase_order_no') }}"
                            maxlength="100"
                            placeholder="Contoh: PO-2026-001"
                            required
                        >

                    </div>

                    <div class="field">

                        <label for="order_date">
                            Tanggal PO <b>*</b>
                        </label>

                        <input
                            id="order_date"
                            type="date"
                            name="order_date"
                            value="{{ old('order_date', now()->toDateString()) }}"
                            max="{{ now()->toDateString() }}"
                            required
                        >

                    </div>

                </div>

                <div class="field">

                    <label for="consignment_contract_item_id">
                        Customer / Kontrak / Item <b>*</b>
                    </label>

                    <select
                        id="consignment_contract_item_id"
                        name="consignment_contract_item_id"
                        required
                    >

                        <option value="">
                            Pilih customer dan item kontrak
                        </option>

                        @foreach($contractItems as $item)

                            <option
                                value="{{ $item->id }}"
                                @selected(
                                    (string) old('consignment_contract_item_id')
                                    === (string) $item->id
                                )
                            >

                                {{ $item->contract?->customer?->name ?? '-' }}
                                |
                                {{ $item->contract?->contract_number }}
                                |
                                {{ $item->part_number }}
                                -
                                {{ $item->part_name }}

                            </option>

                        @endforeach

                    </select>

                    <small class="input-hint">
                        Pilih item berdasarkan kontrak Consignment
                        milik pelanggan yang sesuai.
                    </small>

                    @if($contractItems->isEmpty())

                        <small class="input-hint">
                            Belum tersedia item kontrak Consignment aktif.
                        </small>

                    @endif

                </div>

                <div class="form-grid">

                    <div class="field">

                        <label for="ordered_quantity">
                            Qty PO <b>*</b>
                        </label>

                        <input
                            id="ordered_quantity"
                            type="number"
                            name="ordered_quantity"
                            value="{{ old('ordered_quantity') }}"
                            min="0.0001"
                            max="99999999"
                            step="0.0001"
                            placeholder="100"
                            required
                        >

                    </div>

                    <div class="field">

                        <label for="expected_fulfillment_date">
                            Estimasi pemenuhan
                        </label>

                        <input
                            id="expected_fulfillment_date"
                            type="date"
                            name="expected_fulfillment_date"
                            value="{{ old('expected_fulfillment_date') }}"
                        >

                    </div>

                </div>

                <div class="field">

                    <label for="notes">
                        Catatan estimasi pemenuhan
                    </label>

                    <textarea
                        id="notes"
                        name="notes"
                        rows="3"
                        maxlength="5000"
                        placeholder="Contoh: Sisa barang akan dikirim pada pengiriman berikutnya."
                    >{{ old('notes') }}</textarea>

                </div>

                <div class="cpo-actions">

                    <button
                        type="submit"
                        class="button button-primary"
                        @disabled($contractItems->isEmpty())
                    >
                        Simpan Purchase Order
                    </button>

                </div>

            </div>

        </form>

    @endif

    {{-- DAFTAR PURCHASE ORDER --}}

    <section class="panel">

        <div class="panel-heading">

            <div>
                <p class="eyebrow">MONITORING</p>
                <h3>Daftar Outstanding PO</h3>
            </div>

            <a href="{{ route('consignment-purchase-orders.pdf', [
                'search' => $search,
            ]) }}"
               class="button button-primary"
               target="_blank"
               rel="noopener noreferrer">

                Cetak Outstanding PDF

            </a>

        </div>

        {{-- FILTER DATA --}}

        <form
            method="GET"
            action="{{ route('consignment-purchase-orders.index') }}"
            class="cpo-filter"
        >

            <div class="field">

                <label for="search">
                    Cari PO, customer atau part
                </label>

                <input
                    id="search"
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari data..."
                >

            </div>

            <div class="field">

                <label for="status">
                    Status
                </label>

                <select id="status" name="status">

                    <option value="">
                        Semua status
                    </option>

                    <option
                        value="OUTSTANDING"
                        @selected($status === 'OUTSTANDING')
                    >
                        Semua Outstanding
                    </option>

                    <option
                        value="PENDING"
                        @selected($status === 'PENDING')
                    >
                        Pending
                    </option>

                    <option
                        value="PARTIAL"
                        @selected($status === 'PARTIAL')
                    >
                        Partial
                    </option>

                    <option
                        value="COMPLETED"
                        @selected($status === 'COMPLETED')
                    >
                        Completed
                    </option>

                </select>

            </div>

            <button
                class="button button-primary"
                type="submit"
            >
                Filter
            </button>

            <a
                href="{{ route('consignment-purchase-orders.index') }}"
                class="button button-ghost"
            >
                Reset
            </a>

        </form>

        <div class="table-wrap">

            <table class="cpo-table">

                <thead>

                    <tr>
                        <th>Nomor PO</th>
                        <th>Customer</th>
                        <th>Part</th>
                        <th>Qty PO</th>
                        <th>Qty Dikirim</th>
                        <th>Outstanding</th>
                        <th>Status</th>
                        <th>Estimasi Pemenuhan</th>
                        <th>Catatan</th>
                    </tr>

                </thead>

                <tbody>

                    @forelse($orders as $order)

                        <tr>

                            <td>
                                <strong>
                                    {{ $order->purchase_order_no }}
                                </strong>

                                <small>
                                    {{ \Illuminate\Support\Carbon::parse(
                                        $order->order_date
                                    )->format('d/m/Y') }}
                                </small>
                            </td>

                            <td>
                                <strong>
                                    {{ $order->customer_name }}
                                </strong>

                                <small>
                                    {{ $order->contract_number }}
                                </small>
                            </td>

                            <td>
                                <strong>
                                    {{ $order->part_number }}
                                </strong>

                                <small>
                                    {{ $order->part_name }}
                                </small>
                            </td>

                            <td>
                                {{ $formatQty($order->ordered_quantity) }}
                                {{ $order->unit }}
                            </td>

                            <td>
                                {{ $formatQty($order->shipped_quantity) }}
                                {{ $order->unit }}
                            </td>

                            <td>

                                <strong
                                    class="{{ (float) $order->outstanding_quantity > 0
                                        ? 'cpo-remaining'
                                        : 'cpo-completed' }}"
                                >

                                    {{ $formatQty(
                                        $order->outstanding_quantity
                                    ) }}

                                    {{ $order->unit }}

                                </strong>

                            </td>

                            <td>

                                <span
                                    class="cpo-status cpo-status-{{ strtolower(
                                        $order->fulfillment_status
                                    ) }}"
                                >

                                    {{ $order->fulfillment_status }}

                                </span>

                            </td>

                            <td>

                                {{ $order->expected_fulfillment_date
                                    ? \Illuminate\Support\Carbon::parse(
                                        $order->expected_fulfillment_date
                                    )->format('d/m/Y')
                                    : '-' }}

                            </td>

                            <td class="cpo-notes">
                                {{ $order->notes ?: '-' }}
                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="9" class="empty-state">
                                Belum ada data Purchase Order Consignment.
                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        @if($orders->hasPages())

            <div class="cpo-pagination">
                {{ $orders->links() }}
            </div>

        @endif

    </section>

</div>

@endsection