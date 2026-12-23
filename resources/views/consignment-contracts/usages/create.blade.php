@extends('layouts.app')

@section('title', 'Penggunaan Parts')
@section('eyebrow', 'INVENTORY')
@section('heading', 'Penggunaan Parts Consignment')

@section('content')

@php

    $formatQty = static function ($value) {
        return rtrim(
            rtrim(number_format((float) $value, 4, ',', '.'), '0'),
            ','
        );
    };

    $oldQuantities = collect(old('items', []))
        ->mapWithKeys(function ($item) {
            return [
                $item['contract_item_id'] ?? 0
                    => $item['quantity'] ?? ''
            ];
        });

    $selectedWarehouseId = old(
        'warehouse_id',
        $warehouses->count() === 1
            ? $warehouses->first()->id
            : ''
    );

@endphp

<style>
    .ccu-container {
        padding: 24px;
    }

    .ccu-header-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 10px;
    }

    .ccu-section {
        margin-bottom: 22px;
        border: 1px solid #d9e1ea;
        border-radius: 12px;
        background: #ffffff;
        overflow: hidden;
    }

    .ccu-section-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding: 17px 20px;
        border-bottom: 1px solid #d9e1ea;
        border-left: 4px solid #ffc400;
        background: #f8fafc;
    }

    .ccu-section-header h3 {
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        color: #172033;
    }

    .ccu-section-body {
        padding: 20px;
    }

    .ccu-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px;
    }

    .ccu-info-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }

    .ccu-info-field {
        padding: 16px;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        background: #f8fafc;
        min-width: 0;
    }

    .ccu-info-label {
        display: block;
        margin-bottom: 8px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .4px;
        color: #64748b;
    }

    .ccu-info-value {
        display: block;
        font-size: 14px;
        font-weight: 700;
        color: #172033;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .ccu-full {
        grid-column: 1 / -1;
    }

    .ccu-label {
        display: block;
        margin-bottom: 8px;
        font-size: 13px;
        font-weight: 700;
        color: #334155;
    }

    .ccu-required {
        color: #dc2626;
    }

    .ccu-control {
        display: block;
        width: 100%;
        min-height: 44px;
        padding: 10px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #ffffff;
        color: #172033;
        font-size: 14px;
        line-height: 1.5;
        box-sizing: border-box;
    }

    .ccu-control:focus {
        outline: none;
        border-color: #eab308;
        box-shadow: 0 0 0 3px rgba(234,179,8,.14);
    }

    .ccu-control:disabled {
        background: #f1f5f9;
        color: #94a3b8;
        cursor: not-allowed;
    }

    .ccu-control[type="file"] {
        padding: 8px;
    }

    .ccu-control[type="file"]::file-selector-button {
        padding: 9px 14px;
        margin-right: 12px;
        border: 1px solid #d9e1ea;
        border-radius: 6px;
        background: #f8fafc;
        color: #334155;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
    }

    .ccu-help {
        display: block;
        margin-top: 7px;
        font-size: 12px;
        line-height: 1.6;
        color: #64748b;
    }

    .ccu-error {
        display: block;
        margin-top: 7px;
        font-size: 12px;
        color: #dc2626;
    }

    .ccu-notice {
        padding: 14px 16px;
        margin-bottom: 18px;
        border: 1px solid #fde68a;
        border-radius: 9px;
        background: #fffbeb;
        color: #854d0e;
        font-size: 13px;
        line-height: 1.7;
    }

    .ccu-info-notice {
        padding: 14px 16px;
        margin-bottom: 18px;
        border: 1px solid #bfdbfe;
        border-radius: 9px;
        background: #eff6ff;
        color: #1e40af;
        font-size: 13px;
        line-height: 1.7;
    }

    .ccu-excel-notice {
        padding: 14px 16px;
        border: 1px solid #bbf7d0;
        border-radius: 9px;
        background: #f0fdf4;
        color: #166534;
        font-size: 13px;
        line-height: 1.7;
    }

    .ccu-excel-notice ul {
        margin: 8px 0 0;
        padding-left: 20px;
    }

    .ccu-excel-columns {
        margin-top: 10px;
        padding: 10px;
        border: 1px solid #bbf7d0;
        border-radius: 6px;
        background: #ffffff;
        font-size: 12px;
        font-weight: 700;
        overflow-x: auto;
    }

    .ccu-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .ccu-table {
        width: 100%;
        min-width: 760px;
        border-collapse: collapse;
    }

    .ccu-table th {
        padding: 13px 10px;
        border: 1px solid #dce3ec;
        background: #f8fafc;
        text-align: left;
        white-space: nowrap;
        font-size: 12px;
        font-weight: 700;
        color: #475569;
    }

    .ccu-table td {
        padding: 14px 10px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        font-size: 13px;
        color: #334155;
        vertical-align: middle;
    }

    .ccu-table tbody tr:hover td {
        background: #fffdf5;
    }

    .ccu-table td strong {
        color: #172033;
        font-weight: 700;
    }

    .ccu-part-name {
        display: block;
        min-width: 120px;
        overflow-wrap: anywhere;
        line-height: 1.5;
    }

    .ccu-part-meta {
        display: block;
        margin-top: 6px;
        font-size: 11px;
        color: #64748b;
        line-height: 1.5;
    }

    .ccu-qty-input {
        width: 110px;
        min-height: 40px;
        padding: 8px 10px;
        text-align: right;
    }

    .ccu-stock-value {
        display: block;
        font-weight: 700;
        color: #166534;
        white-space: nowrap;
    }

    .ccu-stock-value.is-empty {
        color: #dc2626;
    }

    .ccu-input-invalid {
        border-color: #dc2626 !important;
        background: #fef2f2 !important;
    }

    .ccu-row-error {
        display: block;
        margin-top: 6px;
        font-size: 11px;
        line-height: 1.5;
        color: #dc2626;
        max-width: 150px;
    }

    .ccu-summary {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
        margin-top: 18px;
    }

    .ccu-summary-card {
        padding: 16px;
        border: 1px solid #d9e1ea;
        border-radius: 10px;
        background: #f8fafc;
    }

    .ccu-summary-label {
        display: block;
        margin-bottom: 8px;
        color: #64748b;
        font-size: 12px;
        font-weight: 600;
    }

    .ccu-summary-value {
        display: block;
        color: #172033;
        font-size: 24px;
        font-weight: 700;
        line-height: 1.4;
    }

    .ccu-summary-unit {
        font-size: 12px;
        color: #64748b;
    }

    .ccu-summary-detail {
        font-size: 15px;
        line-height: 1.8;
        overflow-wrap: anywhere;
    }

    .ccu-confirm {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 16px;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        background: #f8fafc;
        font-size: 13px;
        line-height: 1.7;
        color: #334155;
        cursor: pointer;
    }

    .ccu-confirm input {
        width: 17px;
        height: 17px;
        margin-top: 3px;
        accent-color: #eab308;
        flex-shrink: 0;
    }

    .ccu-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 22px;
        padding-top: 20px;
        border-top: 1px solid #e2e8f0;
    }

    .ccu-empty {
        padding: 26px 16px;
        text-align: center;
        color: #64748b;
        font-size: 13px;
        line-height: 1.7;
    }

    .ccu-container [hidden] {
        display: none !important;
    }

    @media (max-width: 768px) {

        .ccu-container {
            padding: 16px;
        }

        .ccu-grid,
        .ccu-info-grid,
        .ccu-summary {
            grid-template-columns: 1fr;
        }

        .ccu-section-header,
        .ccu-section-body {
            padding: 16px;
        }

        .ccu-footer .button {
            width: 100%;
        }

        .ccu-header-actions {
            width: 100%;
            justify-content: flex-start;
        }
    }
