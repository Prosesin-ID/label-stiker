<?php

namespace App\Http\Controllers;

use App\Models\BusinessPartner;
use App\Models\ConsignmentContract;
use App\Models\ConsignmentCustomerItem;
use App\Models\OutstandingPart;
use App\Models\Product;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use RuntimeException;
use Throwable;

class ConsignmentContractController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | DAFTAR KONTRAK CONSIGNMENT
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): View
    {
        $search = trim(
            (string) $request->query('search', '')
        );

        $customerId = $request->integer('customer_id');

        $contracts = ConsignmentContract::query()

            ->with('customer')

            ->withCount('items')

            ->when(
                $customerId > 0,
                fn ($query) => $query->where(
                    'customer_id',
                    $customerId
                )
            )

            ->when(
                $search !== '',
                function ($query) use ($search) {

                    $query->where(
                        function ($query) use ($search) {

                            $query
                                ->where(
                                    'contract_number',
                                    'like',
                                    "%{$search}%"
                                )

                                ->orWhereHas(
                                    'customer',
                                    fn ($customer) =>
                                        $customer->where(
                                            'name',
                                            'like',
                                            "%{$search}%"
                                        )
                                );
                        }
                    );
                }
            )

            ->orderByDesc('contract_date')

            ->orderByDesc('id')

            ->paginate(15)

            ->withQueryString();

        $customers = BusinessPartner::query()

            ->where('is_customer', true)

            ->where('is_active', true)

            ->orderBy('name')

            ->get([
                'id',
                'code',
                'name',
            ]);

        return view(
            'consignment-contracts.index',
            compact(
                'contracts',
                'customers',
                'search',
                'customerId'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | FORM BUAT CONSIGNMENT
    |--------------------------------------------------------------------------
    */

    public function create(Request $request): View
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

            ->where('track_inventory', true)

            ->orderBy('name')

            ->get([
                'id',
                'sku',
                'name',
                'customer_part_no',
                'uom',
            ]);

        $selectedCustomerId =
            $request->integer('customer_id');

        return view(
            'consignment-contracts.create',
            compact(
                'customers',
                'products',
                'selectedCustomerId'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN KONTRAK CONSIGNMENT
    |--------------------------------------------------------------------------
    |
    | Pembuatan kontrak tidak menambah,
    | mengurangi atau memindahkan stok.
    |
    */

    public function store(
        Request $request
    ): RedirectResponse {

        /*
        |--------------------------------------------------------------------------
        | BERSIHKAN INPUT
        |--------------------------------------------------------------------------
        */

        $contractNumber =
            $request->input('contract_number');

        $request->merge([

            'contract_number' =>
                is_string($contractNumber)
                    ? trim($contractNumber)
                    : $contractNumber,
        ]);

        /*
        |--------------------------------------------------------------------------
        | VALIDASI DATA KONTRAK
        |--------------------------------------------------------------------------
        */

        $data = $request->validate(
            [

                'contract_number' => [
                    'required',
                    'string',
                    'max:150',

                    Rule::unique(
                        'consignment_contracts',
                        'contract_number'
                    ),
                ],

                'contract_date' => [
                    'required',
                    'date',
                ],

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

                'contract_file' => [
                    'required',
                    'file',
                    'mimes:pdf',
                    'max:10240',
                ],

                'notes' => [
                    'nullable',
                    'string',
                    'max:5000',
                ],

                'items' => [
                    'required',
                    'array',
                    'min:1',
                    'max:100',
                ],

                'items.*.product_id' => [
                    'required',
                    'integer',
                    'distinct',

                    Rule::exists(
                        'products',
                        'id'
                    )
                        ->where('is_active', true)
                        ->where('track_inventory', true)
                        ->whereNull('deleted_at'),
                ],

                'items.*.required_quantity' => [
                    'required',
                    'numeric',
                    'min:0.0001',
                    'max:99999999',
                    'decimal:0,4',
                ],

                'items.*.notes' => [
                    'nullable',
                    'string',
                    'max:1000',
                ],

            ],

            [

                'contract_number.required' =>
                    'Nomor kontrak wajib diisi.',

                'contract_number.unique' =>
                    'Nomor kontrak sudah terdaftar.',

                'contract_date.required' =>
                    'Tanggal kontrak wajib diisi.',

                'customer_id.required' =>
                    'Silakan pilih pelanggan.',

                'customer_id.exists' =>
                    'Pelanggan tidak aktif atau tidak ditemukan.',

                'contract_file.required' =>
                    'File kontrak wajib diunggah.',

                'contract_file.mimes' =>
                    'File kontrak harus berformat PDF.',

                'contract_file.max' =>
                    'Ukuran file kontrak maksimal 10 MB.',

                'items.required' =>
                    'Tambahkan minimal satu item parts.',

                'items.*.product_id.required' =>
                    'Silakan pilih item parts.',

                'items.*.product_id.distinct' =>
                    'Item parts tidak boleh duplikat dalam satu kontrak.',

                'items.*.product_id.exists' =>
                    'Item parts tidak aktif atau tidak menggunakan tracking inventory.',

                'items.*.required_quantity.required' =>
                    'Qty kebutuhan wajib diisi.',

                'items.*.required_quantity.min' =>
                    'Qty kebutuhan harus lebih dari nol.',

                'items.*.required_quantity.decimal' =>
                    'Qty kebutuhan maksimal empat angka desimal.',
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | SIMPAN FILE KONTRAK
        |--------------------------------------------------------------------------
        |
        | Menggunakan disk local, bukan public.
        | Dokumen hanya dapat diakses melalui
        | route yang memiliki permission.
        |
        */

        $file = $request->file('contract_file');

        $fileName = mb_substr(
            $file->getClientOriginalName(),
            0,
            255
        );

        $filePath = $file->store(
            'consignment/contracts',
            'local'
        );

        if (! $filePath) {

            return back()

                ->withErrors([
                    'contract_file' =>
                        'File kontrak gagal disimpan.',
                ])

                ->withInput();
        }

        /*
        |--------------------------------------------------------------------------
        | DATABASE TRANSACTION
        |--------------------------------------------------------------------------
        */

        try {

            $contract = DB::transaction(
                function () use (
                    $request,
                    $data,
                    $fileName,
                    $filePath
                ) {

                    /*
                    |--------------------------------------------------------------------------
                    | VALIDASI ULANG CUSTOMER
                    |--------------------------------------------------------------------------
                    */

                    $customer = BusinessPartner::query()

                        ->where('is_customer', true)

                        ->where('is_active', true)

                        ->whereKey(
                            $data['customer_id']
                        )

                        ->lockForUpdate()

                        ->first();

                    if (! $customer) {

                        throw ValidationException::withMessages([

                            'customer_id' =>
                                'Pelanggan tidak aktif atau tidak ditemukan.',
                        ]);
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | AMBIL PRODUK KONTRAK
                    |--------------------------------------------------------------------------
                    */

                    $productIds = collect(
                        $data['items']
                    )
                        ->pluck('product_id')

                        ->map(
                            fn ($id) => (int) $id
                        )

                        ->unique()

                        ->values();

                    $products = Product::query()

                        ->whereIn(
                            'id',
                            $productIds
                        )

                        ->where('is_active', true)

                        ->where('track_inventory', true)

                        ->orderBy('id')

                        ->lockForUpdate()

                        ->get()

                        ->keyBy('id');

                    if (
                        $products->count()
                            !== $productIds->count()
                    ) {

                        throw ValidationException::withMessages([

                            'items' =>
                                'Terdapat item parts yang sudah tidak aktif atau tidak tersedia.',
                        ]);
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | SIMPAN DATA UTAMA KONTRAK
                    |--------------------------------------------------------------------------
                    */

                    $contract =
                        ConsignmentContract::create([

                            'contract_number' =>
                                $data['contract_number'],

                            'contract_date' =>
                                $data['contract_date'],

                            'customer_id' =>
                                $customer->id,

                            'contract_file_path' =>
                                $filePath,

                            'contract_file_name' =>
                                $fileName,

                            'status' =>
                                ConsignmentContract::STATUS_ACTIVE,

                            'notes' =>
                                $data['notes'] ?? null,

                            'created_by' =>
                                $request->user()->id,
                        ]);

                    /*
                    |--------------------------------------------------------------------------
                    | SIMPAN DETAIL ITEM KONTRAK
                    |--------------------------------------------------------------------------
                    */

                    foreach (
                        $data['items'] as $index => $item
                    ) {

                        $product = $products->get(
                            (int) $item['product_id']
                        );

                        if (! $product) {

                            throw ValidationException::withMessages([

                                "items.{$index}.product_id" =>
                                    'Item parts tidak ditemukan.',
                            ]);
                        }

                        $contract->items()->create([

                            'product_id' =>
                                $product->id,

                            'part_number' =>
                                $product->sku,

                            'customer_part_number' =>
                                $product->customer_part_no,

                            'part_name' =>
                                $product->name,

                            'unit' =>
                                $product->uom,

                            'required_quantity' =>
                                $item['required_quantity'],

                            'notes' =>
                                $item['notes'] ?? null,
                        ]);

                        /*
                        |--------------------------------------------------------------------------
                        | REGISTRASI ITEM KE SISTEM LAMA
                        |--------------------------------------------------------------------------
                        |
                        | Item yang sudah terdaftar tetap
                        | dipertahankan.
                        |
                        | Tidak melakukan transaksi stok.
                        |
                        */

                        ConsignmentCustomerItem::firstOrCreate([

                            'customer_id' =>
                                $customer->id,

                            'product_id' =>
                                $product->id,
                        ]);
                    }

                    return $contract;
                },

                3
            );

        } catch (Throwable $exception) {

            /*
            |--------------------------------------------------------------------------
            | HAPUS FILE JIKA TRANSAKSI GAGAL
            |--------------------------------------------------------------------------
            */

            Storage::disk('local')->delete(
                $filePath
            );

            throw $exception;
        }

        /*
        |--------------------------------------------------------------------------
        | PESAN BERHASIL
        |--------------------------------------------------------------------------
        */

        return redirect()

            ->route(
                'consignment-contracts.show',
                $contract
            )

            ->with(
                'success',
                'Kontrak Consignment berhasil dibuat. Saldo stok tidak berubah.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | DETAIL KONTRAK
    |--------------------------------------------------------------------------
    |
    | Menampilkan informasi kontrak, histori pengiriman,
    | penggunaan parts, stok aktual dan Outstanding.
    |
    | Method ini hanya membaca data.
    | Tidak melakukan perubahan saldo stok.
    |
    |--------------------------------------------------------------------------
    */

    public function show(
        ConsignmentContract $contract
    ): View {

        /*
        |--------------------------------------------------------------------------
        | LOAD DATA KONTRAK
        |--------------------------------------------------------------------------
        */

        $contract->load([

            'customer',

            'creator',

            'items.product',

            'items.shipments.sourceWarehouse',

            'items.shipments.destinationWarehouse',

            'items.shipments.labelPrint',

            'items.shipments.deliveryOrder',

            'items.usageItems',

            'usages.warehouse',

            'usages.items.contractItem',

            'usages.creator',
        ]);

        /*
        |--------------------------------------------------------------------------
        | DAFTAR PRODUCT ID
        |--------------------------------------------------------------------------
        */

        $productIds = $contract->items

            ->pluck('product_id')

            ->map(
                fn ($id) => (int) $id
            )

            ->unique()

            ->values();

        /*
        |--------------------------------------------------------------------------
        | DAFTAR ITEM KONTRAK ID
        |--------------------------------------------------------------------------
        */

        $contractItemIds = $contract->items

            ->pluck('id')

            ->map(
                fn ($id) => (int) $id
            )

            ->unique()

            ->values();

        /*
        |--------------------------------------------------------------------------
        | GUDANG CONSIGNMENT WAF
        |--------------------------------------------------------------------------
        |
        | Hanya mengambil gudang WAF yang aktif.
        |
        | Gudang Normal tidak termasuk.
        |
        |--------------------------------------------------------------------------
        */

        $wafWarehouses = Warehouse::query()

            ->where(
                'warehouse_type',
                'consignment_waf'
            )

            ->where(
                'is_active',
                true
            )

            ->orderBy('name')

            ->get([

                'id',

                'code',

                'name',

                'warehouse_type',

                'is_active',

            ]);

        /*
        |--------------------------------------------------------------------------
        | GUDANG CONSIGNMENT CUSTOMER
        |--------------------------------------------------------------------------
        |
        | Hanya mengambil gudang milik customer
        | yang terdaftar pada kontrak.
        |
        | Gudang nonaktif tetap ditampilkan agar saldo
        | lama tidak tersembunyi dari laporan.
        |
        |--------------------------------------------------------------------------
        */

        $customerWarehouses = Warehouse::query()

            ->where(
                'warehouse_type',
                'consignment_customer'
            )

            ->where(
                'customer_id',
                $contract->customer_id
            )

            ->orderByDesc('is_active')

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
        | GABUNGKAN ID GUDANG
        |--------------------------------------------------------------------------
        */

        $warehouseIds = $wafWarehouses

            ->pluck('id')

            ->merge(
                $customerWarehouses->pluck('id')
            )

            ->unique()

            ->values();

        /*
        |--------------------------------------------------------------------------
        | AMBIL SALDO STOCK
        |--------------------------------------------------------------------------
        |
        | Stock Balance merupakan sumber saldo aktual
        | gudang, bukan hasil pengurangan histori kontrak.
        |
        |--------------------------------------------------------------------------
        */

        $stockBalances = collect();

        if (
            $productIds->isNotEmpty()
            && $warehouseIds->isNotEmpty()
        ) {

            $stockBalances = DB::table('stock_balances')

                ->whereIn(
                    'product_id',
                    $productIds
                )

                ->whereIn(
                    'warehouse_id',
                    $warehouseIds
                )

                ->get([

                    'product_id',

                    'warehouse_id',

                    'quantity',

                ]);
        }

        /*
        |--------------------------------------------------------------------------
        | KELOMPOKKAN SALDO BERDASARKAN PRODUK DAN GUDANG
        |--------------------------------------------------------------------------
        */

        $balancesByProduct = $stockBalances

            ->groupBy('product_id')

            ->map(
                fn ($rows) =>
                    $rows->keyBy('warehouse_id')
            );

        /*
        |--------------------------------------------------------------------------
        | AMBIL OUTSTANDING PARTS KONTRAK
        |--------------------------------------------------------------------------
        |
        | Outstanding Normal dan Outstanding lama
        | tanpa relasi kontrak tidak termasuk.
        |
        |--------------------------------------------------------------------------
        */

        $outstandingParts = OutstandingPart::query()

            ->whereIn(

                'consignment_contract_item_id',

                $contractItemIds

            )

            ->where(

                'supply_type',

                'CONSIGNMENT'

            )

            ->with([

                'creator',

                'contractItem',

            ])

            ->orderByDesc('request_date')

            ->orderByDesc('id')

            ->get();

        /*
        |--------------------------------------------------------------------------
        | KELOMPOKKAN OUTSTANDING BERDASARKAN ITEM KONTRAK
        |--------------------------------------------------------------------------
        */

        $outstandingByItem = $outstandingParts

            ->groupBy(
                'consignment_contract_item_id'
            );

        /*
        |--------------------------------------------------------------------------
        | VALIDASI KETERSEDIAAN CUSTOMER
        |--------------------------------------------------------------------------
        */

        $customerAvailable =

            $contract->customer

            && !$contract->customer->trashed()

            && $contract->customer->is_active

            && $contract->customer->is_customer;

        /*
        |--------------------------------------------------------------------------
        | VALIDASI STATUS DAN TANGGAL KONTRAK
        |--------------------------------------------------------------------------
        */

        $contractAvailable =

            $contract->isActive()

            && $contract->contract_date->toDateString()
                <= now()->toDateString()

            && $customerAvailable;

        /*
        |--------------------------------------------------------------------------
        | PERMISSION PENGGUNA
        |--------------------------------------------------------------------------
        */

        $user = auth()->user();

        $canCreateLabel =

            $user

            && $user->canAccess('labels.create');

        $canManageInventory =

            $user

            && $user->canAccess('inventory.manage');

        /*
        |--------------------------------------------------------------------------
        | RINGKASAN PER ITEM KONTRAK
        |--------------------------------------------------------------------------
        */

        $contractItemSummaries = [];

        foreach ($contract->items as $item) {

            /*
            |--------------------------------------------------------------------------
            | DATA SALDO PRODUK
            |--------------------------------------------------------------------------
            */

            $productBalances = $balancesByProduct

                ->get(
                    $item->product_id,
                    collect()
                );

            /*
            |--------------------------------------------------------------------------
            | QUANTITY HISTORI KONTRAK
            |--------------------------------------------------------------------------
            */

            $requiredQuantity =
                $this->quantityToInteger(
                    $item->required_quantity
                );

            $shippedQuantity = 0;

            foreach ($item->shipments as $shipment) {

                $shippedQuantity +=
                    $this->quantityToInteger(
                        $shipment->quantity
                    );
            }

            $usedQuantity = 0;

            foreach ($item->usageItems as $usageItem) {

                $usedQuantity +=
                    $this->quantityToInteger(
                        $usageItem->quantity
                    );
            }

            /*
            |--------------------------------------------------------------------------
            | SALDO CUSTOMER AKTUAL
            |--------------------------------------------------------------------------
            |
            | Saldo ini berasal dari Stock Balance.
            |
            | Dapat mencakup stok customer yang sudah
            | tersedia sebelum kontrak dibuat.
            |
            |--------------------------------------------------------------------------
            */

            $customerStock = 0;

            $activeCustomerStock = 0;

            $customerWarehouseStocks = [];

            foreach (
                $customerWarehouses as $warehouse
            ) {

                $balance = $productBalances

                    ->get($warehouse->id);

                $quantity = $this->quantityToInteger(

                    $balance?->quantity ?? 0

                );

                $customerStock += $quantity;

                if ($warehouse->is_active) {

                    $activeCustomerStock +=
                        max(0, $quantity);
                }

                $customerWarehouseStocks[] = [

                    'warehouse_id' =>
                        $warehouse->id,

                    'warehouse_code' =>
                        $warehouse->code,

                    'warehouse_name' =>
                        $warehouse->name,

                    'is_active' =>
                        (bool) $warehouse->is_active,

                    'quantity' =>
                        $quantity / 10000,

                ];
            }

            /*
            |--------------------------------------------------------------------------
            | STOK CONSIGNMENT WAF YANG TERSEDIA
            |--------------------------------------------------------------------------
            |
            | Hanya saldo positif gudang WAF aktif
            | yang dihitung sebagai stok tersedia.
            |
            |--------------------------------------------------------------------------
            */

            $wafStockAvailable = 0;

            $wafWarehouseStocks = [];

            foreach ($wafWarehouses as $warehouse) {

                $balance = $productBalances

                    ->get($warehouse->id);

                $quantity = $this->quantityToInteger(

                    $balance?->quantity ?? 0

                );

                $wafStockAvailable +=
                    max(0, $quantity);

                $wafWarehouseStocks[] = [

                    'warehouse_id' =>
                        $warehouse->id,

                    'warehouse_code' =>
                        $warehouse->code,

                    'warehouse_name' =>
                        $warehouse->name,

                    'quantity' =>
                        $quantity / 10000,

                    'available_quantity' =>
                        max(0, $quantity) / 10000,

                ];
            }

            /*
            |--------------------------------------------------------------------------
            | OUTSTANDING BERDASARKAN ITEM KONTRAK
            |--------------------------------------------------------------------------
            */

            $itemOutstandingParts = $outstandingByItem

                ->get(
                    $item->id,
                    collect()
                );

            $outstandingRequested = 0;

            $outstandingSupplied = 0;

            $outstandingRemaining = 0;

            $openOutstandingCount = 0;

            foreach (
                $itemOutstandingParts as $outstandingPart
            ) {

                $requested =
                    $this->quantityToInteger(
                        $outstandingPart->requested_quantity
                    );

                $supplied =
                    $this->quantityToInteger(
                        $outstandingPart->supplied_quantity
                    );

                $remaining = max(

                    0,

                    $requested - $supplied

                );

                $outstandingRequested += $requested;

                $outstandingSupplied += $supplied;

                $outstandingRemaining += $remaining;

                if ($remaining > 0) {

                    $openOutstandingCount++;
                }
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDASI PRODUK
            |--------------------------------------------------------------------------
            */

            $productAvailable =

                $item->product

                && !$item->product->trashed()

                && $item->product->is_active

                && $item->product->track_inventory;

            /*
            |--------------------------------------------------------------------------
            | VALIDASI SATUAN
            |--------------------------------------------------------------------------
            */

            $contractUnit = trim(
                (string) $item->unit
            );

            $productUnit = trim(
                (string) $item->product?->uom
            );

            $unitMatches =

                $contractUnit === ''

                || strcasecmp(
                    $contractUnit,
                    $productUnit
                ) === 0;

            /*
            |--------------------------------------------------------------------------
            | CEK KETERSEDIAAN GUDANG CUSTOMER
            |--------------------------------------------------------------------------
            */

            $hasActiveCustomerWarehouse =
                $customerWarehouses->contains(

                    fn ($warehouse) =>
                        (bool) $warehouse->is_active

                );

            /*
            |--------------------------------------------------------------------------
            | KETERSEDIAAN PENGIRIMAN ULANG
            |--------------------------------------------------------------------------
            */

            $canShip =

                $contractAvailable

                && $productAvailable

                && $unitMatches

                && $canCreateLabel

                && $hasActiveCustomerWarehouse

                && $wafStockAvailable > 0;

            /*
            |--------------------------------------------------------------------------
            | KETERSEDIAAN PEMBUATAN OUTSTANDING
            |--------------------------------------------------------------------------
            |
            | Tetap diperbolehkan membuka form
            | apabila stok WAF masih tersedia sebagian.
            |
            | Kekurangan aktual dihitung setelah user
            | memasukkan kebutuhan pengiriman.
            |
            |--------------------------------------------------------------------------
            */

            $canCreateOutstanding =

                $contractAvailable

                && $productAvailable

                && $unitMatches

                && $canManageInventory;

            /*
            |--------------------------------------------------------------------------
            | STATUS KETERSEDIAAN STOCK
            |--------------------------------------------------------------------------
            */

            if (!$contractAvailable) {

                $stockStatus = 'CONTRACT_UNAVAILABLE';

                $stockStatusLabel =
                    'Kontrak Tidak Tersedia';

            } elseif (!$productAvailable) {

                $stockStatus = 'PRODUCT_UNAVAILABLE';

                $stockStatusLabel =
                    'Produk Tidak Aktif';

            } elseif (!$unitMatches) {

                $stockStatus = 'UNIT_MISMATCH';

                $stockStatusLabel =
                    'Satuan Produk Tidak Sesuai';

            } elseif (!$hasActiveCustomerWarehouse) {

                $stockStatus = 'NO_CUSTOMER_WAREHOUSE';

                $stockStatusLabel =
                    'Gudang Customer Belum Aktif';

            } elseif (
                $activeCustomerStock <= 0
                && $wafStockAvailable <= 0
            ) {

                $stockStatus = 'OUT_OF_STOCK';

                $stockStatusLabel =
                    'Stok Customer dan WAF Habis';

            } elseif (
                $activeCustomerStock <= 0
                && $wafStockAvailable > 0
            ) {

                $stockStatus = 'REPLENISHMENT_AVAILABLE';

                $stockStatusLabel =
                    'Customer Habis - WAF Tersedia';

            } elseif ($wafStockAvailable <= 0) {

                $stockStatus = 'WAF_OUT_OF_STOCK';

                $stockStatusLabel =
                    'Stok WAF Habis';

            } else {

                $stockStatus = 'AVAILABLE';

                $stockStatusLabel =
                    'Stok Tersedia';
            }

            /*
            |--------------------------------------------------------------------------
            | SUSUN RINGKASAN ITEM
            |--------------------------------------------------------------------------
            */

            $contractItemSummaries[$item->id] = [

                'contract_item_id' =>
                    $item->id,

                'product_id' =>
                    $item->product_id,

                'part_number' =>
                    $item->part_number,

                'part_name' =>
                    $item->part_name,

                'unit' =>
                    $contractUnit
                        ?: $productUnit
                        ?: 'PCS',

                'required_quantity' =>
                    $requiredQuantity / 10000,

                'shipped_quantity' =>
                    $shippedQuantity / 10000,

                'used_quantity' =>
                    $usedQuantity / 10000,

                /*
                |--------------------------------------------------------------------------
                | HISTORI BERSIH KONTRAK
                |--------------------------------------------------------------------------
                |
                | Bukan saldo aktual gudang.
                |
                | Dapat berbeda akibat stock lama,
                | return dan penyesuaian stock.
                |
                */

                'net_contract_quantity' =>
                    (
                        $shippedQuantity
                            - $usedQuantity
                    ) / 10000,

                /*
                |--------------------------------------------------------------------------
                | SALDO CUSTOMER
                |--------------------------------------------------------------------------
                */

                'customer_stock' =>
                    $customerStock / 10000,

                'active_customer_stock' =>
                    $activeCustomerStock / 10000,

                /*
                |--------------------------------------------------------------------------
                | KETERSEDIAAN WAF
                |--------------------------------------------------------------------------
                */

                'waf_stock_available' =>
                    $wafStockAvailable / 10000,

                /*
                |--------------------------------------------------------------------------
                | OUTSTANDING
                |--------------------------------------------------------------------------
                */

                'outstanding_requested' =>
                    $outstandingRequested / 10000,

                'outstanding_supplied' =>
                    $outstandingSupplied / 10000,

                'outstanding_remaining' =>
                    $outstandingRemaining / 10000,

                'outstanding_count' =>
                    $itemOutstandingParts->count(),

                'open_outstanding_count' =>
                    $openOutstandingCount,

                /*
                |--------------------------------------------------------------------------
                | RINCIAN GUDANG
                |--------------------------------------------------------------------------
                */

                'customer_warehouses' =>
                    $customerWarehouseStocks,

                'waf_warehouses' =>
                    $wafWarehouseStocks,

                /*
                |--------------------------------------------------------------------------
                | STATUS DAN AKSI
                |--------------------------------------------------------------------------
                */

                'stock_status' =>
                    $stockStatus,

                'stock_status_label' =>
                    $stockStatusLabel,

                'product_available' =>
                    (bool) $productAvailable,

                'unit_matches' =>
                    $unitMatches,

                'can_ship' =>
                    (bool) $canShip,

                'can_create_outstanding' =>
                    (bool) $canCreateOutstanding,

            ];
        }

        /*
        |--------------------------------------------------------------------------
        | RINGKASAN OUTSTANDING KONTRAK
        |--------------------------------------------------------------------------
        */

        $openOutstandingParts = $outstandingParts

            ->filter(
                fn ($part) =>

                    $this->quantityToInteger(
                        $part->requested_quantity
                    )

                    >

                    $this->quantityToInteger(
                        $part->supplied_quantity
                    )
            )

            ->values();

        /*
        |--------------------------------------------------------------------------
        | RINGKASAN ITEM CUSTOMER YANG KEHABISAN STOCK
        |--------------------------------------------------------------------------
        */

        $outOfStockItemsCount = collect(

            $contractItemSummaries

        )

            ->filter(
                fn ($summary) =>
                    $summary['customer_stock'] <= 0
            )

            ->count();

        /*
        |--------------------------------------------------------------------------
        | RINGKASAN ITEM YANG DAPAT DIKIRIM ULANG
        |--------------------------------------------------------------------------
        */

        $replenishmentAvailableCount = collect(

            $contractItemSummaries

        )

            ->filter(
                fn ($summary) =>

                    $summary['active_customer_stock'] <= 0

                    && $summary['can_ship']
            )

            ->count();

        /*
        |--------------------------------------------------------------------------
        | VIEW DETAIL KONTRAK
        |--------------------------------------------------------------------------
        */

        return view(

            'consignment-contracts.show',

            compact(

                'contract',

                'contractItemSummaries',

                'customerWarehouses',

                'wafWarehouses',

                'outstandingParts',

                'outstandingByItem',

                'openOutstandingParts',

                'outOfStockItemsCount',

                'replenishmentAvailableCount'

            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | KONVERSI QUANTITY
    |--------------------------------------------------------------------------
    |
    | Menggunakan skala empat desimal untuk menjaga
    | konsistensi perhitungan saldo inventory.
    |
    |--------------------------------------------------------------------------
    */

    private function quantityToInteger(
        mixed $quantity
    ): int {

        return (int) round(

            (float) $quantity * 10000

        );
    }

    /*
    |--------------------------------------------------------------------------
    | DOWNLOAD DOKUMEN KONTRAK
    |--------------------------------------------------------------------------
    */

    public function download(
        Request $request,
        ConsignmentContract $contract
    ): StreamedResponse {

        abort_unless(

            $request->user()->canAccess(
                'inventory.manage'
            ),

            403
        );

        $filePath =
            $contract->contract_file_path;

        abort_unless(

            is_string($filePath)

            && str_starts_with(
                $filePath,
                'consignment/contracts/'
            )

            && Storage::disk('local')->exists(
                $filePath
            ),

            404,

            'Dokumen kontrak tidak ditemukan.'
        );

        $downloadName = str_replace(
            ["\r", "\n", '/', '\\'],
            '_',
            $contract->contract_file_name
                ?: 'kontrak-consignment.pdf'
        );

        return Storage::disk('local')->download(

            $filePath,

            $downloadName,

            [
                'Content-Type' => 'application/pdf',
            ]
        );
    }
}