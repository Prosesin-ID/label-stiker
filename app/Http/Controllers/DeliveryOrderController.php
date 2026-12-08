<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDeliveryOrderRequest;
use App\Models\AppSetting;
use App\Models\BusinessPartner;
use App\Models\ConsignmentShipment;
use App\Models\DeliveryOrder;
use App\Models\Expedition;
use App\Models\Product;
use App\Models\Warehouse;
use App\Services\LabelBrandingService;
use App\Services\NumberSequenceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DeliveryOrderController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | DAFTAR DELIVERY ORDER
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): View
    {
        $search = $request->string('search')
            ->trim()
            ->toString();

        $deliveryOrders = DeliveryOrder::query()
            ->with([
                'toPartner',
                'shipToPartner',
                'warehouse',
                'destinationWarehouse',
                'expedition',
            ])
            ->withCount('items')
            ->when($search, function ($query) use ($search) {

                $query->where(function ($query) use ($search) {

                    $query->where(
                        'number',
                        'like',
                        "%{$search}%"
                    )
                        ->orWhere(
                            'purchase_order_no',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'to_company',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'ship_to_company',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'do_type',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'expedition_name',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'ship_via',
                            'like',
                            "%{$search}%"
                        );
                });
            })
            ->latest('delivery_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view(
            'delivery-orders.index',
            compact('deliveryOrders', 'search')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | FORM DELIVERY ORDER BARU
    |--------------------------------------------------------------------------
    */

    public function create(): View
    {
        return $this->formView(
            new DeliveryOrder([
                'delivery_date' => now()->toDateString(),
                'do_type' => DeliveryOrder::TYPE_NORMAL,
            ])
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN DELIVERY ORDER
    |--------------------------------------------------------------------------
    |
    | Delivery Order hanya mencatat dokumen pengiriman.
    | Tidak melakukan pengurangan atau perpindahan stok.
    |
    | Histori pengiriman Consignment yang dipilih akan
    | dihubungkan dengan Delivery Order.
    |
    */

    public function store(
        StoreDeliveryOrderRequest $request,
        NumberSequenceService $numbers
    ): RedirectResponse {

        abort_if(
            $request->input('action') === 'print'
            && ! $request->user()->canAccess('delivery_orders.print'),
            403
        );

        $shipmentIds = $this->validateShipmentSelection(
            $request
        );

        $deliveryOrder = DB::transaction(
            function () use (
                $request,
                $numbers,
                $shipmentIds
            ) {

                $data = $request->validated();

                $partners = $this->customers(
                    $data['to_partner_id'],
                    $data['ship_to_partner_id']
                );

                $this->validateWarehouses($data);

                /*
                |--------------------------------------------------------------------------
                | VALIDASI DAN SNAPSHOT EKSPEDISI
                |--------------------------------------------------------------------------
                */

                $data = $this->resolveExpeditionData($data);

                $deliveryDate = Carbon::parse(
                    $data['delivery_date']
                );

                $to = $partners->get(
                    (int) $data['to_partner_id']
                );

                $shipTo = $partners->get(
                    (int) $data['ship_to_partner_id']
                );

                $number = $numbers->next(
                    'delivery_order',
                    'DO.',
                    $deliveryDate->format('Y.m'),
                    3,
                    '.'
                );

                $deliveryOrder = DeliveryOrder::create(
                    $this->orderData(
                        $data,
                        $to,
                        $shipTo,
                        $number,
                        $request->user()->id
                    )
                );

                $this->syncItems(
                    $deliveryOrder,
                    $data['items']
                );

                /*
                |--------------------------------------------------------------------------
                | HUBUNGKAN HISTORI PENGIRIMAN CONSIGNMENT
                |--------------------------------------------------------------------------
                |
                | Tidak melakukan transaksi Stock In
                | atau Stock Out tambahan.
                |
                */

                $this->syncConsignmentShipments(
                    $deliveryOrder,
                    $data,
                    $shipmentIds
                );

                return $deliveryOrder;
            },
            3
        );

        return redirect()
            ->route(
                $request->input('action') === 'print'
                    ? 'delivery-orders.pdf'
                    : 'delivery-orders.show',
                $deliveryOrder
            )
            ->with(
                'success',
                'Delivery Order berhasil dibuat.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | DETAIL DELIVERY ORDER
    |--------------------------------------------------------------------------
    */

    public function show(
        DeliveryOrder $deliveryOrder
    ): View {

        return view(
            'delivery-orders.show',
            $this->documentData($deliveryOrder)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | EDIT DELIVERY ORDER
    |--------------------------------------------------------------------------
    */

    public function edit(
        DeliveryOrder $deliveryOrder
    ): View {

        $deliveryOrder->load([
            'items',
            'expedition',
        ]);

        return $this->formView($deliveryOrder);
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE DELIVERY ORDER
    |--------------------------------------------------------------------------
    |
    | Nomor DO dan UUID tetap dipertahankan.
    | Tidak melakukan transaksi stok.
    |
    */

    public function update(
        StoreDeliveryOrderRequest $request,
        DeliveryOrder $deliveryOrder
    ): RedirectResponse {

        abort_if(
            $request->input('action') === 'print'
            && ! $request->user()->canAccess('delivery_orders.print'),
            403
        );

        $shipmentIds = $this->validateShipmentSelection(
            $request
        );

        DB::transaction(
            function () use (
                $request,
                $deliveryOrder,
                $shipmentIds
            ) {

                $data = $request->validated();

                $deliveryOrder = DeliveryOrder::query()
                    ->whereKey($deliveryOrder->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $partners = $this->customers(
                    $data['to_partner_id'],
                    $data['ship_to_partner_id']
                );

                $this->validateWarehouses($data);

                /*
                |--------------------------------------------------------------------------
                | PERTAHANKAN HISTORI EKSPEDISI
                |--------------------------------------------------------------------------
                */

                $data = $this->resolveExpeditionData(
                    $data,
                    $deliveryOrder
                );

                $to = $partners->get(
                    (int) $data['to_partner_id']
                );

                $shipTo = $partners->get(
                    (int) $data['ship_to_partner_id']
                );

                /*
                |--------------------------------------------------------------------------
                | PERTAHANKAN HISTORI PENGIRIMAN LAMA
                |--------------------------------------------------------------------------
                |
                | Apabila form lama belum mengirim field
                | consignment_shipments_present, histori
                | pengiriman yang sudah terhubung tidak
                | dilepas secara otomatis.
                |
                */

                $selectedShipmentIds = $shipmentIds;

                if (
                    ! $request->boolean(
                        'consignment_shipments_present'
                    )
                ) {

                    $selectedShipmentIds =
                        ConsignmentShipment::query()

                            ->where(
                                'delivery_order_id',
                                $deliveryOrder->id
                            )

                            ->orderBy('id')

                            ->pluck('id')

                            ->map(
                                fn ($id) => (int) $id
                            )

                            ->all();
                }

                /*
                |--------------------------------------------------------------------------
                | VALIDASI DAN UPDATE HISTORI PENGIRIMAN
                |--------------------------------------------------------------------------
                */

                $this->syncConsignmentShipments(
                    $deliveryOrder,
                    $data,
                    $selectedShipmentIds
                );

                $deliveryOrder->update(
                    $this->orderData(
                        [
                            ...$data,
                            'uuid' => $deliveryOrder->uuid,
                        ],
                        $to,
                        $shipTo,
                        $deliveryOrder->number,
                        $deliveryOrder->created_by
                    )
                );

                $deliveryOrder->items()->delete();

                $this->syncItems(
                    $deliveryOrder,
                    $data['items']
                );
            },
            3
        );

        return redirect()
            ->route(
                $request->input('action') === 'print'
                    ? 'delivery-orders.pdf'
                    : 'delivery-orders.show',
                $deliveryOrder
            )
            ->with(
                'success',
                'Delivery Order berhasil diperbarui.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | TAMBAH CUSTOMER LANGSUNG DARI FORM DO
    |--------------------------------------------------------------------------
    */

    public function storeCustomer(
        Request $request
    ): JsonResponse {

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:160',
            ],

            'address' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:40',
            ],
        ]);

        do {

            $code = 'CUST-' . strtoupper(
                Str::random(12)
            );

        } while (
            BusinessPartner::withTrashed()
                ->where('code', $code)
                ->exists()
        );

        $customer = BusinessPartner::create([
            ...$data,

            'code' => $code,
            'is_customer' => true,
            'is_supplier' => false,
            'is_active' => true,
        ]);

        return response()->json([
            'customer' => $customer->only([
                'id',
                'code',
                'name',
                'address',
                'phone',
            ]),
        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | CETAK PDF DELIVERY ORDER
    |--------------------------------------------------------------------------
    */

    public function pdf(
        DeliveryOrder $deliveryOrder,
        LabelBrandingService $branding
    ) {

        return Pdf::loadView(
            'delivery-orders.pdf',
            $this->documentData(
                $deliveryOrder,
                $branding
            )
        )
            ->setPaper('a4', 'portrait')
            ->stream(
                $deliveryOrder->number . '.pdf'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | CETAK SHIPPING STICKER
    |--------------------------------------------------------------------------
    */

    public function shippingStickerPdf(
        DeliveryOrder $deliveryOrder,
        LabelBrandingService $branding
    ) {

        return Pdf::loadView(
            'delivery-orders.shipping-stickers',
            [
                'deliveryOrders' => collect([
                    $deliveryOrder,
                ]),

                'company' => $this->company(
                    $branding
                ),
            ]
        )
            ->setPaper([
                0,
                0,
                425.197,
                283.465,
            ])
            ->stream(
                $deliveryOrder->number
                    . '-shipping-sticker.pdf'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | BATCH DELIVERY ORDER
    |--------------------------------------------------------------------------
    */

    public function batch(
        Request $request
    ): View {

        return view(
            'delivery-orders.batch',
            [
                'deliveryOrders' =>
                    $this->batchOrders($request),
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | BATCH PDF DELIVERY ORDER
    |--------------------------------------------------------------------------
    */

    public function batchPdf(
        Request $request,
        LabelBrandingService $branding
    ) {

        $deliveryOrders = $this->batchOrders(
            $request
        );

        return Pdf::loadView(
            'delivery-orders.batch-pdf',
            [
                'deliveryOrders' => $deliveryOrders,

                'company' => $this->company(
                    $branding
                ),

                'logoDataUri' =>
                    $branding->publicLabelLogoDataUri()
                    ?: $branding->logoDataUri(),
            ]
        )
            ->setPaper('a4', 'portrait')
            ->stream(
                'delivery-orders-'
                    . now()->format('Ymd-His')
                    . '.pdf'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | BATCH SHIPPING STICKER
    |--------------------------------------------------------------------------
    */

    public function batchShippingStickerPdf(
        Request $request,
        LabelBrandingService $branding
    ) {

        return Pdf::loadView(
            'delivery-orders.shipping-stickers',
            [
                'deliveryOrders' =>
                    $this->batchOrders($request),

                'company' =>
                    $this->company($branding),
            ]
        )
            ->setPaper([
                0,
                0,
                425.197,
                283.465,
            ])
            ->stream(
                'delivery-order-shipping-stickers-'
                    . now()->format('Ymd-His')
                    . '.pdf'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | DATA FORM DELIVERY ORDER
    |--------------------------------------------------------------------------
    */

    private function formView(
        DeliveryOrder $deliveryOrder
    ): View {

        /*
        |--------------------------------------------------------------------------
        | MASTER PRODUK
        |--------------------------------------------------------------------------
        */

        $products = Product::query()
            ->with('unit')
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'unit_id',
                'sku',
                'name',
                'description',
                'customer_part_no',
                'supplier_code',
                'barcode_value',
                'uom',
            ])
            ->map(fn ($product) => [

                'id' => $product->id,

                'name' => $product->name,

                'item_name' =>
                    $product->description
                    ?: $product->name,

                'waf_part_no' =>
                    $product->barcode_value
                    ?: $product->sku,

                'customer_part_no' =>
                    $product->customer_part_no,

                'catalog_code' =>
                    $product->supplier_code,

                'unit' =>
                    $product->unit?->code
                    ?: $product->uom,
            ]);

        /*
        |--------------------------------------------------------------------------
        | MASTER CUSTOMER
        |--------------------------------------------------------------------------
        */

        $customers = BusinessPartner::query()
            ->where('is_customer', true)
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'code',
                'name',
                'address',
                'phone',
            ]);

        /*
        |--------------------------------------------------------------------------
        | GUDANG ASAL
        |--------------------------------------------------------------------------
        |
        | Gudang Normal dan Consignment WAF.
        |
        |--------------------------------------------------------------------------
        */

        $warehouses = Warehouse::query()
            ->where('is_active', true)
            ->whereIn('warehouse_type', [
                'normal',
                'consignment_waf',
            ])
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
        | GUDANG CUSTOMER TUJUAN
        |--------------------------------------------------------------------------
        */

        $consignmentCustomerWarehouses = Warehouse::query()
            ->with([
                'customer:id,code,name,address',
            ])
            ->where('is_active', true)
            ->where(
                'warehouse_type',
                'consignment_customer'
            )
            ->whereNotNull('customer_id')
            ->whereHas('customer', function ($query) {

                $query->where('is_active', true)
                    ->where('is_customer', true);
            })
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
        | MASTER EKSPEDISI
        |--------------------------------------------------------------------------
        |
        | DO baru hanya menampilkan ekspedisi aktif.
        |
        | DO lama tetap dapat menampilkan ekspedisi
        | sebelumnya meskipun sudah dinonaktifkan.
        |
        |--------------------------------------------------------------------------
        */

        $expeditions = Expedition::query()
            ->where(function ($query) use ($deliveryOrder) {

                $query->where('is_active', true);

                if (
                    $deliveryOrder->exists
                    && $deliveryOrder->expedition_id
                ) {

                    $query->orWhere(
                        'id',
                        $deliveryOrder->expedition_id
                    );
                }
            })
            ->orderByDesc('is_active')
            ->orderBy('company_name')
            ->get([
                'id',
                'company_name',
                'supports_air',
                'supports_sea',
                'supports_land',
                'is_active',
            ]);

        /*
        |--------------------------------------------------------------------------
        | KATEGORI PENGIRIMAN
        |--------------------------------------------------------------------------
        */

        $shippingCategories = [
            'UDARA' => 'Udara',
            'LAUT' => 'Laut',
            'DARAT' => 'Darat',
        ];

        /*
        |--------------------------------------------------------------------------
        | HISTORI PENGIRIMAN CONSIGNMENT
        |--------------------------------------------------------------------------
        |
        | Hanya pengiriman yang belum memiliki DO,
        | atau yang sudah terhubung dengan DO ini,
        | yang dapat ditampilkan.
        |
        | Pengiriman yang terhubung dengan DO lain
        | tidak dapat dipilih kembali.
        |
        */

        $consignmentShipments =
            ConsignmentShipment::query()

                ->with([
                    'contractItem.contract',
                    'labelPrint',
                    'sourceWarehouse',
                    'destinationWarehouse',
                ])

                ->where(
                    function ($query) use (
                        $deliveryOrder
                    ) {

                        $query->whereNull(
                            'delivery_order_id'
                        );

                        if ($deliveryOrder->exists) {

                            $query->orWhere(
                                'delivery_order_id',
                                $deliveryOrder->id
                            );
                        }
                    }
                )

                ->orderByDesc('shipment_date')

                ->orderByDesc('id')

                ->get()

                ->filter(function ($shipment) {

                    return $shipment->contractItem
                        && $shipment->contractItem->contract;

                })

                ->map(function ($shipment) {

                    $contractItem =
                        $shipment->contractItem;

                    $contract =
                        $contractItem->contract;

                    return [

                        'id' =>
                            $shipment->id,

                        'uuid' =>
                            $shipment->uuid,

                        'contract_id' =>
                            $contract->id,

                        'contract_uuid' =>
                            $contract->uuid,

                        'contract_number' =>
                            $contract->contract_number,

                        'contract_status' =>
                            $contract->status,

                        'customer_id' =>
                            $contract->customer_id,

                        'contract_item_id' =>
                            $contractItem->id,

                        'product_id' =>
                            $contractItem->product_id,

                        'part_number' =>
                            $contractItem->part_number,

                        'part_name' =>
                            $contractItem->part_name,

                        'customer_part_number' =>
                            $contractItem->customer_part_number,

                        'quantity' =>
                            (float) $shipment->quantity,

                        'unit' =>
                            $contractItem->unit,

                        'shipment_date' =>
                            $shipment->shipment_date
                                ->format('Y-m-d'),

                        'shipment_date_label' =>
                            $shipment->shipment_date
                                ->format('d/m/Y'),

                        'source_warehouse_id' =>
                            $shipment->source_warehouse_id,

                        'source_warehouse_name' =>
                            $shipment->sourceWarehouse?->name,

                        'source_warehouse_code' =>
                            $shipment->sourceWarehouse?->code,

                        'destination_warehouse_id' =>
                            $shipment->destination_warehouse_id,

                        'destination_warehouse_name' =>
                            $shipment->destinationWarehouse?->name,

                        'destination_warehouse_code' =>
                            $shipment->destinationWarehouse?->code,

                        'reference_number' =>
                            $shipment->reference_number,

                        'label_print_id' =>
                            $shipment->label_print_id,

                        'label_uuid' =>
                            $shipment->labelPrint?->uuid,

                        'delivery_order_id' =>
                            $shipment->delivery_order_id,

                    ];

                })

                ->values();

        /*
        |--------------------------------------------------------------------------
        | HISTORI YANG SUDAH DIPILIH
        |--------------------------------------------------------------------------
        */

        $selectedConsignmentShipmentIds = [];

        if ($deliveryOrder->exists) {

            $selectedConsignmentShipmentIds =
                ConsignmentShipment::query()

                    ->where(
                        'delivery_order_id',
                        $deliveryOrder->id
                    )

                    ->orderBy('id')

                    ->pluck('id')

                    ->map(
                        fn ($id) => (int) $id
                    )

                    ->all();
        }

        /*
        |--------------------------------------------------------------------------
        | TAMPILKAN FORM
        |--------------------------------------------------------------------------
        */

        return view(
            'delivery-orders.form',
            compact(
                'deliveryOrder',
                'products',
                'customers',
                'warehouses',
                'consignmentCustomerWarehouses',
                'expeditions',
                'shippingCategories',
                'consignmentShipments',
                'selectedConsignmentShipmentIds'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI INPUT HISTORI PENGIRIMAN
    |--------------------------------------------------------------------------
    |
    | Validasi tambahan dilakukan di Controller
    | agar StoreDeliveryOrderRequest sebelumnya
    | tidak perlu diubah.
    |
    */

    private function validateShipmentSelection(
        Request $request
    ): array {

        $validated = $request->validate(

            [

                'consignment_shipments_present' => [
                    'nullable',
                    'boolean',
                ],

                'consignment_shipment_ids' => [
                    'nullable',
                    'array',
                    'max:100',
                ],

                'consignment_shipment_ids.*' => [
                    'required',
                    'integer',
                    'distinct',
                    'exists:consignment_shipments,id',
                ],

            ],

            [

                'consignment_shipment_ids.array' =>
                    'Pilihan histori pengiriman tidak valid.',

                'consignment_shipment_ids.max' =>
                    'Maksimal 100 histori pengiriman dalam satu Delivery Order.',

                'consignment_shipment_ids.*.integer' =>
                    'ID histori pengiriman tidak valid.',

                'consignment_shipment_ids.*.distinct' =>
                    'Histori pengiriman tidak boleh dipilih dua kali.',

                'consignment_shipment_ids.*.exists' =>
                    'Histori pengiriman Consignment tidak ditemukan.',

            ]
        );

        return collect(

            $validated['consignment_shipment_ids']
                ?? []

        )

            ->map(
                fn ($id) => (int) $id
            )

            ->unique()

            ->sort()

            ->values()

            ->all();
    }

    /*
    |--------------------------------------------------------------------------
    | HUBUNGKAN HISTORI PENGIRIMAN KE DELIVERY ORDER
    |--------------------------------------------------------------------------
    |
    | Tidak membuat ConsignmentShipment baru.
    |
    | Tidak menambah Qty Dikirim.
    |
    | Tidak melakukan transaksi StockService.
    |
    | Hanya mengisi atau memperbarui relasi
    | delivery_order_id pada histori yang sudah ada.
    |
    */

    private function syncConsignmentShipments(
        DeliveryOrder $deliveryOrder,
        array $data,
        array $shipmentIds
    ): void {

        $isConsignment =

            $data['do_type']

                === DeliveryOrder::TYPE_CONSIGNMENT;

        /*
        |--------------------------------------------------------------------------
        | AMBIL HISTORI DELIVERY ORDER SEBELUMNYA
        |--------------------------------------------------------------------------
        */

        $existingIds =
            ConsignmentShipment::query()

                ->where(
                    'delivery_order_id',
                    $deliveryOrder->id
                )

                ->pluck('id')

                ->map(
                    fn ($id) => (int) $id
                )

                ->all();

        /*
        |--------------------------------------------------------------------------
        | DELIVERY ORDER NORMAL
        |--------------------------------------------------------------------------
        |
        | DO Normal tidak dapat memiliki histori
        | pengiriman kontrak Consignment.
        |
        */

        if (! $isConsignment) {

            if (
                ! empty($shipmentIds)
                || ! empty($existingIds)
            ) {

                throw ValidationException::withMessages([

                    'consignment_shipment_ids' =>

                        'Delivery Order yang terhubung dengan '

                        . 'histori pengiriman Consignment tidak '

                        . 'dapat diubah menjadi Delivery Order Normal.',

                ]);
            }

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | PERTAHANKAN KOMPATIBILITAS DO CONSIGNMENT LAMA
        |--------------------------------------------------------------------------
        */

        if (
            empty($shipmentIds)
            && empty($existingIds)
        ) {

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | KUNCI SELURUH HISTORI YANG TERKAIT
        |--------------------------------------------------------------------------
        |
        | Urutan ID dibuat konsisten untuk
        | mengurangi kemungkinan deadlock.
        |
        */

        $allShipmentIds = collect([

            ...$existingIds,

            ...$shipmentIds,

        ])

            ->unique()

            ->sort()

            ->values()

            ->all();

        $lockedShipments =
            ConsignmentShipment::query()

                ->whereIn(
                    'id',
                    $allShipmentIds
                )

                ->orderBy('id')

                ->lockForUpdate()

                ->get()

                ->keyBy('id');

        /*
        |--------------------------------------------------------------------------
        | VALIDASI HISTORI YANG DIPILIH
        |--------------------------------------------------------------------------
        */

        $selectedShipments = collect();

        foreach ($shipmentIds as $shipmentId) {

            $shipment = $lockedShipments->get(
                $shipmentId
            );

            if (! $shipment) {

                throw ValidationException::withMessages([

                    'consignment_shipment_ids' =>

                        'Salah satu histori pengiriman tidak ditemukan.',

                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | CEGAH PENGIRIMAN TERHUBUNG KE DUA DO
            |--------------------------------------------------------------------------
            */

            if (

                $shipment->delivery_order_id !== null

                &&

                (int) $shipment->delivery_order_id

                    !==

                (int) $deliveryOrder->id

            ) {

                throw ValidationException::withMessages([

                    'consignment_shipment_ids' =>

                        'Salah satu histori pengiriman sudah '

                        . 'terhubung dengan Delivery Order lain.',

                ]);
            }

            $selectedShipments->push(
                $shipment
            );
        }

        $selectedShipments->loadMissing([
            'contractItem.contract',
        ]);

        /*
        |--------------------------------------------------------------------------
        | VALIDASI ITEM DELIVERY ORDER
        |--------------------------------------------------------------------------
        |
        | Quantity dihitung dalam satuan 1/10000
        | untuk menjaga ketelitian angka desimal.
        |
        */

        $doQuantities = [];

        $doUnits = [];

        foreach ($data['items'] as $item) {

            $productId = (int) $item['product_id'];

            $quantity = $this->quantityToInteger(
                $item['quantity']
            );

            $unit = strtoupper(

                trim(
                    (string) $item['unit']
                )

            );

            $doQuantities[$productId][$unit] =

                (
                    $doQuantities[$productId][$unit]
                        ?? 0
                )

                + $quantity;

            $doUnits[$productId][$unit] = true;
        }

        $shipmentQuantities = [];

        foreach (
            $selectedShipments as $shipment
        ) {

            $contractItem =
                $shipment->contractItem;

            $contract =
                $contractItem?->contract;

            /*
            |--------------------------------------------------------------------------
            | VALIDASI KONTRAK
            |--------------------------------------------------------------------------
            */

            if (
                ! $contractItem
                || ! $contract
            ) {

                throw ValidationException::withMessages([

                    'consignment_shipment_ids' =>

                        'Kontrak atau item pada histori '

                        . 'pengiriman tidak ditemukan.',

                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDASI CUSTOMER
            |--------------------------------------------------------------------------
            */

            if (

                (int) $contract->customer_id

                    !==

                (int) $data['to_partner_id']

            ) {

                throw ValidationException::withMessages([

                    'consignment_shipment_ids' =>

                        'Customer pada histori pengiriman '

                        . 'tidak sesuai dengan customer TO '

                        . 'pada Delivery Order.',

                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDASI GUDANG ASAL
            |--------------------------------------------------------------------------
            */

            if (

                (int) $shipment->source_warehouse_id

                    !==

                (int) $data['warehouse_id']

            ) {

                throw ValidationException::withMessages([

                    'consignment_shipment_ids' =>

                        'Gudang asal pada histori pengiriman '

                        . 'tidak sesuai dengan Delivery Order.',

                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDASI GUDANG CUSTOMER TUJUAN
            |--------------------------------------------------------------------------
            */

            if (

                (int) $shipment->destination_warehouse_id

                    !==

                (int) $data['destination_warehouse_id']

            ) {

                throw ValidationException::withMessages([

                    'consignment_shipment_ids' =>

                        'Gudang customer pada histori pengiriman '

                        . 'tidak sesuai dengan Delivery Order.',

                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDASI TANGGAL PENGIRIMAN
            |--------------------------------------------------------------------------
            */

            if (

                $shipment->shipment_date->toDateString()

                    >

                Carbon::parse(
                    $data['delivery_date']
                )->toDateString()

            ) {

                throw ValidationException::withMessages([

                    'consignment_shipment_ids' =>

                        'Tanggal Delivery Order tidak boleh '

                        . 'lebih awal dari tanggal histori '

                        . 'pengiriman yang dipilih.',

                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDASI PRODUK DAN SATUAN
            |--------------------------------------------------------------------------
            */

            $productId = (int) $contractItem->product_id;

            $unit = strtoupper(

                trim(
                    (string) $contractItem->unit
                )

            );

            if (
                ! isset($doQuantities[$productId])
            ) {

                throw ValidationException::withMessages([

                    'consignment_shipment_ids' =>

                        "Produk {$contractItem->part_number} "

                        . 'pada histori pengiriman belum '

                        . 'terdaftar dalam item Delivery Order.',

                ]);
            }

            if ($unit === '') {

                $availableUnits = array_keys(

                    $doUnits[$productId] ?? []

                );

                if (count($availableUnits) !== 1) {

                    throw ValidationException::withMessages([

                        'consignment_shipment_ids' =>

                            "Satuan produk {$contractItem->part_number} "

                            . 'tidak dapat ditentukan secara pasti.',

                    ]);
                }

                $unit = $availableUnits[0];
            }

            if (

                ! isset(
                    $doQuantities[$productId][$unit]
                )

            ) {

                throw ValidationException::withMessages([

                    'consignment_shipment_ids' =>

                        "Satuan produk {$contractItem->part_number} "

                        . 'pada histori pengiriman tidak '

                        . 'sesuai dengan Delivery Order.',

                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | AKUMULASI QUANTITY HISTORI PENGIRIMAN
            |--------------------------------------------------------------------------
            */

            $quantity = $this->quantityToInteger(
                $shipment->quantity
            );

            if ($quantity <= 0) {

                throw ValidationException::withMessages([

                    'consignment_shipment_ids' =>

                        'Quantity pada histori pengiriman '

                        . 'tidak valid.',

                ]);
            }

            $shipmentQuantities[$productId][$unit] =

                (
                    $shipmentQuantities[$productId][$unit]
                        ?? 0
                )

                + $quantity;

            /*
            |--------------------------------------------------------------------------
            | VALIDASI QUANTITY
            |--------------------------------------------------------------------------
            |
            | Jumlah histori pengiriman yang dihubungkan
            | tidak boleh melebihi Qty produk pada DO.
            |
            */

            if (

                $shipmentQuantities[$productId][$unit]

                    >

                $doQuantities[$productId][$unit]

            ) {

                throw ValidationException::withMessages([

                    'consignment_shipment_ids' =>

                        "Total Qty histori pengiriman produk "

                        . "{$contractItem->part_number} "

                        . 'melebihi Qty pada Delivery Order.',

                ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | LEPASKAN HISTORI YANG TIDAK LAGI DIPILIH
        |--------------------------------------------------------------------------
        |
        | Hanya melepaskan relasi Delivery Order.
        |
        | Data histori pengiriman tidak dihapus.
        | Qty Dikirim dan saldo stok tidak berubah.
        |
        */

        $removedIds = array_diff(

            $existingIds,

            $shipmentIds

        );

        foreach ($removedIds as $shipmentId) {

            $shipment = $lockedShipments->get(
                (int) $shipmentId
            );

            if (

                $shipment

                &&

                (int) $shipment->delivery_order_id

                    ===

                (int) $deliveryOrder->id

            ) {

                $shipment->delivery_order_id = null;

                $shipment->save();
            }
        }

        /*
        |--------------------------------------------------------------------------
        | SIMPAN RELASI DELIVERY ORDER
        |--------------------------------------------------------------------------
        */

        foreach (
            $selectedShipments as $shipment
        ) {

            if (

                (int) $shipment->delivery_order_id

                    ===

                (int) $deliveryOrder->id

            ) {

                continue;
            }

            $shipment->delivery_order_id =
                $deliveryOrder->id;

            $shipment->save();
        }
    }

    /*
    |--------------------------------------------------------------------------
    | KONVERSI QUANTITY UNTUK VALIDASI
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
    | VALIDASI GUDANG DELIVERY ORDER
    |--------------------------------------------------------------------------
    |
    | Validasi ulang dilakukan ketika dokumen disimpan.
    | Tidak memanggil StockService dan tidak mengubah stok.
    |
    |--------------------------------------------------------------------------
    */

    private function validateWarehouses(
        array $data
    ): void {

        $isConsignment =
            $data['do_type']
            === DeliveryOrder::TYPE_CONSIGNMENT;

        $expectedWarehouseType = $isConsignment
            ? 'consignment_waf'
            : 'normal';

        $warehouse = Warehouse::query()
            ->where('is_active', true)
            ->where(
                'warehouse_type',
                $expectedWarehouseType
            )
            ->find($data['warehouse_id']);

        if (! $warehouse) {

            throw ValidationException::withMessages([
                'warehouse_id' =>
                    'Gudang asal tidak aktif atau tidak sesuai dengan jenis Delivery Order.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | DELIVERY ORDER NORMAL
        |--------------------------------------------------------------------------
        */

        if (! $isConsignment) {

            if (! empty($data['destination_warehouse_id'])) {

                throw ValidationException::withMessages([
                    'destination_warehouse_id' =>
                        'Delivery Order Normal tidak memerlukan gudang customer tujuan.',
                ]);
            }

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | DELIVERY ORDER CONSIGNMENT
        |--------------------------------------------------------------------------
        */

        if (empty($data['destination_warehouse_id'])) {

            throw ValidationException::withMessages([
                'destination_warehouse_id' =>
                    'Silakan pilih gudang customer tujuan.',
            ]);
        }

        $destinationWarehouse = Warehouse::query()
            ->where('is_active', true)
            ->where(
                'warehouse_type',
                'consignment_customer'
            )
            ->where(
                'customer_id',
                (int) $data['to_partner_id']
            )
            ->whereHas('customer', function ($query) {

                $query->where('is_active', true)
                    ->where('is_customer', true);
            })
            ->find($data['destination_warehouse_id']);

        if (! $destinationWarehouse) {

            throw ValidationException::withMessages([
                'destination_warehouse_id' =>
                    'Gudang tujuan tidak aktif atau bukan milik customer yang dipilih.',
            ]);
        }

        if (
            (int) $warehouse->id
            === (int) $destinationWarehouse->id
        ) {

            throw ValidationException::withMessages([
                'destination_warehouse_id' =>
                    'Gudang asal dan gudang tujuan tidak boleh sama.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI DAN SNAPSHOT DATA EKSPEDISI
    |--------------------------------------------------------------------------
    |
    | Method ini dipanggil di dalam database transaction.
    |
    | Nama ekspedisi diambil dari database, bukan dari
    | input browser, untuk menjaga integritas dokumen.
    |
    |--------------------------------------------------------------------------
    */

    private function resolveExpeditionData(
        array $data,
        ?DeliveryOrder $deliveryOrder = null
    ): array {

        /*
        |--------------------------------------------------------------------------
        | AMBIL DATA INPUT
        |--------------------------------------------------------------------------
        */

        $expeditionId = $data['expedition_id'] ?? null;

        /*
        |--------------------------------------------------------------------------
        | DUKUNG FORM LAMA YANG BELUM MEMILIKI FIELD EKSPEDISI
        |--------------------------------------------------------------------------
        */

        if (
            ! array_key_exists('expedition_id', $data)
            && $deliveryOrder !== null
        ) {

            $expeditionId = $deliveryOrder->expedition_id;
        }

        $shipVia = strtoupper(
            trim((string) ($data['ship_via'] ?? ''))
        );

        $data['ship_via'] = $shipVia !== ''
            ? $shipVia
            : null;

        /*
        |--------------------------------------------------------------------------
        | DELIVERY ORDER TANPA EKSPEDISI
        |--------------------------------------------------------------------------
        */

        if (
            $expeditionId === null
            || $expeditionId === ''
        ) {

            $data['expedition_id'] = null;

            $data['expedition_name'] = null;

            return $data;
        }

        /*
        |--------------------------------------------------------------------------
        | AMBIL MASTER EKSPEDISI
        |--------------------------------------------------------------------------
        |
        | Lock digunakan agar data ekspedisi tetap konsisten
        | selama transaksi penyimpanan DO berlangsung.
        |
        |--------------------------------------------------------------------------
        */

        $expedition = Expedition::query()
            ->whereKey((int) $expeditionId)
            ->lockForUpdate()
            ->first();

        if (! $expedition) {

            throw ValidationException::withMessages([
                'expedition_id' =>
                    'Perusahaan ekspedisi tidak ditemukan.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI KATEGORI PENGIRIMAN
        |--------------------------------------------------------------------------
        */

        if (! in_array(
            $shipVia,
            [
                'UDARA',
                'LAUT',
                'DARAT',
            ],
            true
        )) {

            throw ValidationException::withMessages([
                'ship_via' =>
                    'Pilih kategori pengiriman Udara, Laut, atau Darat.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | PERTAHANKAN HISTORI DELIVERY ORDER
        |--------------------------------------------------------------------------
        |
        | Jika ekspedisi dan kategori pengiriman
        | tidak berubah, nama perusahaan lama tetap
        | dipertahankan.
        |
        |--------------------------------------------------------------------------
        */

        $isExistingSelection =
            $deliveryOrder !== null
            && (int) $deliveryOrder->expedition_id
                === (int) $expedition->id
            && strtoupper(
                trim((string) $deliveryOrder->ship_via)
            ) === $shipVia;

        if ($isExistingSelection) {

            $data['expedition_id'] =
                $expedition->id;

            $data['expedition_name'] =
                $deliveryOrder->expedition_name
                ?: $expedition->company_name;

            return $data;
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI STATUS AKTIF
        |--------------------------------------------------------------------------
        */

        if (! $expedition->is_active) {

            throw ValidationException::withMessages([
                'expedition_id' =>
                    'Perusahaan ekspedisi sudah nonaktif.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI KESESUAIAN KATEGORI
        |--------------------------------------------------------------------------
        */

        if (
            ! $expedition->supportsShippingCategory(
                $shipVia
            )
        ) {

            throw ValidationException::withMessages([
                'expedition_id' =>
                    'Perusahaan ekspedisi tidak mendukung kategori pengiriman yang dipilih.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | SIMPAN SNAPSHOT NAMA EKSPEDISI
        |--------------------------------------------------------------------------
        */

        $data['expedition_id'] =
            $expedition->id;

        $data['expedition_name'] =
            $expedition->company_name;

        return $data;
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN DETAIL ITEM DELIVERY ORDER
    |--------------------------------------------------------------------------
    */

    private function syncItems(
        DeliveryOrder $deliveryOrder,
        array $items
    ): void {

        $products = Product::query()
            ->with('unit')
            ->where('is_active', true)
            ->whereIn(
                'id',
                collect($items)->pluck('product_id')
            )
            ->get()
            ->keyBy('id');

        foreach (
            array_values($items) as $index => $item
        ) {

            $product = $products->get(
                (int) $item['product_id']
            );

            abort_unless(
                $product !== null,
                422,
                'Produk tidak aktif atau tidak ditemukan.'
            );

            $deliveryOrder->items()->create([

                'product_id' => $product->id,

                'unit_id' => $product->unit_id,

                'line_number' => $index + 1,

                'item_name' =>
                    $product->description
                    ?: $product->name,

                'waf_part_no' =>
                    $product->barcode_value
                    ?: $product->sku,

                'customer_part_no' =>
                    $product->customer_part_no,

                'catalog_code' =>
                    $product->supplier_code,

                'quantity' => $item['quantity'],

                'unit' => $item['unit'],

                'weight' => $item['weight'] ?? null,
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI MASTER CUSTOMER
    |--------------------------------------------------------------------------
    */

    private function customers(
        int $toPartnerId,
        int $shipToPartnerId
    ): Collection {

        $partners = BusinessPartner::query()
            ->where('is_customer', true)
            ->where('is_active', true)
            ->whereIn('id', [
                $toPartnerId,
                $shipToPartnerId,
            ])
            ->get()
            ->keyBy('id');

        abort_unless(
            $partners->has($toPartnerId)
            && $partners->has($shipToPartnerId),

            422,

            'Customer tujuan atau penerima tidak aktif.'
        );

        return $partners;
    }

    /*
    |--------------------------------------------------------------------------
    | DATA UTAMA DELIVERY ORDER
    |--------------------------------------------------------------------------
    */

    private function orderData(
        array $data,
        BusinessPartner $to,
        BusinessPartner $shipTo,
        string $number,
        ?int $createdBy
    ): array {

        $isConsignment =
            $data['do_type']
            === DeliveryOrder::TYPE_CONSIGNMENT;

        return [

            /*
            |--------------------------------------------------------------------------
            | IDENTITAS DOKUMEN
            |--------------------------------------------------------------------------
            */

            'uuid' =>
                $data['uuid']
                ?? (string) Str::uuid(),

            'number' => $number,

            'delivery_date' =>
                $data['delivery_date'],

            /*
            |--------------------------------------------------------------------------
            | JENIS DELIVERY ORDER DAN GUDANG
            |--------------------------------------------------------------------------
            */

            'do_type' =>
                $data['do_type'],

            'warehouse_id' =>
                $data['warehouse_id'],

            'destination_warehouse_id' =>
                $isConsignment
                    ? $data['destination_warehouse_id']
                    : null,

            /*
            |--------------------------------------------------------------------------
            | CUSTOMER TUJUAN
            |--------------------------------------------------------------------------
            */

            'to_partner_id' =>
                $to->id,

            'to_company' =>
                $to->name,

            'to_project_site' =>
                $data['to_project_site'] ?? null,

            'to_address' =>
                $data['to_address'],

            /*
            |--------------------------------------------------------------------------
            | CUSTOMER PENERIMA
            |--------------------------------------------------------------------------
            */

            'ship_to_partner_id' =>
                $shipTo->id,

            'ship_to_company' =>
                $shipTo->name,

            'ship_to_project_site' =>
                $data['ship_to_project_site'] ?? null,

            'ship_to_address' =>
                $data['ship_to_address'],

            'ship_to_phone' =>
                $data['ship_to_phone'] ?? null,

            /*
            |--------------------------------------------------------------------------
            | INFORMASI PENGIRIMAN
            |--------------------------------------------------------------------------
            */

            'purchase_order_no' =>
                $data['purchase_order_no'] ?? null,

            'fob' =>
                $data['fob'] ?? null,

            'packages' =>
                $data['packages'] ?? null,

            'ship_via' =>
                $data['ship_via'] ?? null,

            /*
            |--------------------------------------------------------------------------
            | DATA MASTER EKSPEDISI
            |--------------------------------------------------------------------------
            */

            'expedition_id' =>
                $data['expedition_id'] ?? null,

            'expedition_name' =>
                $data['expedition_name'] ?? null,

            /*
            |--------------------------------------------------------------------------
            | INFORMASI TAMBAHAN
            |--------------------------------------------------------------------------
            */

            'shipment' =>
                $data['shipment'] ?? null,

            'description' =>
                $data['description'] ?? null,

            'created_by' =>
                $createdBy,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | DATA DOKUMEN PDF
    |--------------------------------------------------------------------------
    */

    private function documentData(
        DeliveryOrder $deliveryOrder,
        ?LabelBrandingService $branding = null
    ): array {

        $deliveryOrder->loadMissing([
            'items.product',
            'warehouse',
            'destinationWarehouse.customer',
            'expedition',
        ]);

        $branding ??= app(
            LabelBrandingService::class
        );

        return [

            'deliveryOrder' =>
                $deliveryOrder,

            'company' =>
                $this->company($branding),

            'logoDataUri' =>
                $branding->publicLabelLogoDataUri()
                ?: $branding->logoDataUri(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | IDENTITAS PERUSAHAAN
    |--------------------------------------------------------------------------
    */

    private function company(
        LabelBrandingService $branding
    ): array {

        $cityLine = trim(
            implode(
                ' ',
                array_filter([
                    AppSetting::value('company_city'),
                    AppSetting::value('company_postal_code'),
                ])
            )
        );

        $country = AppSetting::value(
            'company_country'
        );

        return [

            'name' =>
                AppSetting::value(
                    'company_name',
                    $branding->appName()
                ),

            'address' =>
                AppSetting::value(
                    'company_address'
                ),

            'city_line' =>
                trim(
                    $cityLine
                    . (
                        $cityLine && $country
                            ? ' - '
                            : ''
                    )
                    . $country
                ),

            'phone' =>
                AppSetting::value(
                    'company_phone'
                ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | DATA BATCH DELIVERY ORDER
    |--------------------------------------------------------------------------
    */

    private function batchOrders(
        Request $request
    ): Collection {

        $validated = $request->validate([

            'delivery_order_ids' => [
                'required',
                'array',
                'min:1',
                'max:100',
            ],

            'delivery_order_ids.*' => [
                'integer',
                'distinct',
                'exists:delivery_orders,id',
            ],
        ]);

        $ids = collect(
            $validated['delivery_order_ids']
        )
            ->map(fn ($id) => (int) $id)
            ->values();

        $orders = DeliveryOrder::query()
            ->with([
                'items.product',
                'warehouse',
                'destinationWarehouse.customer',
                'expedition',
            ])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        return $ids
            ->map(fn ($id) => $orders->get($id))
            ->filter()
            ->values();
    }
}