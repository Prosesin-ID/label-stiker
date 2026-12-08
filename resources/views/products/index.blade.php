@extends('layouts.app')

@section('title', 'Inventory')
@section('eyebrow', 'INVENTORY')
@section('heading', 'Inventory')

@section('content')

<style>

    /*
    |--------------------------------------------------------------------------
    | FOTO PRODUK INVENTORY
    |--------------------------------------------------------------------------
    */

    .inventory-photo-cell {
        width: 84px;
        min-width: 84px;
        text-align: center;
        vertical-align: middle;
    }

    .inventory-photo-thumbnail {
        display: block;
        width: 60px;
        height: 60px;
        min-width: 60px;
        object-fit: contain;
        border: 1px solid #e2e8f0;
        border-radius: 7px;
        background: #ffffff;
    }

    .inventory-photo-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        vertical-align: middle;
    }

    .inventory-photo-link:hover .inventory-photo-thumbnail {
        border-color: #ffc400;
    }

    .inventory-photo-placeholder {
        display: inline-flex;
        width: 60px;
        height: 60px;
        min-width: 60px;
        align-items: center;
        justify-content: center;
        border: 1px solid #e2e8f0;
        border-radius: 7px;
        background: #f8fafc;
        color: #94a3b8;
        vertical-align: middle;
    }

    .inventory-photo-placeholder svg {
        width: 24px;
        height: 24px;
    }

    .inventory-photo-preview {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px;
        margin-top: 8px;
        margin-bottom: 12px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #f8fafc;
    }

    .inventory-photo-preview[hidden] {
        display: none !important;
    }

    .inventory-photo-preview img {
        width: 56px;
        height: 56px;
        min-width: 56px;
        object-fit: contain;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
    }

    .inventory-photo-preview-info {
        min-width: 0;
        flex: 1;
    }

    .inventory-photo-preview-info strong {
        display: block;
        font-size: 12px;
        color: #334155;
        overflow-wrap: anywhere;
    }

    .inventory-photo-preview-info small {
        display: block;
        margin-top: 4px;
        font-size: 11px;
        color: #64748b;
    }

    .inventory-photo-clear {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        min-width: 26px;
        border: 1px solid #fecaca;
        border-radius: 6px;
        background: #ffffff;
        color: #dc2626;
        font-size: 18px;
        cursor: pointer;
    }

    .inventory-photo-clear:hover {
        background: #fef2f2;
    }

</style>

<section class="import-panel">

    <div class="import-copy">
        <span class="import-icon">⇧</span>

        <div>
            <p class="eyebrow">BULK DATA INVENTORY</p>

            <h3>Import item dari Excel</h3>

            <p>
                Upload XLSX, XLS, atau CSV.
                Header boleh berada di baris mana saja dan akan dideteksi otomatis.
            </p>
        </div>
    </div>

    @if(auth()->user()->canAccess('products.import'))
        <a
            href="{{ route('products.import-template') }}"
            class="button button-ghost"
        >
            Unduh template Excel
        </a>
    @endif

    <form
        method="POST"
        action="{{ route('products.import') }}"
        enctype="multipart/form-data"
        class="import-form"
    >
        @csrf

        <label class="file-picker">
            <input
                type="file"
                name="product_file"
                accept=".xlsx,.xls,.csv"
                required
            >

            <span>⌕ Pilih file Excel</span>
            <small>maks. 10 MB</small>
        </label>

        <button class="button button-primary">
            ⇧ Import sekarang
        </button>
    </form>

</section>


<p class="input-hint">
    Isi kolom KATEGORI PRODUK dengan nama kategori yang sudah dibuat.
    SKU yang sudah ada akan diperbarui;
    kategori kosong mempertahankan kategori sebelumnya.
</p>


