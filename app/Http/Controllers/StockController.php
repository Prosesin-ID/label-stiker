<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\StockService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | STOCK NORMAL
    |--------------------------------------------------------------------------
    */

    public function createIn(): View
    {
        return $this->form('in', 'normal');
    }

    public function createOut(): View
    {
        return $this->form('out', 'normal');
    }

    public function storeIn(
        Request $request,
        StockService $stock
    ): RedirectResponse {
        return $this->store(
            $request,
            $stock,
            'in',
            'normal'
        );
    }

    public function storeOut(
        Request $request,
        StockService $stock
    ): RedirectResponse {
        return $this->store(
            $request,
            $stock,
            'out',
            'normal'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | STOCK CONSIGNMENT WAF
    |--------------------------------------------------------------------------
    */

    public function createConsignmentIn(): View
    {
        return $this->form('in', 'consignment_waf');
    }

    public function createConsignmentOut(): View
    {
        return $this->form('out', 'consignment_waf');
    }

    public function storeConsignmentIn(
        Request $request,
        StockService $stock
    ): RedirectResponse {
        return $this->store(
            $request,
            $stock,
            'in',
            'consignment_waf'
        );
    }

    public function storeConsignmentOut(
        Request $request,
        StockService $stock
    ): RedirectResponse {
        return $this->store(
            $request,
            $stock,
            'out',
            'consignment_waf'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | FORM TRANSAKSI STOCK
    |--------------------------------------------------------------------------
    */

    private function form(
        string $direction,
        string $warehouseType
    ): View {
        $type = $direction === 'in'
            ? StockMovementType::StockIn
            : StockMovementType::StockOut;

        $isConsignment = $warehouseType === 'consignment_waf';

        return view('inventory.stock-form', [
            'direction' => $direction,

            'warehouseType' => $warehouseType,

            'isConsignment' => $isConsignment,

            'products' => Product::query()
                ->where('is_active', true)
                ->where('track_inventory', true)
                ->orderBy('name')
                ->get([
                    'id',
                    'sku',
                    'name',
                    'uom',
                    'barcode_value',
                ]),

            'warehouses' => Warehouse::query()
                ->where('is_active', true)
                ->where('warehouse_type', $warehouseType)
                ->orderBy('name')
                ->get([
                    'id',
                    'code',
                    'name',
                ]),

            'recentMovements' => StockMovement::query()
                ->with(['product', 'warehouse'])
                ->where('movement_type', $type->value)
                ->whereHas(
                    'warehouse',
                    fn ($query) => $query->where(
                        'warehouse_type',
                        $warehouseType
                    )
                )
                ->latest('occurred_at')
                ->limit(10)
                ->get(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN TRANSAKSI STOCK
    |--------------------------------------------------------------------------
    */

    private function store(
        Request $request,
        StockService $stock,
        string $direction,
        string $warehouseType
    ): RedirectResponse {
        $validated = $request->validate([
            'product_id' => [
                'required',
                'integer',
                'exists:products,id',
            ],

            'warehouse_id' => [
                'required',
                'integer',
                'exists:warehouses,id',
            ],

            'quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:99999999',
            ],

            'unit_cost' => [
                $direction === 'in' ? 'required' : 'nullable',
                'numeric',
                'min:0',
                'max:999999999',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:500',
            ],
        ], [], [
            'product_id' => 'part/SKU',
            'warehouse_id' => 'gudang',
            'quantity' => 'jumlah',
            'unit_cost' => 'harga satuan',
            'notes' => 'catatan',
        ]);

        /*
        |--------------------------------------------------------------------------
        | VALIDASI PRODUK
        |--------------------------------------------------------------------------
        */

        $product = Product::where('is_active', true)
            ->findOrFail($validated['product_id']);

        /*
        |--------------------------------------------------------------------------
        | VALIDASI GUDANG BERDASARKAN JENIS TRANSAKSI
        |--------------------------------------------------------------------------
        |
        | Stock Normal hanya dapat menggunakan gudang normal.
        | Stock Consignment hanya dapat menggunakan gudang
        | consignment_waf.
        |
        | Jenis gudang ditentukan oleh Controller,
        | bukan berdasarkan input dari pengguna.
        |
        |--------------------------------------------------------------------------
        */

        $warehouse = Warehouse::query()
            ->where('is_active', true)
            ->where('warehouse_type', $warehouseType)
            ->find($validated['warehouse_id']);

        if (!$warehouse) {
            return back()
                ->withErrors([
                    'warehouse_id' =>
                        'Gudang tidak sesuai dengan jenis transaksi stock yang dipilih.',
                ])
                ->withInput();
        }

        $quantity = (float) $validated['quantity'];

        $unitCost = (float) ($validated['unit_cost'] ?? 0);

        /*
        |--------------------------------------------------------------------------
        | PROSES TRANSAKSI STOCK
        |--------------------------------------------------------------------------
        |
        | Tetap menggunakan StockService existing.
        | Tidak mengubah mekanisme perhitungan saldo.
        |
        |--------------------------------------------------------------------------
        */

        try {
            $stock->post(
                $product,
                $warehouse,
                $direction === 'in'
                    ? $quantity
                    : -$quantity,

                $direction === 'in'
                    ? StockMovementType::StockIn
                    : StockMovementType::StockOut,

                $unitCost,

                postedBy: $request->user()->id,

                notes: $validated['notes'] ?? null,
            );
        } catch (DomainException $exception) {
            return back()
                ->withErrors([
                    'quantity' => $exception->getMessage(),
                ])
                ->withInput();
        }

        /*
        |--------------------------------------------------------------------------
        | REDIRECT SESUAI JENIS STOCK
        |--------------------------------------------------------------------------
        */

        $isConsignment = $warehouseType === 'consignment_waf';

        if ($isConsignment) {
            $route = $direction === 'in'
                ? 'consignment.stock.in.create'
                : 'consignment.stock.out.create';

            $message = $direction === 'in'
                ? 'Stock masuk Consignment berhasil disimpan.'
                : 'Stock keluar Consignment berhasil disimpan.';
        } else {
            $route = $direction === 'in'
                ? 'stock.in.create'
                : 'stock.out.create';

            $message = $direction === 'in'
                ? 'Stock masuk berhasil disimpan.'
                : 'Stock keluar berhasil disimpan.';
        }

        return redirect()
            ->route($route)
            ->with('success', $message);
    }
}