<?php

namespace App\Http\Requests;

use App\Models\DeliveryOrder;
use App\Models\Expedition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreDeliveryOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | NORMALISASI INPUT
    |--------------------------------------------------------------------------
    */

    protected function prepareForValidation(): void
    {
        $shipVia = $this->input('ship_via');

        if (is_string($shipVia)) {
            $this->merge([
                'ship_via' => strtoupper(trim($shipVia)),
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI UTAMA DELIVERY ORDER
    |--------------------------------------------------------------------------
    */

    public function rules(): array
    {
        $isConsignment = $this->input('do_type')
            === DeliveryOrder::TYPE_CONSIGNMENT;

        return [

            /*
            |--------------------------------------------------------------------------
            | JENIS DELIVERY ORDER
            |--------------------------------------------------------------------------
            */

            'do_type' => [
                'required',
                'string',
                Rule::in([
                    DeliveryOrder::TYPE_NORMAL,
                    DeliveryOrder::TYPE_CONSIGNMENT,
                ]),
            ],

            /*
            |--------------------------------------------------------------------------
            | GUDANG ASAL
            |--------------------------------------------------------------------------
            */

            'warehouse_id' => [
                'required',
                'integer',

                Rule::exists('warehouses', 'id')
                    ->where(function ($query) use ($isConsignment) {

                        $query->where('is_active', true)
                            ->whereNull('deleted_at')
                            ->where(
                                'warehouse_type',
                                $isConsignment
                                    ? 'consignment_waf'
                                    : 'normal'
                            );
                    }),
            ],

            /*
            |--------------------------------------------------------------------------
            | GUDANG CUSTOMER TUJUAN
            |--------------------------------------------------------------------------
            */

            'destination_warehouse_id' => [
                'nullable',
                Rule::requiredIf($isConsignment),
                Rule::prohibitedIf(! $isConsignment),
                'integer',
                'different:warehouse_id',

                Rule::exists('warehouses', 'id')
                    ->where(function ($query) {

                        $query->where('is_active', true)
                            ->whereNull('deleted_at')
                            ->where(
                                'warehouse_type',
                                'consignment_customer'
                            )
                            ->where(
                                'customer_id',
                                $this->input('to_partner_id')
                            );
                    }),
            ],

            /*
            |--------------------------------------------------------------------------
            | DATA DELIVERY ORDER
            |--------------------------------------------------------------------------
            */

            'delivery_date' => [
                'required',
                'date',
            ],

            'to_partner_id' => [
                'required',
                'integer',
                'exists:business_partners,id',
            ],

            'ship_to_partner_id' => [
                'required',
                'integer',
                'exists:business_partners,id',
            ],

            'to_project_site' => [
                'nullable',
                'string',
                'max:160',
            ],

            'to_address' => [
                'required',
                'string',
                'max:2000',
            ],

            'ship_to_project_site' => [
                'nullable',
                'string',
                'max:160',
            ],

            'ship_to_address' => [
                'required',
                'string',
                'max:2000',
            ],

            'ship_to_phone' => [
                'nullable',
                'string',
                'max:40',
            ],

            /*
            |--------------------------------------------------------------------------
            | INFORMASI PENGIRIMAN
            |--------------------------------------------------------------------------
            */

            'purchase_order_no' => [
                'nullable',
                'string',
                'max:100',
            ],

            'fob' => [
                'nullable',
                'string',
                'max:100',
            ],

            'packages' => [
                'nullable',
                'string',
                'max:100',
            ],

            /*
            |--------------------------------------------------------------------------
            | KATEGORI PENGIRIMAN / SHIP VIA
            |--------------------------------------------------------------------------
            */

            'ship_via' => [
                'nullable',
                'required_with:expedition_id',
                'string',
                'max:100',
            ],

            /*
            |--------------------------------------------------------------------------
            | MASTER EKSPEDISI
            |--------------------------------------------------------------------------
            |
            | Bersifat nullable agar Delivery Order lama
            | dan pengiriman tanpa ekspedisi tetap didukung.
            |
            | Nama perusahaan akan diambil langsung
            | dari database oleh Controller.
            |
            */

            'expedition_id' => [
                'nullable',
                'integer',
                Rule::exists('expeditions', 'id'),
            ],

            /*
            |--------------------------------------------------------------------------
            | INFORMASI PENGIRIMAN TAMBAHAN
            |--------------------------------------------------------------------------
            */

            'shipment' => [
                'nullable',
                'string',
                'max:100',
            ],

            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],

            /*
            |--------------------------------------------------------------------------
            | DETAIL BARANG
            |--------------------------------------------------------------------------
            */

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
                'exists:products,id',
            ],

            'items.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,4',
                'max:99999999',
            ],

            'items.*.unit' => [
                'required',
                'string',
                'max:20',
            ],

            'items.*.weight' => [
                'nullable',
                'numeric',
                'min:0',
                'decimal:0,4',
                'max:99999999',
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI TAMBAHAN MASTER EKSPEDISI
    |--------------------------------------------------------------------------
    */

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {

            /*
            |--------------------------------------------------------------------------
            | HENTIKAN JIKA INPUT DASAR TIDAK VALID
            |--------------------------------------------------------------------------
            */

            if (
                $validator->errors()->has('expedition_id')
                || $validator->errors()->has('ship_via')
            ) {
                return;
            }

            /*
            |--------------------------------------------------------------------------
            | AMBIL DATA INPUT
            |--------------------------------------------------------------------------
            */

            $expeditionId = $this->input('expedition_id');

            $shipVia = strtoupper(
                trim((string) $this->input('ship_via', ''))
            );

            /*
            |--------------------------------------------------------------------------
            | DELIVERY ORDER TANPA EKSPEDISI
            |--------------------------------------------------------------------------
            */

            if (
                $expeditionId === null
                || $expeditionId === ''
            ) {
                return;
            }

            /*
            |--------------------------------------------------------------------------
            | PERIKSA DATA EKSPEDISI
            |--------------------------------------------------------------------------
            */

            $expedition = Expedition::query()
                ->find((int) $expeditionId);

            if (! $expedition) {

                $validator->errors()->add(
                    'expedition_id',
                    'Perusahaan ekspedisi tidak ditemukan.'
                );

                return;
            }

            /*
            |--------------------------------------------------------------------------
            | PERIKSA KATEGORI SHIP VIA
            |--------------------------------------------------------------------------
            */

            if (! in_array(
                $shipVia,
                ['UDARA', 'LAUT', 'DARAT'],
                true
            )) {

                $validator->errors()->add(
                    'ship_via',
                    'Kategori pengiriman harus Udara, Laut, atau Darat apabila menggunakan Master Ekspedisi.'
                );

                return;
            }

            /*
            |--------------------------------------------------------------------------
            | PERLINDUNGAN HISTORI DELIVERY ORDER
            |--------------------------------------------------------------------------
            |
            | Delivery Order yang sudah tersimpan tetap
            | dapat menggunakan ekspedisi sebelumnya,
            | meskipun status atau kategori master berubah.
            |
            | Pengecualian hanya berlaku apabila perusahaan
            | dan kategori pengiriman tidak diubah.
            |
            */

            $deliveryOrder = $this->route('deliveryOrder');

            if (
                $deliveryOrder instanceof DeliveryOrder
                && (int) $deliveryOrder->expedition_id
                    === (int) $expeditionId
                && strtoupper(
                    trim((string) $deliveryOrder->ship_via)
                ) === $shipVia
            ) {
                return;
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDASI STATUS AKTIF
            |--------------------------------------------------------------------------
            */

            if (! $expedition->is_active) {

                $validator->errors()->add(
                    'expedition_id',
                    'Perusahaan ekspedisi sudah nonaktif. Silakan pilih ekspedisi lain.'
                );

                return;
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

                $validator->errors()->add(
                    'expedition_id',
                    'Perusahaan ekspedisi yang dipilih tidak mendukung kategori pengiriman tersebut.'
                );
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | NAMA ATRIBUT VALIDASI
    |--------------------------------------------------------------------------
    */

    public function attributes(): array
    {
        return [
            'do_type' => 'jenis Delivery Order',

            'warehouse_id' => 'gudang asal',

            'destination_warehouse_id' =>
                'gudang customer tujuan',

            'delivery_date' => 'tanggal DO',

            'to_partner_id' => 'customer tujuan',

            'ship_to_partner_id' => 'customer penerima',

            'to_address' => 'alamat tujuan',

            'ship_to_address' => 'alamat penerima',

            'ship_via' => 'kategori pengiriman',

            'expedition_id' => 'perusahaan ekspedisi',

            'items' => 'item DO',

            'items.*.product_id' => 'produk',

            'items.*.quantity' => 'qty',

            'items.*.unit' => 'unit',

            'items.*.weight' => 'weight',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | PESAN VALIDASI
    |--------------------------------------------------------------------------
    */

    public function messages(): array
    {
        return [
            'do_type.required' =>
                'Silakan pilih jenis Delivery Order.',

            'do_type.in' =>
                'Jenis Delivery Order tidak valid.',

            'warehouse_id.required' =>
                'Silakan pilih gudang asal.',

            'warehouse_id.exists' =>
                'Gudang asal tidak aktif atau tidak sesuai dengan jenis Delivery Order.',

            'destination_warehouse_id.required' =>
                'Delivery Order Consignment wajib memiliki gudang customer tujuan.',

            'destination_warehouse_id.prohibited' =>
                'Delivery Order Normal tidak memerlukan gudang customer tujuan.',

            'destination_warehouse_id.exists' =>
                'Gudang tujuan tidak aktif atau bukan milik customer yang dipilih.',

            'destination_warehouse_id.different' =>
                'Gudang asal dan gudang tujuan tidak boleh sama.',

            /*
            |--------------------------------------------------------------------------
            | PESAN VALIDASI EKSPEDISI
            |--------------------------------------------------------------------------
            */

            'ship_via.required_with' =>
                'Silakan pilih kategori pengiriman apabila menggunakan perusahaan ekspedisi.',

            'expedition_id.integer' =>
                'Data perusahaan ekspedisi tidak valid.',

            'expedition_id.exists' =>
                'Perusahaan ekspedisi tidak ditemukan pada Master Ekspedisi.',

            /*
            |--------------------------------------------------------------------------
            | PESAN VALIDASI DETAIL BARANG
            |--------------------------------------------------------------------------
            */

            'items.*.quantity.gt' =>
                'Quantity barang harus lebih besar dari nol.',

            'items.*.quantity.decimal' =>
                'Quantity maksimal memiliki 4 angka desimal.',

            'items.*.weight.decimal' =>
                'Weight maksimal memiliki 4 angka desimal.',

            'items.*.product_id.distinct' =>
                'Produk yang sama tidak boleh dimasukkan lebih dari satu kali.',
        ];
    }
}