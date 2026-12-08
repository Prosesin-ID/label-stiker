@extends('layouts.app')

@section('title', $deliveryOrder->exists ? 'Edit Delivery Order' : 'Buat Delivery Order')
@section('eyebrow', 'PENGIRIMAN')
@section('heading', $deliveryOrder->exists ? 'Edit Delivery Order' : 'Buat Delivery Order')

@section('content')

@php
    $existingItems = old(
        'items',
        $deliveryOrder->exists
            ? $deliveryOrder->items->map(fn ($item) => [
                'product_id' => $item->product_id,
                'quantity' => $item->quantity,
                'unit' => $item->unit,
                'weight' => $item->weight,
            ])->all()
            : [
                [
                    'product_id' => '',
                    'quantity' => '',
                    'unit' => '',
                    'weight' => '',
                ],
            ]
    );

    $selectedDoType = old(
        'do_type',
        $deliveryOrder->do_type
    );

    $selectedWarehouse = old(
        'warehouse_id',
        $deliveryOrder->warehouse_id
    );

    $selectedDestinationWarehouse = old(
        'destination_warehouse_id',
        $deliveryOrder->destination_warehouse_id
    );

    /*
    |--------------------------------------------------------------------------
    | MASTER EKSPEDISI
    |--------------------------------------------------------------------------
    */

    $selectedShipVia = strtoupper(trim((string) old(
        'ship_via',
        $deliveryOrder->ship_via
    )));

    $selectedExpedition = (string) old(
        'expedition_id',
        $deliveryOrder->expedition_id
    );

    $originalShipVia = strtoupper(trim(
        (string) $deliveryOrder->ship_via
    ));

    $originalExpeditionId = (string) (
        $deliveryOrder->expedition_id ?? ''
    );

    $originalExpeditionName =
        $deliveryOrder->expedition_name ?? '';
@endphp

<style>

    .do-type-information {
        padding: 14px 16px;
        margin-top: 16px;
        border: 1px solid #bae6fd;
        border-radius: 10px;
        background: #f0f9ff;
        color: #075985;
        font-size: 13px;
        line-height: 1.6;
    }

    .do-type-information strong {
        display: block;
        margin-bottom: 4px;
    }

    .do-stock-note {
        margin-top: 10px;
        font-size: 12px;
        line-height: 1.6;
        color: #64748b;
    }

    .do-warehouse-help {
        display: block;
        margin-top: 6px;
        font-size: 12px;
        color: #64748b;
    }

    [data-do-hidden][hidden] {
        display: none !important;
    }

    /*
    |--------------------------------------------------------------------------
    | INFORMASI MASTER EKSPEDISI
    |--------------------------------------------------------------------------
    */

    .do-expedition-help {
        display: block;
        margin-top: 7px;
        color: #64748b;
        font-size: 12px;
        line-height: 1.6;
    }

    .do-expedition-information {
        margin-top: 12px;
        padding: 14px 16px;
        border: 1px solid #e5e7df;
        border-radius: 10px;
        background: #fafaf6;
        color: #535750;
        font-size: 12px;
        line-height: 1.6;
    }

    .do-expedition-information strong {
        display: block;
        margin-bottom: 4px;
        color: #292b25;
        font-size: 13px;
    }

    .do-expedition-information.is-selected {
        border-color: #ead18a;
        background: #fffdf4;
    }

    .do-expedition-information.is-history {
        border-color: #f0cc80;
        background: #fffbeb;
        color: #92400e;
    }

</style>

