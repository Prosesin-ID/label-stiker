<?php

namespace App\Http\Controllers;

use App\Models\ConsignmentContract;
use App\Models\ConsignmentContractItem;
use App\Models\OutstandingPart;
use App\Models\OutstandingPartFulfillment;
use App\Models\Product;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OutstandingPartController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | DAFTAR OUTSTANDING PARTS
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $supplyType = (string) $request->query('supply_type', '');
        $status = (string) $request->query('status', '');

        $parts = OutstandingPart::query()

            ->with([
                'contractItem.contract',
            ])

            ->when($search !== '', function ($query) use ($search) {

                $query->where(function ($query) use ($search) {

                    $query
                        ->where('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_reference', 'like', "%{$search}%")
                        ->orWhere('part_number', 'like', "%{$search}%")
                        ->orWhere('part_name', 'like', "%{$search}%")

                        ->orWhereHas(
                            'contractItem.contract',
                            function ($contractQuery) use ($search) {

                                $contractQuery->where(
                                    'contract_number',
                                    'like',
                                    "%{$search}%"
                                );

                            }
                        );
                });
            })

            ->when(
                in_array($supplyType, ['NORMAL', 'CONSIGNMENT'], true),
                fn ($query) => $query->where(
                    'supply_type',
                    $supplyType
                )
            )

            ->when(
                $status === 'PENDING',
                fn ($query) => $query->where(
                    'supplied_quantity',
                    0
                )
            )

            ->when(
                $status === 'PARTIAL',
                fn ($query) => $query
                    ->where('supplied_quantity', '>', 0)
                    ->whereColumn(
                        'supplied_quantity',
                        '<',
                        'requested_quantity'
                    )
            )

            ->when(
                $status === 'COMPLETED',
                fn ($query) => $query->whereColumn(
                    'supplied_quantity',
                    '>=',
                    'requested_quantity'
                )
            )

            ->orderByDesc('request_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('outstanding-parts.index', compact(
            'parts',
            'search',
            'supplyType',
            'status'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | FORM PERMINTAAN
    |--------------------------------------------------------------------------
    |
    | Form lama tetap dapat digunakan secara normal.
    |
    | Jika dibuka melalui Detail Kontrak Consignment,
    | data kontrak dan item akan disiapkan otomatis.
    |
    |--------------------------------------------------------------------------
    */

    public function create(Request $request): View
    {
        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'sku', 'name']);

        $contractItem = null;

        $contract = null;

        $consignmentStockAvailable = 0;

        $existingOutstandingQuantity = 0;

        $wafWarehouses = collect();

        /*
        |--------------------------------------------------------------------------
        | PERMINTAAN OUTSTANDING DARI KONTRAK
        |--------------------------------------------------------------------------
        */

        if ($request->filled('consignment_contract_item_id')) {

            $validated = $request->validate([

                'consignment_contract_item_id' => [
                    'required',
                    'integer',
                    'exists:consignment_contract_items,id',
                ],

            ]);

            $contractItem = ConsignmentContractItem::query()

                ->with([
                    'contract.customer',
                    'product',
                ])

                ->findOrFail(
                    $validated['consignment_contract_item_id']
                );

            $contract = $contractItem->contract;

            abort_unless(
                $contract && $contract->isActive(),
                422,
                'Kontrak Consignment tidak aktif.'
            );

            $wafWarehouses = Warehouse::query()

                ->where('is_active', true)

                ->where(
                    'warehouse_type',
                    'consignment_waf'
                )

                ->orderBy('name')

                ->get([
                    'id',
                    'code',
                    'name',
                ]);

            $consignmentStockAvailable =
                $this->getAvailableWafStock(
                    (int) $contractItem->product_id
                ) / 10000;

            $existingOutstandingQuantity =
                $this->getOpenOutstandingQuantity(
                    (int) $contractItem->id
                ) / 10000;
        }

        return view(
            'outstanding-parts.create',
            compact(
                'products',
                'contractItem',
                'contract',
                'consignmentStockAvailable',
                'existingOutstandingQuantity',
                'wafWarehouses'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN PERMINTAAN PARTS
    |--------------------------------------------------------------------------
    */

    public function store(Request $request): RedirectResponse
    {
        /*
        |--------------------------------------------------------------------------
        | OUTSTANDING DARI KONTRAK CONSIGNMENT
        |--------------------------------------------------------------------------
        |
        | Menggunakan mekanisme khusus agar data customer,
        | produk dan kekurangan stok berasal dari database.
        |
        |--------------------------------------------------------------------------
        */

        if ($request->filled('consignment_contract_item_id')) {

            return $this->storeConsignmentOutstanding(
                $request
            );
        }

        /*
        |--------------------------------------------------------------------------
        | OUTSTANDING NORMAL DAN MEKANISME LAMA
        |--------------------------------------------------------------------------
        */

        $data = $request->validate([
            'request_date' => [
                'required',
                'date',
            ],

            'customer_name' => [
                'required',
                'string',
                'max:200',
            ],

            'customer_reference' => [
                'nullable',
                'string',
                'max:100',
            ],

            'supply_type' => [
                'required',
                Rule::in([
                    'NORMAL',
                    'CONSIGNMENT',
                ]),
            ],

            'product_id' => [
                'nullable',
                'integer',
                Rule::exists('products', 'id')
                    ->where('is_active', true),
            ],

            'part_number' => [
                'required_without:product_id',
                'nullable',
                'string',
                'max:100',
            ],

            'part_name' => [
                'required_without:product_id',
                'nullable',
                'string',
                'max:255',
            ],

            'requested_quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:9999999999',
                'decimal:0,4',
            ],

            'due_date' => [
                'nullable',
                'date',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ]);

        $product = !empty($data['product_id'])
            ? Product::query()
                ->where('is_active', true)
                ->findOrFail($data['product_id'])
            : null;

        $partNumber = $product?->sku
            ?? trim((string) ($data['part_number'] ?? ''));

        $partName = $product?->name
            ?? trim((string) ($data['part_name'] ?? ''));

        if ($partNumber === '' || $partName === '') {
            throw ValidationException::withMessages([
                'part_number' =>
                    'Kode part dan nama part wajib tersedia.',
            ]);
        }

        $part = OutstandingPart::create([
            'request_date' => $data['request_date'],

            'customer_name' => trim(
                $data['customer_name']
            ),

            'customer_reference' =>
                $data['customer_reference'] ?? null,

            'supply_type' => $data['supply_type'],

            'product_id' => $product?->id,

            'part_number' => $partNumber,

            'part_name' => $partName,

            'requested_quantity' =>
                $data['requested_quantity'],

            'supplied_quantity' => 0,

            'due_date' => $data['due_date'] ?? null,

            'notes' => $data['notes'] ?? null,

            'created_by' => auth()->id(),
        ]);

        return redirect()
            ->route('outstanding-parts.show', $part)
            ->with(
                'success',
                "Permintaan #{$part->id} berhasil dicatat."
            );
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN OUTSTANDING KHUSUS CONSIGNMENT
    |--------------------------------------------------------------------------
    |
    | Outstanding dihitung dari:
    |
    | Qty pengiriman yang dibutuhkan
    | dikurangi stok WAF yang tersedia
    | dikurangi outstanding yang masih terbuka.
    |
    | Tidak melakukan Stock In atau Stock Out.
    |
    |--------------------------------------------------------------------------
    */

    private function storeConsignmentOutstanding(
        Request $request
    ): RedirectResponse {

        $data = $request->validate([

            'consignment_contract_item_id' => [
                'required',
                'integer',
                'exists:consignment_contract_items,id',
            ],

            'request_date' => [
                'required',
                'date',
                'before_or_equal:today',
            ],

            'required_shipment_quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:99999999',
                'decimal:0,4',
            ],

            'due_date' => [
                'nullable',
                'date',
                'after_or_equal:request_date',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'confirmed' => [
                'accepted',
            ],

        ], [

            'required_shipment_quantity.required' =>
                'Masukkan Qty pengiriman yang dibutuhkan.',

            'required_shipment_quantity.gt' =>
                'Qty pengiriman harus lebih dari nol.',

            'required_shipment_quantity.decimal' =>
                'Qty maksimal memiliki 4 angka desimal.',

            'confirmed.accepted' =>
                'Konfirmasi pencatatan Outstanding Parts terlebih dahulu.',

        ]);

        $part = DB::transaction(function () use ($data) {

            /*
            |--------------------------------------------------------------------------
            | AMBIL ITEM DAN KUNCI KONTRAK
            |--------------------------------------------------------------------------
            */

            $selectedItem = ConsignmentContractItem::query()

                ->findOrFail(
                    $data['consignment_contract_item_id']
                );

            $contract = ConsignmentContract::query()

                ->whereKey(
                    $selectedItem->consignment_contract_id
                )

                ->lockForUpdate()

                ->firstOrFail();

            if (!$contract->isActive()) {

                throw ValidationException::withMessages([

                    'consignment_contract_item_id' =>
                        'Kontrak Consignment sudah tidak aktif.',

                ]);
            }

            if (
                \Illuminate\Support\Carbon::parse(
                    $data['request_date']
                )->toDateString()
                < $contract->contract_date->toDateString()
            ) {

                throw ValidationException::withMessages([

                    'request_date' =>
                        'Tanggal permintaan tidak boleh sebelum tanggal kontrak.',

                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | KUNCI ITEM KONTRAK
            |--------------------------------------------------------------------------
            */

            $contractItem = ConsignmentContractItem::query()

                ->where(
                    'consignment_contract_id',
                    $contract->id
                )

                ->whereKey($selectedItem->id)

                ->lockForUpdate()

                ->firstOrFail();

            /*
            |--------------------------------------------------------------------------
            | VALIDASI CUSTOMER
            |--------------------------------------------------------------------------
            */

            $customer = $contract->customer;

            if (
                !$customer
                || $customer->trashed()
                || !$customer->is_active
                || !$customer->is_customer
            ) {

                throw ValidationException::withMessages([

                    'consignment_contract_item_id' =>
                        'Customer pada kontrak sudah tidak aktif.',

                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDASI PRODUK
            |--------------------------------------------------------------------------
            */

            $product = Product::query()

                ->where('is_active', true)

                ->where('track_inventory', true)

                ->find($contractItem->product_id);

            if (!$product) {

                throw ValidationException::withMessages([

                    'consignment_contract_item_id' =>
                        'Produk tidak aktif atau tidak tercatat sebagai inventory.',

                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | HITUNG KEBUTUHAN PENGIRIMAN
            |--------------------------------------------------------------------------
            */

            $requiredQuantity = $this->quantityToInteger(
                $data['required_shipment_quantity']
            );

            /*
            |--------------------------------------------------------------------------
            | AMBIL SALDO GUDANG CONSIGNMENT WAF
            |--------------------------------------------------------------------------
            |
            | Gudang Normal dan gudang customer tidak
            | dimasukkan ke dalam stok WAF yang tersedia.
            |
            |--------------------------------------------------------------------------
            */

            $availableQuantity =
                $this->getAvailableWafStock(
                    (int) $product->id,
                    true
                );

            /*
            |--------------------------------------------------------------------------
            | HITUNG KEKURANGAN STOK
            |--------------------------------------------------------------------------
            */

            $shortageQuantity = max(
                0,
                $requiredQuantity - $availableQuantity
            );

            if ($shortageQuantity <= 0) {

                throw ValidationException::withMessages([

                    'required_shipment_quantity' =>

                        'Stok Consignment WAF masih mencukupi. '

                        . 'Silakan lakukan pengiriman melalui '

                        . 'Label Barcode tanpa membuat Outstanding Parts.',

                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | CEK OUTSTANDING YANG MASIH TERBUKA
            |--------------------------------------------------------------------------
            */

            $existingOutstanding =
                $this->getOpenOutstandingQuantity(
                    (int) $contractItem->id,
                    true
                );

            /*
            |--------------------------------------------------------------------------
            | CEGAH KEKURANGAN YANG SAMA DICATAT DUA KALI
            |--------------------------------------------------------------------------
            */

            $newOutstandingQuantity = max(

                0,

                $shortageQuantity
                    - $existingOutstanding

            );

            if ($newOutstandingQuantity <= 0) {

                throw ValidationException::withMessages([

                    'required_shipment_quantity' =>

                        'Kekurangan barang ini sudah tercatat '

                        . 'dalam Outstanding Parts yang masih terbuka.',

                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDASI IDENTITAS PART
            |--------------------------------------------------------------------------
            */

            $partNumber = trim(
                (string) $contractItem->part_number
            );

            $partName = trim(
                (string) $contractItem->part_name
            );

            if (
                $partNumber === ''
                || $partName === ''
                || mb_strlen($partNumber) > 100
                || mb_strlen($partName) > 255
            ) {

                throw ValidationException::withMessages([

                    'consignment_contract_item_id' =>

                        'Kode atau nama part pada kontrak '

                        . 'tidak sesuai dengan format Outstanding Parts.',

                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | SNAPSHOT INFORMASI OUTSTANDING
            |--------------------------------------------------------------------------
            */

            $unit = $contractItem->unit
                ?: $product->uom
                ?: 'PCS';

            $systemNotes =

                'Outstanding dari Kontrak Consignment: '

                . $contract->contract_number

                . "\n"

                . 'Qty pengiriman dibutuhkan: '

                . $this->formatQuantity(
                    $requiredQuantity / 10000
                )

                . ' '

                . $unit

                . "\n"

                . 'Stok Consignment WAF tersedia: '

                . $this->formatQuantity(
                    $availableQuantity / 10000
                )

                . ' '

                . $unit

                . "\n"

                . 'Total kekurangan: '

                . $this->formatQuantity(
                    $shortageQuantity / 10000
                )

                . ' '

                . $unit

                . "\n"

                . 'Outstanding sebelumnya: '

                . $this->formatQuantity(
                    $existingOutstanding / 10000
                )

                . ' '

                . $unit

                . "\n"

                . 'Outstanding baru: '

                . $this->formatQuantity(
                    $newOutstandingQuantity / 10000
                )

                . ' '

                . $unit;

            $userNotes = trim(
                (string) ($data['notes'] ?? '')
            );

            if ($userNotes !== '') {

                $systemNotes .=

                    "\n\nCatatan tambahan:\n"

                    . $userNotes;
            }

            /*
            |--------------------------------------------------------------------------
            | SIMPAN OUTSTANDING PARTS
            |--------------------------------------------------------------------------
            |
            | Identitas customer dan produk tidak diambil
            | dari input bebas pada browser.
            |
            |--------------------------------------------------------------------------
            */

            return OutstandingPart::create([

                'consignment_contract_item_id' =>
                    $contractItem->id,

                'request_date' =>
                    $data['request_date'],

                'customer_name' =>
                    mb_substr(
                        trim((string) $customer->name),
                        0,
                        200
                    ),

                'customer_reference' =>
                    mb_substr(
                        $contract->contract_number,
                        0,
                        100
                    ),

                'supply_type' =>
                    'CONSIGNMENT',

                'product_id' =>
                    $product->id,

                'part_number' =>
                    $partNumber,

                'part_name' =>
                    $partName,

                'requested_quantity' =>
                    number_format(
                        $newOutstandingQuantity / 10000,
                        4,
                        '.',
                        ''
                    ),

                'supplied_quantity' =>
                    0,

                'due_date' =>
                    $data['due_date'] ?? null,

                'notes' =>
                    $systemNotes,

                'created_by' =>
                    auth()->id(),

            ]);

        }, 3);

        return redirect()

            ->route(
                'outstanding-parts.show',
                $part
            )

            ->with(

                'success',

                'Outstanding Parts Consignment berhasil dicatat. '

                . 'Kekurangan barang: '

                . $this->formatQuantity(
                    (float) $part->requested_quantity
                )

                . '. Saldo stok tidak berubah.'

            );
    }

    /*
    |--------------------------------------------------------------------------
    | AMBIL STOK CONSIGNMENT WAF
    |--------------------------------------------------------------------------
    |
    | Hanya menghitung gudang Consignment WAF aktif.
    |
    | Saldo negatif tidak dianggap sebagai stok tersedia.
    |
    | Quantity dikonversi ke integer dengan presisi
    | empat angka desimal.
    |
    |--------------------------------------------------------------------------
    */

    private function getAvailableWafStock(
        int $productId,
        bool $lock = false
    ): int {

        $warehouseIds = Warehouse::query()

            ->where('is_active', true)

            ->where(
                'warehouse_type',
                'consignment_waf'
            )

            ->orderBy('id')

            ->pluck('id');

        if ($warehouseIds->isEmpty()) {

            return 0;
        }

        $query = DB::table('stock_balances')

            ->where(
                'product_id',
                $productId
            )

            ->whereIn(
                'warehouse_id',
                $warehouseIds
            )

            ->orderBy('warehouse_id');

        if ($lock) {

            $query->lockForUpdate();
        }

        $balances = $query->get([
            'warehouse_id',
            'quantity',
        ]);

        $total = 0;

        foreach ($balances as $balance) {

            $total += max(

                0,

                $this->quantityToInteger(
                    $balance->quantity
                )

            );
        }

        return $total;
    }

    /*
    |--------------------------------------------------------------------------
    | HITUNG OUTSTANDING YANG MASIH TERBUKA
    |--------------------------------------------------------------------------
    |
    | Outstanding yang sudah Completed tidak dihitung.
    |
    | Outstanding Partial hanya dihitung berdasarkan
    | sisa Qty yang belum dipenuhi.
    |
    |--------------------------------------------------------------------------
    */

    private function getOpenOutstandingQuantity(
        int $contractItemId,
        bool $lock = false
    ): int {

        $query = OutstandingPart::query()

            ->where(
                'consignment_contract_item_id',
                $contractItemId
            )

            ->where(
                'supply_type',
                'CONSIGNMENT'
            )

            ->whereColumn(

                'supplied_quantity',

                '<',

                'requested_quantity'

            )

            ->orderBy('id');

        if ($lock) {

            $query->lockForUpdate();
        }

        $parts = $query->get([

            'id',

            'requested_quantity',

            'supplied_quantity',

        ]);

        $total = 0;

        foreach ($parts as $part) {

            $requested =
                $this->quantityToInteger(
                    $part->requested_quantity
                );

            $supplied =
                $this->quantityToInteger(
                    $part->supplied_quantity
                );

            $total += max(
                0,
                $requested - $supplied
            );
        }

        return $total;
    }

    /*
    |--------------------------------------------------------------------------
    | DETAIL & HISTORI PARTS
    |--------------------------------------------------------------------------
    */

    public function show(OutstandingPart $outstandingPart): View
    {
        $outstandingPart->load([
            'product',
            'creator',
            'contractItem.contract.customer',
        ]);

        $fulfillments = OutstandingPartFulfillment::query()
            ->with('creator')
            ->where(
                'outstanding_part_id',
                $outstandingPart->id
            )
            ->orderByDesc('supply_date')
            ->orderByDesc('id')
            ->get();

        return view('outstanding-parts.show', [
            'part' => $outstandingPart,
            'fulfillments' => $fulfillments,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | CATAT SUPPLY PARSIAL
    |--------------------------------------------------------------------------
    */

    public function storeFulfillment(
        Request $request,
        OutstandingPart $outstandingPart
    ): RedirectResponse {
        $data = $request->validate([
            'supply_date' => [
                'required',
                'date',
            ],

            'quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:9999999999',
                'decimal:0,4',
            ],

            'reference_number' => [
                'required',
                'string',
                'max:100',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ]);

        DB::transaction(function () use (
            $data,
            $outstandingPart
        ) {
            $part = OutstandingPart::query()
                ->lockForUpdate()
                ->findOrFail($outstandingPart->id);

            /*
            |--------------------------------------------------------------------------
            | PENGAMAN OUTSTANDING KONTRAK CONSIGNMENT
            |--------------------------------------------------------------------------
            |
            | Pemenuhan Outstanding yang terhubung dengan
            | kontrak harus berasal dari pengiriman barang.
            |
            | Outstanding lama dan Normal tetap menggunakan
            | mekanisme pencatatan manual sebelumnya.
            |
            |--------------------------------------------------------------------------
            */

            if ($part->consignment_contract_item_id !== null) {

                throw ValidationException::withMessages([

                    'quantity' =>

                        'Outstanding yang terhubung dengan kontrak '

                        . 'Consignment harus dipenuhi melalui '

                        . 'pengiriman Label Barcode yang sesuai.',

                ]);
            }

            // Simpan presisi sampai 4 angka desimal.
            $requested = (int) round(
                (float) $part->requested_quantity * 10000
            );

            $supplied = (int) round(
                (float) $part->supplied_quantity * 10000
            );

            $incoming = (int) round(
                (float) $data['quantity'] * 10000
            );

            $remaining = $requested - $supplied;

            // Cegah Qty melebihi sisa outstanding.
            if ($remaining <= 0 || $incoming > $remaining) {
                throw ValidationException::withMessages([
                    'quantity' =>
                        'Qty suplai melebihi sisa outstanding atau permintaan sudah selesai.',
                ]);
            }

            // Simpan histori setiap pemenuhan.
            OutstandingPartFulfillment::create([
                'outstanding_part_id' => $part->id,

                'supply_date' => $data['supply_date'],

                'quantity' => number_format(
                    $incoming / 10000,
                    4,
                    '.',
                    ''
                ),

                'reference_number' => trim(
                    $data['reference_number']
                ),

                'notes' => $data['notes'] ?? null,

                'created_by' => auth()->id(),
            ]);

            // Update total barang yang sudah disuplai.
            $part->update([
                'supplied_quantity' => number_format(
                    ($supplied + $incoming) / 10000,
                    4,
                    '.',
                    ''
                ),
            ]);
        });

        return redirect()
            ->route('outstanding-parts.show', $outstandingPart)
            ->with(
                'success',
                'Pemenuhan parts berhasil dicatat dalam histori.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | KONVERSI QUANTITY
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
    | FORMAT QUANTITY
    |--------------------------------------------------------------------------
    */

    private function formatQuantity(
        float $quantity
    ): string {

        return rtrim(

            rtrim(

                number_format(
                    $quantity,
                    4,
                    ',',
                    '.'
                ),

                '0'

            ),

            ','

        );
    }
}