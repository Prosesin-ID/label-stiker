<?php

namespace App\Http\Controllers;

use App\Models\ConsignmentContract;
use App\Models\ConsignmentContractItem;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ConsignmentPurchaseOrderController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | DAFTAR PURCHASE ORDER CONSIGNMENT
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): View
    {
        $this->authorizeView($request);

        $search = trim((string) $request->query('search', ''));

        $status = (string) $request->query('status', '');

        $orders = $this->orderQuery($search, $status)
            ->orderByDesc('po.order_date')
            ->orderByDesc('po.id')
            ->paginate(15)
            ->withQueryString();

        $contractItems = ConsignmentContractItem::query()
            ->with([
                'contract.customer',
                'product',
            ])
            ->whereHas('contract', function ($query) {
                $query->where('status', 'active')
                    ->whereDate(
                        'contract_date',
                        '<=',
                        now()->toDateString()
                    );
            })
            ->whereHas('product', function ($query) {
                $query->where('is_active', true)
                    ->where('track_inventory', true);
            })
            ->orderBy('part_name')
            ->get();

        $canManage = $request->user()->canAccess(
            'consignment.manage'
        );

        return view('consignment-purchase-orders.index', compact(
            'orders',
            'contractItems',
            'search',
            'status',
            'canManage'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN PURCHASE ORDER CONSIGNMENT
    |--------------------------------------------------------------------------
    */

    public function store(Request $request): RedirectResponse
    {
        abort_unless(
            $request->user()->canAccess('consignment.manage'),
            403
        );

        $request->merge([
            'purchase_order_no' => is_string(
                $request->input('purchase_order_no')
            )
                ? trim($request->input('purchase_order_no'))
                : $request->input('purchase_order_no'),
        ]);

        $data = $request->validate([
            'consignment_contract_item_id' => [
                'required',
                'integer',
                'exists:consignment_contract_items,id',
            ],

            'purchase_order_no' => [
                'required',
                'string',
                'max:100',

                Rule::unique(
                    'consignment_purchase_orders',
                    'purchase_order_no'
                )->where(
                    'consignment_contract_item_id',
                    $request->input(
                        'consignment_contract_item_id'
                    )
                ),
            ],

            'order_date' => [
                'required',
                'date',
                'before_or_equal:today',
            ],

            'ordered_quantity' => [
                'required',
                'numeric',
                'min:0.0001',
                'max:99999999',
                'decimal:0,4',
            ],

            'expected_fulfillment_date' => [
                'nullable',
                'date',
                'after_or_equal:order_date',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ], [
            'purchase_order_no.required' =>
                'Nomor PO wajib diisi.',

            'purchase_order_no.unique' =>
                'Nomor PO ini sudah terdaftar untuk item kontrak tersebut.',

            'ordered_quantity.min' =>
                'Qty PO harus lebih dari nol.',

            'expected_fulfillment_date.after_or_equal' =>
                'Estimasi pemenuhan tidak boleh sebelum tanggal PO.',
        ]);

        DB::transaction(function () use ($data, $request) {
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
                        'Kontrak Consignment tidak aktif.',
                ]);
            }

            if (
                $contract->contract_date->toDateString()
                > now()->toDateString()
            ) {
                throw ValidationException::withMessages([
                    'consignment_contract_item_id' =>
                        'Kontrak Consignment belum berlaku.',
                ]);
            }

            $contractItem = ConsignmentContractItem::query()
                ->whereKey($selectedItem->id)
                ->where(
                    'consignment_contract_id',
                    $contract->id
                )
                ->lockForUpdate()
                ->firstOrFail();

            $product = $contractItem->product;

            if (
                !$product
                || !$product->is_active
                || !$product->track_inventory
            ) {
                throw ValidationException::withMessages([
                    'consignment_contract_item_id' =>
                        'Produk tidak aktif atau bukan produk inventory.',
                ]);
            }

            $customer = $contract->customer;

            if (
                !$customer
                || !$customer->is_active
                || !$customer->is_customer
            ) {
                throw ValidationException::withMessages([
                    'consignment_contract_item_id' =>
                        'Customer pada kontrak tidak aktif atau tidak valid.',
                ]);
            }

            $exists = DB::table('consignment_purchase_orders')
                ->where(
                    'consignment_contract_item_id',
                    $contractItem->id
                )
                ->where(
                    'purchase_order_no',
                    $data['purchase_order_no']
                )
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'purchase_order_no' =>
                        'Nomor PO sudah terdaftar untuk item kontrak ini.',
                ]);
            }

            DB::table('consignment_purchase_orders')->insert([
                'consignment_contract_item_id' =>
                    $contractItem->id,

                'purchase_order_no' =>
                    $data['purchase_order_no'],

                'order_date' =>
                    $data['order_date'],

                'ordered_quantity' =>
                    $data['ordered_quantity'],

                'expected_fulfillment_date' =>
                    $data['expected_fulfillment_date'] ?? null,

                'notes' =>
                    $data['notes'] ?? null,

                'created_by' =>
                    $request->user()->id,

                'created_at' => now(),

                'updated_at' => now(),
            ]);
        }, 3);

        return redirect()
            ->route('consignment-purchase-orders.index')
            ->with(
                'success',
                'Purchase Order Consignment berhasil dicatat.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | LAPORAN OUTSTANDING PO PDF
    |--------------------------------------------------------------------------
    */

    public function pdf(Request $request)
    {
        $this->authorizeView($request);

        $search = trim(
            (string) $request->query('search', '')
        );

        $orders = $this->orderQuery(
            $search,
            'OUTSTANDING'
        )
            ->orderBy('customer.name')
            ->orderBy('po.purchase_order_no')
            ->orderBy('item.part_number')
            ->get();

        return Pdf::loadView(
            'consignment-purchase-orders.pdf',
            [
                'orders' => $orders,
                'printedAt' => now(),
                'search' => $search,
            ]
        )
            ->setPaper('a4', 'portrait')
            ->stream(
                'outstanding-po-'
                . now()->format('Y-m-d')
                . '.pdf'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | QUERY DAN PERHITUNGAN OUTSTANDING PO
    |--------------------------------------------------------------------------
    */

    private function orderQuery(
        string $search = '',
        string $status = ''
    ): Builder {

        $shipments = DB::table('consignment_shipments')
            ->select('consignment_purchase_order_id')
            ->selectRaw(
                'SUM(quantity) AS shipped_quantity'
            )
            ->whereNotNull(
                'consignment_purchase_order_id'
            )
            ->groupBy(
                'consignment_purchase_order_id'
            );

        $shippedExpression =
            'COALESCE(shipment.shipped_quantity, 0)';

        $remainingExpression =
            "CASE
                WHEN po.ordered_quantity > {$shippedExpression}
                THEN po.ordered_quantity - {$shippedExpression}
                ELSE 0
            END";

        $query = DB::table(
            'consignment_purchase_orders as po'
        )
            ->join(
                'consignment_contract_items as item',
                'item.id',
                '=',
                'po.consignment_contract_item_id'
            )
            ->join(
                'consignment_contracts as contract',
                'contract.id',
                '=',
                'item.consignment_contract_id'
            )
            ->join(
                'business_partners as customer',
                'customer.id',
                '=',
                'contract.customer_id'
            )
            ->leftJoinSub(
                $shipments,
                'shipment',
                function ($join) {
                    $join->on(
                        'shipment.consignment_purchase_order_id',
                        '=',
                        'po.id'
                    );
                }
            )
            ->select([
                'po.id',
                'po.purchase_order_no',
                'po.order_date',
                'po.ordered_quantity',
                'po.expected_fulfillment_date',
                'po.notes',

                'item.part_number',
                'item.part_name',
                'item.unit',
                'item.product_id',

                'contract.contract_number',

                'customer.id as customer_id',
                'customer.name as customer_name',
                'customer.code as customer_code',
            ])
            ->selectRaw(
                "{$shippedExpression} as shipped_quantity"
            )
            ->selectRaw(
                "{$remainingExpression} as outstanding_quantity"
            )
            ->selectRaw(
                "CASE
                    WHEN {$shippedExpression} >= po.ordered_quantity
                        THEN 'COMPLETED'
                    WHEN {$shippedExpression} > 0
                        THEN 'PARTIAL'
                    ELSE 'PENDING'
                END as fulfillment_status"
            );

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query
                    ->where(
                        'po.purchase_order_no',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'customer.name',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'item.part_number',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'item.part_name',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'contract.contract_number',
                        'like',
                        "%{$search}%"
                    );
            });
        }

        if ($status === 'PENDING') {
            $query->whereRaw(
                "{$shippedExpression} = 0"
            );
        }

        if ($status === 'PARTIAL') {
            $query
                ->whereRaw(
                    "{$shippedExpression} > 0"
                )
                ->whereRaw(
                    "{$shippedExpression} < po.ordered_quantity"
                );
        }

        if ($status === 'COMPLETED') {
            $query->whereRaw(
                "{$shippedExpression} >= po.ordered_quantity"
            );
        }

        if ($status === 'OUTSTANDING') {
            $query->whereRaw(
                "{$shippedExpression} < po.ordered_quantity"
            );
        }

        return $query;
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI HAK AKSES LAPORAN
    |--------------------------------------------------------------------------
    */

    private function authorizeView(Request $request): void
    {
        abort_unless(
            $request->user()->canAccess('consignment.view')
            || $request->user()->canAccess('consignment.manage'),
            403
        );
    }
}