<div class="builder-layout delivery-builder">

    <form
        method="POST"
        action="{{ $deliveryOrder->exists
            ? route('delivery-orders.update', $deliveryOrder)
            : route('delivery-orders.store') }}"
        class="builder-form delivery-order-form"
        data-delivery-order-form
    >

        @csrf

        @if($deliveryOrder->exists)
            @method('PUT')
        @endif

        {{-- INTRO --}}

        <div class="builder-intro">

            <span class="live-dot"></span>

            <div>

                <h2>
                    {{ $deliveryOrder->exists
                        ? 'Edit data, lalu cetak ulang.'
                        : 'Satu form, DO langsung jadi.' }}
                </h2>

                <p>
                    Pilih jenis Delivery Order, pelanggan,
                    gudang, part dan ekspedisi,
                    lalu simpan atau buka PDF.
                </p>

            </div>

        </div>

        {{-- VALIDATION ERROR --}}

        @if($errors->any())

            <div class="error-box">

                <strong>
                    DO belum dapat disimpan:
                </strong>

                <ul>

                    @foreach($errors->all() as $error)

                        <li>{{ $error }}</li>

                    @endforeach

                </ul>

            </div>

        @endif

        {{-- ============================================
             STEP 01 - JENIS DELIVERY ORDER
        ============================================= --}}

        <section class="form-step">

            <div class="step-heading">

                <span>01</span>

                <div>

                    <p class="eyebrow">
                        JENIS DOKUMEN
                    </p>

                    <h3>
                        Pilih jenis Delivery Order
                    </h3>

                </div>

            </div>

            <div class="form-grid">

                <div class="field field-span-2">

                    <label for="deliveryOrderType">
                        Jenis Delivery Order <b>*</b>
                    </label>

                    <select
                        id="deliveryOrderType"
                        name="do_type"
                        required
                    >

                        <option value="">
                            Pilih jenis Delivery Order
                        </option>

                        <option
                            value="normal"
                            @selected($selectedDoType === 'normal')
                        >
                            Delivery Order Normal
                        </option>

                        <option
                            value="consignment"
                            @selected($selectedDoType === 'consignment')
                        >
                            Delivery Order Consignment
                        </option>

                    </select>

                </div>

            </div>

            <div
                class="do-type-information"
                id="doTypeInformation"
            >

                <strong id="doTypeInformationTitle">
                    Informasi Delivery Order
                </strong>

                <span id="doTypeInformationText">
                    Pilih jenis Delivery Order terlebih dahulu.
                </span>

            </div>

            <p class="do-stock-note">

                Delivery Order merupakan dokumen pengiriman.
                Penyimpanan dan pencetakan dokumen ini tidak
                melakukan pengurangan atau perpindahan stok.

            </p>

        </section>

        {{-- ============================================
             STEP 02 - PELANGGAN
        ============================================= --}}

        <section class="form-step">

            <div class="step-heading">

                <span>02</span>

                <div>

                    <p class="eyebrow">
                        PELANGGAN
                    </p>

                    <h3>
                        Tujuan dan penerima
                    </h3>

                </div>

            </div>

            <div class="form-grid">

                {{-- CUSTOMER TO --}}

                <div class="field">

                    <label for="toPartner">
                        To <b>*</b>
                    </label>

                    <select
                        id="toPartner"
                        name="to_partner_id"
                        required
                    >

                        <option value="">
                            Pilih customer
                        </option>

                        @foreach($customers as $customer)

                            <option
                                value="{{ $customer->id }}"
                                data-address="{{ $customer->address }}"
                                data-phone="{{ $customer->phone }}"
                                @selected(
                                    (string) old(
                                        'to_partner_id',
                                        $deliveryOrder->to_partner_id
                                    ) === (string) $customer->id
                                )
                            >
                                {{ $customer->code }}
                                —
                                {{ $customer->name }}
                            </option>

                        @endforeach

                        <option value="__add_customer__">
                            ＋ Tambah customer…
                        </option>

                    </select>

                    <button
                        class="text-button"
                        type="button"
                        data-add-customer
                        data-customer-target="#toPartner"
                    >
                        ＋ Tambah customer
                    </button>

                </div>

                {{-- TO PROJECT --}}

                <div class="field">

                    <label for="toProject">
                        Project / Department / Site
                    </label>

                    <input
                        id="toProject"
                        name="to_project_site"
                        value="{{ old(
                            'to_project_site',
                            $deliveryOrder->to_project_site
                        ) }}"
                    >

                </div>

                {{-- TO ADDRESS --}}

                <div class="field field-span-2">

                    <label for="toAddress">
                        Alamat To <b>*</b>
                    </label>

                    <textarea
                        id="toAddress"
                        name="to_address"
                        rows="3"
                        required
                    >{{ old('to_address', $deliveryOrder->to_address) }}</textarea>

                </div>

                {{-- SAME CUSTOMER --}}

                <div class="field field-span-2">

                    <label>

                        <input
                            type="checkbox"
                            id="sameDeliveryCustomer"
                        >

                        Penerima sama dengan pelanggan tujuan

                    </label>

                </div>

                {{-- SHIP TO --}}

                <div class="field">

                    <label for="shipToPartner">
                        Ship To <b>*</b>
                    </label>

                    <select
                        id="shipToPartner"
                        name="ship_to_partner_id"
                        required
                    >

                        <option value="">
                            Pilih penerima
                        </option>

                        @foreach($customers as $customer)

                            <option
                                value="{{ $customer->id }}"
                                data-address="{{ $customer->address }}"
                                data-phone="{{ $customer->phone }}"
                                @selected(
                                    (string) old(
                                        'ship_to_partner_id',
                                        $deliveryOrder->ship_to_partner_id
                                    ) === (string) $customer->id
                                )
                            >
                                {{ $customer->code }}
                                —
                                {{ $customer->name }}
                            </option>

                        @endforeach

                        <option value="__add_customer__">
                            ＋ Tambah customer…
                        </option>

                    </select>

                    <button
                        class="text-button"
                        type="button"
                        data-add-customer
                        data-customer-target="#shipToPartner"
                    >
                        ＋ Tambah customer
                    </button>

                </div>

                {{-- SHIP TO PROJECT --}}

                <div class="field">

                    <label for="shipToProject">
                        Project / Department / Site
                    </label>

                    <input
                        id="shipToProject"
                        name="ship_to_project_site"
                        value="{{ old(
                            'ship_to_project_site',
                            $deliveryOrder->ship_to_project_site
                        ) }}"
                    >

                </div>

                {{-- SHIP TO ADDRESS --}}

                <div class="field field-span-2">

                    <label for="shipToAddress">
                        Alamat Ship To <b>*</b>
                    </label>

                    <textarea
                        id="shipToAddress"
                        name="ship_to_address"
                        rows="3"
                        required
                    >{{ old('ship_to_address', $deliveryOrder->ship_to_address) }}</textarea>

                </div>

                {{-- PHONE --}}

                <div class="field">

                    <label for="shipToPhone">
                        Phone
                    </label>

                    <input
                        id="shipToPhone"
                        name="ship_to_phone"
                        value="{{ old(
                            'ship_to_phone',
                            $deliveryOrder->ship_to_phone
                        ) }}"
                    >

                </div>

            </div>

        </section>

        {{-- ============================================
             STEP 03 - GUDANG DELIVERY ORDER
        ============================================= --}}

        <section class="form-step">

            <div class="step-heading">

                <span>03</span>

                <div>

                    <p class="eyebrow">
                        INFORMASI GUDANG
                    </p>

                    <h3>
                        Pilih gudang pengiriman
                    </h3>

                </div>

            </div>

            <div class="form-grid">

                {{-- GUDANG ASAL --}}

                <div class="field field-span-2">

                    <label for="deliveryWarehouse">
                        Gudang asal <b>*</b>
                    </label>

                    <select
                        id="deliveryWarehouse"
                        name="warehouse_id"
                        required
                    >

                        <option value="">
                            Pilih gudang asal
                        </option>

                        @foreach($warehouses as $warehouse)

                            <option
                                value="{{ $warehouse->id }}"
                                data-warehouse-type="{{ $warehouse->warehouse_type }}"
                                @selected(
                                    (string) $selectedWarehouse
                                    === (string) $warehouse->id
                                )
                            >
                                {{ $warehouse->code }}
                                —
                                {{ $warehouse->name }}
                            </option>

                        @endforeach

                    </select>

                    <small
                        class="do-warehouse-help"
                        id="sourceWarehouseHelp"
                    >
                        Gudang akan disesuaikan dengan jenis DO.
                    </small>

                </div>

                {{-- GUDANG CUSTOMER TUJUAN --}}

                <div
                    class="field field-span-2"
                    id="destinationWarehouseField"
                    data-do-hidden
                    hidden
                >

                    <label for="deliveryDestinationWarehouse">
                        Gudang customer tujuan <b>*</b>
                    </label>

                    <select
                        id="deliveryDestinationWarehouse"
                        name="destination_warehouse_id"
                        disabled
                    >

                        <option value="">
                            Pilih gudang customer
                        </option>

                        @foreach($consignmentCustomerWarehouses as $warehouse)

                            <option
                                value="{{ $warehouse->id }}"
                                data-customer-id="{{ $warehouse->customer_id }}"
                                @selected(
                                    (string) $selectedDestinationWarehouse
                                    === (string) $warehouse->id
                                )
                            >
                                {{ $warehouse->code }}
                                —
                                {{ $warehouse->name }}
                                ({{ $warehouse->customer?->name ?? '-' }})
                            </option>

                        @endforeach

                    </select>

                    <small
                        class="do-warehouse-help"
                        id="destinationWarehouseHelp"
                    >
                        Gudang tujuan mengikuti customer
                        pada kolom TO.
                    </small>

                </div>

            </div>

        </section>

        {{-- ============================================
             STEP 04 - DETAIL PRODUK
        ============================================= --}}

        <section class="form-step">

            <div class="step-heading">

                <span>04</span>

                <div>

                    <p class="eyebrow">
                        MASTER DATA
                    </p>

                    <h3>
                        Pilih part dan isi Qty
                    </h3>

                </div>

            </div>

            <div
                id="deliveryOrderItems"
                class="delivery-item-list"
            ></div>

            <button
                class="button button-ghost"
                type="button"
                id="addDeliveryOrderItem"
            >
                ＋ Tambah part
            </button>

        </section>

        {{-- ============================================
             STEP 05 - DATA PENGIRIMAN
        ============================================= --}}

        <section class="form-step">

            <div class="step-heading">

                <span>05</span>

                <div>

                    <p class="eyebrow">
                        DATA PENGIRIMAN
                    </p>

                    <h3>
                        Lengkapi informasi DO
                    </h3>

                </div>

            </div>

            <div class="form-grid">

                {{-- DELIVERY DATE --}}

                <div class="field">

                    <label for="deliveryDate">
                        Tanggal DO <b>*</b>
                    </label>

                    <input
                        type="date"
                        id="deliveryDate"
                        name="delivery_date"
                        value="{{ old(
                            'delivery_date',
                            optional($deliveryOrder->delivery_date)
                                ->format('Y-m-d')
                        ) }}"
                        required
                    >

                </div>

                {{-- PURCHASE ORDER --}}

                <div class="field">

                    <label for="purchaseOrderNo">
                        P.O number
                    </label>

                    <input
                        id="purchaseOrderNo"
                        name="purchase_order_no"
                        maxlength="100"
                        value="{{ old(
                            'purchase_order_no',
                            $deliveryOrder->purchase_order_no
                        ) }}"
                        placeholder="Isi nomor PO"
                    >

                </div>

                {{-- FOB --}}

                <div class="field">

                    <label for="fob">
                        FOB
                    </label>

                    <input
                        id="fob"
                        name="fob"
                        maxlength="100"
                        value="{{ old(
                            'fob',
                            $deliveryOrder->fob
                        ) }}"
                        placeholder="Contoh: SITE PT. ABC"
                    >

                </div>

                {{-- ========================================
                     SHIP VIA - MASTER KATEGORI
                ========================================= --}}

                <div class="field">

                    <label for="shipVia">
                        Ship Via
                    </label>

                    <select
                        id="shipVia"
                        name="ship_via"
                    >

                        <option value="">
                            Pilih kategori pengiriman
                        </option>

                        @foreach($shippingCategories as $value => $label)

                            <option
                                value="{{ $value }}"
                                @selected(
                                    $selectedShipVia === $value
                                )
                            >
                                {{ $label }}
                            </option>

                        @endforeach

                        {{-- PERTAHANKAN KATEGORI DO LAMA --}}

                        @if(
                            $deliveryOrder->exists
                            && $originalShipVia !== ''
                            && ! array_key_exists(
                                $originalShipVia,
                                $shippingCategories
                            )
                        )

                            <option
                                value="{{ $originalShipVia }}"
                                @selected(
                                    $selectedShipVia === $originalShipVia
                                )
                            >
                                {{ $originalShipVia }} (Data lama)
                            </option>

                        @endif

                    </select>

                </div>

                {{-- ========================================
                     MASTER EKSPEDISI
                ========================================= --}}

                <div class="field field-span-2">

                    <label for="deliveryExpedition">
                        Perusahaan Ekspedisi (opsional)
                    </label>

                    <select
                        id="deliveryExpedition"
                        name="expedition_id"
                        data-original-id="{{ $originalExpeditionId }}"
                        data-original-category="{{ $originalShipVia }}"
                        data-original-name="{{ $originalExpeditionName }}"
                    >

                        <option value="">
                            Tanpa ekspedisi / pengiriman mandiri
                        </option>

                        @foreach($expeditions as $expedition)

                            <option
                                value="{{ $expedition->id }}"

                                data-company-name="{{ $expedition->company_name }}"

                                data-supports-air="{{ $expedition->supports_air ? '1' : '0' }}"

                                data-supports-sea="{{ $expedition->supports_sea ? '1' : '0' }}"

                                data-supports-land="{{ $expedition->supports_land ? '1' : '0' }}"

                                data-active="{{ $expedition->is_active ? '1' : '0' }}"

                                @selected(
                                    $selectedExpedition
                                    === (string) $expedition->id
                                )
                            >
                                {{ $expedition->company_name }}

                                @if(!$expedition->is_active)
                                    (Nonaktif - Histori)
                                @endif

                            </option>

                        @endforeach

                    </select>

                    <small
                        class="do-expedition-help"
                        id="expeditionHelp"
                    >
                        Pilih kategori Ship Via terlebih dahulu.
                    </small>

                    <div
                        class="do-expedition-information"
                        id="expeditionInformation"
                    >

                        <strong id="expeditionInformationTitle">
                            Informasi Ekspedisi
                        </strong>

                        <span id="expeditionInformationText">
                            Perusahaan ekspedisi diambil dari
                            Master Ekspedisi.
                        </span>

                    </div>

                </div>

                {{-- PACKAGES --}}

                <div class="field">

                    <label for="packages">
                        Packages
                    </label>

                    <input
                        id="packages"
                        name="packages"
                        maxlength="100"
                        value="{{ old(
                            'packages',
                            $deliveryOrder->packages
                        ) }}"
                        placeholder="Contoh: 2 COLLIE"
                    >

                </div>

                {{-- SHIPMENT --}}

                <div class="field">

                    <label for="shipment">
                        Shipment
                    </label>

                    <input
                        id="shipment"
                        name="shipment"
                        maxlength="100"
                        value="{{ old(
                            'shipment',
                            $deliveryOrder->shipment
                        ) }}"
                        placeholder="Informasi pengiriman"
                    >

                </div>

                {{-- DESCRIPTION --}}

                <div class="field field-span-2">

                    <label for="description">
                        Description / catatan
                    </label>

                    <textarea
                        id="description"
                        name="description"
                        rows="3"
                        maxlength="2000"
                    >{{ old('description', $deliveryOrder->description) }}</textarea>

                </div>

            </div>

        </section>

        {{-- ============================================
             ACTION BUTTON
        ============================================= --}}

        <div class="builder-actions">

            <a
                class="button button-ghost"
                href="{{ $deliveryOrder->exists
                    ? route('delivery-orders.show', $deliveryOrder)
                    : route('delivery-orders.index') }}"
            >
                Batal
            </a>

            <button
                class="button button-ghost"
                type="submit"
            >
                Simpan DO
            </button>

            @if(auth()->user()->canAccess('delivery_orders.print'))

                <button
                    class="button button-primary"
                    type="submit"
                    name="action"
                    value="print"
                >
                    ▣ Simpan & buka PDF
                </button>

            @endif

        </div>

        <p class="secure-note">

            {{ $deliveryOrder->exists
                ? 'Nomor DO tetap sama setelah diedit.'
                : 'Nomor DO dibuat otomatis saat disimpan.' }}

            Data tersimpan dan dapat diedit atau dicetak ulang.

        </p>

    </form>

    {{-- ============================================
         LIVE PREVIEW DELIVERY ORDER
    ============================================= --}}

    <aside class="preview-card delivery-preview">

        <div class="preview-heading">

            <div>

                <p class="eyebrow">
                    RINGKASAN
                </p>

                <h3>
                    Delivery Order
                </h3>

            </div>

            <span>A4</span>

        </div>

        <p class="delivery-preview-number">

            {{ $deliveryOrder->exists
                ? $deliveryOrder->number
                : 'Nomor DO otomatis' }}

        </p>

        <dl class="delivery-preview-details">

            <div>

                <dt>Jenis Delivery Order</dt>

                <dd id="previewDeliveryType">
                    -
                </dd>

            </div>

            <div>

                <dt>Pelanggan tujuan</dt>

                <dd data-do-preview="to">
                    -
                </dd>

            </div>

            <div>

                <dt>Penerima</dt>

                <dd data-do-preview="ship">
                    -
                </dd>

            </div>

            <div>

                <dt>Alamat penerima</dt>

                <dd data-do-preview="address">
                    -
                </dd>

            </div>

            <div>

                <dt>Gudang asal</dt>

                <dd id="previewDeliveryWarehouse">
                    -
                </dd>

            </div>

            <div
                id="previewDestinationWarehouseField"
                data-do-hidden
                hidden
            >

                <dt>Gudang customer tujuan</dt>

                <dd id="previewDestinationWarehouse">
                    -
                </dd>

            </div>

            <div>

                <dt>Tanggal DO</dt>

                <dd data-do-preview="date">
                    -
                </dd>

            </div>

            <div>

                <dt>Nomor PO</dt>

                <dd data-do-preview="po">
                    -
                </dd>

            </div>

            <div>

                <dt>Ship Via</dt>

                <dd id="previewShipVia">
                    -
                </dd>

            </div>

            {{-- PREVIEW EKSPEDISI --}}

            <div>

                <dt>Perusahaan ekspedisi</dt>

                <dd id="previewDeliveryExpedition">
                    -
                </dd>

            </div>

        </dl>

        <ul
            class="delivery-preview-items"
            id="deliveryOrderPreviewItems"
        ></ul>

        <p class="print-hint">

            Setelah disimpan, buka PDF untuk melihat dan
            mencetak dokumen A4.

            Pilih skala
            <strong>100% / Actual size</strong>.

        </p>

    </aside>

