@extends('layouts.app')

@section('title', 'Stock Consignment Cabang')
@section('eyebrow', 'CONSIGNMENT CABANG')
@section('heading', 'Stock Consignment Cabang')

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

<section class="panel">

    <div class="panel-heading">

        <div>
            <p class="eyebrow">INVENTORY</p>
            <h3>Saldo Stock Gudang Cabang</h3>
        </div>

        @if($warehouses->isNotEmpty())

            <div style="
                display: flex;
                gap: 10px;
                flex-wrap: wrap;
            ">

                <a href="{{ route('consignment-branch.stock.in.create') }}"
                    class="button button-primary">
                    + Stock Masuk
                </a>

                <a href="{{ route('consignment-branch.stock.out.create') }}"
                    class="button button-ghost">
                    − Stock Keluar
                </a>

            </div>

        @endif

    </div>

    <div style="padding: 24px;">

        <div style="
            padding: 20px;
            background: #f7f8fa;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            margin-bottom: 24px;
        ">

            <strong>Gudang yang dapat diakses</strong>

            <div style="
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
                margin-top: 14px;
            ">

                @forelse($warehouses as $warehouse)

                    <span style="
                        background: #fff7cc;
                        color: #715500;
                        padding: 8px 14px;
                        border-radius: 8px;
                        font-weight: 600;
                    ">
                        {{ $warehouse->code }} — {{ $warehouse->name }}
                    </span>

                @empty

                    <small class="input-hint">
                        Belum ada gudang cabang aktif yang dapat diakses.

                        @if(auth()->user()->isSuperAdmin())

                            <a href="{{ route('warehouses.index') }}">
                                Tambah gudang cabang.
                            </a>

                        @else

                            Hubungi Super Admin untuk mendapatkan akses.

                        @endif
                    </small>

                @endforelse

            </div>

        </div>

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>
                        <th>No</th>
                        <th>Gudang Cabang</th>
                        <th>Part Number</th>
                        <th>Item Parts</th>
                        <th>Saldo Stock</th>
                        <th>Satuan</th>
                    </tr>

                </thead>

                <tbody>

                    @forelse($balances as $balance)

                        <tr>

                            <td>
                                {{ $balances->firstItem() + $loop->index }}
                            </td>

                            <td>
                                <strong>
                                    {{ $balance->warehouse_name }}
                                </strong>

                                <small>
                                    {{ $balance->warehouse_code }}
                                </small>
                            </td>

                            <td>
                                {{ $balance->sku }}
                            </td>

                            <td>
                                {{ $balance->product_name }}
                            </td>

                            <td>
                                <strong style="
                                    color: {{ $balance->quantity < 0
                                        ? '#dc2626'
                                        : '#15803d' }};
                                ">
                                    {{ $formatQty($balance->quantity) }}
                                </strong>
                            </td>

                            <td>
                                {{ $balance->uom }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="empty-state">
                                Belum ada data saldo stok gudang cabang.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        @if($balances->hasPages())

            <div style="margin-top: 24px;">
                {{ $balances->links() }}
            </div>

        @endif

    </div>

</section>

@endsection