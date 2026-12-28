@php
    $isIn = $direction === 'in';
    $isConsignment = $isConsignment ?? false;
    $isConsignmentBranch = $isConsignmentBranch ?? false;

    $title = $isIn ? 'Stock Masuk' : 'Stock Keluar';

    if ($isConsignmentBranch) {

        $title .= ' Consignment Cabang';

        $eyebrow = 'CONSIGNMENT CABANG';

        $warehouseLabel = 'Gudang Consignment Cabang';

        $stockLabel = ' Consignment Cabang';

        $routeName = $isIn
            ? 'consignment-branch.stock.in.store'
            : 'consignment-branch.stock.out.store';

    } elseif ($isConsignment) {

        $title .= ' Consignment';

        $eyebrow = 'CONSIGNMENT WAF';

        $warehouseLabel = 'Gudang Consignment WAF';

        $stockLabel = ' Consignment';

        $routeName = $isIn
            ? 'consignment.stock.in.store'
            : 'consignment.stock.out.store';

    } else {

        $eyebrow = 'GUDANG';

        $warehouseLabel = 'Gudang';

        $stockLabel = '';

        $routeName = $isIn
            ? 'stock.in.store'
            : 'stock.out.store';
    }

    /*
    |--------------------------------------------------------------------------
    | FORMAT QTY
    |--------------------------------------------------------------------------
    */

    $formatStockQty = static function ($value) {
        $formatted = number_format(
            abs((float) $value),
            4,
            ',',
            '.'
        );

        return rtrim(
            rtrim($formatted, '0'),
            ','
        );
    };
@endphp

@extends('layouts.app')

@section('title', $title)
@section('eyebrow', $eyebrow)
@section('heading', $title)

@section('content')