</div>

{{-- ============================================
     POPUP TAMBAH CUSTOMER
============================================= --}}

<dialog
    class="customer-dialog"
    id="customerDialog"
>

    <form
        id="customerForm"
        method="dialog"
        data-customer-store-url="{{ route(
            'delivery-orders.customers.store'
        ) }}"
    >

        <div class="panel-heading">

            <div>

                <p class="eyebrow">
                    CUSTOMER BARU
                </p>

                <h3>
                    Tambah customer
                </h3>

            </div>

            <button
                class="icon-link"
                type="button"
                id="closeCustomerDialog"
                aria-label="Tutup"
            >
                ×
            </button>

        </div>

        <div class="form-grid">

            <div class="field field-span-2">

                <label for="customerName">
                    Nama customer <b>*</b>
                </label>

                <input
                    id="customerName"
                    name="name"
                    maxlength="160"
                    required
                >

            </div>

            <div class="field field-span-2">

                <label for="customerAddress">
                    Alamat
                </label>

                <textarea
                    id="customerAddress"
                    name="address"
                    rows="3"
                    maxlength="2000"
                ></textarea>

            </div>

            <div class="field">

                <label for="customerPhone">
                    Phone
                </label>

                <input
                    id="customerPhone"
                    name="phone"
                    maxlength="40"
                >

            </div>

        </div>

        <p
            class="field-error"
            id="customerFormError"
            hidden
        ></p>

        <div class="bulk-actionbar">

            <button
                class="button button-ghost"
                type="button"
                id="cancelCustomerDialog"
            >
                Batal
            </button>

            <button
                class="button button-primary"
                type="submit"
            >
                Simpan customer
            </button>

        </div>

    </form>