@if(session('import_result'))

    @php
        $import = session('import_result');
    @endphp

    <section class="import-result">

        <div>
            <strong>{{ $import['created'] }}</strong>
            <span>item baru</span>
        </div>

        <div>
            <strong>{{ $import['updated'] }}</strong>
            <span>diperbarui</span>
        </div>

        <div>
            <strong>{{ $import['skipped'] }}</strong>
            <span>dilewati</span>
        </div>

        @if(!empty($import['errors']))

            <details>
                <summary>
                    {{ count($import['errors']) }} catatan import
                </summary>

                <ul>
                    @foreach($import['errors'] as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </details>

        @else

            <p>✓ Import selesai tanpa catatan.</p>

        @endif

    </section>

@endif


@error('product_file')
    <div class="error-box import-error">
        {{ $message }}
    </div>
@enderror


<div class="catalog-layout">

    <section class="panel catalog-panel">

        <div class="panel-heading">

            <div>
                <p class="eyebrow">
                    DATA INVENTORY
                </p>

                <h3>
                    {{ $products->total() }} item tersimpan
                </h3>
            </div>


            <form
                class="table-search"
                method="GET"
                action="{{ route('products.index') }}"
            >

                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari SKU, nama, customer part..."
                >

                <button type="submit">
                    ⌕
                </button>

            </form>

        </div>


        <div class="table-wrap">

            <table>

                <thead>

                    <tr>

                        {{-- FOTO DI KOLOM PALING KIRI --}}

                        <th class="inventory-photo-cell">Foto</th>

                        <th>Part</th>

                        <th>Kategori</th>

                        <th>Customer part</th>

                        <th>Code</th>

                        <th>Barcode</th>

                        <th>UOM</th>

                        <th>Stock</th>

                        <th>Status</th>

                        <th>Aksi</th>

                    </tr>

                </thead>


                <tbody>

                    @foreach($products as $product)

                        <tr>

                            {{--
                            |--------------------------------------------------------------------------
                            | FOTO PRODUK
                            |--------------------------------------------------------------------------
                            |
                            | Foto berada pada kolom paling kiri.
                            | Ukuran thumbnail: 60 x 60 px.
                            |
                            |--------------------------------------------------------------------------
                            --}}

                            <td class="inventory-photo-cell">

                                @if(
                                    $product->photo_path
                                    && \Illuminate\Support\Facades\Storage::disk('public')
                                        ->exists($product->photo_path)
                                )

                                    <a
                                        href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->photo_path) }}"
                                        class="inventory-photo-link"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        title="Lihat foto {{ $product->name }}"
                                    >

                                        <img
                                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->photo_path) }}"
                                            alt="Foto {{ $product->name }}"
                                            class="inventory-photo-thumbnail"
                                            width="60"
                                            height="60"
                                            loading="lazy"
                                        >

                                    </a>

                                @else

                                    <span
                                        class="inventory-photo-placeholder"
                                        title="Belum ada foto produk"
                                        role="img"
                                        aria-label="Belum ada foto produk"
                                    >

                                        <svg
                                            xmlns="http://www.w3.org/2000/svg"
                                            width="24"
                                            height="24"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.6"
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

                                            <path
                                                d="M21 15l-5-5L5 21"
                                            />

                                        </svg>

                                    </span>

                                @endif

                            </td>


                            {{-- NAMA PART --}}

                            <td>

                                <strong>
                                    {{ $product->name }}
                                </strong>

                                <small>
                                    {{ $product->sku }}

                                    @if($product->description)
                                        · {{ $product->description }}
                                    @endif
                                </small>

                            </td>


                            {{-- KATEGORI --}}

                            <td>
                                {{ $product->category?->name ?: 'Belum dikategorikan' }}
                            </td>


                            <td class="mono">
                                {{ $product->customer_part_no ?: '—' }}
                            </td>


                            <td class="mono">
                                {{ $product->supplier_code ?: '—' }}
                            </td>


                            <td class="mono">
                                {{ $product->barcode_value ?: '—' }}
                            </td>


                            <td>
                                {{ $product->uom }}
                            </td>


                            <td>

                                <strong>
                                    {{ number_format((float) ($product->inventory_stock ?? 0), 0, ',', '.') }}
                                </strong>

                                <small>
                                    {{ $product->uom }}
                                </small>

                            </td>


                            <td>

                                @if($product->is_active)

                                    <span class="status done">
                                        Aktif
                                    </span>

                                @else

                                    <span class="status draft">
                                        Nonaktif
                                    </span>

                                @endif

                            </td>


                            <td>

                                <div class="row-actions">

                                    <a
                                        href="{{ route('products.edit', $product) }}"
                                        class="action-button"
                                        title="Edit item"
                                    >
                                        ✎
                                    </a>


                                    <form
                                        method="POST"
                                        action="{{ route('products.destroy', $product) }}"
                                        onsubmit="return confirm('Hapus item ini dari inventory? Histori label lama tetap disimpan.')"
                                    >

                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="action-button danger"
                                            title="Hapus item"
                                        >
                                            ×
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>


        <div class="pagination">
            {{ $products->links() }}
        </div>

    </section>


    <aside class="panel add-product-panel">

        <p class="eyebrow">
            TAMBAH CEPAT
        </p>

        <h3>
            Item baru
        </h3>

        <p>
            Masukkan data item inventory dan pilih kategori
            untuk katalog QR label.
        </p>


        <form
            method="POST"
            action="{{ route('products.store') }}"
            enctype="multipart/form-data"
        >

            @csrf


            <label>
                WAF part no. / SKU *
            </label>

            <input
                name="sku"
                value="{{ old('sku') }}"
                placeholder="1000-P12-M8"
                required
            >


            <label>
                Nama part *
            </label>

            <input
                name="name"
                value="{{ old('name') }}"
                placeholder="CON-STRAIGHT"
                required
            >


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
                        {{ (string) old('product_category_id') === (string) $category->id ? 'selected' : '' }}
                    >
                        {{ $category->name }}
                    </option>

                @endforeach

            </select>


            {{--
            |--------------------------------------------------------------------------
            | UPLOAD FOTO PRODUK
            |--------------------------------------------------------------------------
            --}}

            <label for="inventoryProductPhoto">

                Foto produk

                <span class="optional-label">
                    opsional
                </span>

            </label>


            <input
                class="simple-file-input"
                type="file"
                id="inventoryProductPhoto"
                name="photo"
                accept=".jpg,.jpeg,.png,.webp"
                aria-describedby="inventoryProductPhotoHint"
            >


            <small
                class="input-hint"
                id="inventoryProductPhotoHint"
            >
                JPG, JPEG, PNG atau WEBP, maks. 2 MB.
            </small>


            @error('photo')

                <div class="field-error">
                    {{ $message }}
                </div>

            @enderror


            {{-- PREVIEW FOTO SEBELUM DISIMPAN --}}

            <div
                class="inventory-photo-preview"
                id="inventoryPhotoPreview"
                hidden
            >

                <img
                    id="inventoryPhotoPreviewImage"
                    alt="Preview foto produk"
                >

                <div class="inventory-photo-preview-info">

                    <strong id="inventoryPhotoFileName">
                        Foto produk
                    </strong>

                    <small id="inventoryPhotoFileSize">
                        -
                    </small>

                </div>

                <button
                    type="button"
                    class="inventory-photo-clear"
                    id="inventoryPhotoClear"
                    title="Batalkan pilihan foto"
                    aria-label="Batalkan pilihan foto"
                >
                    ×
                </button>

            </div>


            <label>
                Deskripsi
            </label>

            <input
                name="description"
                value="{{ old('description') }}"
                placeholder="SIZE.3/8X1/4NPT"
            >


            <div class="form-grid">

                <div>

                    <label>
                        Customer part
                    </label>

                    <input
                        name="customer_part_no"
                        value="{{ old('customer_part_no') }}"
                    >

                </div>


                <div>

                    <label>
                        Supplier code
                    </label>

                    <input
                        name="supplier_code"
                        value="{{ old('supplier_code') }}"
                    >

                </div>

            </div>


            <div class="form-grid">

                <div>

                    <label>
                        Barcode

                        <span class="optional-label">
                            opsional
                        </span>
                    </label>

                    <input
                        name="barcode_value"
                        value="{{ old('barcode_value') }}"
                        placeholder="Kosong = gunakan SKU"
                    >

                    <small class="input-hint">
                        Isi hanya jika item sudah punya kode barcode sendiri.
                    </small>

                </div>


                <div>

                    <label>
                        UOM *
                    </label>

                    <input
                        name="uom"
                        value="{{ old('uom', 'PCS') }}"
                        required
                    >

                </div>

            </div>


            <label>
                Logo part

                <span class="optional-label">
                    opsional
                </span>
            </label>


            <input
                class="simple-file-input"
                type="file"
                name="logo"
                accept=".png,.jpg,.jpeg,.webp"
            >


            <small class="input-hint">
                PNG 600×450 px (4:3), maks. 1 MB.
            </small>


            @if($errors->any())

                <div class="field-error">
                    {{ $errors->first() }}
                </div>

            @endif


            <button
                type="submit"
                class="button button-primary button-wide"
            >
                ＋ Simpan item
            </button>

        </form>

    </aside>