<section class="stock-layout">

    <form
        method="POST"
        action="{{ route($routeName) }}"
        class="panel stock-form-panel"
    >
        @csrf

        <div class="panel-heading">
            <div>

                <p class="eyebrow">
                    {{ $isIn ? 'PENERIMAAN' : 'PENGELUARAN' }}
                </p>

                <h3>
                    {{ $isIn
                        ? 'Catat barang masuk'
                        : 'Catat barang keluar' }}

                    {{ $isConsignmentBranch
                        ? 'gudang Consignment Cabang'
                        : ($isConsignment
                            ? 'gudang Consignment WAF'
                            : 'gudang') }}
                </h3>

            </div>

            <span class="range-pill">
                {{ $isIn ? 'IN' : 'OUT' }}
            </span>
        </div>

        @if($errors->any())

            <div class="error-box stock-error">

                <strong>Ada data yang perlu dicek:</strong>

                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>

            </div>

        @endif

        <div class="stock-form-body">

            <div class="form-grid">

                <div class="field">

                    <label for="product_id">
                        Part/SKU <b>*</b>
                    </label>

                    <select
                        id="product_id"
                        name="product_id"
                        required
                    >
                        <option value="">Pilih part</option>

                        @foreach($products as $product)

                            <option
                                value="{{ $product->id }}"
                                @selected(
                                    (int) old('product_id') === $product->id
                                )
                            >
                                {{ $product->sku }} - {{ $product->name }}
                            </option>

                        @endforeach

                    </select>

                </div>

                <div class="field">

                    <label for="warehouse_id">
                        {{ $warehouseLabel }} <b>*</b>
                    </label>

                    <select
                        id="warehouse_id"
                        name="warehouse_id"
                        required
                    >

                        <option value="">
                            Pilih {{ strtolower($warehouseLabel) }}
                        </option>

                        @foreach($warehouses as $warehouse)

                            <option
                                value="{{ $warehouse->id }}"
                                @selected(
                                    (int) old('warehouse_id') === $warehouse->id
                                )
                            >
                                {{ $warehouse->code }} - {{ $warehouse->name }}
                            </option>

                        @endforeach

                    </select>

                    @if($isConsignmentBranch && $warehouses->isNotEmpty())

                        <small class="input-hint">
                            Menampilkan gudang cabang sesuai hak akses Anda.
                        </small>

                    @endif

                    @if($warehouses->isEmpty())

                        <small class="input-hint">

                            @if($isConsignmentBranch)

                                Tidak ada gudang Consignment Cabang aktif
                                yang dapat Anda akses.

                                @if(auth()->user()->isSuperAdmin())

                                    <a href="{{ route('warehouses.index') }}">
                                        Tambah gudang
                                    </a>.

                                @else

                                    Hubungi Super Admin untuk mendapatkan
                                    akses gudang cabang.

                                @endif

                            @else

                                {{ $isConsignment
                                    ? 'Belum ada gudang Consignment WAF aktif.'
                                    : 'Belum ada gudang aktif.' }}

                                @if(auth()->user()->canAccess('inventory.manage'))

                                    <a href="{{ route('warehouses.index') }}">
                                        Tambah gudang dulu
                                    </a>.

                                @else

                                    Hubungi admin untuk membuat master gudang.

                                @endif

                            @endif

                        </small>

                    @endif

                </div>

                <div class="field">

                    <label for="quantity">
                        Qty <b>*</b>
                    </label>

                    <input
                        id="quantity"
                        type="number"
                        name="quantity"
                        value="{{ old('quantity') }}"
                        min="0.0001"
                        step="0.0001"
                        placeholder="100"
                        required
                    >

                </div>

                <div class="field">

                    <label for="unit_cost">
                        Harga satuan {{ $isIn ? '*' : '' }}
                    </label>

                    <input
                        id="unit_cost"
                        type="number"
                        name="unit_cost"
                        value="{{ old('unit_cost', $isIn ? '' : 0) }}"
                        min="0"
                        step="0.0001"
                        placeholder="0"
                        @required($isIn)
                    >

                </div>

            </div>

            <div class="field stock-notes">

                <label for="notes">Catatan</label>

                <textarea
                    id="notes"
                    name="notes"
                    rows="3"
                    placeholder="{{ $isIn
                        ? 'Contoh: penerimaan supplier / koreksi stok'
                        : 'Contoh: pemakaian produksi / pengiriman gudang' }}"
                >{{ old('notes') }}</textarea>

            </div>

        </div>

        <div class="edit-form-actions">

            @if($isConsignmentBranch)

                <a href="{{ route('consignment-branch.index') }}"
                    class="button button-ghost">
                    Kembali ke saldo
                </a>

            @endif

            <button
                class="button button-primary"
                type="submit"
                @disabled($warehouses->isEmpty() || $products->isEmpty())
            >

                {{ ($isIn
                    ? 'Simpan stock masuk'
                    : 'Simpan stock keluar') . $stockLabel }}

            </button>

        </div>

    </form>

    <aside class="panel stock-recent-panel">

        <div class="panel-heading">

            <div>

                <p class="eyebrow">RIWAYAT</p>

                <h3>

                    {{ ($isIn
                        ? 'Stock masuk'
                        : 'Stock keluar') . $stockLabel . ' terbaru' }}

                </h3>

            </div>

        </div>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>Part</th>
                        <th>Gudang</th>
                        <th>Qty</th>
                        <th>Waktu</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($recentMovements as $movement)

                        <tr>

                            <td>

                                <strong>
                                    {{ $movement->product?->name ?? '-' }}
                                </strong>

                                <small>
                                    {{ $movement->product?->sku ?? '-' }}
                                </small>

                            </td>

                            <td>

                                <strong>
                                    {{ $movement->warehouse?->code ?? '-' }}
                                </strong>

                                <small>
                                    {{ $movement->warehouse?->name ?? '-' }}
                                </small>

                            </td>

                            <td>
                                <strong>
                                    {{ $formatStockQty($movement->quantity) }}
                                </strong>
                            </td>

                            <td>
                                {{ $movement->occurred_at->diffForHumans() }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="4" class="empty-state">
                                Belum ada transaksi.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </aside>

</section>

@endsection