</dialog>

{{-- ============================================
     TEMPLATE DETAIL PRODUK
============================================= --}}

<template id="deliveryOrderItemTemplate">

    <div
        class="delivery-item"
        data-delivery-item
    >

        <div class="delivery-item-heading">

            <strong data-item-heading>
                Part
            </strong>

            <button
                class="text-button"
                type="button"
                data-remove-item
            >
                Hapus part
            </button>

        </div>

        <div class="field">

            <label for="doProductSearch__INDEX__">
                Cari part <b>*</b>
            </label>

            <div class="product-picker">

                <span class="search-icon">
                    ⌕
                </span>

                <input
                    id="doProductSearch__INDEX__"
                    type="search"
                    data-product-search
                    autocomplete="off"
                    placeholder="Cari nama part, WAF part no., customer part, atau kode..."
                    required
                >

                <div
                    class="product-results"
                    data-product-results
                ></div>

            </div>

            <input
                type="hidden"
                data-product
                name="items[__INDEX__][product_id]"
            >

        </div>

        <dl class="delivery-part-details">

            <div>

                <dt>WAF Part No</dt>

                <dd data-waf>-</dd>

            </div>

            <div>

                <dt>Cust Parts No</dt>

                <dd data-customer-part>-</dd>

            </div>

            <div>

                <dt>Catalog</dt>

                <dd data-catalog>-</dd>

            </div>

        </dl>

        <div class="form-grid">

            <div class="field">

                <label for="doQuantity__INDEX__">
                    Qty <b>*</b>
                </label>

                <input
                    id="doQuantity__INDEX__"
                    type="number"
                    name="items[__INDEX__][quantity]"
                    min="0.0001"
                    max="99999999"
                    step="0.0001"
                    placeholder="Isi Qty"
                    required
                >

            </div>

            <div class="field">

                <label for="doUnit__INDEX__">
                    Satuan <b>*</b>
                </label>

                <input
                    id="doUnit__INDEX__"
                    data-unit
                    name="items[__INDEX__][unit]"
                    maxlength="20"
                    required
                >

            </div>

            <div class="field">

                <label for="doWeight__INDEX__">
                    Weight (opsional)
                </label>

                <input
                    id="doWeight__INDEX__"
                    type="number"
                    name="items[__INDEX__][weight]"
                    min="0"
                    max="99999999"
                    step="0.0001"
                >

            </div>

        </div>

    </div>

</template>

{{-- ============================================
     DATA PRODUK DAN ITEM EXISTING
============================================= --}}

<script
    type="application/json"
    id="deliveryOrderProducts"
>@json($products)</script>

<script
    type="application/json"
    id="deliveryOrderInitialItems"
>@json($existingItems)</script>

{{-- ============================================
     JAVASCRIPT DELIVERY ORDER
============================================= --}}

