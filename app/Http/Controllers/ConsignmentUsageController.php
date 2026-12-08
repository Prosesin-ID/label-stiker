<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Models\ConsignmentContract;
use App\Models\ConsignmentUsage;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\Warehouse;
use App\Services\StockService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ConsignmentUsageController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | FORM PENGGUNAAN PARTS
    |--------------------------------------------------------------------------
    */

    public function create(
        Request $request,
        ConsignmentContract $contract
    ): View {

        $this->authorizeUsage($request);

        abort_unless(
            $contract->isActive(),
            403,
            'Kontrak Consignment sudah tidak aktif.'
        );

        $contract->load([
            'customer',
            'items.product',
        ]);

        /*
        |--------------------------------------------------------------------------
        | GUDANG CUSTOMER
        |--------------------------------------------------------------------------
        */

        $warehouses = Warehouse::query()

            ->where(
                'warehouse_type',
                'consignment_customer'
            )

            ->where(
                'customer_id',
                $contract->customer_id
            )

            ->where('is_active', true)

            ->orderBy('name')

            ->get();

        /*
        |--------------------------------------------------------------------------
        | SALDO AKTUAL PRODUK
        |--------------------------------------------------------------------------
        */

        $productIds = $contract->items
            ->pluck('product_id');

        $balances = StockBalance::query()

            ->whereIn(
                'warehouse_id',
                $warehouses->pluck('id')
            )

            ->whereIn(
                'product_id',
                $productIds
            )

            ->get();

        $balancesByWarehouse = [];

        foreach ($balances as $balance) {

            $balancesByWarehouse
                [$balance->warehouse_id]
                [$balance->product_id] =
                    (float) $balance->quantity;
        }

        /*
        |--------------------------------------------------------------------------
        | HISTORI PENGIRIMAN DAN PEMAKAIAN
        |--------------------------------------------------------------------------
        */

        $shipmentTotals = DB::table(
            'consignment_shipments'
        )

            ->whereIn(
                'consignment_contract_item_id',
                $contract->items->pluck('id')
            )

            ->selectRaw(
                'consignment_contract_item_id, SUM(quantity) as total'
            )

            ->groupBy(
                'consignment_contract_item_id'
            )

            ->pluck(
                'total',
                'consignment_contract_item_id'
            );

        $usageTotals = DB::table(
            'consignment_usage_items'
        )

            ->whereIn(
                'consignment_contract_item_id',
                $contract->items->pluck('id')
            )

            ->selectRaw(
                'consignment_contract_item_id, SUM(quantity) as total'
            )

            ->groupBy(
                'consignment_contract_item_id'
            )

            ->pluck(
                'total',
                'consignment_contract_item_id'
            );

        return view(
            'consignment-contracts.usages.create',
            compact(
                'contract',
                'warehouses',
                'balancesByWarehouse',
                'shipmentTotals',
                'usageTotals'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN PENGGUNAAN PARTS
    |--------------------------------------------------------------------------
    |
    | Satu Berita Acara dapat memiliki banyak item.
    |
    | Seluruh pemakaian dan pengurangan stok
    | dilakukan dalam satu database transaction.
    |
    | Jika salah satu item gagal, seluruh transaksi
    | dibatalkan.
    |
    */

    public function store(
        Request $request,
        ConsignmentContract $contract,
        StockService $stockService
    ): RedirectResponse {

        $this->authorizeUsage($request);

        abort_unless(
            $contract->isActive(),
            403,
            'Kontrak Consignment sudah tidak aktif.'
        );

        /*
        |--------------------------------------------------------------------------
        | VALIDASI INPUT
        |--------------------------------------------------------------------------
        */

        $data = $request->validate(
            [

                'usage_date' => [
                    'required',
                    'date',
                    'before_or_equal:today',
                    'after_or_equal:'
                        . $contract->contract_date
                            ->format('Y-m-d'),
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
                            $contract->customer_id
                        )

                        ->where(
                            'is_active',
                            true
                        )

                        ->whereNull(
                            'deleted_at'
                        ),
                ],

                'reference_number' => [
                    'nullable',
                    'string',
                    'max:150',
                ],

                'document' => [
                    'required',
                    'file',
                    'mimes:pdf,jpg,jpeg,png',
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

                'items.*.contract_item_id' => [
                    'required',
                    'integer',
                    'distinct',

                    Rule::exists(
                        'consignment_contract_items',
                        'id'
                    )

                        ->where(
                            'consignment_contract_id',
                            $contract->id
                        ),
                ],

                'items.*.quantity' => [
                    'nullable',
                    'numeric',
                    'min:0',
                    'max:99999999',
                    'decimal:0,4',
                ],

                'confirmed' => [
                    'accepted',
                ],

            ],

            [

                'usage_date.required' =>
                    'Tanggal penggunaan parts wajib diisi.',

                'usage_date.before_or_equal' =>
                    'Tanggal penggunaan tidak boleh melebihi hari ini.',

                'usage_date.after_or_equal' =>
                    'Tanggal penggunaan tidak boleh sebelum tanggal kontrak.',

                'warehouse_id.required' =>
                    'Silakan pilih gudang customer.',

                'warehouse_id.exists' =>
                    'Gudang customer tidak aktif atau tidak sesuai dengan kontrak.',

                'document.required' =>
                    'File Berita Acara wajib diunggah.',

                'document.mimes' =>
                    'File Berita Acara harus berupa PDF, JPG, JPEG atau PNG.',

                'document.max' =>
                    'Ukuran file Berita Acara maksimal 10 MB.',

                'items.required' =>
                    'Daftar penggunaan parts wajib diisi.',

                'items.*.contract_item_id.distinct' =>
                    'Item parts tidak boleh duplikat.',

                'items.*.contract_item_id.exists' =>
                    'Item parts tidak terdaftar pada kontrak ini.',

                'items.*.quantity.min' =>
                    'Qty penggunaan tidak boleh negatif.',

                'items.*.quantity.decimal' =>
                    'Qty penggunaan maksimal empat angka desimal.',

                'confirmed.accepted' =>
                    'Silakan konfirmasi kebenaran data penggunaan parts.',

            ]
        );

        /*
        |--------------------------------------------------------------------------
        | FILTER ITEM YANG DIGUNAKAN
        |--------------------------------------------------------------------------
        |
        | Item dengan quantity kosong atau nol
        | tidak menghasilkan transaksi stok.
        |
        */

        $usageItems = collect(
            $data['items']
        )

            ->filter(function ($item) {

                return (float) (
                    $item['quantity'] ?? 0
                ) > 0;

            })

            ->values();

        if ($usageItems->isEmpty()) {

            throw ValidationException::withMessages([

                'items' =>
                    'Isi Qty Terpakai lebih dari nol pada minimal satu item parts.',

            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | PEMERIKSAAN DUPLIKASI BERITA ACARA
        |--------------------------------------------------------------------------
        */

        $file = $request->file('document');

        $documentHash = hash_file(
            'sha256',
            $file->getRealPath()
        );

        if ($documentHash === false) {

            throw ValidationException::withMessages([

                'document' =>
                    'File Berita Acara tidak dapat dibaca.',

            ]);
        }

        $documentExists = ConsignmentUsage::query()

            ->where(
                'consignment_contract_id',
                $contract->id
            )

            ->where(
                'document_hash',
                $documentHash
            )

            ->exists();

        if ($documentExists) {

            throw ValidationException::withMessages([

                'document' =>
                    'File Berita Acara ini sudah pernah dicatat pada kontrak tersebut.',

            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | SIMPAN DOKUMEN BERITA ACARA
        |--------------------------------------------------------------------------
        |
        | Menggunakan penyimpanan nonpublik.
        |
        */

        $documentName = mb_substr(
            $file->getClientOriginalName(),
            0,
            255
        );

        $documentPath = $file->store(
            'consignment/usages',
            'local'
        );

        if (! $documentPath) {

            return back()

                ->withErrors([

                    'document' =>
                        'File Berita Acara gagal disimpan.',

                ])

                ->withInput();
        }

        /*
        |--------------------------------------------------------------------------
        | DATABASE TRANSACTION
        |--------------------------------------------------------------------------
        */

        try {

            DB::transaction(

                function () use (
                    $request,
                    $contract,
                    $data,
                    $usageItems,
                    $documentHash,
                    $documentName,
                    $documentPath,
                    $stockService
                ) {

                    /*
                    |--------------------------------------------------------------------------
                    | KUNCI DATA KONTRAK
                    |--------------------------------------------------------------------------
                    */

                    $lockedContract =
                        ConsignmentContract::query()

                            ->whereKey(
                                $contract->id
                            )

                            ->lockForUpdate()

                            ->firstOrFail();

                    if (! $lockedContract->isActive()) {

                        throw new DomainException(
                            'Kontrak Consignment sudah tidak aktif.'
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | VALIDASI ULANG DUPLIKASI DOKUMEN
                    |--------------------------------------------------------------------------
                    */

                    $documentExists =
                        ConsignmentUsage::query()

                            ->where(
                                'consignment_contract_id',
                                $lockedContract->id
                            )

                            ->where(
                                'document_hash',
                                $documentHash
                            )

                            ->exists();

                    if ($documentExists) {

                        throw new DomainException(
                            'Berita Acara ini sudah pernah dicatat.'
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | VALIDASI ULANG GUDANG CUSTOMER
                    |--------------------------------------------------------------------------
                    */

                    $warehouse = Warehouse::query()

                        ->whereKey(
                            $data['warehouse_id']
                        )

                        ->where(
                            'warehouse_type',
                            'consignment_customer'
                        )

                        ->where(
                            'customer_id',
                            $lockedContract->customer_id
                        )

                        ->where('is_active', true)

                        ->lockForUpdate()

                        ->first();

                    if (! $warehouse) {

                        throw new DomainException(
                            'Gudang customer tidak aktif atau tidak sesuai dengan kontrak.'
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | AMBIL ITEM KONTRAK
                    |--------------------------------------------------------------------------
                    */

                    $contractItems = $lockedContract

                        ->items()

                        ->whereIn(
                            'id',
                            $usageItems->pluck(
                                'contract_item_id'
                            )
                        )

                        ->orderBy('id')

                        ->lockForUpdate()

                        ->get()

                        ->keyBy('id');

                    if (
                        $contractItems->count()
                            !== $usageItems->count()
                    ) {

                        throw new DomainException(
                            'Terdapat item parts yang tidak sesuai dengan kontrak.'
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | SIAPKAN DETAIL TRANSAKSI
                    |--------------------------------------------------------------------------
                    */

                    $preparedItems = [];

                    $sortedItems = $usageItems

                        ->sortBy(
                            function ($item) use (
                                $contractItems
                            ) {

                                return $contractItems->get(
                                    (int) $item['contract_item_id']
                                )->product_id;
                            }
                        )

                        ->values();

                    foreach ($sortedItems as $item) {

                        $contractItem =
                            $contractItems->get(

                                (int) $item[
                                    'contract_item_id'
                                ]

                            );

                        $quantity = round(

                            (float) $item['quantity'],

                            4
                        );

                        /*
                        |--------------------------------------------------------------------------
                        | VALIDASI PRODUK
                        |--------------------------------------------------------------------------
                        */

                        $product = Product::query()

                            ->whereKey(
                                $contractItem->product_id
                            )

                            ->where(
                                'is_active',
                                true
                            )

                            ->where(
                                'track_inventory',
                                true
                            )

                            ->lockForUpdate()

                            ->first();

                        if (! $product) {

                            throw new DomainException(

                                "Produk {$contractItem->part_number} "

                                . 'tidak aktif atau tidak menggunakan tracking inventory.'

                            );
                        }

                        /*
                        |--------------------------------------------------------------------------
                        | KUNCI DAN PERIKSA SALDO STOK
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
                            round(

                                (float) (
                                    $balance?->quantity ?? 0
                                ),

                                4
                            );

                        if (
                            $quantity <= 0

                            ||

                            $quantity > $availableQuantity
                        ) {

                            throw new DomainException(

                                "Stok {$product->sku} "

                                . "di gudang {$warehouse->code} "

                                . 'tidak mencukupi. '

                                . 'Saldo tersedia: '

                                . $this->formatQty(
                                    $availableQuantity
                                )

                                . '. Qty pemakaian: '

                                . $this->formatQty(
                                    $quantity
                                )

                                . '.'

                            );
                        }

                        /*
                        |--------------------------------------------------------------------------
                        | HARGA POKOK PERSEDIAAN
                        |--------------------------------------------------------------------------
                        */

                        $averageCost = (float) (
                            $balance?->average_cost ?? 0
                        );

                        $preparedItems[] = [

                            'contract_item' =>
                                $contractItem,

                            'product' =>
                                $product,

                            'quantity' =>
                                $quantity,

                            'average_cost' =>
                                $averageCost,

                        ];
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | SIMPAN HEADER BERITA ACARA
                    |--------------------------------------------------------------------------
                    */

                    $usage = ConsignmentUsage::create([

                        'consignment_contract_id' =>
                            $lockedContract->id,

                        'warehouse_id' =>
                            $warehouse->id,

                        'usage_date' =>
                            $data['usage_date'],

                        'reference_number' =>
                            $data['reference_number'] ?? null,

                        'document_path' =>
                            $documentPath,

                        'document_name' =>
                            $documentName,

                        'document_hash' =>
                            $documentHash,

                        'notes' =>
                            $data['notes'] ?? null,

                        'created_by' =>
                            $request->user()->id,

                    ]);

                    /*
                    |--------------------------------------------------------------------------
                    | SIMPAN DETAIL DAN KURANGI STOK
                    |--------------------------------------------------------------------------
                    */

                    foreach (
                        $preparedItems as $prepared
                    ) {

                        $contractItem =
                            $prepared['contract_item'];

                        $product =
                            $prepared['product'];

                        $quantity =
                            $prepared['quantity'];

                        $averageCost =
                            $prepared['average_cost'];

                        /*
                        |--------------------------------------------------------------------------
                        | DETAIL BERITA ACARA
                        |--------------------------------------------------------------------------
                        */

                        $usageItem =
                            $usage->items()->create([

                                'consignment_contract_item_id' =>
                                    $contractItem->id,

                                'quantity' =>
                                    $quantity,

                            ]);

                        /*
                        |--------------------------------------------------------------------------
                        | CATATAN STOCK MOVEMENT
                        |--------------------------------------------------------------------------
                        */

                        $movementNotes =

                            'Consignment Usage'

                            . ' | Kontrak: '

                            . $lockedContract->contract_number

                            . ' | BA: '

                            . (
                                $usage->reference_number
                                ?: $usage->uuid
                            );

                        /*
                        |--------------------------------------------------------------------------
                        | TRANSAKSI STOCK OUT
                        |--------------------------------------------------------------------------
                        |
                        | Menggunakan StockService lama.
                        |
                        | Tidak memerlukan label barcode.
                        | Tidak membuat Delivery Order.
                        |
                        */

                        $stockService->post(

                            $product,

                            $warehouse,

                            -$quantity,

                            StockMovementType::StockOut,

                            $averageCost,

                            reference: $usageItem,

                            postedBy: $request->user()->id,

                            notes: mb_substr(
                                $movementNotes,
                                0,
                                300
                            ),

                        );
                    }
                },

                3
            );

        } catch (DomainException $exception) {

            Storage::disk('local')->delete(
                $documentPath
            );

            return back()

                ->withErrors([

                    'items' =>
                        $exception->getMessage(),

                ])

                ->withInput();

        } catch (QueryException $exception) {

            Storage::disk('local')->delete(
                $documentPath
            );

            $duplicateDocument =
                ConsignmentUsage::query()

                    ->where(
                        'consignment_contract_id',
                        $contract->id
                    )

                    ->where(
                        'document_hash',
                        $documentHash
                    )

                    ->exists();

            if ($duplicateDocument) {

                return back()

                    ->withErrors([

                        'document' =>
                            'Berita Acara ini sudah pernah dicatat.',

                    ])

                    ->withInput();
            }

            throw $exception;

        } catch (Throwable $exception) {

            Storage::disk('local')->delete(
                $documentPath
            );

            throw $exception;
        }

        /*
        |--------------------------------------------------------------------------
        | TRANSAKSI BERHASIL
        |--------------------------------------------------------------------------
        */

        return redirect()

            ->route(
                'consignment-contracts.show',
                $contract
            )

            ->with(

                'success',

                'Berita Acara Pemakaian berhasil disimpan. '

                . 'Saldo stok customer telah dikurangi '

                . 'sesuai Qty Terpakai.'

            );
    }

    /*
    |--------------------------------------------------------------------------
    | DOWNLOAD BERITA ACARA
    |--------------------------------------------------------------------------
    */

    public function download(
        Request $request,
        ConsignmentContract $contract,
        ConsignmentUsage $usage
    ): StreamedResponse {

        abort_unless(

            $request->user()->canAccess(
                'inventory.manage'
            ),

            403
        );

        /*
        |--------------------------------------------------------------------------
        | PASTIKAN BERITA ACARA MILIK KONTRAK
        |--------------------------------------------------------------------------
        */

        abort_unless(

            (int) $usage->consignment_contract_id

                === (int) $contract->id,

            404
        );

        $documentPath =
            $usage->document_path;

        abort_unless(

            is_string($documentPath)

            && str_starts_with(
                $documentPath,
                'consignment/usages/'
            )

            && Storage::disk('local')->exists(
                $documentPath
            ),

            404,

            'Dokumen Berita Acara tidak ditemukan.'
        );

        $downloadName = str_replace(

            ["\r", "\n", '/', '\\'],

            '_',

            $usage->document_name
                ?: 'berita-acara-pemakaian'

        );

        return Storage::disk('local')->download(

            $documentPath,

            $downloadName

        );
    }

    /*
    |--------------------------------------------------------------------------
    | PEMERIKSAAN PERMISSION
    |--------------------------------------------------------------------------
    */

    private function authorizeUsage(
        Request $request
    ): void {

        abort_unless(

            $request->user()->canAccess(
                'inventory.manage'
            )

            &&

            $request->user()->canAccess(
                'inventory.stock_out'
            ),

            403,

            'Anda tidak memiliki izin untuk mencatat penggunaan parts.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | FORMAT QUANTITY
    |--------------------------------------------------------------------------
    */

    private function formatQty(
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