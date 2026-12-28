<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\StockService;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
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

    public function createIn(Request $request): View
    {
        return $this->form($request, 'in', 'normal');
    }

    public function createOut(Request $request): View
    {
        return $this->form($request, 'out', 'normal');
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

    public function createConsignmentIn(Request $request): View
    {
        return $this->form($request, 'in', 'consignment_waf');
    }

    public function createConsignmentOut(Request $request): View
    {
        return $this->form($request, 'out', 'consignment_waf');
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
    | SALDO STOCK CONSIGNMENT CABANG
    |--------------------------------------------------------------------------
    */

    public function indexConsignmentBranch(Request $request): View
    {
        $warehouses = $this->accessibleWarehouses(
            $request,
            'consignment_branch'
        )
            ->orderBy('name')
            ->get();

        $warehouseIds = $warehouses->pluck('id');

        $balances = StockBalance::query()
            ->join(
                'products',
                'products.id',
                '=',
                'stock_balances.product_id'
            )
            ->join(
                'warehouses',
                'warehouses.id',
                '=',
                'stock_balances.warehouse_id'
            )
            ->whereIn(
                'stock_balances.warehouse_id',
                $warehouseIds
            )
            ->select([
                'stock_balances.quantity',
                'stock_balances.product_id',
                'stock_balances.warehouse_id',
                'products.sku as sku',
                'products.name as product_name',
                'products.uom as uom',
                'warehouses.name as warehouse_name',
                'warehouses.code as warehouse_code',
            ])
            ->orderBy('warehouses.name')
            ->orderBy('products.name')
            ->paginate(20)
            ->withQueryString();

        return view('inventory.consignment-branch', [
            'warehouses' => $warehouses,
            'balances' => $balances,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | STOCK MASUK DAN KELUAR CONSIGNMENT CABANG
    |--------------------------------------------------------------------------
    */

    public function createConsignmentBranchIn(Request $request): View
    {
        return $this->form(
            $request,
            'in',
            'consignment_branch'
        );
    }

    public function createConsignmentBranchOut(Request $request): View
    {
        return $this->form(
            $request,
            'out',
            'consignment_branch'
        );
    }

    public function storeConsignmentBranchIn(
        Request $request,
        StockService $stock
    ): RedirectResponse {

        return $this->store(
            $request,
            $stock,
            'in',
            'consignment_branch'
        );
    }

    public function storeConsignmentBranchOut(
        Request $request,
        StockService $stock
    ): RedirectResponse {

        return $this->store(
            $request,
            $stock,
            'out',
            'consignment_branch'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | AKSES GUDANG BERDASARKAN USER DAN JENIS GUDANG
    |--------------------------------------------------------------------------
    */

    private function accessibleWarehouses(
        Request $request,
        string $warehouseType
    ): Builder {

        $query = Warehouse::query()
            ->where('is_active', true)
            ->where('warehouse_type', $warehouseType);

        /*
         * Super Admin dapat mengakses seluruh gudang cabang.
         * User lainnya hanya dapat mengakses gudang yang diberikan.
         */

        if (
            $warehouseType === 'consignment_branch'
            && !$request->user()->isSuperAdmin()
        ) {
            $warehouseIds = $request->user()
                ->consignmentBranchWarehouses()
                ->pluck('warehouses.id');

            $query->whereIn('warehouses.id', $warehouseIds);
        }

        return $query;
    }

    /*
    |--------------------------------------------------------------------------
    | FORM TRANSAKSI STOCK
    |--------------------------------------------------------------------------
    */

    private function form(
        Request $request,
        string $direction,
        string $warehouseType
    ): View {

        $type = $direction === 'in'
            ? StockMovementType::StockIn
            : StockMovementType::StockOut;

        $isConsignment = $warehouseType === 'consignment_waf';

        $isConsignmentBranch = $warehouseType === 'consignment_branch';

        $warehouses = $this->accessibleWarehouses(
            $request,
            $warehouseType
        )
            ->orderBy('name')
            ->get([
                'id',
                'code',
                'name',
            ]);

        $recentMovements = StockMovement::query()
            ->with(['product', 'warehouse'])
            ->where('movement_type', $type->value)
            ->whereHas(
                'warehouse',
                fn ($query) => $query->where(
                    'warehouse_type',
                    $warehouseType
                )
            )
            ->when(
                $isConsignmentBranch,
                fn ($query) => $query->whereIn(
                    'warehouse_id',
                    $warehouses->pluck('id')
                )
            )
            ->latest('occurred_at')
            ->limit(10)
            ->get();

        return view('inventory.stock-form', [
            'direction' => $direction,

            'warehouseType' => $warehouseType,

            'isConsignment' => $isConsignment,

            'isConsignmentBranch' => $isConsignmentBranch,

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

            'warehouses' => $warehouses,

            'recentMovements' => $recentMovements,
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
        | VALIDASI GUDANG DAN HAK AKSES
        |--------------------------------------------------------------------------
        |
        | Stock Normal hanya menggunakan gudang Normal.
        | Stock Consignment WAF hanya menggunakan gudang Consignment WAF.
        | Stock Consignment Cabang hanya menggunakan gudang cabang
        | yang diizinkan oleh Super Admin.
        |
        |--------------------------------------------------------------------------
        */

        $warehouse = $this->accessibleWarehouses(
            $request,
            $warehouseType
        )->find($validated['warehouse_id']);

        if (!$warehouse) {
            return back()
                ->withErrors([
                    'warehouse_id' =>
                        'Gudang tidak sesuai dengan jenis transaksi atau Anda tidak memiliki akses ke gudang tersebut.',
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

        if ($warehouseType === 'consignment_branch') {

            $route = $direction === 'in'
                ? 'consignment-branch.stock.in.create'
                : 'consignment-branch.stock.out.create';

            $message = $direction === 'in'
                ? 'Stock masuk Consignment Cabang berhasil disimpan.'
                : 'Stock keluar Consignment Cabang berhasil disimpan.';

        } elseif ($warehouseType === 'consignment_waf') {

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