<script>
(function () {

    function initializeDeliveryOrderWarehouse() {

        const form = document.querySelector(
            '[data-delivery-order-form]'
        );

        const doType = document.getElementById(
            'deliveryOrderType'
        );

        const toPartner = document.getElementById(
            'toPartner'
        );

        const warehouse = document.getElementById(
            'deliveryWarehouse'
        );

        const destinationWarehouse = document.getElementById(
            'deliveryDestinationWarehouse'
        );

        const destinationField = document.getElementById(
            'destinationWarehouseField'
        );

        const sourceHelp = document.getElementById(
            'sourceWarehouseHelp'
        );

        const destinationHelp = document.getElementById(
            'destinationWarehouseHelp'
        );

        const informationTitle = document.getElementById(
            'doTypeInformationTitle'
        );

        const informationText = document.getElementById(
            'doTypeInformationText'
        );

        const previewType = document.getElementById(
            'previewDeliveryType'
        );

        const previewWarehouse = document.getElementById(
            'previewDeliveryWarehouse'
        );

        const previewDestinationWarehouse =
            document.getElementById(
                'previewDestinationWarehouse'
            );

        const previewDestinationField =
            document.getElementById(
                'previewDestinationWarehouseField'
            );

        const shipVia = document.getElementById(
            'shipVia'
        );

        const previewShipVia = document.getElementById(
            'previewShipVia'
        );

        const customerDialog = document.getElementById(
            'customerDialog'
        );

        /*
        |--------------------------------------------------------------------------
        | MASTER EKSPEDISI
        |--------------------------------------------------------------------------
        */

        const expedition = document.getElementById(
            'deliveryExpedition'
        );

        const expeditionHelp = document.getElementById(
            'expeditionHelp'
        );

        const expeditionInformation = document.getElementById(
            'expeditionInformation'
        );

        const expeditionInformationTitle =
            document.getElementById(
                'expeditionInformationTitle'
            );

        const expeditionInformationText =
            document.getElementById(
                'expeditionInformationText'
            );

        const previewExpedition = document.getElementById(
            'previewDeliveryExpedition'
        );

        if (
            !form ||
            !doType ||
            !warehouse ||
            !destinationWarehouse ||
            !toPartner ||
            !destinationField ||
            !shipVia ||
            !expedition
        ) {
            return;
        }

        const originalExpeditionId =
            expedition.dataset.originalId || '';

        const originalShipVia =
            expedition.dataset.originalCategory || '';

        const originalExpeditionName =
            expedition.dataset.originalName || '';

        /*
        |--------------------------------------------------------------------------
        | MENGAMBIL NAMA OPTION TERPILIH
        |--------------------------------------------------------------------------
        */

        function selectedText(select) {

            if (!select || !select.value) {
                return '-';
            }

            const option = select.selectedOptions[0];

            return option
                ? option.textContent.trim().replace(/\s+/g, ' ')
                : '-';
        }

        /*
        |--------------------------------------------------------------------------
        | FILTER GUDANG ASAL
        |--------------------------------------------------------------------------
        */

        function filterSourceWarehouses() {

            const currentValue = warehouse.value;

            const expectedType =
                doType.value === 'consignment'
                    ? 'consignment_waf'
                    : doType.value === 'normal'
                        ? 'normal'
                        : '';

            let availableCount = 0;

            Array.from(warehouse.options).forEach(
                function (option) {

                    if (!option.value) {

                        option.hidden = false;
                        option.disabled = false;

                        return;
                    }

                    const isAllowed =
                        expectedType !== '' &&
                        option.dataset.warehouseType
                            === expectedType;

                    option.hidden = !isAllowed;
                    option.disabled = !isAllowed;

                    if (isAllowed) {
                        availableCount++;
                    }
                }
            );

            const currentOption = Array.from(
                warehouse.options
            ).find(function (option) {

                return option.value === currentValue
                    && !option.disabled;
            });

            warehouse.value = currentOption
                ? currentValue
                : '';

            warehouse.disabled = expectedType === '';
            warehouse.required = true;

            if (!expectedType) {

                sourceHelp.textContent =
                    'Pilih jenis Delivery Order terlebih dahulu.';

            } else if (availableCount === 0) {

                sourceHelp.textContent =
                    'Belum ada gudang aktif yang sesuai dengan jenis DO.';

            } else if (
                expectedType === 'consignment_waf'
            ) {

                sourceHelp.textContent =
                    'Menampilkan gudang Consignment PT WAF yang aktif.';

            } else {

                sourceHelp.textContent =
                    'Menampilkan gudang Normal yang aktif.';
            }
        }

        /*
        |--------------------------------------------------------------------------
        | FILTER GUDANG CUSTOMER TUJUAN
        |--------------------------------------------------------------------------
        */

        function filterDestinationWarehouses() {

            const isConsignment =
                doType.value === 'consignment';

            const customerId = String(
                toPartner.value || ''
            );

            const validCustomer =
                /^\d+$/.test(customerId);

            const currentValue =
                destinationWarehouse.value;

            destinationField.hidden =
                !isConsignment;

            destinationWarehouse.disabled =
                !isConsignment;

            destinationWarehouse.required =
                isConsignment;

            if (!isConsignment) {

                destinationWarehouse.value = '';
                destinationWarehouse.setCustomValidity('');

                return;
            }

            let availableCount = 0;

            Array.from(
                destinationWarehouse.options
            ).forEach(function (option) {

                if (!option.value) {

                    option.hidden = false;
                    option.disabled = false;

                    return;
                }

                const isAllowed =
                    validCustomer &&
                    String(option.dataset.customerId)
                        === customerId;

                option.hidden = !isAllowed;
                option.disabled = !isAllowed;

                if (isAllowed) {
                    availableCount++;
                }
            });

            const currentOption = Array.from(
                destinationWarehouse.options
            ).find(function (option) {

                return option.value === currentValue
                    && !option.disabled;
            });

            destinationWarehouse.value = currentOption
                ? currentValue
                : '';

            destinationWarehouse.setCustomValidity('');

            if (!validCustomer) {

                destinationHelp.textContent =
                    'Pilih customer pada kolom TO terlebih dahulu.';

            } else if (availableCount === 0) {

                destinationHelp.textContent =
                    'Customer ini belum memiliki gudang Consignment aktif.';

            } else {

                destinationHelp.textContent =
                    'Menampilkan gudang Consignment milik customer TO.';
            }
        }

        /*
        |--------------------------------------------------------------------------
        | INFORMASI JENIS DELIVERY ORDER
        |--------------------------------------------------------------------------
        */

        function updateTypeInformation() {

            if (doType.value === 'consignment') {

                informationTitle.textContent =
                    'Delivery Order Consignment';

                informationText.textContent =
                    'Dokumen pengiriman dari gudang Consignment PT WAF ke gudang Consignment customer.';

            } else if (doType.value === 'normal') {

                informationTitle.textContent =
                    'Delivery Order Normal';

                informationText.textContent =
                    'Dokumen pengiriman barang dari gudang Normal PT WAF kepada customer.';

            } else {

                informationTitle.textContent =
                    'Informasi Delivery Order';

                informationText.textContent =
                    'Pilih jenis Delivery Order terlebih dahulu.';
            }
        }

        /*
        |--------------------------------------------------------------------------
        | CEK KATEGORI EKSPEDISI
        |--------------------------------------------------------------------------
        */

        function supportsCategory(option, category) {

            switch (category) {

                case 'UDARA':
                    return option.dataset.supportsAir === '1';

                case 'LAUT':
                    return option.dataset.supportsSea === '1';

                case 'DARAT':
                    return option.dataset.supportsLand === '1';

                default:
                    return false;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | CEK HISTORI EKSPEDISI
        |--------------------------------------------------------------------------
        */

        function isHistoricalSelection(option, category) {

            return (
                originalExpeditionId !== '' &&
                option.value === originalExpeditionId &&
                category === originalShipVia
            );
        }

        /*
        |--------------------------------------------------------------------------
        | CEK KETERSEDIAAN EKSPEDISI
        |--------------------------------------------------------------------------
        */

        function isExpeditionAllowed(option, category) {

            if (!option.value) {
                return true;
            }

            if (!category) {
                return false;
            }

            if (isHistoricalSelection(option, category)) {
                return true;
            }

            return (
                option.dataset.active === '1' &&
                supportsCategory(option, category)
            );
        }

        /*
        |--------------------------------------------------------------------------
        | FILTER MASTER EKSPEDISI
        |--------------------------------------------------------------------------
        */

        function filterExpeditions() {

            const category = shipVia.value
                .trim()
                .toUpperCase();

            const currentValue = expedition.value;

            let availableCount = 0;

            Array.from(expedition.options).forEach(
                function (option) {

                    if (!option.value) {

                        option.hidden = false;
                        option.disabled = false;

                        return;
                    }

                    const isHistorical =
                        isHistoricalSelection(option, category);

                    const isAllowed =
                        isExpeditionAllowed(option, category);

                    option.hidden = !isAllowed;
                    option.disabled = !isAllowed;

                    const companyName =
                        option.dataset.companyName || '';

                    if (isHistorical) {

                        const historicalName =
                            originalExpeditionName || companyName;

                        if (
                            option.dataset.active !== '1' ||
                            !supportsCategory(option, category) ||
                            historicalName !== companyName
                        ) {

                            option.textContent =
                                historicalName + ' (Histori DO)';

                        } else {

                            option.textContent =
                                historicalName;
                        }

                    } else {

                        option.textContent = companyName;
                    }

                    if (
                        option.dataset.active === '1' &&
                        supportsCategory(option, category)
                    ) {
                        availableCount++;
                    }
                }
            );

            const currentOption = Array.from(
                expedition.options
            ).find(function (option) {

                return option.value === currentValue
                    && !option.disabled;
            });

            expedition.value = currentOption
                ? currentValue
                : '';

            /*
            | Tetap enabled agar nilai kosong dikirim
            | ketika ekspedisi dihapus dari pilihan DO.
            */

            expedition.disabled = false;

            expedition.setCustomValidity('');

            if (!category) {

                expeditionHelp.textContent =
                    'Pilih kategori Ship Via terlebih dahulu.';

            } else if (availableCount === 0) {

                expeditionHelp.textContent =
                    'Belum ada ekspedisi aktif yang mendukung kategori ini. Pengiriman mandiri tetap dapat digunakan.';

            } else {

                expeditionHelp.textContent =
                    'Menampilkan ' + availableCount +
                    ' perusahaan ekspedisi aktif yang mendukung kategori ' +
                    category + '.';
            }
        }

        /*
        |--------------------------------------------------------------------------
        | INFORMASI EKSPEDISI TERPILIH
        |--------------------------------------------------------------------------
        */

        function updateExpeditionInformation() {

            const category = shipVia.value
                .trim()
                .toUpperCase();

            const option = expedition.selectedOptions[0];

            expeditionInformation.classList.remove(
                'is-selected',
                'is-history'
            );

            if (!option || !option.value) {

                expeditionInformationTitle.textContent =
                    'Tanpa ekspedisi';

                expeditionInformationText.textContent =
                    'Delivery Order dapat disimpan untuk pengiriman mandiri tanpa memilih perusahaan ekspedisi.';

                previewExpedition.textContent = '-';

                return;
            }

            const currentName =
                option.dataset.companyName || '';

            const isHistorical =
                isHistoricalSelection(option, category);

            const companyName =
                isHistorical && originalExpeditionName
                    ? originalExpeditionName
                    : currentName;

            expeditionInformationTitle.textContent =
                companyName;

            previewExpedition.textContent =
                companyName;

            const isChangedHistory =
                isHistorical && (
                    option.dataset.active !== '1' ||
                    !supportsCategory(option, category) ||
                    companyName !== currentName
                );

            if (isChangedHistory) {

                expeditionInformation.classList.add(
                    'is-history'
                );

                expeditionInformationText.textContent =
                    'Menggunakan histori ekspedisi yang tersimpan pada Delivery Order ini. Data lama tetap dipertahankan selama ekspedisi dan kategori tidak diubah.';

                return;
            }

            expeditionInformation.classList.add(
                'is-selected'
            );

            const categories = [];

            if (option.dataset.supportsAir === '1') {
                categories.push('Udara');
            }

            if (option.dataset.supportsSea === '1') {
                categories.push('Laut');
            }

            if (option.dataset.supportsLand === '1') {
                categories.push('Darat');
            }

            expeditionInformationText.textContent =
                'Ekspedisi aktif. Mendukung pengiriman: ' +
                categories.join(', ') +
                '. Nama perusahaan disimpan sebagai histori Delivery Order.';
        }

        /*
        |--------------------------------------------------------------------------
        | LIVE PREVIEW
        |--------------------------------------------------------------------------
        */

        function updateWarehousePreview() {

            const isConsignment =
                doType.value === 'consignment';

            previewType.textContent =
                doType.value === 'normal'
                    ? 'NORMAL'
                    : isConsignment
                        ? 'CONSIGNMENT'
                        : '-';

            previewWarehouse.textContent =
                selectedText(warehouse);

            previewDestinationField.hidden =
                !isConsignment;

            previewDestinationWarehouse.textContent =
                isConsignment
                    ? selectedText(destinationWarehouse)
                    : '-';

            previewShipVia.textContent =
                shipVia.value.trim() || '-';

            updateExpeditionInformation();
        }

        /*
        |--------------------------------------------------------------------------
        | REFRESH FORM
        |--------------------------------------------------------------------------
        */

        function refreshDeliveryOrder() {

            filterSourceWarehouses();

            filterDestinationWarehouses();

            filterExpeditions();

            updateTypeInformation();

            updateWarehousePreview();
        }

        /*
        |--------------------------------------------------------------------------
        | EVENT LISTENER
        |--------------------------------------------------------------------------
        */

        doType.addEventListener(
            'change',
            refreshDeliveryOrder
        );

        toPartner.addEventListener(
            'change',
            function () {

                filterDestinationWarehouses();

                updateWarehousePreview();
            }
        );

        warehouse.addEventListener(
            'change',
            updateWarehousePreview
        );

        destinationWarehouse.addEventListener(
            'change',
            function () {

                destinationWarehouse.setCustomValidity('');

                updateWarehousePreview();
            }
        );

        /*
        |--------------------------------------------------------------------------
        | EVENT SHIP VIA
        |--------------------------------------------------------------------------
        */

        shipVia.addEventListener(
            'change',
            function () {

                filterExpeditions();

                updateWarehousePreview();
            }
        );

        /*
        |--------------------------------------------------------------------------
        | EVENT MASTER EKSPEDISI
        |--------------------------------------------------------------------------
        */

        expedition.addEventListener(
            'change',
            function () {

                expedition.setCustomValidity('');

                updateExpeditionInformation();
            }
        );

        /*
        |--------------------------------------------------------------------------
        | REFRESH SETELAH POPUP CUSTOMER DITUTUP
        |--------------------------------------------------------------------------
        */

        if (customerDialog) {

            customerDialog.addEventListener(
                'close',
                refreshDeliveryOrder
            );
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI SEBELUM SUBMIT
        |--------------------------------------------------------------------------
        */

        form.addEventListener(
            'submit',
            function (event) {

                filterSourceWarehouses();

                filterDestinationWarehouses();

                if (!warehouse.value) {

                    event.preventDefault();

                    alert(
                        'Silakan pilih gudang asal yang sesuai.'
                    );

                    warehouse.focus();

                    return;
                }

                if (
                    doType.value === 'consignment' &&
                    !destinationWarehouse.value
                ) {

                    event.preventDefault();

                    alert(
                        'Silakan pilih gudang customer tujuan.'
                    );

                    destinationWarehouse.focus();

                    return;
                }

                /*
                |--------------------------------------------------------------------------
                | VALIDASI EKSPEDISI
                |--------------------------------------------------------------------------
                */

                if (expedition.value) {

                    const category = shipVia.value
                        .trim()
                        .toUpperCase();

                    const option =
                        expedition.selectedOptions[0];

                    if (
                        !['UDARA', 'LAUT', 'DARAT']
                            .includes(category)
                    ) {

                        event.preventDefault();

                        alert(
                            'Silakan pilih kategori pengiriman Udara, Laut, atau Darat.'
                        );

                        shipVia.focus();

                        return;
                    }

                    if (
                        !option ||
                        !isExpeditionAllowed(option, category)
                    ) {

                        event.preventDefault();

                        alert(
                            'Perusahaan ekspedisi tidak aktif atau tidak sesuai dengan kategori pengiriman.'
                        );

                        expedition.focus();

                        return;
                    }
                }

                if (!form.checkValidity()) {

                    event.preventDefault();

                    form.reportValidity();

                    return;
                }

                updateWarehousePreview();
            }
        );

        /*
        |--------------------------------------------------------------------------
        | INITIAL STATE
        |--------------------------------------------------------------------------
        */

        refreshDeliveryOrder();
    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initializeDeliveryOrderWarehouse
        );

    } else {

        initializeDeliveryOrderWarehouse();
    }

})();
</script>

{{-- ============================================
     TEMPLATE HISTORI PENGIRIMAN CONSIGNMENT
============================================= --}}

<template id="doConsignmentShipmentTemplate">

    <div
        id="doConsignmentShipmentPanel"
        class="do-type-information"
        hidden
        data-do-hidden
    >

        <strong>
            Histori Pengiriman Consignment
        </strong>

        <p>
            Pilih pengiriman yang sudah dicatat melalui Label Barcode.
            Menghubungkan histori tidak mengubah saldo stok atau Qty Dikirim.
        </p>

        <input
            type="hidden"
            name="consignment_shipments_present"
            value="1"
            disabled
        >

        <p
            id="doConsignmentShipmentMessage"
            aria-live="polite"
        ></p>

        <div
            id="doConsignmentShipmentList"
            style="display:grid;gap:8px;max-height:360px;overflow:auto;"
        ></div>

        <p
            id="doConsignmentShipmentSummary"
            aria-live="polite"
        ></p>

    </div>

</template>

{{-- ============================================
     JAVASCRIPT HISTORI PENGIRIMAN CONSIGNMENT
============================================= --}}

<script>
(function () {

    function initializeConsignmentShipmentPanel() {

        const form = document.querySelector(
            '[data-delivery-order-form]'
        );

        const type = document.getElementById(
            'deliveryOrderType'
        );

        const customer = document.getElementById(
            'toPartner'
        );

        const source = document.getElementById(
            'deliveryWarehouse'
        );

        const destination = document.getElementById(
            'deliveryDestinationWarehouse'
        );

        const date = document.getElementById(
            'deliveryDate'
        );

        const items = document.getElementById(
            'deliveryOrderItems'
        );

        const template = document.getElementById(
            'doConsignmentShipmentTemplate'
        );

        if (
            !form ||
            !type ||
            !customer ||
            !source ||
            !destination ||
            !date ||
            !items ||
            !template
        ) {

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | DATA HISTORI PENGIRIMAN
        |--------------------------------------------------------------------------
        */

        const shipments = @json($consignmentShipments);

        const initialIds = @json(
            old('consignment_shipments_present')
                ? old('consignment_shipment_ids', [])
                : $selectedConsignmentShipmentIds
        );

        const selected = new Set(
            (Array.isArray(initialIds) ? initialIds : [])
                .map(String)
        );

        const originalIds = new Set(
            @json($selectedConsignmentShipmentIds).map(String)
        );

        /*
        |--------------------------------------------------------------------------
        | PASANG PANEL PADA STEP GUDANG
        |--------------------------------------------------------------------------
        */

        const panel =
            template.content.firstElementChild.cloneNode(true);

        destination.closest('.form-step').appendChild(panel);

        const marker = panel.querySelector(
            '[name="consignment_shipments_present"]'
        );

        const list = panel.querySelector(
            '#doConsignmentShipmentList'
        );

        const message = panel.querySelector(
            '#doConsignmentShipmentMessage'
        );

        const summary = panel.querySelector(
            '#doConsignmentShipmentSummary'
        );

        /*
        |--------------------------------------------------------------------------
        | FORMAT QUANTITY DAN SATUAN
        |--------------------------------------------------------------------------
        */

        const formatter = new Intl.NumberFormat(
            'id-ID',
            {
                maximumFractionDigits: 4
            }
        );

        const normalizeUnit = value =>
            String(value || '').trim().toUpperCase();

        const scaled = value =>
            Math.round(Number(value) * 10000);

        const isConsignment = () =>
            type.value === 'consignment';

        /*
        |--------------------------------------------------------------------------
        | FILTER HISTORI BERDASARKAN CUSTOMER DAN GUDANG
        |--------------------------------------------------------------------------
        */

        function matches(shipment) {

            return isConsignment()
                && customer.value
                && source.value
                && destination.value
                && date.value

                && String(shipment.customer_id)
                    === customer.value

                && String(shipment.source_warehouse_id)
                    === source.value

                && String(shipment.destination_warehouse_id)
                    === destination.value

                && shipment.shipment_date <= date.value;
        }

        /*
        |--------------------------------------------------------------------------
        | AMBIL QUANTITY ITEM DELIVERY ORDER
        |--------------------------------------------------------------------------
        */

        function currentQuantities() {

            const quantities = new Map();

            items.querySelectorAll(
                '[data-delivery-item]'
            ).forEach(row => {

                const product =
                    row.querySelector('[data-product]')?.value;

                const unit = normalizeUnit(
                    row.querySelector('[data-unit]')?.value
                );

                const quantity = scaled(
                    row.querySelector(
                        'input[name$="[quantity]"]'
                    )?.value
                );

                if (
                    !product ||
                    !unit ||
                    !Number.isFinite(quantity) ||
                    quantity <= 0
                ) {

                    return;
                }

                if (!quantities.has(product)) {

                    quantities.set(
                        product,
                        new Map()
                    );
                }

                const units = quantities.get(product);

                units.set(
                    unit,
                    (units.get(unit) || 0) + quantity
                );
            });

            return quantities;
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI HISTORI PENGIRIMAN
        |--------------------------------------------------------------------------
        */

        function validateSelection() {

            if (!isConsignment()) {

                return originalIds.size

                    ? 'DO yang memiliki histori Consignment tidak dapat langsung diubah menjadi Normal.'

                    : '';
            }

            if (selected.size > 100) {

                return 'Maksimal 100 histori pengiriman dalam satu DO.';
            }

            const quantities = currentQuantities();

            const totals = new Map();

            for (const id of selected) {

                const shipment = shipments.find(
                    row => String(row.id) === id
                );

                if (!shipment || !matches(shipment)) {

                    return 'Ada histori terpilih yang tidak sesuai dengan customer, gudang, atau tanggal DO. Lepaskan pilihan tersebut terlebih dahulu.';
                }

                const product = String(
                    shipment.product_id
                );

                const units = quantities.get(product);

                if (!units) {

                    return 'Tambahkan part '
                        + shipment.part_number
                        + ' pada detail produk DO.';
                }

                let unit = normalizeUnit(
                    shipment.unit
                );

                if (!unit && units.size === 1) {

                    unit = units.keys().next().value;
                }

                if (!unit || !units.has(unit)) {

                    return 'Satuan part '
                        + shipment.part_number
                        + ' belum sesuai.';
                }

                const key = product + ':' + unit;

                const qty = scaled(
                    shipment.quantity
                );

                if (
                    !Number.isFinite(qty)
                    || qty <= 0
                ) {

                    return 'Quantity histori tidak valid.';
                }

                const total =
                    (totals.get(key) || 0) + qty;

                totals.set(key, total);

                if (total > units.get(unit)) {

                    return 'Total Qty histori part '
                        + shipment.part_number
                        + ' melebihi Qty DO.';
                }
            }

            return '';
        }

        /*
        |--------------------------------------------------------------------------
        | RINGKASAN HISTORI TERPILIH
        |--------------------------------------------------------------------------
        */

        function refreshSummary() {

            const error = validateSelection();

            summary.textContent =

                selected.size

                + ' histori dipilih.'

                + (
                    error

                        ? ' ' + error

                        : ' Tidak ada perubahan stok saat DO disimpan.'
                );

            summary.style.color =
                error ? '#991b1b' : '#166534';
        }

        /*
        |--------------------------------------------------------------------------
        | TAMPILKAN HISTORI PENGIRIMAN
        |--------------------------------------------------------------------------
        */

        function render() {

            panel.hidden = !isConsignment();

            marker.disabled = !isConsignment();

            list.replaceChildren();

            if (!isConsignment()) {

                return;
            }

            const visible = shipments.filter(

                row => matches(row)
                    || selected.has(String(row.id))
            );

            message.textContent =

                !customer.value
                || !source.value
                || !destination.value
                || !date.value

                    ? 'Lengkapi customer TO, gudang asal, gudang tujuan dan tanggal DO.'

                    : visible.length

                        ? 'Pilih histori yang sesuai. Isi item dan Qty DO secara terpisah pada langkah berikutnya.'

                        : 'Belum ada histori pengiriman yang sesuai. DO tanpa histori tetap dapat disimpan.';

            visible.forEach(shipment => {

                const id = String(shipment.id);

                const valid = matches(shipment);

                /*
                |--------------------------------------------------------------------------
                | CARD HISTORI PENGIRIMAN
                |--------------------------------------------------------------------------
                */

                const row = document.createElement(
                    'label'
                );

                row.style.cssText =

                    'display:flex;'
                    + 'align-items:flex-start;'
                    + 'gap:10px;'
                    + 'padding:10px;'
                    + 'border:1px solid #cbd5e1;'
                    + 'border-radius:8px;'
                    + 'background:#fff;'
                    + 'color:#172033;'
                    + 'cursor:pointer;';

                /*
                |--------------------------------------------------------------------------
                | CHECKBOX HISTORI
                |--------------------------------------------------------------------------
                */

                const checkbox = document.createElement(
                    'input'
                );

                checkbox.type = 'checkbox';

                checkbox.name =
                    'consignment_shipment_ids[]';

                checkbox.value = id;

                checkbox.checked =
                    selected.has(id);

                checkbox.disabled =
                    !valid && !checkbox.checked;

                checkbox.style.cssText =

                    'width:16px;'
                    + 'height:16px;'
                    + 'flex:0 0 16px;'
                    + 'margin-top:3px;';

                /*
                |--------------------------------------------------------------------------
                | INFORMASI ITEM DAN KONTRAK
                |--------------------------------------------------------------------------
                */

                const info = document.createElement(
                    'span'
                );

                info.style.cssText =

                    'min-width:0;'
                    + 'overflow-wrap:anywhere;';

                const title = document.createElement(
                    'strong'
                );

                title.textContent =

                    shipment.contract_number

                    + ' — '

                    + shipment.part_number

                    + ' — '

                    + formatter.format(
                        shipment.quantity
                    )

                    + ' '

                    + (shipment.unit || '');

                const detail = document.createElement(
                    'span'
                );

                detail.textContent =

                    shipment.part_name

                    + ' | '

                    + shipment.shipment_date_label

                    + ' | Surat jalan: '

                    + (shipment.reference_number || '-')

                    + (
                        originalIds.has(id)

                            ? ' | Histori DO ini'

                            : ''
                    )

                    + (
                        !valid

                            ? ' | Tidak sesuai pilihan saat ini; lepaskan jika perlu.'

                            : ''
                    );

                info.append(
                    title,
                    detail
                );

                row.append(
                    checkbox,
                    info
                );

                list.appendChild(row);

                /*
                |--------------------------------------------------------------------------
                | EVENT CHECKBOX
                |--------------------------------------------------------------------------
                */

                checkbox.addEventListener(
                    'change',
                    () => {

                        if (checkbox.checked) {

                            if (selected.size >= 100) {

                                checkbox.checked = false;

                                alert(
                                    'Maksimal 100 histori.'
                                );

                                return;
                            }

                            selected.add(id);

                        } else {

                            selected.delete(id);
                        }

                        render();
                    }
                );

            });

            refreshSummary();
        }

        /*
        |--------------------------------------------------------------------------
        | EVENT FILTER HISTORI
        |--------------------------------------------------------------------------
        */

        [
            type,
            customer,
            source,
            destination,
            date
        ].forEach(element => {

            element.addEventListener(

                'change',

                () => queueMicrotask(render)
            );
        });

        document.getElementById(
            'customerDialog'
        )?.addEventListener(

            'close',

            () => queueMicrotask(render)
        );

        /*
        |--------------------------------------------------------------------------
        | UPDATE RINGKASAN KETIKA ITEM DO BERUBAH
        |--------------------------------------------------------------------------
        */

        items.addEventListener(
            'input',
            refreshSummary
        );

        items.addEventListener(
            'change',
            refreshSummary
        );

        new MutationObserver(
            refreshSummary
        ).observe(
            items,
            {
                childList: true,
                subtree: true,
                attributes: true,
                attributeFilter: ['value']
            }
        );

        /*
        |--------------------------------------------------------------------------
        | VALIDASI SEBELUM SIMPAN DO
        |--------------------------------------------------------------------------
        */

        form.addEventListener(
            'submit',
            event => {

                if (event.defaultPrevented) {

                    return;
                }

                const error =
                    validateSelection();

                if (error) {

                    event.preventDefault();

                    alert(error);

                    if (isConsignment()) {

                        panel.scrollIntoView({
                            block: 'center'
                        });
                    }

                    return;
                }

                /*
                |--------------------------------------------------------------------------
                | KONFIRMASI PELEPASAN HISTORI
                |--------------------------------------------------------------------------
                */

                if (

                    isConsignment()

                    && [...originalIds].some(
                        id => !selected.has(id)
                    )

                    && !window.confirm(

                        'Lepaskan hubungan histori yang tidak lagi dipilih? Stok dan histori pengiriman tetap tersimpan.'

                    )

                ) {

                    event.preventDefault();

                    return;
                }

                render();
            }
        );

        /*
        |--------------------------------------------------------------------------
        | INITIAL STATE
        |--------------------------------------------------------------------------
        */

        render();
    }

    if (document.readyState === 'loading') {

        document.addEventListener(

            'DOMContentLoaded',

            initializeConsignmentShipmentPanel
        );

    } else {

        initializeConsignmentShipmentPanel();
    }

})();
</script>

@endsection