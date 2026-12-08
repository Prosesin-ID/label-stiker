@extends('layouts.app')

@section('title', 'Master Ekspedisi')
@section('eyebrow', 'MASTER DATA')
@section('heading', 'Master ekspedisi')

@section('content')

<style>

    /*
    |--------------------------------------------------------------------------
    | MASTER EKSPEDISI - PAGE LAYOUT
    |--------------------------------------------------------------------------
    */

    .expedition-page {
        width: 100%;
        min-width: 0;
    }

    .expedition-layout {
        display: grid;
        grid-template-columns: minmax(0, 1.7fr) minmax(320px, 1fr);
        align-items: start;
        gap: 24px;
        width: 100%;
    }

    .expedition-list-panel,
    .expedition-form-panel {
        min-width: 0;
        width: 100%;
    }

    /*
    |--------------------------------------------------------------------------
    | HEADER DAFTAR EKSPEDISI
    |--------------------------------------------------------------------------
    */

    .expedition-list-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
    }

    .expedition-list-header .table-search {
        flex: 1 1 220px;
        max-width: 320px;
        min-width: 0;
    }

    .expedition-list-header .table-search input {
        width: 100%;
        min-width: 0;
    }

    /*
    |--------------------------------------------------------------------------
    | TABEL MASTER EKSPEDISI
    |--------------------------------------------------------------------------
    */

    .expedition-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .expedition-table-wrap table {
        width: 100%;
        min-width: 0 !important;
        border-collapse: collapse;
        table-layout: auto;
    }

    .expedition-table-wrap th,
    .expedition-table-wrap td {
        padding: 16px 12px !important;
        vertical-align: middle;
        white-space: normal !important;
    }

    .expedition-table-wrap th {
        font-size: 11px;
        line-height: 1.5;
    }

    .expedition-table-wrap td {
        font-size: 13px;
        line-height: 1.5;
    }

    .expedition-col-number {
        width: 45px;
        text-align: center;
    }

    .expedition-col-status {
        width: 100px;
    }

    .expedition-col-actions {
        width: 92px;
    }

    .expedition-company-name {
        display: block;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .expedition-category-list {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }

    .expedition-category-list .status {
        white-space: nowrap;
    }

    /*
    |--------------------------------------------------------------------------
    | TOMBOL AKSI
    |--------------------------------------------------------------------------
    */

    .expedition-actions {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        gap: 6px;
    }

    .expedition-actions form {
        margin: 0;
        padding: 0;
    }

    .expedition-action-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        min-width: 34px;
        padding: 0;
        border: 1px solid #deded6;
        border-radius: 8px;
        background: #ffffff;
        color: #252525;
        font-size: 15px;
        text-decoration: none;
        cursor: pointer;
        transition: .15s ease;
    }

    .expedition-action-button:hover {
        background: #fff5d6;
        border-color: #ffc400;
    }

    .expedition-action-button.is-danger {
        color: #dc2626;
    }

    .expedition-action-button.is-danger:hover {
        border-color: #fecaca;
        background: #fef2f2;
    }

    /*
    |--------------------------------------------------------------------------
    | FORM TAMBAH EKSPEDISI
    |--------------------------------------------------------------------------
    */

    .expedition-form-panel {
        padding: 26px;
    }

    .expedition-form-heading {
        margin-bottom: 24px;
    }

    .expedition-form-heading h3 {
        margin-top: 8px;
        margin-bottom: 8px;
    }

    .expedition-form-heading p:last-child {
        color: #77796f;
        font-size: 13px;
        line-height: 1.6;
    }

    .expedition-form {
        display: flex;
        flex-direction: column;
        gap: 20px;
        width: 100%;
    }

    .expedition-field {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .expedition-field > label {
        margin: 0;
        color: #535750;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: .04em;
    }

    .expedition-required {
        color: #dc2626;
    }

    .expedition-form input[type="text"] {
        width: 100%;
        min-width: 0;
        min-height: 48px;
        padding: 12px 14px;
        border: 1px solid #deded6;
        border-radius: 10px;
        background: #ffffff;
        font-size: 14px;
    }

    .expedition-form input[type="text"]:focus {
        border-color: #ffc400;
        outline: none;
        box-shadow: 0 0 0 3px rgba(255, 196, 0, .15);
    }

    /*
    |--------------------------------------------------------------------------
    | KATEGORI PENGIRIMAN
    |--------------------------------------------------------------------------
    */

    .expedition-category-heading {
        margin-bottom: 12px;
    }

    .expedition-category-heading strong {
        display: block;
        margin-bottom: 5px;
        font-size: 14px;
    }

    .expedition-category-heading p {
        margin: 0;
        color: #85877e;
        font-size: 12px;
        line-height: 1.5;
    }

    .expedition-options {
        display: flex;
        flex-direction: column;
        gap: 9px;
    }

    /*
    |--------------------------------------------------------------------------
    | CHECKBOX CUSTOM
    |--------------------------------------------------------------------------
    |
    | Menggunakan class khusus Ekspedisi.
    | Tidak menggunakan class active-switch sebelumnya.
    |
    */

    .expedition-page .expedition-option {
        display: flex !important;
        align-items: center !important;
        gap: 12px;
        position: relative;
        width: 100%;
        min-height: 68px;
        margin: 0 !important;
        padding: 12px 14px !important;
        border: 1px solid #e0e1d9;
        border-radius: 11px;
        background: #ffffff;
        cursor: pointer;
        text-transform: none !important;
        letter-spacing: normal !important;
        transition: .15s ease;
    }

    .expedition-option:hover {
        border-color: #d2b75c;
        background: #fffdf6;
    }

    .expedition-page .expedition-option input[type="checkbox"] {
        position: absolute !important;
        width: 1px !important;
        height: 1px !important;
        padding: 0 !important;
        margin: 0 !important;
        opacity: 0;
    }

    .expedition-option .expedition-check {
        position: relative;
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        flex: 0 0 21px;
        width: 21px;
        height: 21px;
        border: 1.5px solid #c7c9c0;
        border-radius: 5px;
        background: #ffffff;
        transition: .15s ease;
    }

    .expedition-option input:checked + .expedition-check {
        border-color: #ffc400;
        background: #ffc400;
    }

    .expedition-option input:checked + .expedition-check::after {
        content: "";
        display: block;
        width: 5px;
        height: 10px;
        margin-top: -3px;
        border: solid #161616;
        border-width: 0 2px 2px 0;
        transform: rotate(45deg);
    }

    .expedition-option input:focus-visible + .expedition-check {
        outline: 3px solid rgba(255, 196, 0, .3);
        outline-offset: 3px;
    }

    .expedition-option:has(input:checked) {
        background: #fffdf4;
        border-color: #ebc85b;
    }

    /*
    |--------------------------------------------------------------------------
    | ICON KATEGORI
    |--------------------------------------------------------------------------
    */

    .expedition-option-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 34px;
        width: 34px;
        height: 34px;
        border-radius: 8px;
        background: #f3f3ee;
        color: #565951;
    }

    .expedition-option-icon svg {
        width: 19px;
        height: 19px;
        stroke: currentColor;
        stroke-width: 1.6;
        stroke-linecap: round;
        stroke-linejoin: round;
        fill: none;
    }

    .expedition-option-text {
        display: flex;
        flex: 1;
        flex-direction: column;
        gap: 3px;
        min-width: 0;
    }

    .expedition-option-text strong {
        display: block;
        color: #242620;
        font-size: 13px;
        font-weight: 700;
        line-height: 1.4;
        letter-spacing: normal;
        text-transform: none;
    }

    .expedition-option-text small {
        display: block;
        color: #85877e;
        font-size: 11px;
        font-weight: 400;
        line-height: 1.5;
        letter-spacing: normal;
        text-transform: none;
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS AKTIF EKSPEDISI
    |--------------------------------------------------------------------------
    */

    .expedition-status-section {
        padding-top: 18px;
        border-top: 1px solid #e8e8e0;
    }

    .expedition-option.is-status input:checked
    + .expedition-check {
        background: #22a45d;
        border-color: #22a45d;
    }

    .expedition-option.is-status input:checked
    + .expedition-check::after {
        border-color: #ffffff;
    }

    .expedition-option.is-status:has(input:checked) {
        background: #f4fcf6;
        border-color: #badfc7;
    }

    /*
    |--------------------------------------------------------------------------
    | TOMBOL SIMPAN
    |--------------------------------------------------------------------------
    */

    .expedition-submit {
        width: 100%;
        min-height: 48px;
        margin-top: 0 !important;
        border-radius: 10px;
    }

    /*
    |--------------------------------------------------------------------------
    | RESPONSIVE
    |--------------------------------------------------------------------------
    */

    @media (max-width: 1200px) {

        .expedition-layout {
            grid-template-columns: minmax(0, 1fr);
        }

        .expedition-form-panel {
            max-width: 100%;
        }
    }

    @media (max-width: 600px) {

        .expedition-layout {
            gap: 16px;
        }

        .expedition-form-panel {
            padding: 18px;
        }

        .expedition-table-wrap table {
            min-width: 520px !important;
        }

        .expedition-list-header .table-search {
            max-width: 100%;
        }

        .expedition-option {
            gap: 9px !important;
        }

    }

</style>

<div class="expedition-page">

    {{-- PESAN VALIDASI --}}

    @if($errors->any())

        <div class="error-box access-error">

            <strong>
                Periksa data berikut:
            </strong>

            <ul>

                @foreach($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif

    <div class="expedition-layout">

        {{-- ============================================
             DAFTAR MASTER EKSPEDISI
        ============================================= --}}

        <section class="panel catalog-panel expedition-list-panel">

            <div class="panel-heading expedition-list-header">

                <div>

                    <p class="eyebrow">
                        DATA EKSPEDISI
                    </p>

                    <h3>
                        {{ $expeditions->total() }}
                        perusahaan ekspedisi
                    </h3>

                </div>

                {{-- PENCARIAN --}}

                <form
                    method="GET"
                    action="{{ route('expeditions.index') }}"
                    class="table-search"
                >

                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari nama perusahaan..."
                    >

                    <button
                        type="submit"
                        aria-label="Cari"
                    >
                        &#8981;
                    </button>

                </form>

            </div>

            {{-- TABEL EKSPEDISI --}}

            <div class="table-wrap expedition-table-wrap">

                <table>

                    <thead>

                        <tr>

                            <th class="expedition-col-number">
                                No
                            </th>

                            <th>
                                Nama Perusahaan
                            </th>

                            <th>
                                Kategori Pengiriman
                            </th>

                            <th class="expedition-col-status">
                                Status
                            </th>

                            <th class="expedition-col-actions">
                                Aksi
                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse($expeditions as $expedition)

                            <tr>

                                <td class="expedition-col-number">

                                    {{ $expeditions->firstItem() + $loop->index }}

                                </td>

                                <td>

                                    <strong class="expedition-company-name">

                                        {{ $expedition->company_name }}

                                    </strong>

                                </td>

                                <td>

                                    <div class="expedition-category-list">

                                        @if($expedition->supports_air)

                                            <span class="status done">
                                                Udara
                                            </span>

                                        @endif

                                        @if($expedition->supports_sea)

                                            <span class="status done">
                                                Laut
                                            </span>

                                        @endif

                                        @if($expedition->supports_land)

                                            <span class="status done">
                                                Darat
                                            </span>

                                        @endif

                                        @if(
                                            !$expedition->supports_air
                                            && !$expedition->supports_sea
                                            && !$expedition->supports_land
                                        )

                                            <span>-</span>

                                        @endif

                                    </div>

                                </td>

                                <td>

                                    <span class="status {{ $expedition->is_active ? 'done' : 'draft' }}">

                                        {{ $expedition->is_active ? 'Aktif' : 'Nonaktif' }}

                                    </span>

                                </td>

                                <td>

                                    <div class="expedition-actions">

                                        {{-- EDIT --}}

                                        <a
                                            href="{{ route('expeditions.edit', $expedition) }}"
                                            class="expedition-action-button"
                                            title="Edit ekspedisi"
                                            aria-label="Edit ekspedisi"
                                        >
                                            &#9998;
                                        </a>

                                        {{-- HAPUS --}}

                                        <form
                                            method="POST"
                                            action="{{ route('expeditions.destroy', $expedition) }}"
                                            onsubmit="return confirm('Yakin ingin menghapus perusahaan ekspedisi ini?')"
                                        >

                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="expedition-action-button is-danger"
                                                title="Hapus ekspedisi"
                                                aria-label="Hapus ekspedisi"
                                            >
                                                &times;
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td
                                    colspan="5"
                                    class="empty-state"
                                >

                                    @if($search !== '')

                                        Data ekspedisi tidak ditemukan.

                                    @else

                                        Belum ada perusahaan ekspedisi.
                                        Tambahkan melalui form yang tersedia.

                                    @endif

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            {{-- PAGINATION --}}

            <div class="pagination">

                {{ $expeditions->links() }}

            </div>

        </section>

        {{-- ============================================
             FORM TAMBAH EKSPEDISI
        ============================================= --}}

        <aside class="panel expedition-form-panel">

            <div class="expedition-form-heading">

                <p class="eyebrow">
                    TAMBAH DATA
                </p>

                <h3>
                    Ekspedisi baru
                </h3>

                <p>
                    Daftarkan perusahaan ekspedisi
                    beserta kategori pengiriman
                    yang tersedia.
                </p>

            </div>

            <form
                method="POST"
                action="{{ route('expeditions.store') }}"
                class="expedition-form"
            >

                @csrf

                {{-- NAMA PERUSAHAAN --}}

                <div class="expedition-field">

                    <label for="company_name">

                        Nama Perusahaan
                        <span class="expedition-required">*</span>

                    </label>

                    <input
                        type="text"
                        id="company_name"
                        name="company_name"
                        value="{{ old('company_name') }}"
                        placeholder="Contoh: PT ABC Logistik"
                        maxlength="150"
                        required
                    >

                </div>

                {{-- KATEGORI PENGIRIMAN --}}

                <div>

                    <div class="expedition-category-heading">

                        <strong>

                            Kategori Pengiriman
                            <span class="expedition-required">*</span>

                        </strong>

                        <p>
                            Pilih minimal satu kategori pengiriman.
                        </p>

                    </div>

                    <div class="expedition-options">

                        {{-- UDARA --}}

                        <input
                            type="hidden"
                            name="supports_air"
                            value="0"
                        >

                        <label class="expedition-option">

                            <input
                                type="checkbox"
                                name="supports_air"
                                value="1"
                                @checked(old('supports_air', false))
                            >

                            <span
                                class="expedition-check"
                                aria-hidden="true"
                            ></span>

                            <span class="expedition-option-icon">

                                <svg viewBox="0 0 24 24">

                                    <path d="M17 21v-8l-5-3V4a2 2 0 0 0-4 0v6l-5 3v8l7-4 7 4z"/>

                                </svg>

                            </span>

                            <span class="expedition-option-text">

                                <strong>Udara</strong>

                                <small>
                                    Transportasi melalui udara.
                                </small>

                            </span>

                        </label>

                        {{-- LAUT --}}

                        <input
                            type="hidden"
                            name="supports_sea"
                            value="0"
                        >

                        <label class="expedition-option">

                            <input
                                type="checkbox"
                                name="supports_sea"
                                value="1"
                                @checked(old('supports_sea', false))
                            >

                            <span
                                class="expedition-check"
                                aria-hidden="true"
                            ></span>

                            <span class="expedition-option-icon">

                                <svg viewBox="0 0 24 24">

                                    <path d="M5 12V7h14v5"/>

                                    <path d="M9 7V3h6v4"/>

                                    <path d="M2 14l10-4 10 4-4 6H6z"/>

                                    <path d="M2 22h20"/>

                                </svg>

                            </span>

                            <span class="expedition-option-text">

                                <strong>Laut</strong>

                                <small>
                                    Transportasi melalui laut.
                                </small>

                            </span>

                        </label>

                        {{-- DARAT --}}

                        <input
                            type="hidden"
                            name="supports_land"
                            value="0"
                        >

                        <label class="expedition-option">

                            <input
                                type="checkbox"
                                name="supports_land"
                                value="1"
                                @checked(old('supports_land', false))
                            >

                            <span
                                class="expedition-check"
                                aria-hidden="true"
                            ></span>

                            <span class="expedition-option-icon">

                                <svg viewBox="0 0 24 24">

                                    <rect
                                        x="2"
                                        y="4"
                                        width="13"
                                        height="13"
                                        rx="1"
                                    />

                                    <path d="M15 9h4l3 4v4h-7"/>

                                    <circle
                                        cx="6"
                                        cy="18"
                                        r="2"
                                    />

                                    <circle
                                        cx="18"
                                        cy="18"
                                        r="2"
                                    />

                                </svg>

                            </span>

                            <span class="expedition-option-text">

                                <strong>Darat</strong>

                                <small>
                                    Transportasi melalui darat.
                                </small>

                            </span>

                        </label>

                    </div>

                </div>

                {{-- STATUS EKSPEDISI --}}

                <div class="expedition-status-section">

                    <input
                        type="hidden"
                        name="is_active"
                        value="0"
                    >

                    <label class="expedition-option is-status">

                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            @checked(old('is_active', true))
                        >

                        <span
                            class="expedition-check"
                            aria-hidden="true"
                        ></span>

                        <span class="expedition-option-text">

                            <strong>
                                Ekspedisi aktif
                            </strong>

                            <small>
                                Tersedia sebagai referensi
                                pengiriman Delivery Order.
                            </small>

                        </span>

                    </label>

                </div>

                {{-- SIMPAN --}}

                <button
                    type="submit"
                    class="button button-primary button-wide expedition-submit"
                >

                    Simpan ekspedisi

                </button>

            </form>

        </aside>

    </div>

</div>

@endsection