</style>

<div class="panel">

    <div class="panel-heading">

        <div>
            <p class="eyebrow">CONSIGNMENT USAGE</p>
            <h3>Catat Penggunaan Parts</h3>
        </div>

        <div class="ccu-header-actions">

            <a
                href="{{ route('consignment-contracts.show', $contract) }}"
                class="button button-ghost"
            >
                &larr; Kembali ke Kontrak
            </a>

        </div>

    </div>

    <div class="ccu-container">

        {{-- VALIDASI ERROR --}}

        @if($errors->any())

            <div
                class="error-box access-error"
                style="margin-bottom:20px;"
            >
                <strong>Periksa data berikut:</strong>

                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>

            </div>

        @endif

        {{-- INFORMASI KONTRAK --}}

        <section class="ccu-section">

            <div class="ccu-section-header">

                <h3>Informasi Kontrak Consignment</h3>

                <span class="status active">
                    {{ $contract->status_label }}
                </span>

            </div>

            <div class="ccu-section-body">

                <div class="ccu-info-grid">

                    <div class="ccu-info-field">

                        <span class="ccu-info-label">
                            NOMOR KONTRAK
                        </span>

                        <span class="ccu-info-value">
                            {{ $contract->contract_number }}
                        </span>

                    </div>

                    <div class="ccu-info-field">

                        <span class="ccu-info-label">
                            TANGGAL KONTRAK
                        </span>

                        <span class="ccu-info-value">
                            {{ $contract->contract_date->format('d/m/Y') }}
                        </span>

                    </div>

                    <div class="ccu-info-field">

                        <span class="ccu-info-label">
                            NAMA CUSTOMER
                        </span>

                        <span class="ccu-info-value">
                            {{ $contract->customer?->name ?? '-' }}
                        </span>

                    </div>

                    <div class="ccu-info-field ccu-full">

                        <span class="ccu-info-label">
                            ALAMAT CUSTOMER
                        </span>

                        <span class="ccu-info-value">
                            {{ $contract->customer?->address ?: '-' }}
                        </span>

                    </div>

                </div>

            </div>

        </section>

        {{-- CEK KETERSEDIAAN GUDANG DAN KONTRAK --}}

        @if($warehouses->isEmpty())

            <div class="ccu-notice">

                <strong>
                    Gudang Consignment Customer belum tersedia.
                </strong>

                <div>
                    Silakan buat atau aktifkan gudang milik
                    customer ini melalui menu Master gudang
                    sebelum mencatat penggunaan parts.
                </div>

            </div>

        @elseif($contract->items->isEmpty())

            <div class="ccu-notice">
                Kontrak ini belum memiliki item parts.
                Penggunaan parts tidak dapat dicatat.
            </div>

        @elseif(!$contract->isActive())

            <div class="ccu-notice">
                Kontrak ini sudah tidak aktif.
                Penggunaan parts tidak dapat dicatat.
            </div>

        @else

            {{-- FORM PENGGUNAAN PARTS --}}

            <form
                method="POST"
                action="{{ route('consignment-contracts.usages.store', $contract) }}"
                enctype="multipart/form-data"
                id="ccuUsageForm"
            >

                @csrf

                <section class="ccu-section">

                    <div class="ccu-section-header">
                        <h3>Data Berita Acara Pemakaian</h3>
                    </div>

                    <div class="ccu-section-body">

                        <div class="ccu-grid">

                            {{-- PILIH GUDANG CUSTOMER --}}

                            <div class="ccu-full">

                                <label for="ccuWarehouse" class="ccu-label">

                                    Gudang Customer

                                    <span class="ccu-required">*</span>

                                </label>

                                <select
                                    name="warehouse_id"
                                    id="ccuWarehouse"
                                    class="ccu-control"
                                    required
                                >

                                    <option value="">
                                        -- Pilih Gudang Customer --
                                    </option>

                                    @foreach($warehouses as $warehouse)

                                        <option
                                            value="{{ $warehouse->id }}"
                                            @selected(
                                                (string) $selectedWarehouseId
                                                === (string) $warehouse->id
                                            )
                                        >
                                            {{ $warehouse->name }}
                                            ({{ $warehouse->code }})
                                        </option>

                                    @endforeach

                                </select>

                                <small class="ccu-help">
                                    Saldo stok akan dikurangi
                                    dari gudang yang dipilih.
                                </small>

                                @error('warehouse_id')
                                    <small class="ccu-error">
                                        {{ $message }}
                                    </small>
                                @enderror

                            </div>

                            {{-- UPLOAD BERITA ACARA --}}

                            <div class="ccu-full">

                                <label for="ccuDocument" class="ccu-label">

                                    Upload Berita Acara Pemakaian

                                    <span class="ccu-required">*</span>

                                </label>

                                <input
                                    type="file"
                                    name="document"
                                    id="ccuDocument"
                                    class="ccu-control"
                                    accept=".xlsx,.pdf,.jpg,.jpeg,.png"
                                    required
                                >

                                <small class="ccu-help">

                                    Format Excel (.xlsx), PDF, JPG,
                                    JPEG atau PNG. Maksimal 10 MB.

                                    Gunakan Excel untuk mencatat
                                    penggunaan parts secara otomatis.

                                </small>

                                @error('document')
                                    <small class="ccu-error">
                                        {{ $message }}
                                    </small>
                                @enderror

                            </div>

                            {{-- PETUNJUK FORMAT EXCEL --}}

                            <div class="ccu-full ccu-excel-notice">

                                <strong>
                                    Format Upload Excel Berita Acara
                                </strong>

                                <div class="ccu-excel-columns">
                                    Tanggal | Nomor Dokumen | Part Number |
                                    Deskripsi | Qty Pemakaian
                                </div>

                                <ul>

                                    <li>
                                        Gunakan format file .xlsx.
                                    </li>

                                    <li>
                                        Letakkan judul kolom di baris pertama
                                        pada sheet pertama.
                                    </li>

                                    <li>
                                        Gunakan nomor part WAF
                                        yang terdaftar pada kontrak.
                                    </li>

                                    <li>
                                        Satu file untuk satu Berita Acara.
                                        Tanggal dan nomor dokumen harus sama
                                        pada seluruh baris data.
                                    </li>

                                    <li>
                                        Gunakan format Text untuk kolom
                                        Nomor Dokumen dan Part Number.
                                    </li>

                                    <li>
                                        Maksimal 100 item parts per file.
                                        Jangan gunakan rumus atau nomor part ganda.
                                    </li>

                                </ul>

                            </div>

                            {{-- NOTIFIKASI MODE EXCEL --}}

                            <div
                                class="ccu-full ccu-excel-notice"
                                id="ccuExcelModeNotice"
                                hidden
                            >

                                <strong>Mode Upload Excel Aktif</strong>

                                <div>
                                    Tanggal, nomor Berita Acara dan jumlah
                                    pemakaian akan dibaca secara otomatis
                                    dari file Excel.
                                </div>

                                <div>
                                    Sistem akan memvalidasi isi dokumen
                                    dan saldo stok saat data disimpan.
                                </div>

                            </div>

                            {{-- TANGGAL PENGGUNAAN MANUAL --}}

                            <div id="ccuManualDate">

                                <label for="ccuUsageDate" class="ccu-label">

                                    Tanggal Penggunaan

                                    <span class="ccu-required">*</span>

                                </label>

                                <input
                                    type="date"
                                    name="usage_date"
                                    id="ccuUsageDate"
                                    class="ccu-control"
                                    value="{{ old('usage_date', now()->format('Y-m-d')) }}"
                                    min="{{ $contract->contract_date->format('Y-m-d') }}"
                                    max="{{ now()->format('Y-m-d') }}"
                                    required
                                >

                                @error('usage_date')
                                    <small class="ccu-error">
                                        {{ $message }}
                                    </small>
                                @enderror

                            </div>

                            {{-- NOMOR BERITA ACARA MANUAL --}}

                            <div id="ccuManualReference">

                                <label for="ccuReference" class="ccu-label">
                                    Nomor Berita Acara
                                </label>

                                <input
                                    type="text"
                                    name="reference_number"
                                    id="ccuReference"
                                    class="ccu-control"
                                    value="{{ old('reference_number') }}"
                                    maxlength="150"
                                    placeholder="Masukkan nomor berita acara"
                                    autocomplete="off"
                                >

                                <small class="ccu-help">
                                    Opsional, sesuai nomor
                                    pada laporan customer.
                                </small>

                                @error('reference_number')
                                    <small class="ccu-error">
                                        {{ $message }}
                                    </small>
                                @enderror

                            </div>

                            {{-- CATATAN TAMBAHAN --}}

                            <div class="ccu-full">

                                <label for="ccuNotes" class="ccu-label">
                                    Catatan Tambahan
                                </label>

                                <textarea
                                    name="notes"
                                    id="ccuNotes"
                                    class="ccu-control"
                                    rows="4"
                                    maxlength="5000"
                                    placeholder="Masukkan catatan penggunaan parts jika diperlukan"
                                >{{ old('notes') }}</textarea>

                                @error('notes')
                                    <small class="ccu-error">
                                        {{ $message }}
                                    </small>
                                @enderror

                            </div>

                        </div>

                    </div>

                </section>

                {{-- TABEL PENGGUNAAN PARTS --}}

                <section class="ccu-section">

                    <div class="ccu-section-header">

                        <h3>Daftar Penggunaan Item Parts</h3>

                        <span class="ccu-help" style="margin:0;">
                            {{ $contract->items->count() }} jenis item
                        </span>

                    </div>

                    <div class="ccu-section-body">

                        <div
                            class="ccu-info-notice"
                            id="ccuManualNotice"
                        >

                            Masukkan Qty Terpakai sesuai
                            Berita Acara Pemakaian customer.

                            Item yang tidak digunakan
                            dapat dikosongkan atau diisi 0.

                        </div>

                        <div
                            class="ccu-info-notice"
                            id="ccuExcelItemsNotice"
                            hidden
                        >

                            Qty Terpakai akan diambil dari file Excel.

                            Tabel berikut hanya menampilkan
                            informasi item dan saldo stok customer.

                        </div>

                        <div class="ccu-table-wrap">

                            <table class="ccu-table">

                                <thead>

                                    <tr>

                                        <th>No</th>

                                        <th>Item Parts</th>

                                        <th>Qty Kebutuhan</th>

                                        <th>Qty Dikirim</th>

                                        <th>Qty Terpakai Sebelumnya</th>

                                        <th>Saldo Stock</th>

                                        <th>Unit</th>

                                        <th>Qty Terpakai</th>

                                    </tr>

                                </thead>

                                <tbody>

                                    @foreach($contract->items as $index => $item)

                                        @php

                                            $shippedQuantity = (float) (
                                                $shipmentTotals->get($item->id, 0)
                                            );

                                            $usedQuantity = (float) (
                                                $usageTotals->get($item->id, 0)
                                            );

                                            $productAvailable =
                                                $item->product
                                                && $item->product->is_active
                                                && $item->product->track_inventory
                                                && !$item->product->trashed();

                                        @endphp

                                        <tr
                                            data-ccu-row
                                            data-product-id="{{ $item->product_id }}"
                                            data-product-active="{{ $productAvailable ? '1' : '0' }}"
                                            data-part-number="{{ $item->part_number }}"
                                            data-unit="{{ $item->unit }}"
                                        >

                                            <td>

                                                {{ $loop->iteration }}

                                                <input
                                                    type="hidden"
                                                    name="items[{{ $index }}][contract_item_id]"
                                                    value="{{ $item->id }}"
                                                    data-ccu-item-id
                                                >

                                            </td>

                                            <td>

                                                <strong class="ccu-part-name">
                                                    {{ $item->part_name }}
                                                </strong>

                                                <span class="ccu-part-meta">
                                                    WAF No:
                                                    {{ $item->part_number }}
                                                </span>

                                                <span class="ccu-part-meta">
                                                    Customer No:
                                                    {{ $item->customer_part_number ?: '-' }}
                                                </span>

                                                @if(!$productAvailable)

                                                    <small class="ccu-error">
                                                        Produk tidak tersedia
                                                        untuk transaksi stok.
                                                    </small>

                                                @endif

                                            </td>

                                            <td>
                                                {{ $formatQty($item->required_quantity) }}
                                            </td>

                                            <td>
                                                {{ $formatQty($shippedQuantity) }}
                                            </td>

                                            <td>
                                                {{ $formatQty($usedQuantity) }}
                                            </td>

                                            <td>

                                                <span
                                                    class="ccu-stock-value"
                                                    data-ccu-stock
                                                >
                                                    -
                                                </span>

                                            </td>

                                            <td>
                                                {{ $item->unit ?: '-' }}
                                            </td>

                                            <td>

                                                <input
                                                    type="number"
                                                    name="items[{{ $index }}][quantity]"
                                                    class="ccu-control ccu-qty-input"
                                                    data-ccu-quantity
                                                    min="0"
                                                    max="99999999"
                                                    step="0.0001"
                                                    inputmode="decimal"
                                                    value="{{ $productAvailable
                                                        ? $oldQuantities->get($item->id, '')
                                                        : '' }}"
                                                    placeholder="0"
                                                    @disabled(!$productAvailable)
                                                >

                                                <small
                                                    class="ccu-row-error"
                                                    data-ccu-row-error
                                                    hidden
                                                ></small>

                                                @error('items.' . $index . '.quantity')

                                                    <small class="ccu-error">
                                                        {{ $message }}
                                                    </small>

                                                @enderror

                                            </td>

                                        </tr>

                                    @endforeach

                                </tbody>

                            </table>

                        </div>

                        {{-- RINGKASAN PENGGUNAAN MANUAL --}}

                        <div class="ccu-summary" id="ccuManualSummary">

                            <div class="ccu-summary-card">

                                <span class="ccu-summary-label">
                                    Jenis Item Digunakan
                                </span>

                                <strong
                                    class="ccu-summary-value"
                                    id="ccuSelectedCount"
                                >
                                    0
                                </strong>

                                <span class="ccu-summary-unit">
                                    Jenis item
                                </span>

                            </div>

                            <div class="ccu-summary-card">

                                <span class="ccu-summary-label">
                                    Total Qty Terpakai
                                </span>

                                <div
                                    class="ccu-summary-value ccu-summary-detail"
                                    id="ccuTotalQuantity"
                                >
                                    0
                                </div>

                            </div>

                        </div>

                    </div>

                </section>

                {{-- INFORMASI DAMPAK TRANSAKSI --}}

                <div class="ccu-notice">

                    <strong>Informasi Perubahan Stok</strong>

                    <div>
                        Setelah Berita Acara berhasil disimpan,
                        sistem akan mengurangi saldo stok
                        gudang customer sesuai Qty Terpakai.
                    </div>

                    <div>
                        Total Master Stock juga akan
                        berkurang dengan jumlah yang sama.

                        Stok gudang Consignment WAF
                        tidak berubah.
                    </div>

                    <div>
                        Jangan mencatat kembali pemakaian
                        yang sama melalui Stock Out manual.
                    </div>

                </div>

                {{-- KONFIRMASI --}}

                <label class="ccu-confirm">

                    <input
                        type="checkbox"
                        name="confirmed"
                        id="ccuConfirmed"
                        value="1"
                        required
                    >

                    <span id="ccuConfirmationText">

                        Saya telah memeriksa tanggal,
                        dokumen Berita Acara, gudang customer,
                        item parts dan jumlah pemakaian.

                        Penggunaan ini belum pernah
                        dicatat sebelumnya.

                    </span>

                </label>

                @error('confirmed')

                    <small class="ccu-error">
                        {{ $message }}
                    </small>

                @enderror

                {{-- TOMBOL AKSI --}}

                <div class="ccu-footer">

                    <a
                        href="{{ route('consignment-contracts.show', $contract) }}"
                        class="button button-ghost"
                    >
                        Batal
                    </a>

                    <button
                        type="submit"
                        class="button button-primary"
                        id="ccuSubmitButton"
                    >
                        Simpan Penggunaan Parts
                    </button>

                </div>

            </form>

        @endif

    </div>

