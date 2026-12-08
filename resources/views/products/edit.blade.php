@extends('layouts.app')

@section('title', 'Edit Part')
@section('eyebrow', 'MASTER DATA')
@section('heading', 'Edit part')

@section('content')

<style>

    /*
    |--------------------------------------------------------------------------
    | FOTO PRODUK - EDIT INVENTORY
    |--------------------------------------------------------------------------
    */

    .edit-inventory-photo-box {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        padding: 14px;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        background: #f8fafc;
    }

    .edit-inventory-photo-image {
        display: block;
        width: 90px;
        height: 90px;
        min-width: 90px;
        object-fit: contain;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #ffffff;
    }

    .edit-inventory-photo-image[hidden] {
        display: none !important;
    }

    .edit-inventory-photo-placeholder {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 90px;
        height: 90px;
        min-width: 90px;
        border: 1px dashed #cbd5e1;
        border-radius: 8px;
        background: #ffffff;
        color: #94a3b8;
    }

    .edit-inventory-photo-placeholder[hidden] {
        display: none !important;
    }

    .edit-inventory-photo-placeholder svg {
        width: 32px;
        height: 32px;
    }

    .edit-inventory-photo-info {
        flex: 1;
        min-width: 0;
    }

    .edit-inventory-photo-info strong {
        display: block;
        margin-bottom: 5px;
        color: #334155;
        font-size: 13px;
        overflow-wrap: anywhere;
    }

    .edit-inventory-photo-info small {
        display: block;
        color: #64748b;
        font-size: 12px;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .edit-inventory-photo-original-link {
        display: inline-block;
        margin-top: 7px;
        color: #2563eb;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
    }

    .edit-inventory-photo-original-link:hover {
        text-decoration: underline;
    }

    .edit-inventory-photo-input-wrap {
        margin-top: 12px;
    }

    .edit-inventory-photo-input-wrap input {
        width: 100%;
    }

    .edit-inventory-photo-cancel {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 7px 12px;
        margin-top: 8px;
        border: 1px solid #fecaca;
        border-radius: 6px;
        background: #ffffff;
        color: #b91c1c;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
    }

    .edit-inventory-photo-cancel:hover {
        background: #fef2f2;
    }

    .edit-inventory-photo-cancel[hidden] {
        display: none !important;
    }

</style>

@php

    /*
    |--------------------------------------------------------------------------
    | FOTO PRODUK YANG SUDAH TERSIMPAN
    |--------------------------------------------------------------------------
    |
    | Foto produk menggunakan photo_path.
    | Logo Label Barcode tetap menggunakan logo_path.
    |
    |--------------------------------------------------------------------------
    */

    $hasProductPhoto =
        $product->photo_path
        && \Illuminate\Support\Facades\Storage::disk('public')
            ->exists($product->photo_path);

    $productPhotoUrl =
        $hasProductPhoto
            ? \Illuminate\Support\Facades\Storage::disk('public')
                ->url($product->photo_path)
            : null;

@endphp

<div class="edit-product-layout">

    <form
        method="POST"
        action="{{ route('products.update', $product) }}"
        enctype="multipart/form-data"
        class="panel edit-product-form"
    >

        @csrf
        @method('PUT')

        <div class="panel-heading">

            <div>

                <p class="eyebrow">
                    DATA PRODUK
                </p>

                <h3>
                    {{ $product->name }}
                </h3>

            </div>

            <span class="status {{ $product->is_active ? 'done' : 'draft' }}">

                {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}

            </span>

        </div>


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


        <div class="edit-form-body">

            {{-- WAF PART NO DAN NAMA PART --}}

            <div class="form-grid">

                <div class="field">

                    <label>
                        WAF part no. / SKU <b>*</b>
                    </label>

                    <input
                        name="sku"
                        value="{{ old('sku', $product->sku) }}"
                        required
                    >

                </div>

                <div class="field">

                    <label>
                        Nama part <b>*</b>
                    </label>

                    <input
                        name="name"
                        value="{{ old('name', $product->name) }}"
                        required
                    >

                </div>

            </div>


            {{-- DESKRIPSI --}}

            <div class="field">

                <label>
                    Deskripsi
                </label>

                <input
                    name="description"
                    value="{{ old('description', $product->description) }}"
                >

            </div>


            {{-- KATEGORI PRODUK --}}

            <div class="field">

                <label for="productCategory">
                    Kategori produk
                </label>

                <select
                    id="productCategory"
                    name="product_category_id"
                >

                    <option value="">
                        Belum dikategorikan (katalog PATRIA)
                    </option>

                    @foreach($categories as $category)

                        <option
                            value="{{ $category->id }}"
                            @selected(
                                (string) old(
                                    'product_category_id',
                                    $product->product_category_id
                                ) === (string) $category->id
                            )
                        >

                            {{ $category->name }}

                        </option>

                    @endforeach

                </select>

                <small class="input-hint">
                    QR label otomatis memakai katalog kategori ini.
                </small>

            </div>


            {{--
            |--------------------------------------------------------------------------
            | FOTO PRODUK INVENTORY
            |--------------------------------------------------------------------------
            --}}

            <div class="field">

                <label for="editInventoryProductPhoto">

                    Foto produk

                    <span class="optional-label">
                        opsional
                    </span>

                </label>

                <div class="edit-inventory-photo-box">

                    {{-- PREVIEW FOTO --}}

                    <img
                        id="editInventoryPhotoImage"
                        class="edit-inventory-photo-image"
                        @if($productPhotoUrl)
                            src="{{ $productPhotoUrl }}"
                        @else
                            hidden
                        @endif
                        alt="Foto {{ $product->name }}"
                        width="90"
                        height="90"
                    >


                    {{-- PLACEHOLDER JIKA BELUM ADA FOTO --}}

                    <div
                        id="editInventoryPhotoPlaceholder"
                        class="edit-inventory-photo-placeholder"
                        @if($hasProductPhoto)
                            hidden
                        @endif
                        role="img"
                        aria-label="Belum ada foto produk"
                    >

                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            width="32"
                            height="32"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >

                            <rect
                                x="3"
                                y="3"
                                width="18"
                                height="18"
                                rx="2"
                            />

                            <circle
                                cx="8.5"
                                cy="8.5"
                                r="1.5"
                            />

                            <path d="M21 15l-5-5L5 21"/>

                        </svg>

                    </div>


                    {{-- INFORMASI FOTO --}}

                    <div class="edit-inventory-photo-info">

                        <strong id="editInventoryPhotoTitle">

                            {{ $hasProductPhoto
                                ? 'Foto produk saat ini'
                                : 'Belum ada foto produk' }}

                        </strong>

                        <small id="editInventoryPhotoDescription">

                            @if($hasProductPhoto)

                                Unggah foto baru jika ingin mengganti
                                foto produk yang sudah tersimpan.

                            @else

                                Tambahkan foto untuk ditampilkan
                                pada tabel Data Inventory.

                            @endif

                        </small>

                        @if($productPhotoUrl)

                            <a
                                href="{{ $productPhotoUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="edit-inventory-photo-original-link"
                            >

                                Lihat foto asli

                            </a>

                        @endif

                    </div>

                </div>


                {{-- INPUT UPLOAD FOTO --}}

                <div class="edit-inventory-photo-input-wrap">

                    <input
                        type="file"
                        id="editInventoryProductPhoto"
                        name="photo"
                        class="simple-file-input"
                        accept=".jpg,.jpeg,.png,.webp"
                        aria-describedby="editInventoryPhotoHint"
                    >

                </div>

                <small
                    class="input-hint"
                    id="editInventoryPhotoHint"
                >

                    JPG, JPEG, PNG atau WEBP, maks. 2 MB.
                    Kosongkan jika tidak ingin mengganti foto.

                </small>


                {{-- BATALKAN FOTO PENGGANTI --}}

                <button
                    type="button"
                    class="edit-inventory-photo-cancel"
                    id="editInventoryPhotoCancel"
                    hidden
                >

                    × Batalkan pilihan foto

                </button>

            </div>


            {{-- CUSTOMER PART DAN SUPPLIER CODE --}}

            <div class="form-grid">

                <div class="field">

                    <label>
                        Customer part
                    </label>

                    <input
                        name="customer_part_no"
                        value="{{ old(
                            'customer_part_no',
                            $product->customer_part_no
                        ) }}"
                    >

                </div>

                <div class="field">

                    <label>
                        Supplier code
                    </label>

                    <input
                        name="supplier_code"
                        value="{{ old(
                            'supplier_code',
                            $product->supplier_code
                        ) }}"
                    >

                </div>

            </div>


            {{-- BARCODE DAN UOM --}}

            <div class="form-grid">

                <div class="field">

                    <label>

                        Barcode

                        <span class="optional-label">
                            opsional
                        </span>

                    </label>

                    <input
                        name="barcode_value"
                        value="{{ old(
                            'barcode_value',
                            $product->barcode_value
                        ) }}"
                        placeholder="Kosong = gunakan SKU"
                    >

                </div>

                <div class="field">

                    <label>
                        UOM <b>*</b>
                    </label>

                    <input
                        name="uom"
                        value="{{ old('uom', $product->uom) }}"
                        required
                    >

                </div>

            </div>


            {{-- LOGO PART --}}

            <div class="field">

                <label>

                    Logo part

                    <span class="optional-label">
                        opsional
                    </span>

                </label>

                <div class="inline-logo-upload">

                    @if($productLogoDataUri)

                        <img
                            src="{{ $productLogoDataUri }}"
                            alt="Logo part"
                        >

                    @else

                        <span>
                            Belum ada logo khusus
                        </span>

                    @endif

                    <input
                        type="file"
                        name="logo"
                        accept=".png,.jpg,.jpeg,.webp"
                    >

                </div>

                <small class="input-hint">

                    Disarankan PNG 600×450 px (4:3), maks. 1 MB.

                </small>

            </div>


            {{-- STATUS PRODUK --}}

            <label class="active-switch">

                <input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    @checked(old('is_active', $product->is_active))
                >

                <span></span>

                <div>

                    <strong>
                        Part aktif
                    </strong>

                    <small>

                        Part aktif dapat dipilih saat membuat label baru.

                    </small>

                </div>

            </label>

        </div>


        {{-- TOMBOL ACTION --}}

        <div class="edit-form-actions">

            <a
                href="{{ route('products.index') }}"
                class="button button-ghost"
            >

                Batal

            </a>

            <button class="button button-primary">

                ✓ Simpan perubahan

            </button>

        </div>

    </form>


    {{-- INFORMASI HISTORI PRODUK --}}

    <aside class="panel edit-product-note">

        <span>ⓘ</span>

        <h3>
            Histori tetap konsisten
        </h3>

        <p>

            Perubahan master part hanya berlaku untuk label baru.
            Label lama memakai snapshot data saat pertama dibuat.

        </p>

        <dl>

            <div>

                <dt>
                    Label pernah dibuat
                </dt>

                <dd>
                    {{ $product->labelPrints()->count() }}
                </dd>

            </div>

            <div>

                <dt>
                    Dibuat
                </dt>

                <dd>
                    {{ $product->created_at->translatedFormat('d M Y') }}
                </dd>

            </div>

            <div>

                <dt>
                    Terakhir diubah
                </dt>

                <dd>
                    {{ $product->updated_at->diffForHumans() }}
                </dd>

            </div>

        </dl>

    </aside>