</div>


<script>

    document.addEventListener('DOMContentLoaded', function () {

        /*
        |--------------------------------------------------------------------------
        | PREVIEW FOTO PRODUK INVENTORY
        |--------------------------------------------------------------------------
        |
        | Script ini hanya mengatur input foto produk.
        |
        | Tidak memengaruhi input logo, import Excel,
        | kategori, stock, maupun form inventory lainnya.
        |
        |--------------------------------------------------------------------------
        */

        const photoInput =
            document.getElementById('inventoryProductPhoto');

        const photoPreview =
            document.getElementById('inventoryPhotoPreview');

        const previewImage =
            document.getElementById('inventoryPhotoPreviewImage');

        const fileName =
            document.getElementById('inventoryPhotoFileName');

        const fileSize =
            document.getElementById('inventoryPhotoFileSize');

        const clearButton =
            document.getElementById('inventoryPhotoClear');

        if (
            !photoInput
            || !photoPreview
            || !previewImage
            || !fileName
            || !fileSize
            || !clearButton
        ) {
            return;
        }

        let previewUrl = null;

        const maxFileSize = 2 * 1024 * 1024;

        const allowedFileTypes = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        /*
        |--------------------------------------------------------------------------
        | RESET PREVIEW
        |--------------------------------------------------------------------------
        */

        function resetPreview(clearInput = false) {

            if (previewUrl) {

                URL.revokeObjectURL(previewUrl);

                previewUrl = null;
            }

            previewImage.removeAttribute('src');

            fileName.textContent = 'Foto produk';

            fileSize.textContent = '-';

            photoPreview.hidden = true;

            if (clearInput) {
                photoInput.value = '';
            }
        }

        /*
        |--------------------------------------------------------------------------
        | FORMAT UKURAN FILE
        |--------------------------------------------------------------------------
        */

        function formatFileSize(bytes) {

            if (bytes < 1024) {
                return bytes + ' B';
            }

            if (bytes < 1024 * 1024) {
                return (bytes / 1024).toFixed(1) + ' KB';
            }

            return (
                bytes / (1024 * 1024)
            ).toFixed(2) + ' MB';
        }

        /*
        |--------------------------------------------------------------------------
        | PILIH FOTO
        |--------------------------------------------------------------------------
        */

        photoInput.addEventListener('change', function () {

            resetPreview();

            const file = photoInput.files?.[0];

            if (!file) {
                return;
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDASI FORMAT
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

                resetPreview(true);

                return;
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDASI UKURAN
            |--------------------------------------------------------------------------
            */

            if (file.size > maxFileSize) {

                alert(
                    'Ukuran foto produk maksimal 2 MB.'
                );

                resetPreview(true);

                return;
            }

            /*
            |--------------------------------------------------------------------------
            | TAMPILKAN PREVIEW
            |--------------------------------------------------------------------------
            */

            previewUrl =
                URL.createObjectURL(file);

            previewImage.src = previewUrl;

            fileName.textContent = file.name;

            fileSize.textContent =
                formatFileSize(file.size);

            photoPreview.hidden = false;

        });

        /*
        |--------------------------------------------------------------------------
        | BATALKAN PILIHAN FOTO
        |--------------------------------------------------------------------------
        */

        clearButton.addEventListener(
            'click',
            function () {

                resetPreview(true);

            }
        );

    });

</script>

@endsection