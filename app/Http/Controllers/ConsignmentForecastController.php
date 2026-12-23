<?php

namespace App\Http\Controllers;

use App\Models\BusinessPartner;
use App\Models\ConsignmentCustomerItem;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ConsignmentForecastController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | LAPORAN FORECAST VS ACTUAL USAGE
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): View
    {
        abort_unless(
            $request->user()->canAccess('consignment.view')
            || $request->user()->canAccess('consignment.manage'),
            403
        );

        $filters = $request->validate([
            'customer_id' => [
                'nullable',
                'integer',
                'exists:business_partners,id',
            ],

            'product_id' => [
                'nullable',
                'integer',
                'exists:products,id',
            ],

            'period_month' => [
                'nullable',
                'date_format:Y-m',
            ],

            'duration' => [
                'nullable',
                Rule::in(['1', '3', '6', '12']),
            ],
        ]);

        $customerId = (int) (
            $filters['customer_id'] ?? 0
        );

        $productId = (int) (
            $filters['product_id'] ?? 0
        );

        $periodMonth = $filters['period_month']
            ?? now()->format('Y-m');

        $duration = (int) (
            $filters['duration'] ?? 1
        );

        $startDate = Carbon::createFromFormat(
            'Y-m-d',
            $periodMonth . '-01'
        )->startOfMonth();

        $endDate = $startDate->copy()
            ->addMonthsNoOverflow($duration)
            ->startOfMonth();

        /*
        |--------------------------------------------------------------------------
        | MASTER CUSTOMER DAN PRODUCT
        |--------------------------------------------------------------------------
        */

        $customers = BusinessPartner::withTrashed()
            ->where('is_customer', true)
            ->orderBy('name')
            ->get([
                'id',
                'code',
                'name',
                'is_active',
                'deleted_at',
            ]);

        $products = Product::withTrashed()
            ->orderBy('name')
            ->get([
                'id',
                'sku',
                'name',
                'uom',
                'is_active',
                'track_inventory',
                'deleted_at',
            ]);

        $consignmentItems = ConsignmentCustomerItem::query()
            ->with([
                'customer',
                'product',
            ])
            ->get();

        /*
        |--------------------------------------------------------------------------
        | AMBIL FORECAST AWAL
        |--------------------------------------------------------------------------
        */

        $forecasts = DB::table('consignment_forecasts')
            ->where(
                'period_month',
                '>=',
                $startDate->toDateString()
            )
            ->where(
                'period_month',
                '<',
                $endDate->toDateString()
            )

            ->when(
                $customerId > 0,
                fn ($query) => $query->where(
                    'customer_id',
                    $customerId
                )
            )

            ->when(
                $productId > 0,
                fn ($query) => $query->where(
                    'product_id',
                    $productId
                )
            )

            ->orderBy('period_month')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | AMBIL PEMAKAIAN AKTUAL
        |--------------------------------------------------------------------------
        |
        | Pemakaian aktual berasal dari Berita Acara
        | Consignment yang telah disimpan.
        |
        | Data mingguan atau dua mingguan akan
        | dijumlahkan berdasarkan bulan pemakaian.
        |
        */

        $actualUsages = DB::table(
            'consignment_usage_items as usage_items'
        )

            ->join(
                'consignment_usages as usages',
                'usages.id',
                '=',
                'usage_items.consignment_usage_id'
            )

            ->join(
                'consignment_contract_items as contract_items',
                'contract_items.id',
                '=',
                'usage_items.consignment_contract_item_id'
            )

            ->join(
                'consignment_contracts as contracts',
                'contracts.id',
                '=',
                'contract_items.consignment_contract_id'
            )

            ->where(
                'usages.usage_date',
                '>=',
                $startDate->toDateString()
            )

            ->where(
                'usages.usage_date',
                '<',
                $endDate->toDateString()
            )

            ->when(
                $customerId > 0,
                fn ($query) => $query->where(
                    'contracts.customer_id',
                    $customerId
                )
            )

            ->when(
                $productId > 0,
                fn ($query) => $query->where(
                    'contract_items.product_id',
                    $productId
                )
            )

            ->selectRaw("
                contracts.customer_id,
                contract_items.product_id,
                DATE_FORMAT(
                    usages.usage_date,
                    '%Y-%m'
                ) as period_month,
                SUM(usage_items.quantity) as actual_quantity
            ")

            ->groupBy(
                'contracts.customer_id',
                'contract_items.product_id'
            )

            ->groupByRaw("
                DATE_FORMAT(
                    usages.usage_date,
                    '%Y-%m'
                )
            ")

            ->get();

        /*
        |--------------------------------------------------------------------------
        | KELOMPOKKAN FORECAST DAN ACTUAL
        |--------------------------------------------------------------------------
        */

        $forecastMap = $forecasts->keyBy(
            function ($row) {

                return $row->customer_id
                    . ':'
                    . $row->product_id
                    . ':'
                    . Carbon::parse(
                        $row->period_month
                    )->format('Y-m');
            }
        );

        $actualMap = $actualUsages->keyBy(
            function ($row) {

                return $row->customer_id
                    . ':'
                    . $row->product_id
                    . ':'
                    . $row->period_month;
            }
        );

        /*
        |--------------------------------------------------------------------------
        | DAFTAR PASANGAN CUSTOMER DAN PRODUCT
        |--------------------------------------------------------------------------
        */

        $pairs = $forecasts
            ->concat($actualUsages)

            ->map(function ($row) {

                return [
                    'customer_id' =>
                        (int) $row->customer_id,

                    'product_id' =>
                        (int) $row->product_id,
                ];

            })

            ->unique(function ($row) {

                return $row['customer_id']
                    . ':'
                    . $row['product_id'];

            })

            ->values();

        $customersById = $customers->keyBy('id');

        $productsById = $products->keyBy('id');

        /*
        |--------------------------------------------------------------------------
        | SUSUN PERIODE LAPORAN
        |--------------------------------------------------------------------------
        */

        $months = collect();

        for ($index = 0; $index < $duration; $index++) {

            $months->push(
                $startDate->copy()
                    ->addMonthsNoOverflow($index)
                    ->format('Y-m')
            );
        }

        /*
        |--------------------------------------------------------------------------
        | HITUNG FORECAST VS ACTUAL
        |--------------------------------------------------------------------------
        */

        $rows = collect();

        foreach ($pairs as $pair) {

            $customer = $customersById->get(
                $pair['customer_id']
            );

            $product = $productsById->get(
                $pair['product_id']
            );

            foreach ($months as $month) {

                $key = $pair['customer_id']
                    . ':'
                    . $pair['product_id']
                    . ':'
                    . $month;

                $forecast = $forecastMap->get($key);

                $actual = $actualMap->get($key);

                $forecastQuantity = $forecast
                    ? round(
                        (float) $forecast->forecast_quantity,
                        4
                    )
                    : null;

                $actualQuantity = round(
                    (float) ($actual?->actual_quantity ?? 0),
                    4
                );

                /*
                |--------------------------------------------------------------
                | PERSENTASE REALISASI
                |--------------------------------------------------------------
                */

                $realization = null;

                if (
                    $forecastQuantity !== null
                    && $forecastQuantity > 0
                ) {

                    $realization = round(
                        ($actualQuantity / $forecastQuantity) * 100,
                        2
                    );
                }

                /*
                |--------------------------------------------------------------
                | SELISIH ACTUAL TERHADAP FORECAST
                |--------------------------------------------------------------
                */

                $difference = $forecastQuantity !== null

                    ? round(
                        $actualQuantity - $forecastQuantity,
                        4
                    )

                    : null;

                /*
                |--------------------------------------------------------------
                | STATUS REALISASI
                |--------------------------------------------------------------
                */

                $status = match (true) {

                    $forecastQuantity === null =>
                        'NO_FORECAST',

                    $forecastQuantity == 0
                        && $actualQuantity > 0 =>
                        'ABOVE_FORECAST',

                    $forecastQuantity == 0 =>
                        'NO_TARGET',

                    $actualQuantity > $forecastQuantity =>
                        'ABOVE_FORECAST',

                    $actualQuantity == $forecastQuantity =>
                        'ON_TARGET',

                    default =>
                        'BELOW_FORECAST',
                };

                $rows->push([
                    'customer_id' => $pair['customer_id'],

                    'customer_name' =>
                        $customer?->name ?? '-',

                    'customer_code' =>
                        $customer?->code ?? '-',

                    'product_id' => $pair['product_id'],

                    'part_number' =>
                        $product?->sku ?? '-',

                    'part_name' =>
                        $product?->name ?? '-',

                    'uom' =>
                        $product?->uom ?? '-',

                    'period_month' => $month,

                    'period_label' =>
                        Carbon::parse($month . '-01')
                            ->translatedFormat('F Y'),

                    'forecast_quantity' =>
                        $forecastQuantity,

                    'actual_quantity' =>
                        $actualQuantity,

                    'difference_quantity' =>
                        $difference,

                    'realization_percentage' =>
                        $realization,

                    'status' => $status,

                    'notes' =>
                        $forecast?->notes,
                ]);
            }
        }

        $rows = $rows->sortBy([
            ['customer_name', 'asc'],
            ['part_number', 'asc'],
            ['period_month', 'asc'],
        ])->values();

        /*
        |--------------------------------------------------------------------------
        | RINGKASAN PER PERIODE
        |--------------------------------------------------------------------------
        |
        | Persentase gabungan menggunakan total actual
        | dibagi total forecast, bukan rata-rata
        | persentase setiap bulan.
        |
        | Apabila forecast bulanan belum lengkap,
        | persentase gabungan tidak ditampilkan.
        |
        */

        $periodSummaries = $rows

            ->groupBy(function ($row) {

                return $row['customer_id']
                    . ':'
                    . $row['product_id'];

            })

            ->map(function ($items) use ($duration) {

                $first = $items->first();

                $forecastMonths = $items
                    ->filter(function ($row) {

                        return $row['forecast_quantity'] !== null;

                    })
                    ->count();

                $forecastTotal = round(
                    (float) $items->sum('forecast_quantity'),
                    4
                );

                $actualTotal = round(
                    (float) $items->sum('actual_quantity'),
                    4
                );

                $completeForecast =
                    $forecastMonths === $duration;

                $realization = null;

                if (
                    $completeForecast
                    && $forecastTotal > 0
                ) {

                    $realization = round(
                        ($actualTotal / $forecastTotal) * 100,
                        2
                    );
                }

                return [
                    'customer_name' =>
                        $first['customer_name'],

                    'part_number' =>
                        $first['part_number'],

                    'part_name' =>
                        $first['part_name'],

                    'uom' =>
                        $first['uom'],

                    'forecast_months' =>
                        $forecastMonths,

                    'total_months' =>
                        $duration,

                    'forecast_quantity' =>
                        $forecastMonths > 0
                            ? $forecastTotal
                            : null,

                    'actual_quantity' =>
                        $actualTotal,

                    'realization_percentage' =>
                        $realization,

                    'forecast_complete' =>
                        $completeForecast,
                ];

            })

            ->values();

        /*
        |--------------------------------------------------------------------------
        | HAK AKSES
        |--------------------------------------------------------------------------
        */

        $canManage = $request->user()->canAccess(
            'consignment.manage'
        );

        return view('consignment-forecasts.index', [
            'customers' => $customers,

            'products' => $products,

            'consignmentItems' => $consignmentItems,

            'customerId' => $customerId,

            'productId' => $productId,

            'periodMonth' => $periodMonth,

            'duration' => $duration,

            'startDate' => $startDate,

            'endDate' => $endDate->copy()->subDay(),

            'rows' => $rows,

            'periodSummaries' => $periodSummaries,

            'canManage' => $canManage,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN FORECAST AWAL
    |--------------------------------------------------------------------------
    */

    public function store(
        Request $request
    ): RedirectResponse {

        abort_unless(
            $request->user()->canAccess('consignment.manage'),
            403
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

            'period_month' => [
                'required',
                'date_format:Y-m',
            ],

            'forecast_quantity' => [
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
        ], [], [
            'customer_id' => 'customer',

            'product_id' => 'item parts',

            'period_month' => 'bulan forecast',

            'forecast_quantity' => 'jumlah forecast',
        ]);

        /*
        |--------------------------------------------------------------------------
        | PASTIKAN ITEM TERDAFTAR
        |--------------------------------------------------------------------------
        */

        $registeredItem = ConsignmentCustomerItem::query()
            ->where(
                'customer_id',
                $data['customer_id']
            )
            ->where(
                'product_id',
                $data['product_id']
            )
            ->exists();

        if (!$registeredItem) {

            return back()
                ->withErrors([
                    'product_id' =>
                        'Item belum terdaftar sebagai consignment customer tersebut.',
                ])
                ->withInput();
        }

        $period = Carbon::createFromFormat(
            'Y-m-d',
            $data['period_month'] . '-01'
        )->startOfMonth()
            ->toDateString();

        /*
        |--------------------------------------------------------------------------
        | CEGAH FORECAST AWAL TERTIMPA
        |--------------------------------------------------------------------------
        */

        $exists = DB::table('consignment_forecasts')

            ->where(
                'customer_id',
                $data['customer_id']
            )

            ->where(
                'product_id',
                $data['product_id']
            )

            ->where(
                'period_month',
                $period
            )

            ->exists();

        if ($exists) {

            return back()
                ->withErrors([
                    'forecast_quantity' =>
                        'Forecast awal untuk customer, item dan bulan tersebut sudah tercatat dan tidak dapat ditimpa.',
                ])
                ->withInput();
        }

        /*
        |--------------------------------------------------------------------------
        | SIMPAN FORECAST
        |--------------------------------------------------------------------------
        */

        try {

            DB::table('consignment_forecasts')
                ->insert([
                    'customer_id' =>
                        $data['customer_id'],

                    'product_id' =>
                        $data['product_id'],

                    'period_month' =>
                        $period,

                    'forecast_quantity' =>
                        $data['forecast_quantity'],

                    'notes' =>
                        $data['notes'] ?? null,

                    'created_by' =>
                        $request->user()->id,

                    'created_at' =>
                        now(),

                    'updated_at' =>
                        now(),
                ]);

        } catch (QueryException $exception) {

            if (
                (int) ($exception->errorInfo[1] ?? 0)
                    === 1062
            ) {

                return back()
                    ->withErrors([
                        'forecast_quantity' =>
                            'Forecast untuk periode ini sudah tercatat.',
                    ])
                    ->withInput();
            }

            throw $exception;
        }

        return redirect()
            ->route('consignment-forecasts.index', [
                'customer_id' =>
                    $data['customer_id'],

                'product_id' =>
                    $data['product_id'],

                'period_month' =>
                    $data['period_month'],

                'duration' => 1,
            ])
            ->with(
                'success',
                'Forecast awal berhasil disimpan.'
            );
    }
}