</div>


<script>

    document.addEventListener('DOMContentLoaded', function () {

        /*
        |--------------------------------------------------------------------------
        | PREVIEW FOTO PRODUK - EDIT INVENTORY
        |--------------------------------------------------------------------------
        |
        | Hanya mengatur pemilihan foto produk.
        | Tidak mengubah logo, kategori, barcode atau status part.
        |
        |--------------------------------------------------------------------------
        */

        const photoInput =
            document.getElementById('editInventoryProductPhoto');

        const photoImage =
            document.getElementById('editInventoryPhotoImage');

        const photoPlaceholder =
            document.getElementById('editInventoryPhotoPlaceholder');

        const photoTitle =
            document.getElementById('editInventoryPhotoTitle');

        const photoDescription =
            document.getElementById('editInventoryPhotoDescription');

        const cancelButton =
            document.getElementById('editInventoryPhotoCancel');


        if (
            !photoInput
            || !photoImage
            || !photoPlaceholder
            || !photoTitle
            || !photoDescription
            || !cancelButton
        ) {

            return;

        }


        /*
        |--------------------------------------------------------------------------
        | FOTO ASLI
        |--------------------------------------------------------------------------
        */

        const originalPhotoUrl =
            @json($productPhotoUrl);

        const originalTitle =
            photoTitle.textContent.trim();

        const originalDescription =
            photoDescription.textContent.trim();


        let previewUrl = null;


        const maxFileSize =
            2 * 1024 * 1024;


        const allowedFileTypes = [

            'image/jpeg',
            'image/png',
            'image/webp'

        ];


        /*
        |--------------------------------------------------------------------------
        | FORMAT UKURAN FOTO
        |--------------------------------------------------------------------------
        */

        function formatFileSize(bytes) {

            if (bytes < 1024) {

                return bytes + ' B';

            }

            if (bytes < 1024 * 1024) {

                return (
                    bytes / 1024
                ).toFixed(1) + ' KB';

            }

            return (
                bytes / (1024 * 1024)
            ).toFixed(2) + ' MB';

        }


        /*
        |--------------------------------------------------------------------------
        | KEMBALIKAN FOTO ASLI
        |--------------------------------------------------------------------------
        */

        function restoreOriginalPhoto(clearInput = false) {

            if (previewUrl) {

                URL.revokeObjectURL(previewUrl);

                previewUrl = null;

            }


            if (originalPhotoUrl) {

                photoImage.src = originalPhotoUrl;

                photoImage.hidden = false;

                photoPlaceholder.hidden = true;

            } else {

                photoImage.removeAttribute('src');

                photoImage.hidden = true;

                photoPlaceholder.hidden = false;

            }


            photoTitle.textContent = originalTitle;

            photoDescription.textContent = originalDescription;

            cancelButton.hidden = true;


            if (clearInput) {

                photoInput.value = '';

            }

        }


        /*
        |--------------------------------------------------------------------------
        | PILIH FOTO BARU
        |--------------------------------------------------------------------------
        */

        photoInput.addEventListener('change', function () {

            restoreOriginalPhoto();


            const file = photoInput.files?.[0];


            if (!file) {

                return;

            }


            /*
            |--------------------------------------------------------------------------
            | VALIDASI FORMAT FOTO
            |--------------------------------------------------------------------------
            */

            if (
                (
                    file.type
                    && !allowedFileTypes.includes(file.type)
                )
                || !/\.(jpe?g|png|webp)$/i.test(file.name)
            ) {

                alert(
                    'Format foto harus JPG, JPEG, PNG, atau WEBP.'
                );

                restoreOriginalPhoto(true);

                return;

            }


            /*
            |--------------------------------------------------------------------------
            | VALIDASI UKURAN FOTO
            |--------------------------------------------------------------------------
            */

            if (file.size > maxFileSize) {

                alert(
                    'Ukuran foto produk maksimal 2 MB.'
                );

                restoreOriginalPhoto(true);

                return;

            }


            /*
            |--------------------------------------------------------------------------
            | PREVIEW FOTO BARU
            |--------------------------------------------------------------------------
            */

            previewUrl =
                URL.createObjectURL(file);


            photoImage.src = previewUrl;

            photoImage.hidden = false;

            photoPlaceholder.hidden = true;


            photoTitle.textContent = file.name;


            photoDescription.textContent =
                formatFileSize(file.size)
                + ' — Foto baru akan disimpan setelah '
                + 'Anda menekan Simpan perubahan.';


            cancelButton.hidden = false;

        });


        /*
        |--------------------------------------------------------------------------
        | BATALKAN PILIHAN FOTO BARU
        |--------------------------------------------------------------------------
        */

        cancelButton.addEventListener(
            'click',
            function () {

                restoreOriginalPhoto(true);

            }
        );

    });

</script>

@endsection