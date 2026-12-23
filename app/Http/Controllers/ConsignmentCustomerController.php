<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Models\BusinessPartner;
use App\Models\ConsignmentCustomerItem;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\StockService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ConsignmentCustomerController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | DATA STOCK CONSIGNMENT CUSTOMER
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): View
    {
        $selectedCustomerId = $request->integer('customer_id');

        $customers = BusinessPartner::query()
            ->where('is_customer', true)
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'code',
                'name',
                'address',
            ]);

        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'sku',
                'name',
                'customer_part_no',
                'uom',
                'track_inventory',
            ]);

        /*
        |--------------------------------------------------------------------------
        | GUDANG CONSIGNMENT CUSTOMER
        |--------------------------------------------------------------------------
        */

        $customerWarehouses = Warehouse::query()
            ->where('warehouse_type', 'consignment_customer')
            ->with('customer')
            ->when(
                $selectedCustomerId > 0,
                fn ($query) => $query->where(
                    'customer_id',
                    $selectedCustomerId
                )
            )
            ->orderBy('name')
            ->get([
                'id',
                'code',
                'name',
                'customer_id',
                'warehouse_type',
                'is_active',
            ]);

        /*
        |--------------------------------------------------------------------------
        | GUDANG CONSIGNMENT WAF
        |--------------------------------------------------------------------------
        */

        $allWafWarehouses = Warehouse::query()
            ->where('warehouse_type', 'consignment_waf')
            ->orderBy('name')
            ->get([
                'id',
                'code',
                'name',
                'is_active',
            ]);

        $wafWarehouses = $allWafWarehouses
            ->where('is_active', true)
            ->values();

        /*
        |--------------------------------------------------------------------------
        | ITEM CONSIGNMENT TERDAFTAR
        |--------------------------------------------------------------------------
        */

        $consignmentItems = ConsignmentCustomerItem::query()
            ->with([
                'customer',
                'product',
            ])
            ->when(
                $selectedCustomerId > 0,
                fn ($query) => $query->where(
                    'customer_id',
                    $selectedCustomerId
                )
            )
            ->orderByDesc('id')
            ->get();

        $warehouseIds = $customerWarehouses->pluck('id');

        $productIds = $consignmentItems
            ->pluck('product_id')
            ->unique()
            ->values();

        /*
        |--------------------------------------------------------------------------
        | SALDO STOK CUSTOMER
        |--------------------------------------------------------------------------
        */

        $stockBalances = StockBalance::query()
            ->whereIn('warehouse_id', $warehouseIds)
            ->get([
                'product_id',
                'warehouse_id',
                'quantity',
            ]);

        $balancesByWarehouse = $stockBalances
            ->groupBy('warehouse_id');

        /*
        |--------------------------------------------------------------------------
        | SALDO STOK WAF JAKARTA
        |--------------------------------------------------------------------------
        |
        | Saldo WAF merupakan saldo aktual per SKU
        | pada seluruh gudang Consignment WAF.
        |
        | Bukan saldo alokasi eksklusif per customer.
        |
        */

        $wafStockBalances = StockBalance::query()
            ->whereIn(
                'warehouse_id',
                $allWafWarehouses->pluck('id')
            )
            ->whereIn('product_id', $productIds)
            ->get([
                'product_id',
                'warehouse_id',
                'quantity',
            ]);

        $wafBalancesByProduct = $wafStockBalances
            ->groupBy('product_id')
            ->map(function ($balances) {
                return round(
                    (float) $balances->sum('quantity'),
                    4
                );
            });

        /*
        |--------------------------------------------------------------------------
        | JUMLAH CUSTOMER PER ITEM
        |--------------------------------------------------------------------------
        |
        | Mengetahui apakah satu SKU terdaftar
        | pada lebih dari satu customer.
        |
        */

        $customerCountsByProduct = ConsignmentCustomerItem::query()
            ->whereIn('product_id', $productIds)
            ->selectRaw(
                'product_id, COUNT(DISTINCT customer_id) as total'
            )
            ->groupBy('product_id')
            ->pluck('total', 'product_id');

        /*
        |--------------------------------------------------------------------------
        | TOTAL PENGIRIMAN CONSIGNMENT
        |--------------------------------------------------------------------------
        */

        $shipmentTotals = DB::table('consignment_shipments as shipments')
            ->join(
                'consignment_contract_items as items',
                'items.id',
                '=',
                'shipments.consignment_contract_item_id'
            )
            ->join(
                'consignment_contracts as contracts',
                'contracts.id',
                '=',
                'items.consignment_contract_id'
            )
            ->whereIn('items.product_id', $productIds)
            ->when(
                $selectedCustomerId > 0,
                fn ($query) => $query->where(
                    'contracts.customer_id',
                    $selectedCustomerId
                )
            )
            ->selectRaw(
                'contracts.customer_id,
                 items.product_id,
                 SUM(shipments.quantity) as total_quantity'
            )
            ->groupBy(
                'contracts.customer_id',
                'items.product_id'
            )
            ->get()
            ->keyBy(function ($item) {
                return $item->customer_id
                    . ':'
                    . $item->product_id;
            });

        /*
        |--------------------------------------------------------------------------
        | TOTAL PEMAKAIAN CONSIGNMENT
        |--------------------------------------------------------------------------
        */

        $usageTotals = DB::table('consignment_usage_items as usages')
            ->join(
                'consignment_contract_items as items',
                'items.id',
                '=',
                'usages.consignment_contract_item_id'
            )
            ->join(
                'consignment_contracts as contracts',
                'contracts.id',
                '=',
                'items.consignment_contract_id'
            )
            ->whereIn('items.product_id', $productIds)
            ->when(
                $selectedCustomerId > 0,
                fn ($query) => $query->where(
                    'contracts.customer_id',
                    $selectedCustomerId
                )
            )
            ->selectRaw(
                'contracts.customer_id,
                 items.product_id,
                 SUM(usages.quantity) as total_quantity'
            )
            ->groupBy(
                'contracts.customer_id',
                'items.product_id'
            )
            ->get()
            ->keyBy(function ($item) {
                return $item->customer_id
                    . ':'
                    . $item->product_id;
            });

        /*
        |--------------------------------------------------------------------------
        | RINGKASAN DUA SALDO STOCK
        |--------------------------------------------------------------------------
        */

        $stockSummaries = $consignmentItems->map(
            function ($item) use (
                $customerWarehouses,
                $stockBalances,
                $wafBalancesByProduct,
                $customerCountsByProduct,
                $shipmentTotals,
                $usageTotals
            ) {
                $customerWarehouseIds = $customerWarehouses
                    ->where(
                        'customer_id',
                        $item->customer_id
                    )
                    ->pluck('id');

                $customerStock = $stockBalances
                    ->whereIn(
                        'warehouse_id',
                        $customerWarehouseIds
                    )
                    ->where(
                        'product_id',
                        $item->product_id
                    )
                    ->sum('quantity');

                $key = $item->customer_id
                    . ':'
                    . $item->product_id;

                $wafStock = $wafBalancesByProduct
                    ->get($item->product_id, 0);

                $totalShipped = $shipmentTotals
                    ->get($key)?->total_quantity ?? 0;

                $totalUsed = $usageTotals
                    ->get($key)?->total_quantity ?? 0;

                return [
                    'customer_id' => $item->customer_id,

                    'customer_name' =>
                        $item->customer?->name ?? '-',

                    'product_id' => $item->product_id,

                    'part_number' =>
                        $item->product?->sku ?? '-',

                    'part_name' =>
                        $item->product?->name ?? '-',

                    'uom' =>
                        $item->product?->uom ?? '-',

                    'waf_stock' => round(
                        (float) $wafStock,
                        4
                    ),

                    'customer_stock' => round(
                        (float) $customerStock,
                        4
                    ),

                    'total_shipped' => round(
                        (float) $totalShipped,
                        4
                    ),

                    'total_used' => round(
                        (float) $totalUsed,
                        4
                    ),

                    'shared_waf_stock' =>
                        (int) $customerCountsByProduct
                            ->get($item->product_id, 0) > 1,
                ];
            }
        );

        /*
        |--------------------------------------------------------------------------
        | HISTORI REKONSILIASI
        |--------------------------------------------------------------------------
        */

        $reconciliations = collect();

        if (Schema::hasTable('consignment_stock_reconciliations')) {

            $reconciliations = DB::table(
                'consignment_stock_reconciliations as records'
            )
                ->leftJoin(
                    'business_partners as customers',
                    'customers.id',
                    '=',
                    'records.customer_id'
                )
                ->leftJoin(
                    'products',
                    'products.id',
                    '=',
                    'records.product_id'
                )
                ->leftJoin(
                    'warehouses',
                    'warehouses.id',
                    '=',
                    'records.warehouse_id'
                )
                ->leftJoin(
                    'users',
                    'users.id',
                    '=',
                    'records.created_by'
                )
                ->when(
                    $selectedCustomerId > 0,
                    fn ($query) => $query->where(
                        'records.customer_id',
                        $selectedCustomerId
                    )
                )
                ->select([
                    'records.*',
                    'customers.name as customer_name',
                    'products.sku as part_number',
                    'products.name as part_name',
                    'products.uom',
                    'warehouses.name as warehouse_name',
                    'users.name as creator_name',
                ])
                ->orderByDesc('records.id')
                ->limit(50)
                ->get();
        }

        /*
        |--------------------------------------------------------------------------
        | RIWAYAT TRANSAKSI
        |--------------------------------------------------------------------------
        */

        $recentMovements = StockMovement::query()
            ->with([
                'product',
                'warehouse',
            ])
            ->whereIn('warehouse_id', $warehouseIds)
            ->latest('occurred_at')
            ->latest('id')
            ->limit(50)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | PERMISSION CONSIGNMENT
        |--------------------------------------------------------------------------
        */

        $canManage = $request->user()
            ->canAccess('consignment.manage');

        $canStockIn = $canManage
            && $request->user()
                ->canAccess('consignment.stock_in');

        $canStockOut = $canManage
            && $request->user()
                ->canAccess('consignment.stock_out');

        $canReturn = $canStockIn && $canStockOut;

        return view('consignment-customers.index', [
            'customers' => $customers,

            'products' => $products,

            'consignmentItems' => $consignmentItems,

            'customerWarehouses' => $customerWarehouses,

            'balancesByWarehouse' => $balancesByWarehouse,

            'wafWarehouses' => $wafWarehouses,

            'wafBalancesByProduct' => $wafBalancesByProduct,

            'stockSummaries' => $stockSummaries,

            'reconciliations' => $reconciliations,

            'selectedCustomerId' => $selectedCustomerId,

            'recentMovements' => $recentMovements,

            'canManage' => $canManage,

            'canStockIn' => $canStockIn,

            'canStockOut' => $canStockOut,

            'canReturn' => $canReturn,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN ITEM ATAU TRANSAKSI CONSIGNMENT
    |--------------------------------------------------------------------------
    */

    public function store(
        Request $request,
        StockService $stock
    ): RedirectResponse {

        abort_unless(
            $request->user()->canAccess('consignment.manage'),
            403
        );

        $validatedAction = $request->validate([
            'action' => [
                'nullable',
                Rule::in([
                    'register',
                    'stock_in',
                    'stock_out',
                    'return',
                    'reconcile',
                ]),
            ],
        ]);

        $action = $validatedAction['action'] ?? 'register';

        /*
        |----------------------------------------------------------------------
        | SIMPAN REKONSILIASI
        |----------------------------------------------------------------------
        */

        if ($action === 'reconcile') {

            return $this->storeReconciliation($request);
        }

        if ($action !== 'register') {

            return $this->storeTransaction(
                $request,
                $stock,
                $action
            );
        }

        /*
        |----------------------------------------------------------------------
        | VALIDASI PENDAFTARAN ITEM
        |----------------------------------------------------------------------
        */

        $data = $request->validate([
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('business_partners', 'id')
                    ->where('is_customer', true)
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],

            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
        ]);

        $exists = ConsignmentCustomerItem::query()
            ->where('customer_id', $data['customer_id'])
            ->where('product_id', $data['product_id'])
            ->exists();

        if ($exists) {

            return redirect()
                ->route('consignment-customer.index', [
                    'customer_id' => $data['customer_id'],
                ])
                ->withErrors([
                    'product_id' =>
                        'Item ini sudah terdaftar sebagai consignment pelanggan tersebut.',
                ]);
        }

        ConsignmentCustomerItem::create($data);

        return redirect()
            ->route('consignment-customer.index', [
                'customer_id' => $data['customer_id'],
            ])
            ->with(
                'success',
                'Item Parts Consignment berhasil ditambahkan.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN REKONSILIASI SALDO CUSTOMER
    |--------------------------------------------------------------------------
    |
    | Mencatat saldo menurut laporan PDF customer
    | dan membandingkan dengan saldo aktual sistem.
    |
    | Selisih tidak otomatis mengubah stok.
    |
    */

    private function storeReconciliation(
        Request $request
    ): RedirectResponse {

        abort_unless(
            Schema::hasTable('consignment_stock_reconciliations'),
            422,
            'Tabel rekonsiliasi belum tersedia.'
        );

        $data = $request->validate([
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('business_partners', 'id')
                    ->where('is_customer', true)
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],

            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')
                    ->where('is_active', true)
                    ->where('track_inventory', true)
                    ->whereNull('deleted_at'),
            ],

            'warehouse_id' => [
                'required',
                'integer',
                Rule::exists('warehouses', 'id')
                    ->where('warehouse_type', 'consignment_customer')
                    ->where('customer_id', $request->input('customer_id'))
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],

            'report_date' => [
                'required',
                'date',
                'before_or_equal:today',
            ],

            'reference_number' => [
                'required',
                'string',
                'max:150',
            ],

            'reported_quantity' => [
                'required',
                'numeric',
                'min:0',
                'max:99999999',
                'decimal:0,4',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'confirmed' => [
                'accepted',
            ],
        ], [], [
            'report_date' => 'tanggal laporan customer',
            'reference_number' => 'nomor laporan customer',
            'reported_quantity' => 'saldo menurut laporan customer',
        ]);

        $exists = ConsignmentCustomerItem::query()
            ->where('customer_id', $data['customer_id'])
            ->where('product_id', $data['product_id'])
            ->exists();

        if (!$exists) {

            return back()
                ->withErrors([
                    'product_id' =>
                        'Item belum terdaftar pada customer tersebut.',
                ])
                ->withInput();
        }

        try {

            DB::transaction(function () use ($data, $request) {

                $balance = StockBalance::query()
                    ->where('product_id', $data['product_id'])
                    ->where('warehouse_id', $data['warehouse_id'])
                    ->lockForUpdate()
                    ->first();

                $systemQuantity = round(
                    (float) ($balance?->quantity ?? 0),
                    4
                );

                $reportedQuantity = round(
                    (float) $data['reported_quantity'],
                    4
                );

                $difference = round(
                    $reportedQuantity - $systemQuantity,
                    4
                );

                DB::table('consignment_stock_reconciliations')
                    ->insert([
                        'customer_id' => $data['customer_id'],

                        'product_id' => $data['product_id'],

                        'warehouse_id' => $data['warehouse_id'],

                        'report_date' => $data['report_date'],

                        'reference_number' => trim(
                            $data['reference_number']
                        ),

                        'system_quantity' => $systemQuantity,

                        'reported_quantity' => $reportedQuantity,

                        'difference_quantity' => $difference,

                        'status' => $difference == 0
                            ? 'MATCHED'
                            : 'DIFFERENCE',

                        'notes' => $data['notes'] ?? null,

                        'created_by' => $request->user()->id,

                        'created_at' => now(),

                        'updated_at' => now(),
                    ]);
            }, 3);

        } catch (DomainException $exception) {

            return back()
                ->withErrors([
                    'reported_quantity' => $exception->getMessage(),
                ])
                ->withInput();
        }

        return redirect()
            ->route('consignment-customer.index', [
                'customer_id' => $data['customer_id'],
                'product_id' => $data['product_id'],
            ])
            ->with(
                'success',
                'Rekonsiliasi berhasil dicatat. Saldo stok tidak diubah.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | TRANSAKSI STOCK CONSIGNMENT CUSTOMER
    |--------------------------------------------------------------------------
    */

    private function storeTransaction(
        Request $request,
        StockService $stock,
        string $action
    ): RedirectResponse {

        /*
        |--------------------------------------------------------------------------
        | VALIDASI PERMISSION
        |--------------------------------------------------------------------------
        */

        if ($action === 'stock_in' || $action === 'return') {

            abort_unless(
                $request->user()->canAccess('consignment.stock_in'),
                403
            );
        }

        if ($action === 'stock_out' || $action === 'return') {

            abort_unless(
                $request->user()->canAccess('consignment.stock_out'),
                403
            );
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI INPUT
        |--------------------------------------------------------------------------
        */

        $data = $request->validate(
            [
                'customer_id' => [
                    'required',
                    'integer',
                    Rule::exists('business_partners', 'id')
                        ->where('is_customer', true)
                        ->where('is_active', true)
                        ->whereNull('deleted_at'),
                ],

                'product_id' => [
                    'required',
                    'integer',
                    Rule::exists('products', 'id')
                        ->where('is_active', true)
                        ->where('track_inventory', true)
                        ->whereNull('deleted_at'),
                ],

                'warehouse_id' => [
                    'required',
                    'integer',
                    Rule::exists('warehouses', 'id')
                        ->where(
                            'warehouse_type',
                            'consignment_customer'
                        )
                        ->where(
                            'customer_id',
                            $request->input('customer_id')
                        )
                        ->where('is_active', true)
                        ->whereNull('deleted_at'),
                ],

                'quantity' => [
                    'required',
                    'numeric',
                    'min:0.0001',
                    'max:99999999',
                    'decimal:0,4',
                ],

                'unit_cost' => [
                    $action === 'stock_in'
                        ? 'required'
                        : 'nullable',
                    'numeric',
                    'min:0',
                    'max:999999999',
                    'decimal:0,4',
                ],

                'destination_warehouse_id' => [
                    $action === 'return'
                        ? 'required'
                        : 'nullable',
                    'integer',
                    'different:warehouse_id',
                    Rule::exists('warehouses', 'id')
                        ->where(
                            'warehouse_type',
                            'consignment_waf'
                        )
                        ->where('is_active', true)
                        ->whereNull('deleted_at'),
                ],

                'reconciliation_id' => [
                    'nullable',
                    'integer',
                    'min:1',
                ],

                'notes' => [
                    'required',
                    'string',
                    'max:300',
                ],

                'confirmed' => [
                    'accepted',
                ],
            ],
            [
                'warehouse_id.exists' =>
                    'Gudang customer tidak sesuai dengan pelanggan yang dipilih.',

                'destination_warehouse_id.exists' =>
                    'Gudang tujuan return harus merupakan gudang Consignment WAF yang aktif.',

                'notes.required' =>
                    'Catatan atau nomor referensi laporan wajib diisi.',

                'confirmed.accepted' =>
                    'Pastikan transaksi sudah diperiksa dan belum pernah dicatat.',
            ],
            [
                'customer_id' => 'pelanggan',

                'product_id' => 'item parts',

                'warehouse_id' => 'gudang customer',

                'destination_warehouse_id' => 'gudang tujuan WAF',

                'quantity' => 'jumlah',

                'unit_cost' => 'harga pokok satuan',

                'notes' => 'catatan transaksi',
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | CEK ITEM CONSIGNMENT
        |--------------------------------------------------------------------------
        */

        $consignmentItem = ConsignmentCustomerItem::query()
            ->where('customer_id', $data['customer_id'])
            ->where('product_id', $data['product_id'])
            ->first();

        if (!$consignmentItem) {

            return back()
                ->withErrors([
                    'product_id' =>
                        'Item belum terdaftar sebagai consignment pelanggan tersebut.',
                ])
                ->withInput();
        }

        /*
        |--------------------------------------------------------------------------
        | AMBIL PRODUK DAN GUDANG
        |--------------------------------------------------------------------------
        */

        $product = Product::query()
            ->where('is_active', true)
            ->where('track_inventory', true)
            ->findOrFail($data['product_id']);

        $warehouse = Warehouse::query()
            ->where('warehouse_type', 'consignment_customer')
            ->where('customer_id', $data['customer_id'])
            ->where('is_active', true)
            ->findOrFail($data['warehouse_id']);

        $quantity = round(
            (float) $data['quantity'],
            4
        );

        $notes = trim($data['notes']);

        $postedBy = $request->user()->id;

        /*
        |--------------------------------------------------------------------------
        | EKSEKUSI TRANSAKSI
        |--------------------------------------------------------------------------
        */

        try {

            DB::transaction(function () use (
                $action,
                $data,
                $stock,
                $product,
                $warehouse,
                $quantity,
                $notes,
                $postedBy,
                $consignmentItem
            ) {

                /*
                |------------------------------------------------------------------
                | CEK REKONSILIASI JIKA TRANSAKSI MERUPAKAN KOREKSI
                |------------------------------------------------------------------
                */

                $reconciliation = null;

                $transactionNotes = $notes;

                if (!empty($data['reconciliation_id'])) {

                    if (!in_array(
                        $action,
                        ['stock_in', 'stock_out'],
                        true
                    )) {

                        throw new DomainException(
                            'Koreksi rekonsiliasi hanya dapat menggunakan Stock In atau Stock Out.'
                        );
                    }

                    if (!Schema::hasTable(
                        'consignment_stock_reconciliations'
                    )) {

                        throw new DomainException(
                            'Tabel rekonsiliasi belum tersedia.'
                        );
                    }

                    $reconciliation = DB::table(
                        'consignment_stock_reconciliations'
                    )
                        ->where('id', $data['reconciliation_id'])
                        ->where('customer_id', $data['customer_id'])
                        ->where('product_id', $product->id)
                        ->where('warehouse_id', $warehouse->id)
                        ->lockForUpdate()
                        ->first();

                    if (
                        !$reconciliation
                        || $reconciliation->status !== 'DIFFERENCE'
                    ) {

                        throw new DomainException(
                            'Data rekonsiliasi tidak sesuai atau sudah selesai.'
                        );
                    }

                    $difference = round(
                        (float) $reconciliation->difference_quantity,
                        4
                    );

                    $expectedAction = $difference > 0
                        ? 'stock_in'
                        : 'stock_out';

                    if (
                        $action !== $expectedAction
                        || round(abs($difference), 4) !== $quantity
                    ) {

                        throw new DomainException(
                            'Jenis transaksi atau jumlah koreksi tidak sesuai dengan selisih rekonsiliasi.'
                        );
                    }

                    $currentBalance = StockBalance::query()
                        ->where('product_id', $product->id)
                        ->where('warehouse_id', $warehouse->id)
                        ->lockForUpdate()
                        ->first();

                    $currentQuantity = round(
                        (float) ($currentBalance?->quantity ?? 0),
                        4
                    );

                    if (
                        $currentQuantity !== round(
                            (float) $reconciliation->system_quantity,
                            4
                        )
                    ) {

                        throw new DomainException(
                            'Saldo stok telah berubah. Catat rekonsiliasi baru sebelum melakukan koreksi.'
                        );
                    }

                    $transactionNotes =
                        'Rekonsiliasi #' . $reconciliation->id
                        . ' | ' . $notes;
                }

                /*
                |------------------------------------------------------------------
                | STOCK IN CUSTOMER
                |------------------------------------------------------------------
                */

                if ($action === 'stock_in') {

                    $stock->post(
                        $product,
                        $warehouse,
                        $quantity,
                        StockMovementType::StockIn,
                        (float) $data['unit_cost'],

                        reference: $consignmentItem,

                        postedBy: $postedBy,

                        notes: mb_substr(
                            'Consignment Customer - Stock In: '
                            . $transactionNotes,
                            0,
                            500
                        )
                    );

                    if ($reconciliation) {

                        $this->markReconciliationCorrected(
                            $reconciliation->id,
                            $postedBy
                        );
                    }

                    return;
                }

                /*
                |------------------------------------------------------------------
                | CEK DAN KUNCI SALDO CUSTOMER
                |------------------------------------------------------------------
                */

                $balance = StockBalance::query()
                    ->where('product_id', $product->id)
                    ->where('warehouse_id', $warehouse->id)
                    ->lockForUpdate()
                    ->first();

                $availableQuantity = (float) (
                    $balance?->quantity ?? 0
                );

                if ($availableQuantity < $quantity) {

                    throw new DomainException(
                        'Saldo stok customer tidak mencukupi. '
                        . 'Saldo tersedia: '
                        . $availableQuantity
                        . ' '
                        . $product->uom
                        . '.'
                    );
                }

                $averageCost = (float) (
                    $balance?->average_cost ?? 0
                );

                /*
                |------------------------------------------------------------------
                | STOCK OUT CUSTOMER
                |------------------------------------------------------------------
                */

                if ($action === 'stock_out') {

                    $stock->post(
                        $product,
                        $warehouse,
                        -$quantity,
                        StockMovementType::StockOut,
                        $averageCost,

                        reference: $consignmentItem,

                        postedBy: $postedBy,

                        notes: mb_substr(
                            'Consignment Customer - Stock Out: '
                            . $transactionNotes,
                            0,
                            500
                        )
                    );

                    if ($reconciliation) {

                        $this->markReconciliationCorrected(
                            $reconciliation->id,
                            $postedBy
                        );
                    }

                    return;
                }

                /*
                |------------------------------------------------------------------
                | RETURN KE GUDANG CONSIGNMENT WAF
                |------------------------------------------------------------------
                */

                if ($action === 'return') {

                    $destination = Warehouse::query()
                        ->where('warehouse_type', 'consignment_waf')
                        ->where('is_active', true)
                        ->findOrFail(
                            $data['destination_warehouse_id']
                        );

                    $returnReference =
                        (string) \Illuminate\Support\Str::uuid();

                    /*
                    |--------------------------------------------------------------
                    | KURANGI STOK CUSTOMER
                    |--------------------------------------------------------------
                    */

                    $stock->post(
                        $product,
                        $warehouse,
                        -$quantity,
                        StockMovementType::StockOut,
                        $averageCost,

                        reference: $consignmentItem,

                        postedBy: $postedBy,

                        notes:
                            'Consignment Return OUT ['
                            . $returnReference
                            . '] ke '
                            . $destination->code
                            . ': '
                            . $notes
                    );

                    /*
                    |--------------------------------------------------------------
                    | TAMBAHKAN STOK WAF
                    |--------------------------------------------------------------
                    */

                    $stock->post(
                        $product,
                        $destination,
                        $quantity,
                        StockMovementType::StockIn,
                        $averageCost,

                        reference: $consignmentItem,

                        postedBy: $postedBy,

                        notes:
                            'Consignment Return IN ['
                            . $returnReference
                            . '] dari '
                            . $warehouse->code
                            . ': '
                            . $notes
                    );
                }

            }, 3);

        } catch (DomainException $exception) {

            return back()
                ->withErrors([
                    'quantity' => $exception->getMessage(),
                ])
                ->withInput();
        }

        /*
        |--------------------------------------------------------------------------
        | PESAN BERHASIL
        |--------------------------------------------------------------------------
        */

        $message = match ($action) {

            'stock_in' =>
                'Stock In Consignment Customer berhasil disimpan.',

            'stock_out' =>
                'Stock Out Consignment Customer berhasil disimpan.',

            'return' =>
                'Return berhasil. Stok customer berkurang dan stok Consignment WAF bertambah.',

            default =>
                'Transaksi berhasil disimpan.',
        };

        if (!empty($data['reconciliation_id'])) {

            $message =
                'Koreksi stok berhasil disimpan dan histori rekonsiliasi telah diperbarui.';
        }

        return redirect()
            ->route('consignment-customer.index', [
                'customer_id' => $data['customer_id'],
                'product_id' => $data['product_id'],
            ])
            ->with('success', $message);
    }

    /*
    |--------------------------------------------------------------------------
    | TANDAI REKONSILIASI SELESAI DIKOREKSI
    |--------------------------------------------------------------------------
    */

    private function markReconciliationCorrected(
        int $reconciliationId,
        int $postedBy
    ): void {

        DB::table('consignment_stock_reconciliations')
            ->where('id', $reconciliationId)
            ->update([
                'status' => 'CORRECTED',

                'corrected_by' => $postedBy,

                'corrected_at' => now(),

                'updated_at' => now(),
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | EDIT DATA PELANGGAN
    |--------------------------------------------------------------------------
    */

    public function updateCustomer(
        Request $request,
        BusinessPartner $customer
    ): RedirectResponse {

        abort_unless(
            $request->user()->canAccess('consignment.manage'),
            403
        );

        abort_unless(
            $customer->is_customer
            && $customer->is_active,
            404,
            'Data pelanggan tidak ditemukan atau tidak aktif.'
        );

        /*
        |--------------------------------------------------------------------------
        | BERSIHKAN SPASI INPUT
        |--------------------------------------------------------------------------
        */

        $name = $request->input('name');

        $code = $request->input('code');

        $request->merge([
            'name' => is_string($name)
                ? trim($name)
                : $name,

            'code' => is_string($code)
                ? trim($code)
                : $code,
        ]);

        /*
        |--------------------------------------------------------------------------
        | VALIDASI
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate(
            [
                'name' => [
                    'required',
                    'string',
                    'max:160',
                ],

                'code' => [
                    'required',
                    'string',
                    'max:40',
                    Rule::unique('business_partners', 'code')
                        ->ignore($customer->id),
                ],

                'return_product_id' => [
                    'nullable',
                    'integer',
                    Rule::exists('products', 'id')
                        ->where('is_active', true)
                        ->whereNull('deleted_at'),
                ],
            ],
            [
                'name.required' =>
                    'Nama pelanggan wajib diisi.',

                'name.max' =>
                    'Nama pelanggan maksimal 160 karakter.',

                'code.required' =>
                    'Kode pelanggan wajib diisi.',

                'code.max' =>
                    'Kode pelanggan maksimal 40 karakter.',

                'code.unique' =>
                    'Kode pelanggan sudah digunakan oleh data pelanggan lain.',

                'return_product_id.exists' =>
                    'Item parts yang dipilih tidak ditemukan.',
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | SIMPAN PERUBAHAN
        |--------------------------------------------------------------------------
        */

        $customer->name = $validated['name'];

        $customer->code = $validated['code'];

        $customer->save();

        /*
        |--------------------------------------------------------------------------
        | PERTAHANKAN FILTER
        |--------------------------------------------------------------------------
        */

        $filters = [
            'customer_id' => $customer->id,
        ];

        if (!empty($validated['return_product_id'])) {

            $filters['product_id'] =
                $validated['return_product_id'];
        }

        return redirect()
            ->route('consignment-customer.index', $filters)
            ->with(
                'success',
                'Data pelanggan berhasil diperbarui.'
            );
    }
}