@extends('layouts.app')

@section('title', 'Edit Ekspedisi')
@section('eyebrow', 'MASTER DATA')
@section('heading', 'Edit ekspedisi')

@section('content')

<style>

    /*
    |--------------------------------------------------------------------------
    | EDIT EKSPEDISI - PAGE LAYOUT
    |--------------------------------------------------------------------------
    */

    .expedition-edit-page {
        width: 100%;
        min-width: 0;
    }

    .expedition-edit-layout {
        display: grid;
        grid-template-columns: minmax(0, 1.7fr) minmax(280px, 1fr);
        align-items: start;
        gap: 24px;
        width: 100%;
    }

    .expedition-edit-panel {
        width: 100%;
        min-width: 0;
    }

    .expedition-edit-heading {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }

    /*
    |--------------------------------------------------------------------------
    | FORM EDIT
    |--------------------------------------------------------------------------
    */

    .expedition-edit-body {
        display: flex;
        flex-direction: column;
        gap: 22px;
        padding: 26px;
    }

    .expedition-edit-field {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .expedition-edit-field > label {
        margin: 0;
        color: #535750;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: .04em;
    }

    .expedition-required {
        color: #dc2626;
    }

    .expedition-edit-field input[type="text"] {
        width: 100%;
        min-width: 0;
        min-height: 48px;
        padding: 12px 14px;
        border: 1px solid #deded6;
        border-radius: 10px;
        background: #ffffff;
        font-size: 14px;
    }

    .expedition-edit-field input[type="text"]:focus {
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
    | CHECKBOX CUSTOM EKSPEDISI
    |--------------------------------------------------------------------------
    */

    .expedition-edit-page .expedition-option {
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

    .expedition-edit-page .expedition-option input[type="checkbox"] {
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
    | ICON TRANSPORTASI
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
    | INFORMASI EKSPEDISI
    |--------------------------------------------------------------------------
    */

    .expedition-information {
        width: 100%;
        min-width: 0;
        padding: 26px;
    }

    .expedition-information-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        margin-bottom: 16px;
        border-radius: 12px;
        background: #fff5d6;
        color: #826300;
        font-size: 23px;
    }

    .expedition-information h3 {
        margin-bottom: 10px;
    }

    .expedition-information > p {
        margin-bottom: 22px;
        color: #85877e;
        font-size: 13px;
        line-height: 1.6;
    }

    .expedition-information dl {
        display: flex;
        flex-direction: column;
        gap: 0;
        margin: 0;
    }

    .expedition-information dl > div {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        padding: 15px 0;
        border-top: 1px solid #e8e8e0;
    }

    .expedition-information dt {
        font-size: 12px;
        color: #85877e;
    }

    .expedition-information dd {
        margin: 0;
        font-size: 13px;
        font-weight: 700;
        color: #242620;
        overflow-wrap: anywhere;
    }

    .expedition-info-note {
        margin-top: 20px;
        padding: 14px;
        border: 1px solid #e8e8e0;
        border-radius: 10px;
        background: #f8f8f4;
        color: #6d7066;
        font-size: 12px;
        line-height: 1.6;
    }

    /*
    |--------------------------------------------------------------------------
    | TOMBOL AKSI
    |--------------------------------------------------------------------------
    */

    .expedition-edit-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        align-items: center;
        gap: 12px;
        padding: 20px 26px;
        border-top: 1px solid #e8e8e0;
    }

    .expedition-edit-actions .button {
        min-height: 46px;
        border-radius: 10px;
    }

    /*
    |--------------------------------------------------------------------------
    | RESPONSIVE
    |--------------------------------------------------------------------------
    */

    @media (max-width: 1200px) {

        .expedition-edit-layout {
            grid-template-columns: minmax(0, 1fr);
        }

    }

    @media (max-width: 600px) {

        .expedition-edit-layout {
            gap: 16px;
        }

        .expedition-edit-body,
        .expedition-information {
            padding: 18px;
        }

        .expedition-edit-actions {
            padding: 18px;
        }

        .expedition-edit-actions .button {
            flex: 1 1 auto;
        }

        .expedition-option {
            gap: 9px !important;
        }

    }

</style>

<div class="expedition-edit-page">

    <div class="expedition-edit-layout">

        {{-- ============================================
             FORM EDIT EKSPEDISI
        ============================================= --}}

        <form
            method="POST"
            action="{{ route('expeditions.update', $expedition) }}"
            class="panel expedition-edit-panel"
        >

            @csrf
            @method('PUT')

            {{-- HEADER --}}

            <div class="panel-heading expedition-edit-heading">

                <div>

                    <p class="eyebrow">
                        DATA EKSPEDISI
                    </p>

                    <h3>
                        {{ $expedition->company_name }}
                    </h3>

                </div>

                <span class="status {{ $expedition->is_active ? 'done' : 'draft' }}">

                    {{ $expedition->is_active ? 'Aktif' : 'Nonaktif' }}

                </span>

            </div>

            {{-- VALIDATION ERROR --}}

            @if($errors->any())

                <div class="error-box edit-error">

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

            <div class="expedition-edit-body">

                {{-- NAMA PERUSAHAAN --}}

                <div class="expedition-edit-field">

                    <label for="company_name">

                        Nama Perusahaan
                        <span class="expedition-required">*</span>

                    </label>

                    <input
                        type="text"
                        id="company_name"
                        name="company_name"
                        value="{{ old('company_name', $expedition->company_name) }}"
                        maxlength="150"
                        placeholder="Nama perusahaan ekspedisi"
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
                            Satu perusahaan dapat memiliki
                            lebih dari satu kategori.
                        </p>

                    </div>

                    <div class="expedition-options">

                        {{-- ============================================
                             UDARA
                        ============================================= --}}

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
                                @checked(old(
                                    'supports_air',
                                    $expedition->supports_air
                                ))
                            >

                            <span
                                class="expedition-check"
                                aria-hidden="true"
                            ></span>

                            <span class="expedition-option-icon">

                                <svg
                                    viewBox="0 0 24 24"
                                    aria-hidden="true"
                                >

                                    <path d="M17 21v-8l-5-3V4a2 2 0 0 0-4 0v6l-5 3v8l7-4 7 4z"/>

                                </svg>

                            </span>

                            <span class="expedition-option-text">

                                <strong>
                                    Udara
                                </strong>

                                <small>
                                    Transportasi melalui udara.
                                </small>

                            </span>

                        </label>

                        {{-- ============================================
                             LAUT
                        ============================================= --}}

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
                                @checked(old(
                                    'supports_sea',
                                    $expedition->supports_sea
                                ))
                            >

                            <span
                                class="expedition-check"
                                aria-hidden="true"
                            ></span>

                            <span class="expedition-option-icon">

                                <svg
                                    viewBox="0 0 24 24"
                                    aria-hidden="true"
                                >

                                    <path d="M5 12V7h14v5"/>

                                    <path d="M9 7V3h6v4"/>

                                    <path d="M2 14l10-4 10 4-4 6H6z"/>

                                    <path d="M2 22h20"/>

                                </svg>

                            </span>

                            <span class="expedition-option-text">

                                <strong>
                                    Laut
                                </strong>

                                <small>
                                    Transportasi melalui laut.
                                </small>

                            </span>

                        </label>

                        {{-- ============================================
                             DARAT
                        ============================================= --}}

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
                                @checked(old(
                                    'supports_land',
                                    $expedition->supports_land
                                ))
                            >

                            <span
                                class="expedition-check"
                                aria-hidden="true"
                            ></span>

                            <span class="expedition-option-icon">

                                <svg
                                    viewBox="0 0 24 24"
                                    aria-hidden="true"
                                >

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

                                <strong>
                                    Darat
                                </strong>

                                <small>
                                    Transportasi melalui darat.
                                </small>

                            </span>

                        </label>

                    </div>

                </div>

                {{-- ============================================
                     STATUS AKTIF
                ============================================= --}}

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
                            @checked(old(
                                'is_active',
                                $expedition->is_active
                            ))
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

            </div>

            {{-- ============================================
                 TOMBOL AKSI
            ============================================= --}}

            <div class="expedition-edit-actions">

                <a
                    href="{{ route('expeditions.index') }}"
                    class="button button-ghost"
                >
                    Batal
                </a>

                <button
                    type="submit"
                    class="button button-primary"
                >
                    Simpan perubahan
                </button>

            </div>

        </form>

        {{-- ============================================
             INFORMASI EKSPEDISI
        ============================================= --}}

        <aside class="panel expedition-information">

            <span class="expedition-information-icon">
                &#9432;
            </span>

            <h3>
                Informasi Ekspedisi
            </h3>

            <p>
                Kelola nama perusahaan dan kategori
                pengiriman yang tersedia.
            </p>

            <dl>

                <div>

                    <dt>
                        ID Ekspedisi
                    </dt>

                    <dd>
                        {{ $expedition->id }}
                    </dd>

                </div>

                <div>

                    <dt>
                        Nama Perusahaan
                    </dt>

                    <dd>
                        {{ $expedition->company_name }}
                    </dd>

                </div>

                <div>

                    <dt>
                        Kategori Pengiriman
                    </dt>

                    <dd>
                        {{ implode(', ', $expedition->shipping_categories) ?: '-' }}
                    </dd>

                </div>

                <div>

                    <dt>
                        Status
                    </dt>

                    <dd>

                        <span class="status {{ $expedition->is_active ? 'done' : 'draft' }}">

                            {{ $expedition->is_active ? 'Aktif' : 'Nonaktif' }}

                        </span>

                    </dd>

                </div>

                <div>

                    <dt>
                        Terdaftar
                    </dt>

                    <dd>

                        {{ $expedition->created_at?->format('d/m/Y') ?? '-' }}

                    </dd>

                </div>

                <div>

                    <dt>
                        Terakhir diubah
                    </dt>

                    <dd>

                        {{ $expedition->updated_at?->diffForHumans() ?? '-' }}

                    </dd>

                </div>

            </dl>

            <div class="expedition-info-note">

                Gunakan status nonaktif apabila perusahaan
                ekspedisi sudah tidak digunakan, sehingga
                data perusahaan tetap tersimpan.

            </div>

        </aside>

    </div>

</div>

@endsection