</div>

<script>

    document.addEventListener('DOMContentLoaded', function () {

        const form = document.getElementById('ccuUsageForm');

        if (!form) {
            return;
        }

        const warehouse = document.getElementById('ccuWarehouse');

        const documentInput = document.getElementById('ccuDocument');

        const usageDate = document.getElementById('ccuUsageDate');

        const reference = document.getElementById('ccuReference');

        const selectedCount = document.getElementById('ccuSelectedCount');

        const totalQuantity = document.getElementById('ccuTotalQuantity');

        const submitButton = document.getElementById('ccuSubmitButton');

        const confirmed = document.getElementById('ccuConfirmed');

        const manualDate = document.getElementById('ccuManualDate');

        const manualReference = document.getElementById('ccuManualReference');

        const manualNotice = document.getElementById('ccuManualNotice');

        const excelModeNotice = document.getElementById('ccuExcelModeNotice');

        const excelItemsNotice = document.getElementById('ccuExcelItemsNotice');

        const manualSummary = document.getElementById('ccuManualSummary');

        const confirmationText = document.getElementById('ccuConfirmationText');

        const rows = Array.from(
            form.querySelectorAll('[data-ccu-row]')
        );

        const balances = @json($balancesByWarehouse);

        let submitting = false;

        /*
        |--------------------------------------------------------------------------
        | CEK MODE UPLOAD EXCEL
        |--------------------------------------------------------------------------
        */

        function isExcelMode() {

            const file = documentInput.files[0];

            if (!file) {
                return false;
            }

            return file.name.toLowerCase().endsWith('.xlsx');
        }

        /*
        |--------------------------------------------------------------------------
        | FORMAT QUANTITY
        |--------------------------------------------------------------------------
        */

        function formatQty(value) {

            return new Intl.NumberFormat('id-ID', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 4
            }).format(Number(value) || 0);

        }

        function roundQty(value) {
            return Math.round(Number(value) * 10000) / 10000;
        }

        /*
        |--------------------------------------------------------------------------
        | AMBIL SALDO GUDANG
        |--------------------------------------------------------------------------
        */

        function getBalance(productId) {

            if (!warehouse.value) {
                return 0;
            }

            const warehouseBalances = balances[warehouse.value] || {};

            return roundQty(
                Number(warehouseBalances[productId] || 0)
            );
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI PER BARIS
        |--------------------------------------------------------------------------
        */

        function setRowError(row, message) {

            const input = row.querySelector('[data-ccu-quantity]');

            const error = row.querySelector('[data-ccu-row-error]');

            input.classList.toggle(
                'ccu-input-invalid',
                Boolean(message)
            );

            error.textContent = message || '';

            error.hidden = !message;
        }

        function validateRow(row) {

            const input = row.querySelector('[data-ccu-quantity]');

            if (isExcelMode() || input.disabled) {

                setRowError(row, '');

                return true;
            }

            if (
                input.validity.badInput
                || input.validity.stepMismatch
            ) {

                setRowError(
                    row,
                    'Masukkan quantity yang valid, maksimal 4 angka desimal.'
                );

                return false;
            }

            const quantity = Number(input.value || 0);

            const available = Math.max(
                0,
                getBalance(row.dataset.productId)
            );

            if (!Number.isFinite(quantity) || quantity < 0) {

                setRowError(row, 'Qty tidak valid.');

                return false;
            }

            if (quantity > 99999999) {

                setRowError(row, 'Qty melebihi batas maksimal.');

                return false;
            }

            if (roundQty(quantity) > available) {

                setRowError(row, 'Qty melebihi saldo stok.');

                return false;
            }

            setRowError(row, '');

            return true;
        }

        /*
        |--------------------------------------------------------------------------
        | UPDATE RINGKASAN
        |--------------------------------------------------------------------------
        */

        function updateSummary() {

            if (isExcelMode()) {

                selectedCount.textContent = '-';

                totalQuantity.textContent = 'Dibaca dari Excel';

                return {
                    count: 0,
                    valid: true
                };
            }

            let count = 0;

            let allValid = true;

            const quantitiesByUnit = new Map();

            rows.forEach(function (row) {

                const input = row.querySelector('[data-ccu-quantity]');

                const quantity = Number(input.value || 0);

                if (!validateRow(row)) {
                    allValid = false;
                }

                if (
                    input.disabled
                    || !Number.isFinite(quantity)
                    || quantity <= 0
                ) {
                    return;
                }

                count++;

                const unit = row.dataset.unit || 'Unit';

                quantitiesByUnit.set(
                    unit,
                    roundQty(
                        (quantitiesByUnit.get(unit) || 0) + quantity
                    )
                );

            });

            selectedCount.textContent = String(count);

            totalQuantity.textContent = '';

            if (quantitiesByUnit.size === 0) {

                totalQuantity.textContent = '0';

            } else {

                quantitiesByUnit.forEach(function (quantity, unit) {

                    const line = document.createElement('div');

                    line.textContent = formatQty(quantity) + ' ' + unit;

                    totalQuantity.appendChild(line);

                });

            }

            return {
                count: count,
                valid: allValid
            };
        }

        /*
        |--------------------------------------------------------------------------
        | UPDATE SALDO STOK
        |--------------------------------------------------------------------------
        */

        function updateStockBalances() {

            const excelMode = isExcelMode();

            rows.forEach(function (row) {

                const balanceDisplay = row.querySelector('[data-ccu-stock]');

                const input = row.querySelector('[data-ccu-quantity]');

                const itemId = row.querySelector('[data-ccu-item-id]');

                const active = row.dataset.productActive === '1';

                itemId.disabled = excelMode;

                const available = warehouse.value
                    ? getBalance(row.dataset.productId)
                    : 0;

                if (!warehouse.value) {

                    balanceDisplay.textContent = '-';

                    balanceDisplay.classList.remove('is-empty');

                } else {

                    balanceDisplay.textContent = formatQty(available);

                    balanceDisplay.classList.toggle(
                        'is-empty',
                        available <= 0
                    );

                }

                input.max = String(
                    Math.min(
                        99999999,
                        Math.max(0, available)
                    )
                );

                input.disabled =
                    excelMode
                    || !warehouse.value
                    || !active;

                input.placeholder = excelMode
                    ? 'Excel'
                    : '0';

                if (!active) {
                    input.value = '';
                }

                validateRow(row);

            });

            updateSummary();

        }

        /*
        |--------------------------------------------------------------------------
        | SESUAIKAN FORM DENGAN JENIS DOKUMEN
        |--------------------------------------------------------------------------
        */

        function updateInputMode() {

            const excelMode = isExcelMode();

            manualDate.hidden = excelMode;

            manualReference.hidden = excelMode;

            usageDate.disabled = excelMode;

            usageDate.required = !excelMode;

            reference.disabled = excelMode;

            manualNotice.hidden = excelMode;

            manualSummary.hidden = excelMode;

            excelModeNotice.hidden = !excelMode;

            excelItemsNotice.hidden = !excelMode;

            if (excelMode) {

                confirmationText.textContent =
                    'Saya telah memeriksa isi file Excel, '
                    + 'tanggal, nomor dokumen, gudang customer, '
                    + 'item parts dan jumlah pemakaian. '
                    + 'Penggunaan ini belum pernah dicatat sebelumnya.';

                submitButton.textContent = 'Import dan Simpan Penggunaan';

            } else {

                confirmationText.textContent =
                    'Saya telah memeriksa tanggal, dokumen '
                    + 'Berita Acara, gudang customer, item parts '
                    + 'dan jumlah pemakaian. Penggunaan ini '
                    + 'belum pernah dicatat sebelumnya.';

                submitButton.textContent = 'Simpan Penggunaan Parts';

            }

            updateStockBalances();
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI DOKUMEN
        |--------------------------------------------------------------------------
        */

        function validateDocument() {

            documentInput.setCustomValidity('');

            const file = documentInput.files[0];

            if (!file) {
                return false;
            }

            const allowedExtensions = [
                'xlsx',
                'pdf',
                'jpg',
                'jpeg',
                'png'
            ];

            const extension = file.name
                .split('.')
                .pop()
                .toLowerCase();

            if (!allowedExtensions.includes(extension)) {

                documentInput.setCustomValidity(
                    'Format file harus Excel (.xlsx), PDF, JPG, JPEG atau PNG.'
                );

                return false;
            }

            if (file.size > 10 * 1024 * 1024) {

                documentInput.setCustomValidity(
                    'Ukuran file maksimal 10 MB.'
                );

                return false;
            }

            return true;
        }

        /*
        |--------------------------------------------------------------------------
        | EVENT GUDANG
        |--------------------------------------------------------------------------
        */

        warehouse.addEventListener('change', function () {

            confirmed.checked = false;

            updateStockBalances();

        });

        /*
        |--------------------------------------------------------------------------
        | EVENT QTY MANUAL
        |--------------------------------------------------------------------------
        */

        rows.forEach(function (row) {

            const input = row.querySelector('[data-ccu-quantity]');

            input.addEventListener('input', function () {

                confirmed.checked = false;

                updateSummary();

            });

        });

        usageDate.addEventListener('change', function () {
            confirmed.checked = false;
        });

        reference.addEventListener('input', function () {
            confirmed.checked = false;
        });

        /*
        |--------------------------------------------------------------------------
        | EVENT UPLOAD FILE
        |--------------------------------------------------------------------------
        */

        documentInput.addEventListener('change', function () {

            confirmed.checked = false;

            updateInputMode();

            if (!validateDocument()) {
                documentInput.reportValidity();
            }

        });

        /*
        |--------------------------------------------------------------------------
        | SUBMIT FORM
        |--------------------------------------------------------------------------
        */

        form.addEventListener('submit', function (event) {

            if (submitting) {

                event.preventDefault();

                return;
            }

            if (!warehouse.value) {

                event.preventDefault();

                alert('Silakan pilih gudang customer.');

                warehouse.focus();

                return;
            }

            if (!validateDocument()) {

                event.preventDefault();

                documentInput.reportValidity();

                return;
            }

            const excelMode = isExcelMode();

            let confirmationMessage = '';

            /*
            |--------------------------------------------------------------
            | MODE EXCEL OTOMATIS
            |--------------------------------------------------------------
            */

            if (excelMode) {

                confirmationMessage =
                    'Import dan simpan Berita Acara dari file Excel?\n\n'
                    + 'Sistem akan membaca tanggal, nomor dokumen, '
                    + 'nomor part dan Qty Pemakaian dari Excel.\n\n'
                    + 'Jika data valid, saldo gudang customer '
                    + 'dan Master Stock akan dikurangi '
                    + 'sesuai jumlah pemakaian.\n\n'
                    + 'Pastikan dokumen belum pernah dicatat sebelumnya.';

            } else {

                /*
                |----------------------------------------------------------
                | MODE INPUT MANUAL
                |----------------------------------------------------------
                */

                const result = updateSummary();

                if (!result.valid) {

                    event.preventDefault();

                    alert(
                        'Periksa kembali Qty Terpakai. '
                        + 'Pastikan tidak melebihi saldo stok customer.'
                    );

                    return;
                }

                if (result.count < 1) {

                    event.preventDefault();

                    alert(
                        'Isi Qty Terpakai pada minimal satu item parts.'
                    );

                    return;
                }

                confirmationMessage =
                    'Simpan Berita Acara Pemakaian untuk '
                    + result.count
                    + ' jenis item parts?\n\n'
                    + 'Saldo stok customer dan Master Stock '
                    + 'akan dikurangi sesuai Qty Terpakai.\n\n'
                    + 'Pastikan data sudah benar dan belum '
                    + 'pernah dicatat sebelumnya.';

            }

            if (!confirmed.checked) {

                event.preventDefault();

                alert(
                    'Silakan centang konfirmasi penggunaan parts.'
                );

                return;
            }

            if (!window.confirm(confirmationMessage)) {

                event.preventDefault();

                return;
            }

            submitting = true;

            submitButton.disabled = true;

            submitButton.textContent = excelMode
                ? 'Memproses File Excel...'
                : 'Menyimpan Penggunaan Parts...';

        });

        /*
        |--------------------------------------------------------------------------
        | INITIAL LOAD
        |--------------------------------------------------------------------------
        */

        updateInputMode();

    });

</script>

@endsection