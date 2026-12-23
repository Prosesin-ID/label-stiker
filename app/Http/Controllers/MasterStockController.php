<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Warehouse;
use App\Services\NumberSequenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterStockController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | JENIS LAPORAN PERSEDIAAN
    |--------------------------------------------------------------------------
    */

    private function reportTypes(): array
    {
        return [
            'all' => [
                'title' => 'MASTER STOCK',
                'heading' => 'Master Stock',
                'prefix' => 'MST',
                'sequence' => 'master_stock',
                'warehouse_type' => '',
                'show_customer_no' => false,
            ],

            'normal' => [
                'title' => 'STOCK NORMAL',
                'heading' => 'Stock Normal',
                'prefix' => 'STN',
                'sequence' => 'stock_normal',
                'warehouse_type' => 'normal',
                'show_customer_no' => false,
            ],

            'consignment_waf' => [
                'title' => 'STOCK CONSIGNMENT',
                'heading' => 'Stock Consignment WAF',
                'prefix' => 'SCN',
                'sequence' => 'stock_consignment_waf',
                'warehouse_type' => 'consignment_waf',
                'show_customer_no' => true,
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI HAK AKSES LAPORAN
    |--------------------------------------------------------------------------
    |
    | Stock Normal       : inventory.manage
    | Stock Consignment  : consignment.view
    | Semua Stok         : kedua permission
    |
    | Berlaku untuk tampilan laporan dan penerbitan
    | nomor dokumen.
    |
    */

    private function resolveReportType(
        Request $request,
        ?string $requestedReport
    ): string {
        $user = $request->user();

        $canViewNormal = $user->canAccess(
            'inventory.manage'
        );

        $canViewConsignment = $user->canAccess(
            'consignment.view'
        );

        abort_unless(
            $canViewNormal || $canViewConsignment,
            403,
            'Anda tidak memiliki hak akses laporan persediaan.'
        );

        if ($requestedReport === null) {
            if ($canViewNormal && $canViewConsignment) {
                $requestedReport = 'all';
            } elseif ($canViewNormal) {
                $requestedReport = 'normal';
            } else {
                $requestedReport = 'consignment_waf';
            }
        }

        $allowed = match ($requestedReport) {
            'all' => $canViewNormal && $canViewConsignment,
            'normal' => $canViewNormal,
            'consignment_waf' => $canViewConsignment,
            default => false,
        };

        abort_unless(
            $allowed,
            403,
            'Anda tidak memiliki hak akses untuk laporan ini.'
        );

        return $requestedReport;
    }

    /*
    |--------------------------------------------------------------------------
    | LAPORAN PERSEDIAAN
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): View
    {
        $reportTypes = $this->reportTypes();

        /*
        |--------------------------------------------------------------------------
        | VALIDASI FILTER
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'report' => [
                'nullable',
                Rule::in(array_keys($reportTypes)),
            ],

            'warehouse_id' => [
                'nullable',
                'integer',
                Rule::exists('warehouses', 'id')
                    ->whereNull('deleted_at'),
            ],

            'warehouse_type' => [
                'nullable',
                Rule::in([
                    'normal',
                    'consignment_waf',
                    'consignment_customer',
                ]),
            ],

            'include_zero' => [
                'nullable',
                'boolean',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | JENIS LAPORAN AKTIF DAN HAK AKSES
        |--------------------------------------------------------------------------
        */

        $reportType = $this->resolveReportType(
            $request,
            $validated['report'] ?? null
        );

        $reportConfig = $reportTypes[$reportType];

        $reportTitle = $reportConfig['title'];

        $reportHeading = $reportConfig['heading'];

        $showCustomerNo = $reportConfig['show_customer_no'];

        $selectedWarehouseId = (int) (
            $validated['warehouse_id'] ?? 0
        );

        $selectedType = (string) (
            $validated['warehouse_type'] ?? ''
        );

        $includeZero = $request->boolean('include_zero');

        /*
        |--------------------------------------------------------------------------
        | KUNCI JENIS GUDANG SESUAI LAPORAN
        |--------------------------------------------------------------------------
        */

        if ($reportType !== 'all') {
            $selectedType = $reportConfig['warehouse_type'];
        }

        /*
        |--------------------------------------------------------------------------
        | DAFTAR JENIS GUDANG
        |--------------------------------------------------------------------------
        */

        $warehouseTypes = [
            'normal' => 'Gudang Normal',
            'consignment_waf' => 'Consignment WAF',
            'consignment_customer' => 'Consignment Customer',
        ];

        if ($reportType !== 'all') {
            $warehouseTypes = [
                $selectedType => $warehouseTypes[$selectedType],
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | DAFTAR GUDANG
        |--------------------------------------------------------------------------
        */

        $warehouseQuery = Warehouse::query()
            ->orderBy('name');

        if ($reportType !== 'all') {
            $warehouseQuery->where(
                'warehouse_type',
                $selectedType
            );
        }

        $warehouses = $warehouseQuery->get([
            'id',
            'code',
            'name',
            'warehouse_type',
            'customer_id',
            'is_active',
        ]);

        $selectedWarehouse = $selectedWarehouseId > 0
            ? $warehouses->firstWhere(
                'id',
                $selectedWarehouseId
            )
            : null;

        /*
        |--------------------------------------------------------------------------
        | VALIDASI KESESUAIAN GUDANG
        |--------------------------------------------------------------------------
        */

        if (
            $selectedWarehouseId > 0 &&
            ! $selectedWarehouse
        ) {
            abort(
                422,
                'Gudang tidak sesuai dengan jenis laporan.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | AMBIL SALDO STOK
        |--------------------------------------------------------------------------
        */

        $query = DB::table('stock_balances as sb')

            ->join(
                'products as p',
                'p.id',
                '=',
                'sb.product_id'
            )

            ->join(
                'warehouses as w',
                'w.id',
                '=',
                'sb.warehouse_id'
            )

            ->whereNull('w.deleted_at')

            ->select([
                'p.id as product_id',
                'p.name as item_name',
                'p.sku as waf_no',
                'p.customer_part_no as customer_no',
                'p.uom as unit',
            ])

            ->selectRaw(
                'SUM(sb.quantity) as quantity'
            )

            ->selectRaw(
                "SUM(
                    CASE
                        WHEN w.warehouse_type = 'normal'
                        THEN sb.quantity
                        ELSE 0
                    END
                ) as normal_quantity"
            )

            ->selectRaw(
                "SUM(
                    CASE
                        WHEN w.warehouse_type = 'consignment_waf'
                        THEN sb.quantity
                        ELSE 0
                    END
                ) as consignment_waf_quantity"
            )

            ->selectRaw(
                "SUM(
                    CASE
                        WHEN w.warehouse_type = 'consignment_customer'
                        THEN sb.quantity
                        ELSE 0
                    END
                ) as consignment_customer_quantity"
            );

        /*
        |--------------------------------------------------------------------------
        | FILTER GUDANG
        |--------------------------------------------------------------------------
        */

        if ($selectedWarehouseId > 0) {

            $query->where(
                'w.id',
                $selectedWarehouseId
            );
        }

        /*
        |--------------------------------------------------------------------------
        | FILTER JENIS GUDANG
        |--------------------------------------------------------------------------
        */

        if ($selectedType !== '') {

            $query->where(
                'w.warehouse_type',
                $selectedType
            );
        }

        /*
        |--------------------------------------------------------------------------
        | GABUNGKAN SALDO PER PRODUK
        |--------------------------------------------------------------------------
        */

        $query->groupBy(
            'p.id',
            'p.name',
            'p.sku',
            'p.customer_part_no',
            'p.uom'
        );

        /*
        |--------------------------------------------------------------------------
        | OPSI SALDO NOL
        |--------------------------------------------------------------------------
        */

        if (! $includeZero) {

            $query->havingRaw(
                'SUM(sb.quantity) <> 0'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | AMBIL HASIL
        |--------------------------------------------------------------------------
        */

        $stockItems = $query
            ->orderBy('p.name')
            ->orderBy('p.sku')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | TOTAL ITEM DAN QTY
        |--------------------------------------------------------------------------
        */

        $totalItems = $stockItems->count();

        $totalQuantity = round(
            $stockItems->sum(
                fn ($item) => (float) $item->quantity
            ),
            4
        );

        /*
        |--------------------------------------------------------------------------
        | REKAP STOK NORMAL
        |--------------------------------------------------------------------------
        */

        $totalNormal = round(
            $stockItems->sum(
                fn ($item) => (float) $item->normal_quantity
            ),
            4
        );

        /*
        |--------------------------------------------------------------------------
        | REKAP CONSIGNMENT WAF
        |--------------------------------------------------------------------------
        */

        $totalConsignmentWaf = round(
            $stockItems->sum(
                fn ($item) => (float) $item->consignment_waf_quantity
            ),
            4
        );

        /*
        |--------------------------------------------------------------------------
        | REKAP CONSIGNMENT CUSTOMER
        |--------------------------------------------------------------------------
        */

        $totalConsignmentCustomer = round(
            $stockItems->sum(
                fn ($item) => (float) $item->consignment_customer_quantity
            ),
            4
        );

        /*
        |--------------------------------------------------------------------------
        | INFORMASI LOKASI LAPORAN
        |--------------------------------------------------------------------------
        */

        if ($selectedWarehouse) {

            $stockLocation = $selectedWarehouse->name;

        } elseif ($selectedType !== '') {

            $stockLocation = $warehouseTypes[$selectedType]
                ?? 'Semua Gudang';

        } else {

            $stockLocation = 'Semua Lokasi';
        }

        /*
        |--------------------------------------------------------------------------
        | TANGGAL LAPORAN
        |--------------------------------------------------------------------------
        */

        $reportDate = now();

        /*
        |--------------------------------------------------------------------------
        | INFORMASI PERUSAHAAN
        |--------------------------------------------------------------------------
        */

        $companyName = trim(
            (string) AppSetting::value(
                'company_name',
                ''
            )
        ) ?: 'PT.WAF INTERNASIONAL INDONESIA';

        $companyAddress = trim(
            (string) AppSetting::value(
                'company_address',
                ''
            )
        );

        /*
        |--------------------------------------------------------------------------
        | TAMPILKAN LAPORAN
        |--------------------------------------------------------------------------
        */

        return view(
            'inventory.master-stock',
            [
                'reportType' => $reportType,

                'reportTitle' => $reportTitle,

                'reportHeading' => $reportHeading,

                'showCustomerNo' => $showCustomerNo,

                'stockItems' => $stockItems,

                'warehouses' => $warehouses,

                'warehouseTypes' => $warehouseTypes,

                'selectedWarehouseId' => $selectedWarehouseId,

                'selectedWarehouse' => $selectedWarehouse,

                'selectedType' => $selectedType,

                'includeZero' => $includeZero,

                'stockLocation' => $stockLocation,

                'reportDate' => $reportDate,

                'companyName' => $companyName,

                'companyAddress' => $companyAddress,

                'totalItems' => $totalItems,

                'totalQuantity' => $totalQuantity,

                'totalNormal' => $totalNormal,

                'totalConsignmentWaf' => $totalConsignmentWaf,

                'totalConsignmentCustomer' => $totalConsignmentCustomer,
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PENERBITAN NOMOR DOKUMEN
    |--------------------------------------------------------------------------
    |
    | MASTER STOCK       : MST
    | STOCK NORMAL       : STN
    | STOCK CONSIGNMENT  : SCN
    |
    */

    public function issueNumber(
        Request $request,
        NumberSequenceService $numbers
    ): JsonResponse {

        $reportTypes = $this->reportTypes();

        $validated = $request->validate([
            'report' => [
                'nullable',
                Rule::in(array_keys($reportTypes)),
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | VALIDASI HAK AKSES PENERBITAN NOMOR DOKUMEN
        |--------------------------------------------------------------------------
        */

        $reportType = $this->resolveReportType(
            $request,
            $validated['report'] ?? null
        );

        $reportConfig = $reportTypes[$reportType];

        $date = now();

        $number = $numbers->next(
            $reportConfig['sequence'],
            $reportConfig['prefix'],
            $date->format('y.m'),
            3,
            '.'
        );

        return response()
            ->json([
                'document_number' => $number,

                'report_type' => $reportType,

                'report_date' => $date
                    ->copy()
                    ->locale('id')
                    ->translatedFormat('d F Y'),
            ])
            ->header(
                'Cache-Control',
                'no-store'
            );
    }
}