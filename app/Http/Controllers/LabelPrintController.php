<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Http\Requests\StoreLabelPrintRequest;
use App\Models\ConsignmentContract;
use App\Models\ConsignmentContractItem;
use App\Models\ConsignmentCustomerItem;
use App\Models\ConsignmentShipment;
use App\Models\LabelPrint;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\Warehouse;
use App\Services\BarcodeService;
use App\Services\ConsignmentOutstandingService;
use App\Services\LabelBrandingService;
use App\Services\StockService;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class LabelPrintController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | DAFTAR LABEL
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->toString();

        $labels = LabelPrint::query()
            ->with(['product', 'creator'])
            ->when($search, fn ($query) => $query->where(
                function ($query) use ($search) {
                    $query
                        ->where('purchase_order_no', 'like', "%{$search}%")
                        ->orWhere('delivery_note_no', 'like', "%{$search}%")
                        ->orWhere('customer_part_no', 'like', "%{$search}%")
                        ->orWhere('sender_address', 'like', "%{$search}%")
                        ->orWhere('recipient_address', 'like', "%{$search}%")
                        ->orWhereHas(
                            'product',
                            fn ($product) => $product
                                ->where('name', 'like', "%{$search}%")
                                ->orWhere('sku', 'like', "%{$search}%")
                        );
                }
            ))
            ->when(
                $status === 'printed',
                fn ($query) => $query->whereNotNull('printed_at')
            )
            ->when(
                $status === 'ready',
                fn ($query) => $query->whereNull('printed_at')
            )
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view(
            'labels.index',
            compact('labels', 'search', 'status')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | FORM PEMBUATAN LABEL
    |--------------------------------------------------------------------------
    */

    public function create(BarcodeService $barcode): View
    {
        $products = Product::query()
            ->select([
                'id',
                'sku',
                'name',
                'description',
                'customer_part_no',
                'supplier_code',
                'barcode_value',
                'uom',
                'product_category_id',
                'track_inventory',
            ])
            ->with('category')
            ->where('is_active', true)
            ->where('track_inventory', true)
            ->withSum(
                'stockBalances as inventory_stock',
                'quantity'
            )
            ->orderBy('name')
            ->get()
            ->map(fn ($product) => [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'description' => $product->description,
                'customer_part_no' => $product->customer_part_no,
                'supplier_code' => $product->supplier_code,
                'barcode_value' => $product->barcode_value,
                'uom' => $product->uom,
                'inventory_stock' => (float) (
                    $product->inventory_stock ?? 0
                ),
                'category_name' => $product->category?->name,
                'catalog_url' => $product->catalogUrl(),
            ]);

        /*
        |--------------------------------------------------------------------------
        | DAFTAR GUDANG ASAL
        |--------------------------------------------------------------------------
        */

        $warehouses = Warehouse::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'code',
                'name',
                'warehouse_type',
                'customer_id',
            ]);

        /*
        |--------------------------------------------------------------------------
        | DAFTAR GUDANG CUSTOMER TUJUAN
        |--------------------------------------------------------------------------
        */

        $consignmentCustomerWarehouses = Warehouse::query()
            ->where('warehouse_type', 'consignment_customer')
            ->where('is_active', true)
            ->whereNotNull('customer_id')
            ->whereHas(
                'customer',
                fn ($query) => $query
                    ->where('is_customer', true)
                    ->where('is_active', true)
            )
            ->with([
                'customer:id,code,name,address',
            ])
            ->orderBy('name')
            ->get([
                'id',
                'code',
                'name',
                'warehouse_type',
                'customer_id',
                'is_active',
            ]);

        /*
        |--------------------------------------------------------------------------
        | DAFTAR ITEM KONTRAK CONSIGNMENT AKTIF
        |--------------------------------------------------------------------------
        */

        $consignmentContractItems =
            ConsignmentContractItem::query()
                ->whereIn(
                    'product_id',
                    $products->pluck('id')
                )
                ->whereHas(
                    'contract',
                    function ($query) use (
                        $consignmentCustomerWarehouses
                    ) {
                        $query
                            ->where(
                                'status',
                                'active'
                            )
                            ->whereIn(
                                'customer_id',
                                $consignmentCustomerWarehouses
                                    ->pluck('customer_id')
                                    ->unique()
                                    ->values()
                            )
                            ->whereDate(
                                'contract_date',
                                '<=',
                                now()->toDateString()
                            );
                    }
                )
                ->with([
                    'contract',
                ])
                ->withSum(
                    'shipments as shipped_quantity_total',
                    'quantity'
                )
                ->withSum(
                    'usageItems as used_quantity_total',
                    'quantity'
                )
                ->orderBy('id')
                ->get()
                ->map(function ($item) {

                    $shippedQuantity = (float) (
                        $item->shipped_quantity_total ?? 0
                    );

                    $usedQuantity = (float) (
                        $item->used_quantity_total ?? 0
                    );

                    return [
                        'id' =>
                            $item->id,

                        'contract_id' =>
                            $item->consignment_contract_id,

                        'contract_uuid' =>
                            $item->contract->uuid,

                        'contract_number' =>
                            $item->contract->contract_number,

                        'contract_date' =>
                            $item->contract->contract_date
                                ->format('d/m/Y'),

                        'customer_id' =>
                            $item->contract->customer_id,

                        'product_id' =>
                            $item->product_id,

                        'part_number' =>
                            $item->part_number,

                        'part_name' =>
                            $item->part_name,

                        'unit' =>
                            $item->unit,

                        'required_quantity' =>
                            (float) $item->required_quantity,

                        'shipped_quantity' =>
                            $shippedQuantity,

                        'used_quantity' =>
                            $usedQuantity,
                    ];
                })
                ->values();

        /*
        |--------------------------------------------------------------------------
        | QR CATALOG
        |--------------------------------------------------------------------------
        */

        $catalogQrs = $products
            ->pluck('catalog_url')
            ->push(route('catalogs.patria'))
            ->unique()
            ->mapWithKeys(
                fn ($url) => [
                    $url => $barcode->qrDataUri($url),
                ]
            );

        /*
        |--------------------------------------------------------------------------
        | IDEMPOTENCY TOKEN FORM
        |--------------------------------------------------------------------------
        |
        | Setiap pembukaan form baru mendapatkan UUID baru.
        |
        | Apabila terjadi validation error, token sebelumnya
        | dipertahankan agar request tidak tercatat dua kali.
        |
        |--------------------------------------------------------------------------
        */

        $oldToken = session()->getOldInput(
            'idempotency_token'
        );

        $idempotencyToken =

            is_string($oldToken)
            && Str::isUuid($oldToken)

                ? strtolower($oldToken)

                : (string) Str::uuid();

        return view('labels.create', [
            'products' => $products,

            'warehouses' => $warehouses,

            'consignmentCustomerWarehouses' =>
                $consignmentCustomerWarehouses,

            'consignmentContractItems' =>
                $consignmentContractItems,

            'catalogQrs' => $catalogQrs,

            'catalogQrDataUri' =>
                $barcode->qrDataUri(
                    route('catalogs.patria')
                ),

            'idempotencyToken' =>
                $idempotencyToken,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN LABEL DAN TRANSAKSI STOCK
    |--------------------------------------------------------------------------
    */

    public function store(
        StoreLabelPrintRequest $request,
        StockService $stock,
        ConsignmentOutstandingService $outstandingService
    ): RedirectResponse {

        /*
        |--------------------------------------------------------------------------
        | AMBIL IDENTITAS TRANSAKSI
        |--------------------------------------------------------------------------
        */

        $idempotencyToken = strtolower(
            (string) $request->validated(
                'idempotency_token'
            )
        );

        /*
        |--------------------------------------------------------------------------
        | CEK APAKAH TRANSAKSI SUDAH PERNAH DIPROSES
        |--------------------------------------------------------------------------
        |
        | Request dengan token yang sama tidak boleh
        | kembali membuat label atau mengubah stok.
        |
        |--------------------------------------------------------------------------
        */

        $existingLabel =
            $this->findLabelByIdempotencyToken(
                $idempotencyToken
            );

        if ($existingLabel !== null) {

            return $this->existingLabelResponse(
                $request,
                $existingLabel
            );
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI INPUT STOCK
        |--------------------------------------------------------------------------
        */

        $stockInput = $request->validate(
            [
                'warehouse_id' => [
                    'required',
                    'integer',
                    Rule::exists('warehouses', 'id')
                        ->where('is_active', true)
                        ->whereNull('deleted_at'),
                ],

                'quantity' => [
                    'required',
                    'numeric',
                    'gt:0',
                    'max:99999999',
                ],

                'destination_warehouse_id' => [
                    'nullable',
                    'integer',
                    'different:warehouse_id',
                    Rule::exists('warehouses', 'id')
                        ->where(
                            'warehouse_type',
                            'consignment_customer'
                        )
                        ->where('is_active', true)
                        ->whereNull('deleted_at'),
                ],
            ],
            [
                'destination_warehouse_id.exists' =>
                    'Gudang tujuan harus merupakan gudang Consignment Customer yang aktif.',
            ],
            [
                'warehouse_id' => 'gudang asal',
                'quantity' => 'jumlah',
                'destination_warehouse_id' =>
                    'gudang customer tujuan',
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | AMBIL ITEM KONTRAK CONSIGNMENT
        |--------------------------------------------------------------------------
        */

        $contractItemId = $request->filled(
            'consignment_contract_item_id'
        )
            ? $request->integer(
                'consignment_contract_item_id'
            )
            : null;

        /*
        |--------------------------------------------------------------------------
        | AMBIL PRODUK
        |--------------------------------------------------------------------------
        */

        $product = Product::query()
            ->whereKey($request->integer('product_id'))
            ->where('is_active', true)
            ->where('track_inventory', true)
            ->firstOrFail();

        /*
        |--------------------------------------------------------------------------
        | AMBIL GUDANG ASAL
        |--------------------------------------------------------------------------
        */

        $warehouse = Warehouse::query()
            ->whereKey((int) $stockInput['warehouse_id'])
            ->where('is_active', true)
            ->firstOrFail();

        $quantity = (float) $stockInput['quantity'];

        /*
        |--------------------------------------------------------------------------
        | IDENTIFIKASI JENIS PENGIRIMAN
        |--------------------------------------------------------------------------
        */

        $isConsignmentTransfer =
            $warehouse->warehouse_type === 'consignment_waf';

        $destinationWarehouse = null;

        /*
        |--------------------------------------------------------------------------
        | VALIDASI GUDANG TUJUAN CONSIGNMENT
        |--------------------------------------------------------------------------
        */

        if ($isConsignmentTransfer) {

            if (empty($stockInput['destination_warehouse_id'])) {

                return back()
                    ->withErrors([
                        'destination_warehouse_id' =>
                            'Pilih gudang customer tujuan untuk pengiriman Consignment WAF.',
                    ])
                    ->withInput();
            }

            $destinationWarehouse = Warehouse::query()
                ->whereKey(
                    (int) $stockInput['destination_warehouse_id']
                )
                ->where(
                    'warehouse_type',
                    'consignment_customer'
                )
                ->where('is_active', true)
                ->whereNotNull('customer_id')
                ->whereHas(
                    'customer',
                    fn ($query) => $query
                        ->where('is_customer', true)
                        ->where('is_active', true)
                )
                ->with('customer')
                ->first();

            if (! $destinationWarehouse) {

                return back()
                    ->withErrors([
                        'destination_warehouse_id' =>
                            'Gudang tujuan atau customer tidak aktif atau tidak ditemukan.',
                    ])
                    ->withInput();
            }
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI GUDANG NON-CONSIGNMENT
        |--------------------------------------------------------------------------
        */

        if (
            ! $isConsignmentTransfer &&
            ! empty($stockInput['destination_warehouse_id'])
        ) {

            return back()
                ->withErrors([
                    'destination_warehouse_id' =>
                        'Gudang tujuan customer hanya digunakan untuk pengiriman Consignment WAF.',
                ])
                ->withInput();
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI KONTRAK PADA PENGIRIMAN NORMAL
        |--------------------------------------------------------------------------
        */

        if (
            ! $isConsignmentTransfer
            && $contractItemId !== null
        ) {

            return back()
                ->withErrors([
                    'consignment_contract_item_id' =>
                        'Kontrak Consignment hanya digunakan untuk pengiriman dari gudang Consignment WAF.',
                ])
                ->withInput();
        }

        /*
        |--------------------------------------------------------------------------
        | UUID DAN LOGO LABEL
        |--------------------------------------------------------------------------
        */

        $uuid = (string) Str::uuid();

        $logoPath = null;

        if ($request->hasFile('logo')) {

            $logoPath = $request
                ->file('logo')
                ->store('logos/labels', 'public');

        } elseif (
            $product->logo_path &&
            Storage::disk('public')->exists(
                $product->logo_path
            )
        ) {

            $extension = pathinfo(
                $product->logo_path,
                PATHINFO_EXTENSION
            ) ?: 'png';

            $logoPath = "logos/labels/{$uuid}.{$extension}";

            Storage::disk('public')->copy(
                $product->logo_path,
                $logoPath
            );
        }

        /*
        |--------------------------------------------------------------------------
        | DATA LABEL
        |--------------------------------------------------------------------------
        */

        $validated = collect($request->validated())
            ->except([
                'logo',
                'warehouse_id',
                'destination_warehouse_id',
                'consignment_contract_item_id',
                'idempotency_token',
            ])
            ->all();

        $validated['quantity'] = $quantity;

        /*
        |--------------------------------------------------------------------------
        | SNAPSHOT INVENTORY
        |--------------------------------------------------------------------------
        */

        $inventoryStockBefore = (float) $product
            ->stockBalances()
            ->sum('quantity');

        /*
        |--------------------------------------------------------------------------
        | DATABASE TRANSACTION
        |--------------------------------------------------------------------------
        |
        | Pembuatan label, perubahan stok, histori pengiriman
        | dan pemenuhan Outstanding harus berhasil bersamaan.
        |
        | Unique index idempotency_token menjadi pengaman
        | apabila request dengan token yang sama diproses
        | pada waktu yang bersamaan.
        |
        |--------------------------------------------------------------------------
        */

        try {

            $labelPrint = DB::transaction(
                function () use (
                    $request,
                    $stock,
                    $outstandingService,
                    $product,
                    $warehouse,
                    $destinationWarehouse,
                    $isConsignmentTransfer,
                    $quantity,
                    $uuid,
                    $logoPath,
                    $validated,
                    $inventoryStockBefore,
                    $contractItemId,
                    $idempotencyToken
                ) {

                    /*
                    |--------------------------------------------------------------------------
                    | PEMERIKSAAN ULANG TOKEN
                    |--------------------------------------------------------------------------
                    */

                    $existingLabel =
                        $this->findLabelByIdempotencyToken(
                            $idempotencyToken
                        );

                    if ($existingLabel !== null) {

                        return $existingLabel;
                    }

                    $transferSource = null;

                    $transferDestination = null;

                    $transferCost = 0;

                    $lockedContract = null;

                    $lockedContractItem = null;

                    /*
                    |--------------------------------------------------------------------------
                    | KUNCI KONTRAK CONSIGNMENT
                    |--------------------------------------------------------------------------
                    */

                    if ($contractItemId !== null) {

                        $selectedContractItem =
                            ConsignmentContractItem::query()
                                ->whereKey(
                                    $contractItemId
                                )
                                ->first();

                        if (! $selectedContractItem) {

                            throw new DomainException(
                                'Item kontrak Consignment tidak ditemukan.'
                            );
                        }

                        $lockedContract =
                            ConsignmentContract::query()
                                ->whereKey(
                                    $selectedContractItem
                                        ->consignment_contract_id
                                )
                                ->lockForUpdate()
                                ->first();

                        if (
                            ! $lockedContract
                            || ! $lockedContract->isActive()
                        ) {

                            throw new DomainException(
                                'Kontrak Consignment tidak ditemukan atau sudah tidak aktif.'
                            );
                        }

                        if (
                            $lockedContract->contract_date
                                ->toDateString()
                            > now()->toDateString()
                        ) {

                            throw new DomainException(
                                'Pengiriman belum dapat dilakukan sebelum tanggal kontrak.'
                            );
                        }
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | VALIDASI ULANG GUDANG CONSIGNMENT
                    |--------------------------------------------------------------------------
                    */

                    if ($isConsignmentTransfer) {

                        $lockedWarehouses = Warehouse::query()
                            ->whereIn('id', [
                                $warehouse->id,
                                $destinationWarehouse->id,
                            ])
                            ->orderBy('id')
                            ->lockForUpdate()
                            ->get()
                            ->keyBy('id');

                        $transferSource = $lockedWarehouses->get(
                            $warehouse->id
                        );

                        $transferDestination = $lockedWarehouses->get(
                            $destinationWarehouse->id
                        );

                        if (
                            ! $transferSource ||
                            ! $transferSource->is_active ||
                            $transferSource->warehouse_type
                                !== 'consignment_waf'
                        ) {

                            throw new DomainException(
                                'Gudang Consignment WAF tidak aktif atau tidak valid.'
                            );
                        }

                        if (
                            ! $transferDestination ||
                            ! $transferDestination->is_active ||
                            $transferDestination->warehouse_type
                                !== 'consignment_customer' ||
                            ! $transferDestination->customer_id
                        ) {

                            throw new DomainException(
                                'Gudang customer tujuan tidak aktif atau tidak valid.'
                            );
                        }

                        /*
                        |--------------------------------------------------------------------------
                        | VALIDASI CUSTOMER
                        |--------------------------------------------------------------------------
                        */

                        $customer = $transferDestination
                            ->customer()
                            ->where('is_customer', true)
                            ->where('is_active', true)
                            ->first();

                        if (! $customer) {

                            throw new DomainException(
                                'Customer tujuan tidak aktif atau tidak ditemukan.'
                            );
                        }

                        /*
                        |--------------------------------------------------------------------------
                        | VALIDASI ULANG ITEM KONTRAK
                        |--------------------------------------------------------------------------
                        */

                        if ($contractItemId !== null) {

                            if (
                                ! $lockedContract
                                ||
                                (int) $lockedContract->customer_id
                                !==
                                (int) $transferDestination->customer_id
                            ) {

                                throw new DomainException(
                                    'Customer pemilik kontrak tidak sesuai dengan gudang tujuan.'
                                );
                            }

                            $lockedContractItem =
                                ConsignmentContractItem::query()
                                    ->whereKey(
                                        $contractItemId
                                    )
                                    ->where(
                                        'consignment_contract_id',
                                        $lockedContract->id
                                    )
                                    ->lockForUpdate()
                                    ->first();

                            if (! $lockedContractItem) {

                                throw new DomainException(
                                    'Item tidak ditemukan pada kontrak Consignment.'
                                );
                            }

                            if (
                                (int) $lockedContractItem->product_id
                                !==
                                (int) $product->id
                            ) {

                                throw new DomainException(
                                    'Produk yang dipilih tidak sesuai dengan item kontrak.'
                                );
                            }

                            /*
                            |--------------------------------------------------------------------------
                            | VALIDASI SATUAN PRODUK KONTRAK
                            |--------------------------------------------------------------------------
                            */

                            $contractUnit = trim(
                                (string) $lockedContractItem->unit
                            );

                            $productUnit = trim(
                                (string) $product->uom
                            );

                            $labelUnit = trim(
                                (string) $validated['uom']
                            );

                            if (
                                (
                                    $contractUnit !== ''

                                    && strcasecmp(
                                        $contractUnit,
                                        $productUnit
                                    ) !== 0
                                )
                                ||
                                strcasecmp(
                                    $labelUnit,
                                    $productUnit
                                ) !== 0
                            ) {

                                throw new DomainException(
                                    'Satuan label, produk dan item kontrak tidak sesuai.'
                                );
                            }
                        }

                        /*
                        |--------------------------------------------------------------------------
                        | CEK SALDO WAF DAN HARGA POKOK
                        |--------------------------------------------------------------------------
                        */

                        $sourceBalance = StockBalance::query()
                            ->where(
                                'product_id',
                                $product->id
                            )
                            ->where(
                                'warehouse_id',
                                $transferSource->id
                            )
                            ->lockForUpdate()
                            ->first();

                        $availableQuantity = (float) (
                            $sourceBalance?->quantity ?? 0
                        );

                        if ($availableQuantity < $quantity) {

                            throw new DomainException(
                                'Stok Consignment WAF tidak mencukupi. '
                                . 'Saldo tersedia: '
                                . $availableQuantity
                                . ' '
                                . $product->uom
                                . '.'
                            );
                        }

                        $transferCost = (float) (
                            $sourceBalance?->average_cost ?? 0
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | SIMPAN LABEL
                    |--------------------------------------------------------------------------
                    |
                    | Label dibuat sebelum transaksi stock.
                    |
                    | Jika token sudah digunakan, unique index
                    | akan menolak pembuatan record tambahan.
                    |
                    |--------------------------------------------------------------------------
                    */

                    $labelPrint = LabelPrint::create([
                        ...$validated,

                        'idempotency_token' =>
                            $idempotencyToken,

                        'purchase_order_no' =>
                            $validated['purchase_order_no'] ?? '',

                        'quantity' => $quantity,

                        'uuid' => $uuid,

                        'created_by' => $request->user()->id,

                        'barcode_value' =>
                            $product->barcode_value,

                        'inventory_stock' =>
                            $inventoryStockBefore,

                        'logo_path' => $logoPath,

                        'product_snapshot' => [
                            ...$product->only([
                                'sku',
                                'name',
                                'description',
                                'customer_part_no',
                                'supplier_code',
                                'barcode_value',
                                'uom',
                            ]),

                            'category_name' =>
                                $product->category?->name,

                            'catalog_url' =>
                                $product->catalogUrl(),
                        ],
                    ]);

                    /*
                    |--------------------------------------------------------------------------
                    | PENGIRIMAN CONSIGNMENT WAF
                    |--------------------------------------------------------------------------
                    */

                    if ($isConsignmentTransfer) {

                        /*
                        |--------------------------------------------------------------------------
                        | DAFTARKAN ITEM CONSIGNMENT CUSTOMER
                        |--------------------------------------------------------------------------
                        */

                        ConsignmentCustomerItem::firstOrCreate([
                            'customer_id' =>
                                $transferDestination->customer_id,

                            'product_id' =>
                                $product->id,
                        ]);

                        /*
                        |--------------------------------------------------------------------------
                        | STOCK OUT DARI WAF
                        |--------------------------------------------------------------------------
                        */

                        $stock->post(
                            $product,
                            $transferSource,
                            -$quantity,
                            StockMovementType::StockOut,
                            $transferCost,

                            reference: $labelPrint,

                            postedBy: $request->user()->id,

                            notes:
                                'Consignment Transfer OUT ke '
                                . $transferDestination->code
                                . ' | Label '
                                . $labelPrint->uuid
                                . '.',
                        );

                        /*
                        |--------------------------------------------------------------------------
                        | STOCK IN KE CUSTOMER
                        |--------------------------------------------------------------------------
                        */

                        $stock->post(
                            $product,
                            $transferDestination,
                            $quantity,
                            StockMovementType::StockIn,
                            $transferCost,

                            reference: $labelPrint,

                            postedBy: $request->user()->id,

                            notes:
                                'Consignment Transfer IN dari '
                                . $transferSource->code
                                . ' | Label '
                                . $labelPrint->uuid
                                . '.',
                        );

                        /*
                        |--------------------------------------------------------------------------
                        | HISTORI PENGIRIMAN KONTRAK CONSIGNMENT
                        |--------------------------------------------------------------------------
                        */

                        if ($lockedContractItem !== null) {

                            $shipment = ConsignmentShipment::create([

                                'consignment_contract_item_id' =>
                                    $lockedContractItem->id,

                                'shipment_date' =>
                                    now()->toDateString(),

                                'source_warehouse_id' =>
                                    $transferSource->id,

                                'destination_warehouse_id' =>
                                    $transferDestination->id,

                                'quantity' =>
                                    $quantity,

                                'label_print_id' =>
                                    $labelPrint->id,

                                'delivery_order_id' =>
                                    null,

                                'reference_number' =>
                                    $labelPrint->delivery_note_no,

                                'notes' =>
                                    'Pengiriman Consignment melalui Label Barcode '
                                    . $labelPrint->uuid
                                    . '.',

                                'created_by' =>
                                    $request->user()->id,
                            ]);

                            /*
                            |--------------------------------------------------------------------------
                            | PEMENUHAN OUTSTANDING CONSIGNMENT
                            |--------------------------------------------------------------------------
                            |
                            | Tetap berada dalam database transaction
                            | yang sama dengan pembuatan label.
                            |
                            | Tidak melakukan transaksi stok tambahan.
                            |
                            |--------------------------------------------------------------------------
                            */

                            $outstandingService->fulfill(
                                $shipment
                            );
                        }

                    } else {

                        /*
                        |--------------------------------------------------------------------------
                        | STOCK KELUAR REGULER
                        |--------------------------------------------------------------------------
                        */

                        $stock->post(
                            $product,
                            $warehouse,
                            -$quantity,
                            StockMovementType::StockOut,
                            0,

                            reference: $labelPrint,

                            postedBy: $request->user()->id,

                            notes:
                                'Stock keluar otomatis dari pembuatan label '
                                . $labelPrint->uuid
                                . '.',
                        );
                    }

                    return $labelPrint;
                },
                3
            );

        } catch (DomainException $exception) {

            $this->deleteStoredLabelLogo($logoPath);

            /*
            |--------------------------------------------------------------------------
            | CEK REQUEST YANG SUDAH BERHASIL
            |--------------------------------------------------------------------------
            |
            | Request pertama mungkin telah berhasil saat
            | request berikutnya menunggu lock saldo stock.
            |
            |--------------------------------------------------------------------------
            */

            $existingLabel =
                $this->findLabelByIdempotencyToken(
                    $idempotencyToken
                );

            if ($existingLabel !== null) {

                return $this->existingLabelResponse(
                    $request,
                    $existingLabel
                );
            }

            return back()
                ->withErrors([
                    'quantity' => $exception->getMessage(),
                ])
                ->withInput();

        } catch (QueryException $exception) {

            /*
            |--------------------------------------------------------------------------
            | PENANGANAN REQUEST BERSAMAAN
            |--------------------------------------------------------------------------
            |
            | Jika unique index menolak token yang sama,
            | database transaction request kedua dibatalkan.
            |
            | Logo sementara dari request kedua dihapus.
            | Label dari request pertama tetap dipertahankan.
            |
            |--------------------------------------------------------------------------
            */

            $this->deleteStoredLabelLogo($logoPath);

            $existingLabel =
                $this->findLabelByIdempotencyToken(
                    $idempotencyToken
                );

            if ($existingLabel !== null) {

                return $this->existingLabelResponse(
                    $request,
                    $existingLabel
                );
            }

            /*
            |--------------------------------------------------------------------------
            | ERROR DATABASE LAIN TETAP DITERUSKAN
            |--------------------------------------------------------------------------
            */

            throw $exception;

        } catch (Throwable $exception) {

            $this->deleteStoredLabelLogo($logoPath);

            throw $exception;
        }

        /*
        |--------------------------------------------------------------------------
        | CEK HASIL TRANSAKSI
        |--------------------------------------------------------------------------
        |
        | Jika transaksi mengembalikan label yang sudah ada,
        | jangan menampilkan pesan bahwa stok baru dipindahkan.
        |
        |--------------------------------------------------------------------------
        */

        if ((string) $labelPrint->uuid !== $uuid) {

            $this->deleteStoredLabelLogo($logoPath);

            return $this->existingLabelResponse(
                $request,
                $labelPrint
            );
        }

        /*
        |--------------------------------------------------------------------------
        | PESAN BERHASIL CONSIGNMENT
        |--------------------------------------------------------------------------
        */

        if ($isConsignmentTransfer) {

            $successMessage =

                'Label consignment berhasil dibuat. '

                . $quantity

                . ' '

                . $product->uom

                . ' dipindahkan dari gudang '

                . $warehouse->code

                . ' ke gudang customer '

                . $destinationWarehouse->code

                . '. Total Master Stock tidak berubah.';

            if ($contractItemId !== null) {

                $successMessage .=

                    ' Qty Dikirim pada kontrak Consignment '

                    . 'berhasil diperbarui.';
            }

            return redirect()
                ->route('labels.show', $labelPrint)
                ->with(
                    'success',
                    $successMessage
                );
        }

        /*
        |--------------------------------------------------------------------------
        | PESAN BERHASIL LABEL REGULER
        |--------------------------------------------------------------------------
        */

        return redirect()
            ->route('labels.show', $labelPrint)
            ->with(
                'success',

                'Label berhasil dibuat dan stock inventory otomatis berkurang '
                . $quantity
                . ' '
                . $product->uom
                . ' dari gudang '
                . $warehouse->code
                . '.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | CARI LABEL BERDASARKAN IDEMPOTENCY TOKEN
    |--------------------------------------------------------------------------
    |
    | Membaca database utama untuk menghindari pembacaan
    | data lama apabila menggunakan read replica.
    |
    |--------------------------------------------------------------------------
    */

    private function findLabelByIdempotencyToken(
        string $token
    ): ?LabelPrint {

        return LabelPrint::query()

            ->useWritePdo()

            ->where(
                'idempotency_token',
                $token
            )

            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | RESPONS REQUEST LABEL YANG SUDAH DIPROSES
    |--------------------------------------------------------------------------
    |
    | Token bukan pengganti authorization.
    |
    | Hanya pengguna yang membuat label tersebut
    | yang dapat menerima redirect dari mekanisme ini.
    |
    |--------------------------------------------------------------------------
    */

    private function existingLabelResponse(
        Request $request,
        LabelPrint $labelPrint
    ): RedirectResponse {

        abort_unless(

            $request->user()

            &&

            (int) $labelPrint->created_by
                === (int) $request->user()->id,

            403,

            'Token transaksi tidak dapat digunakan.'
        );

        return redirect()

            ->route(
                'labels.show',
                $labelPrint
            )

            ->with(

                'success',

                'Token transaksi ini sudah pernah diproses. '

                . 'Sistem menampilkan label sebelumnya. '

                . 'Tidak ada label baru atau perubahan stok tambahan.'

            );
    }

    /*
    |--------------------------------------------------------------------------
    | HAPUS LABEL
    |--------------------------------------------------------------------------
    |
    | Penghapusan label tidak mengembalikan stok.
    |
    | Label yang terhubung dengan histori pengiriman
    | kontrak tidak dapat dihapus.
    |
    |--------------------------------------------------------------------------
    */

    public function destroy(
        LabelPrint $labelPrint
    ): RedirectResponse {

        try {

            $logoPath = DB::transaction(

                function () use ($labelPrint) {

                    $lockedLabel = LabelPrint::query()
                        ->whereKey(
                            $labelPrint->id
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                    $hasConsignmentShipment =
                        ConsignmentShipment::query()
                            ->where(
                                'label_print_id',
                                $lockedLabel->id
                            )
                            ->exists();

                    if ($hasConsignmentShipment) {

                        throw new DomainException(

                            'Label tidak dapat dihapus karena sudah '

                            . 'terhubung dengan histori pengiriman '

                            . 'kontrak Consignment.'

                        );
                    }

                    $logoPath =
                        $lockedLabel->logo_path;

                    $lockedLabel->delete();

                    return $logoPath;

                },

                3
            );

        } catch (DomainException $exception) {

            return redirect()
                ->route('labels.index')
                ->withErrors([

                    'label' =>
                        $exception->getMessage(),

                ]);
        }

        /*
        |--------------------------------------------------------------------------
        | HAPUS LOGO SETELAH LABEL BERHASIL DIHAPUS
        |--------------------------------------------------------------------------
        */

        $this->deleteStoredLabelLogo(
            $logoPath
        );

        return redirect()
            ->route('labels.index')
            ->with(
                'success',
                'Label berhasil dihapus.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | DETAIL LABEL
    |--------------------------------------------------------------------------
    */

    public function show(
        LabelPrint $labelPrint,
        BarcodeService $barcode,
        LabelBrandingService $branding
    ): View {

        return view(
            'labels.show',
            $this->viewData(
                $labelPrint,
                $barcode,
                $branding
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | CETAK PDF LABEL
    |--------------------------------------------------------------------------
    |
    | Cetak ulang tidak mengubah saldo stok.
    |
    |--------------------------------------------------------------------------
    */

    public function pdf(
        LabelPrint $labelPrint,
        BarcodeService $barcode,
        LabelBrandingService $branding
    ) {

        $labelPrint->update([
            'printed_at' => now(),
        ]);

        return Pdf::loadView(
            'labels.pdf',
            [
                'pages' => $this->printPages(
                    collect([
                        $labelPrint->fresh(),
                    ]),
                    [],
                    $barcode,
                    $branding
                ),
            ]
        )
            ->setPaper([
                0,
                0,
                283.465,
                283.465,
            ])
            ->stream(
                'label-'
                . (
                    $labelPrint->purchase_order_no
                    ?: $labelPrint->uuid
                )
                . '.pdf'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | BULK PRINT
    |--------------------------------------------------------------------------
    */

    public function bulkPdf(
        Request $request,
        BarcodeService $barcode,
        LabelBrandingService $branding
    ) {

        /*
        |--------------------------------------------------------------------------
        | VALIDASI
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'label_ids' => [
                'required',
                'array',
                'min:1',
                'max:100',
            ],

            'label_ids.*' => [
                'integer',
                'distinct',
                'exists:label_prints,id',
            ],

            'copies' => [
                'nullable',
                'array',
            ],

            'copies.*' => [
                'nullable',
                'integer',
                'min:1',
                'max:50',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | LABEL IDS
        |--------------------------------------------------------------------------
        */

        $ids = collect($validated['label_ids'])
            ->map(fn ($id) => (int) $id)
            ->values();

        /*
        |--------------------------------------------------------------------------
        | JUMLAH COPY
        |--------------------------------------------------------------------------
        */

        $copies = collect(
            $validated['copies'] ?? []
        );

        /*
        |--------------------------------------------------------------------------
        | TOTAL HALAMAN
        |--------------------------------------------------------------------------
        */

        $totalPages = $ids->sum(
            fn ($id) => (int) (
                $copies->get($id, 1)
            )
        );

        if ($totalPages > 300) {

            return back()
                ->withErrors([
                    'label_ids' =>
                        'Maksimal 300 halaman dalam satu file PDF.',
                ])
                ->withInput();
        }

        /*
        |--------------------------------------------------------------------------
        | AMBIL LABEL
        |--------------------------------------------------------------------------
        */

        $labelsById = LabelPrint::with('product')
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $labels = $ids
            ->map(
                fn ($id) => $labelsById->get($id)
            )
            ->filter();

        /*
        |--------------------------------------------------------------------------
        | TANDAI SUDAH DICETAK
        |--------------------------------------------------------------------------
        |
        | Bulk print tidak mengurangi stok kembali.
        |
        |--------------------------------------------------------------------------
        */

        LabelPrint::whereIn('id', $ids)
            ->update([
                'printed_at' => now(),
            ]);

        /*
        |--------------------------------------------------------------------------
        | GENERATE PDF
        |--------------------------------------------------------------------------
        */

        return Pdf::loadView(
            'labels.pdf',
            [
                'pages' => $this->printPages(
                    $labels,
                    $copies,
                    $barcode,
                    $branding
                ),
            ]
        )
            ->setPaper([
                0,
                0,
                283.465,
                283.465,
            ])
            ->stream(
                'label-bulk-'
                . now()->format('Ymd-His')
                . '.pdf'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | DATA DETAIL LABEL
    |--------------------------------------------------------------------------
    */

    private function viewData(
        LabelPrint $labelPrint,
        BarcodeService $barcode,
        LabelBrandingService $branding
    ): array {

        $labelPrint->loadMissing('product');

        return [
            'label' => $labelPrint,

            'partBarcode' =>
                $barcode->html(
                    $labelPrint->barcode_value
                ),

            'catalogQrDataUri' =>
                $barcode->qrDataUri(
                    $labelPrint->product_snapshot['catalog_url']
                    ?? route('catalogs.patria')
                ),

            'logoDataUri' =>
                $branding->dataUriForPath(
                    $labelPrint->logo_path
                )
                ?: $branding->publicLabelLogoDataUri()
                ?: $branding->logoDataUri(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | PRINT PAGES
    |--------------------------------------------------------------------------
    */

    private function printPages(
        Collection $labels,
        Collection|array $copies,
        BarcodeService $barcode,
        LabelBrandingService $branding
    ): array {

        $copies = collect($copies);

        $pages = [];

        foreach ($labels as $label) {

            $label->loadMissing('product');

            /*
            |--------------------------------------------------------------------------
            | QR CATALOG
            |--------------------------------------------------------------------------
            */

            $catalogQrDataUri = $barcode->qrDataUri(
                $label->product_snapshot['catalog_url']
                ?? route('catalogs.patria')
            );

            /*
            |--------------------------------------------------------------------------
            | LOGO
            |--------------------------------------------------------------------------
            */

            $logoDataUri = $branding->dataUriForPath(
                $label->logo_path
            )
                ?: $branding->publicLabelLogoDataUri()
                ?: $branding->logoDataUri();

            /*
            |--------------------------------------------------------------------------
            | JUMLAH COPY
            |--------------------------------------------------------------------------
            |
            | Jumlah copy tidak memengaruhi stok.
            |
            |--------------------------------------------------------------------------
            */

            foreach (
                range(
                    1,
                    (int) $copies->get($label->id, 1)
                ) as $copy
            ) {

                $pages[] = [
                    'label' => $label,

                    'catalogQrDataUri' =>
                        $catalogQrDataUri,

                    'logoDataUri' =>
                        $logoDataUri,
                ];
            }
        }

        return $pages;
    }

    /*
    |--------------------------------------------------------------------------
    | HAPUS FILE LOGO LABEL
    |--------------------------------------------------------------------------
    */

    private function deleteStoredLabelLogo(
        ?string $logoPath
    ): void {

        if (! $logoPath) {

            return;
        }

        if (
            ! str_starts_with(
                $logoPath,
                'logos/labels/'
            )
        ) {

            return;
        }

        if (
            ! Storage::disk('public')->exists(
                $logoPath
            )
        ) {

            return;
        }

        Storage::disk('public')->delete(
            $logoPath
        );
    }
}