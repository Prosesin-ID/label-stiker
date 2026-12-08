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

        $selectedCustomerId =
            $request->integer('customer_id');

        /*
        |--------------------------------------------------------------------------
        | GUDANG CONSIGNMENT CUSTOMER
        |--------------------------------------------------------------------------
        */

        $customerWarehouses = Warehouse::query()
            ->where(
                'warehouse_type',
                'consignment_customer'
            )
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
        | GUDANG WAF UNTUK RETURN
        |--------------------------------------------------------------------------
        */

        $wafWarehouses = Warehouse::query()
            ->where(
                'warehouse_type',
                'consignment_waf'
            )
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'code',
                'name',
            ]);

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

        /*
        |--------------------------------------------------------------------------
        | SALDO STOK GUDANG CUSTOMER
        |--------------------------------------------------------------------------
        */

        $warehouseIds =
            $customerWarehouses->pluck('id');

        $stockBalances = StockBalance::query()
            ->whereIn(
                'warehouse_id',
                $warehouseIds
            )
            ->get([
                'product_id',
                'warehouse_id',
                'quantity',
            ]);

        $balancesByWarehouse =
            $stockBalances->groupBy('warehouse_id');

        /*
        |--------------------------------------------------------------------------
        | RIWAYAT TRANSAKSI
        |--------------------------------------------------------------------------
        |
        | Mengambil seluruh pergerakan pada gudang
        | consignment customer yang sedang ditampilkan.
        |
        | Termasuk transaksi dari menu Stock Masuk
        | dan Stock Keluar sebelumnya.
        |--------------------------------------------------------------------------
        */

        $recentMovements = StockMovement::query()
            ->with([
                'product',
                'warehouse',
            ])
            ->whereIn(
                'warehouse_id',
                $warehouseIds
            )
            ->latest('occurred_at')
            ->latest('id')
            ->limit(50)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | PERMISSION TRANSAKSI
        |--------------------------------------------------------------------------
        */

        $canStockIn =
            $request->user()->canAccess(
                'inventory.stock_in'
            );

        $canStockOut =
            $request->user()->canAccess(
                'inventory.stock_out'
            );

        $canReturn =
            $canStockIn && $canStockOut;

        return view(
            'consignment-customers.index',
            [
                'customers' => $customers,

                'products' => $products,

                'consignmentItems' => $consignmentItems,

                'customerWarehouses' => $customerWarehouses,

                'balancesByWarehouse' => $balancesByWarehouse,

                'wafWarehouses' => $wafWarehouses,

                'recentMovements' => $recentMovements,

                'canStockIn' => $canStockIn,

                'canStockOut' => $canStockOut,

                'canReturn' => $canReturn,
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN ITEM ATAU TRANSAKSI CONSIGNMENT
    |--------------------------------------------------------------------------
    |
    | Route POST sebelumnya tetap digunakan.
    |
    | action kosong / register = tambah item
    | stock_in                = stock masuk
    | stock_out               = stock keluar
    | return                  = return ke WAF
    |--------------------------------------------------------------------------
    */

    public function store(
        Request $request,
        StockService $stock
    ): RedirectResponse {

        $validatedAction = $request->validate([
            'action' => [
                'nullable',
                Rule::in([
                    'register',
                    'stock_in',
                    'stock_out',
                    'return',
                ]),
            ],
        ]);

        $action =
            $validatedAction['action'] ?? 'register';

        if ($action !== 'register') {

            return $this->storeTransaction(
                $request,
                $stock,
                $action
            );
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI PENDAFTARAN ITEM
        |--------------------------------------------------------------------------
        */

        $data = $request->validate([
            'customer_id' => [
                'required',
                'integer',
                Rule::exists(
                    'business_partners',
                    'id'
                )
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

        /*
        |--------------------------------------------------------------------------
        | CEK ITEM DUPLIKAT
        |--------------------------------------------------------------------------
        */

        $exists = ConsignmentCustomerItem::query()
            ->where(
                'customer_id',
                $data['customer_id']
            )
            ->where(
                'product_id',
                $data['product_id']
            )
            ->exists();

        if ($exists) {

            return redirect()
                ->route(
                    'consignment-customer.index',
                    [
                        'customer_id' =>
                            $data['customer_id'],
                    ]
                )
                ->withErrors([
                    'product_id' =>
                        'Item ini sudah terdaftar sebagai consignment pelanggan tersebut.',
                ]);
        }

        /*
        |--------------------------------------------------------------------------
        | SIMPAN ITEM
        |--------------------------------------------------------------------------
        */

        ConsignmentCustomerItem::create($data);

        return redirect()
            ->route(
                'consignment-customer.index',
                [
                    'customer_id' =>
                        $data['customer_id'],
                ]
            )
            ->with(
                'success',
                'Item Parts Consignment berhasil ditambahkan.'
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

        if (
            $action === 'stock_in' ||
            $action === 'return'
        ) {

            abort_unless(
                $request->user()->canAccess(
                    'inventory.stock_in'
                ),
                403
            );
        }

        if (
            $action === 'stock_out' ||
            $action === 'return'
        ) {

            abort_unless(
                $request->user()->canAccess(
                    'inventory.stock_out'
                ),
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
                    Rule::exists(
                        'business_partners',
                        'id'
                    )
                        ->where('is_customer', true)
                        ->where('is_active', true)
                        ->whereNull('deleted_at'),
                ],

                'product_id' => [
                    'required',
                    'integer',
                    Rule::exists(
                        'products',
                        'id'
                    )
                        ->where('is_active', true)
                        ->where('track_inventory', true)
                        ->whereNull('deleted_at'),
                ],

                'warehouse_id' => [
                    'required',
                    'integer',
                    Rule::exists(
                        'warehouses',
                        'id'
                    )
                        ->where(
                            'warehouse_type',
                            'consignment_customer'
                        )
                        ->where(
                            'customer_id',
                            $request->input(
                                'customer_id'
                            )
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

                    Rule::exists(
                        'warehouses',
                        'id'
                    )
                        ->where(
                            'warehouse_type',
                            'consignment_waf'
                        )
                        ->where('is_active', true)
                        ->whereNull('deleted_at'),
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
                'destination_warehouse_id' =>
                    'gudang tujuan WAF',
                'quantity' => 'jumlah',
                'unit_cost' => 'harga pokok satuan',
                'notes' => 'catatan transaksi',
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | PASTIKAN ITEM TERDAFTAR
        |--------------------------------------------------------------------------
        */

        $consignmentItem =
            ConsignmentCustomerItem::query()
                ->where(
                    'customer_id',
                    $data['customer_id']
                )
                ->where(
                    'product_id',
                    $data['product_id']
                )
                ->first();

        if (! $consignmentItem) {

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
            ->findOrFail(
                $data['product_id']
            );

        $warehouse = Warehouse::query()
            ->where(
                'warehouse_type',
                'consignment_customer'
            )
            ->where(
                'customer_id',
                $data['customer_id']
            )
            ->where('is_active', true)
            ->findOrFail(
                $data['warehouse_id']
            );

        $quantity = round(
            (float) $data['quantity'],
            4
        );

        $notes = trim(
            $data['notes']
        );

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
                |--------------------------------------------------------------------------
                | STOCK IN CUSTOMER
                |--------------------------------------------------------------------------
                |
                | Hanya untuk penambahan saldo yang
                | memang belum tercatat sebelumnya.
                |--------------------------------------------------------------------------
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

                        notes:
                            'Consignment Customer - Stock In: '
                            . $notes
                    );

                    return;
                }

                /*
                |--------------------------------------------------------------------------
                | CEK DAN KUNCI SALDO
                |--------------------------------------------------------------------------
                |
                | Stock Out dan Return tidak boleh
                | melebihi saldo aktual gudang customer.
                |--------------------------------------------------------------------------
                */

                $balance = StockBalance::query()
                    ->where(
                        'product_id',
                        $product->id
                    )
                    ->where(
                        'warehouse_id',
                        $warehouse->id
                    )
                    ->lockForUpdate()
                    ->first();

                $availableQuantity =
                    (float) (
                        $balance?->quantity ?? 0
                    );

                if (
                    $availableQuantity < $quantity
                ) {

                    throw new DomainException(
                        'Saldo stok customer tidak mencukupi. '
                        . 'Saldo tersedia: '
                        . $availableQuantity
                        . ' '
                        . $product->uom
                        . '.'
                    );
                }

                $averageCost =
                    (float) (
                        $balance?->average_cost ?? 0
                    );

                /*
                |--------------------------------------------------------------------------
                | STOCK OUT CUSTOMER
                |--------------------------------------------------------------------------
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

                        notes:
                            'Consignment Customer - Stock Out: '
                            . $notes
                    );

                    return;
                }

                /*
                |--------------------------------------------------------------------------
                | RETURN KE GUDANG CONSIGNMENT WAF
                |--------------------------------------------------------------------------
                */

                if ($action === 'return') {

                    $destination = Warehouse::query()
                        ->where(
                            'warehouse_type',
                            'consignment_waf'
                        )
                        ->where(
                            'is_active',
                            true
                        )
                        ->findOrFail(
                            $data[
                                'destination_warehouse_id'
                            ]
                        );

                    $returnReference =
                        (string) \Illuminate\Support\Str::uuid();

                    /*
                    |--------------------------------------------------------------------------
                    | KURANGI STOK CUSTOMER
                    |--------------------------------------------------------------------------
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
                    |--------------------------------------------------------------------------
                    | TAMBAHKAN STOK WAF
                    |--------------------------------------------------------------------------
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
                    'quantity' =>
                        $exception->getMessage(),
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

        return redirect()
            ->route(
                'consignment-customer.index',
                [
                    'customer_id' =>
                        $data['customer_id'],

                    'product_id' =>
                        $data['product_id'],
                ]
            )
            ->with(
                'success',
                $message
            );
    }

    /*
    |--------------------------------------------------------------------------
    | EDIT DATA PELANGGAN
    |--------------------------------------------------------------------------
    |
    | Fungsi lama tetap dipertahankan.
    |--------------------------------------------------------------------------
    */

    public function updateCustomer(
        Request $request,
        BusinessPartner $customer
    ): RedirectResponse {

        abort_unless(
            $customer->is_customer &&
            $customer->is_active,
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
                    Rule::unique(
                        'business_partners',
                        'code'
                    )
                        ->ignore($customer->id),
                ],

                'return_product_id' => [
                    'nullable',
                    'integer',
                    Rule::exists(
                        'products',
                        'id'
                    )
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

        $customer->name =
            $validated['name'];

        $customer->code =
            $validated['code'];

        $customer->save();

        /*
        |--------------------------------------------------------------------------
        | PERTAHANKAN FILTER
        |--------------------------------------------------------------------------
        */

        $filters = [
            'customer_id' => $customer->id,
        ];

        if (
            ! empty(
                $validated['return_product_id']
            )
        ) {

            $filters['product_id'] =
                $validated['return_product_id'];
        }

        return redirect()
            ->route(
                'consignment-customer.index',
                $filters
            )
            ->with(
                'success',
                'Data pelanggan berhasil diperbarui.'
            );
    }
}