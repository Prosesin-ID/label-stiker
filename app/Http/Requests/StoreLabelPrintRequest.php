<?php

namespace App\Http\Requests;

use App\Models\ConsignmentContractItem;
use App\Models\Warehouse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreLabelPrintRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | AUTHORIZATION
    |--------------------------------------------------------------------------
    */

    public function authorize(): bool
    {
        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI PEMBUATAN LABEL
    |--------------------------------------------------------------------------
    */

    public function rules(): array
    {
        return [

            /*
            |--------------------------------------------------------------------------
            | IDEMPOTENCY TOKEN
            |--------------------------------------------------------------------------
            |
            | Identitas unik setiap formulir pembuatan label.
            |
            | Token yang sama dapat dikirim kembali ketika
            | terjadi request berulang.
            |
            | Pencegahan transaksi ganda dilakukan melalui
            | Controller dan unique index pada database.
            |
            | Tidak menggunakan validasi unique di sini,
            | karena request berulang perlu ditangani
            | oleh Controller tanpa membuat transaksi baru.
            |
            |--------------------------------------------------------------------------
            */

            'idempotency_token' => [
                'required',
                'string',
                'uuid',
            ],

            /*
            |--------------------------------------------------------------------------
            | PRODUK INVENTORY
            |--------------------------------------------------------------------------
            */

            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')
                    ->where('is_active', true)
                    ->where('track_inventory', true)
                    ->whereNull('deleted_at'),
            ],

            /*
            |--------------------------------------------------------------------------
            | DATA LABEL
            |--------------------------------------------------------------------------
            */

            'purchase_order_no' => [
                'nullable',
                'string',
                'max:100',
            ],

            'delivery_note_no' => [
                'required',
                'string',
                'max:100',
            ],

            'customer_part_no' => [
                'required',
                'string',
                'max:100',
            ],

            /*
            |--------------------------------------------------------------------------
            | QUANTITY DAN SATUAN
            |--------------------------------------------------------------------------
            */

            'quantity' => [
                'required',
                'integer',
                'min:1',
                'max:99999999',
            ],

            'uom' => [
                'required',
                'string',
                'max:20',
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
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],

            /*
            |--------------------------------------------------------------------------
            | GUDANG CUSTOMER TUJUAN
            |--------------------------------------------------------------------------
            |
            | Wajib diisi apabila gudang asal merupakan
            | gudang Consignment WAF.
            |
            |--------------------------------------------------------------------------
            */

            'destination_warehouse_id' => [
                'nullable',

                Rule::requiredIf(function () {

                    $warehouseId = $this->input('warehouse_id');

                    if (
                        ! is_scalar($warehouseId) ||
                        ! filter_var(
                            $warehouseId,
                            FILTER_VALIDATE_INT
                        )
                    ) {
                        return false;
                    }

                    return Warehouse::query()
                        ->whereKey((int) $warehouseId)
                        ->where('is_active', true)
                        ->where(
                            'warehouse_type',
                            'consignment_waf'
                        )
                        ->exists();
                }),

                'integer',

                'different:warehouse_id',

                Rule::exists('warehouses', 'id')
                    ->where(
                        'warehouse_type',
                        'consignment_customer'
                    )
                    ->where('is_active', true)
                    ->whereNotNull('customer_id')
                    ->whereNull('deleted_at'),
            ],

            /*
            |--------------------------------------------------------------------------
            | ITEM KONTRAK CONSIGNMENT
            |--------------------------------------------------------------------------
            |
            | Digunakan untuk menghubungkan pengiriman
            | dengan item pada kontrak Consignment.
            |
            | Bersifat opsional untuk menjaga kompatibilitas
            | dengan transaksi Consignment sebelumnya.
            |
            |--------------------------------------------------------------------------
            */

            'consignment_contract_item_id' => [
                'nullable',
                'integer',

                Rule::exists(
                    'consignment_contract_items',
                    'id'
                ),
            ],

            /*
            |--------------------------------------------------------------------------
            | ALAMAT PENGIRIM DAN PENERIMA
            |--------------------------------------------------------------------------
            */

            'sender_address' => [
                'required',
                'string',
                'max:500',
            ],

            'recipient_address' => [
                'required',
                'string',
                'max:500',
            ],

            /*
            |--------------------------------------------------------------------------
            | LOGO LABEL
            |--------------------------------------------------------------------------
            */

            'logo' => [
                'nullable',
                'image',
                'mimes:png,jpg,jpeg,webp',
                'max:1024',
                'dimensions:min_width=100,min_height=100,max_width=2000,max_height=2000',
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI TAMBAHAN KONTRAK CONSIGNMENT
    |--------------------------------------------------------------------------
    |
    | Memastikan kontrak sesuai dengan:
    |
    | - Jenis gudang asal.
    | - Gudang customer tujuan.
    | - Customer pemilik kontrak.
    | - Produk yang dipilih.
    | - Status kontrak.
    |
    | Pemeriksaan ulang tetap dilakukan pada Controller
    | ketika transaksi pengiriman disimpan.
    |
    |--------------------------------------------------------------------------
    */

    public function withValidator(
        Validator $validator
    ): void {

        $validator->after(
            function (Validator $validator) {

                /*
                |--------------------------------------------------------------------------
                | LEWATI JIKA VALIDASI DASAR GAGAL
                |--------------------------------------------------------------------------
                */

                if ($validator->errors()->isNotEmpty()) {

                    return;
                }

                /*
                |--------------------------------------------------------------------------
                | AMBIL ITEM KONTRAK
                |--------------------------------------------------------------------------
                */

                $contractItemId = $this->input(
                    'consignment_contract_item_id'
                );

                /*
                |--------------------------------------------------------------------------
                | PERTAHANKAN TRANSAKSI LABEL LAMA
                |--------------------------------------------------------------------------
                |
                | Apabila tidak menggunakan kontrak,
                | validasi label sebelumnya tetap berlaku.
                |
                |--------------------------------------------------------------------------
                */

                if (
                    $contractItemId === null
                    || $contractItemId === ''
                ) {

                    return;
                }

                /*
                |--------------------------------------------------------------------------
                | VALIDASI GUDANG ASAL
                |--------------------------------------------------------------------------
                */

                $sourceWarehouse = Warehouse::query()

                    ->whereKey(
                        (int) $this->input('warehouse_id')
                    )

                    ->where(
                        'is_active',
                        true
                    )

                    ->first();

                if (
                    ! $sourceWarehouse
                    || $sourceWarehouse->warehouse_type
                        !== 'consignment_waf'
                ) {

                    $validator->errors()->add(

                        'consignment_contract_item_id',

                        'Kontrak Consignment hanya dapat digunakan pada pengiriman dari gudang Consignment WAF.'

                    );

                    return;
                }

                /*
                |--------------------------------------------------------------------------
                | VALIDASI GUDANG CUSTOMER TUJUAN
                |--------------------------------------------------------------------------
                */

                $destinationWarehouse = Warehouse::query()

                    ->whereKey(

                        (int) $this->input(
                            'destination_warehouse_id'
                        )

                    )

                    ->where(
                        'warehouse_type',
                        'consignment_customer'
                    )

                    ->where(
                        'is_active',
                        true
                    )

                    ->whereNotNull(
                        'customer_id'
                    )

                    ->first();

                if (! $destinationWarehouse) {

                    $validator->errors()->add(

                        'destination_warehouse_id',

                        'Gudang tujuan Consignment Customer tidak ditemukan atau tidak aktif.'

                    );

                    return;
                }

                /*
                |--------------------------------------------------------------------------
                | AMBIL DATA ITEM DAN KONTRAK
                |--------------------------------------------------------------------------
                */

                $contractItem =
                    ConsignmentContractItem::query()

                        ->with([
                            'contract',
                        ])

                        ->whereKey(
                            (int) $contractItemId
                        )

                        ->first();

                if (
                    ! $contractItem
                    || ! $contractItem->contract
                ) {

                    $validator->errors()->add(

                        'consignment_contract_item_id',

                        'Item kontrak Consignment tidak ditemukan.'

                    );

                    return;
                }

                $contract = $contractItem->contract;

                /*
                |--------------------------------------------------------------------------
                | VALIDASI STATUS KONTRAK
                |--------------------------------------------------------------------------
                */

                if (! $contract->isActive()) {

                    $validator->errors()->add(

                        'consignment_contract_item_id',

                        'Kontrak Consignment sudah tidak aktif.'

                    );

                    return;
                }

                /*
                |--------------------------------------------------------------------------
                | VALIDASI CUSTOMER PEMILIK KONTRAK
                |--------------------------------------------------------------------------
                */

                if (
                    (int) $contract->customer_id

                        !==

                    (int) $destinationWarehouse->customer_id
                ) {

                    $validator->errors()->add(

                        'consignment_contract_item_id',

                        'Kontrak Consignment tidak sesuai dengan customer pemilik gudang tujuan.'

                    );

                    return;
                }

                /*
                |--------------------------------------------------------------------------
                | VALIDASI PRODUK KONTRAK
                |--------------------------------------------------------------------------
                */

                if (
                    (int) $contractItem->product_id

                        !==

                    (int) $this->input('product_id')
                ) {

                    $validator->errors()->add(

                        'consignment_contract_item_id',

                        'Produk yang dipilih tidak sesuai dengan item pada kontrak Consignment.'

                    );

                    return;
                }

            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PESAN VALIDASI
    |--------------------------------------------------------------------------
    */

    public function messages(): array
    {
        return [

            /*
            |--------------------------------------------------------------------------
            | IDEMPOTENCY TOKEN
            |--------------------------------------------------------------------------
            */

            'idempotency_token.required' =>
                'Token transaksi tidak ditemukan. Silakan buka ulang halaman pembuatan label.',

            'idempotency_token.string' =>
                'Token transaksi tidak valid.',

            'idempotency_token.uuid' =>
                'Format token transaksi tidak valid. Silakan buka ulang halaman pembuatan label.',

            /*
            |--------------------------------------------------------------------------
            | PRODUK
            |--------------------------------------------------------------------------
            */

            'product_id.required' =>
                'Silakan pilih produk terlebih dahulu.',

            'product_id.exists' =>
                'Produk tidak ditemukan, tidak aktif, atau tidak menggunakan tracking stok.',

            /*
            |--------------------------------------------------------------------------
            | DATA LABEL
            |--------------------------------------------------------------------------
            */

            'purchase_order_no.max' =>
                'Nomor P.O maksimal 100 karakter.',

            'delivery_note_no.required' =>
                'Nomor surat jalan wajib diisi.',

            'customer_part_no.required' =>
                'Customer part number wajib diisi.',

            /*
            |--------------------------------------------------------------------------
            | QUANTITY
            |--------------------------------------------------------------------------
            */

            'quantity.required' =>
                'Quantity wajib diisi.',

            'quantity.integer' =>
                'Quantity harus berupa bilangan bulat.',

            'quantity.min' =>
                'Quantity minimal 1.',

            'quantity.max' =>
                'Quantity melebihi batas maksimal.',

            'uom.required' =>
                'Satuan barang wajib diisi.',

            /*
            |--------------------------------------------------------------------------
            | GUDANG ASAL
            |--------------------------------------------------------------------------
            */

            'warehouse_id.required' =>
                'Silakan pilih gudang asal.',

            'warehouse_id.integer' =>
                'Gudang asal tidak valid.',

            'warehouse_id.exists' =>
                'Gudang asal tidak ditemukan atau tidak aktif.',

            /*
            |--------------------------------------------------------------------------
            | GUDANG CUSTOMER TUJUAN
            |--------------------------------------------------------------------------
            */

            'destination_warehouse_id.required' =>
                'Gudang customer tujuan wajib dipilih untuk pengiriman Consignment WAF.',

            'destination_warehouse_id.integer' =>
                'Gudang customer tujuan tidak valid.',

            'destination_warehouse_id.different' =>
                'Gudang asal dan gudang tujuan tidak boleh sama.',

            'destination_warehouse_id.exists' =>
                'Gudang tujuan harus merupakan gudang Consignment Customer yang aktif dan terhubung dengan customer.',

            /*
            |--------------------------------------------------------------------------
            | KONTRAK CONSIGNMENT
            |--------------------------------------------------------------------------
            */

            'consignment_contract_item_id.integer' =>
                'Item kontrak Consignment tidak valid.',

            'consignment_contract_item_id.exists' =>
                'Item kontrak Consignment tidak ditemukan.',

            /*
            |--------------------------------------------------------------------------
            | ALAMAT
            |--------------------------------------------------------------------------
            */

            'sender_address.required' =>
                'Alamat pengirim wajib diisi.',

            'recipient_address.required' =>
                'Alamat penerima wajib diisi.',

            /*
            |--------------------------------------------------------------------------
            | LOGO
            |--------------------------------------------------------------------------
            */

            'logo.image' =>
                'File logo harus berupa gambar.',

            'logo.mimes' =>
                'Format logo harus PNG, JPG, JPEG, atau WEBP.',

            'logo.max' =>
                'Ukuran logo maksimal 1 MB.',

            'logo.dimensions' =>
                'Dimensi logo minimal 100 x 100 pixel dan maksimal 2000 x 2000 pixel.',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | NAMA ATRIBUT VALIDASI
    |--------------------------------------------------------------------------
    */

    public function attributes(): array
    {
        return [

            'idempotency_token' =>
                'token transaksi',

            'product_id' =>
                'produk',

            'purchase_order_no' =>
                'nomor P.O',

            'delivery_note_no' =>
                'nomor surat jalan',

            'customer_part_no' =>
                'customer part number',

            'quantity' =>
                'quantity',

            'uom' =>
                'satuan',

            'warehouse_id' =>
                'gudang asal',

            'destination_warehouse_id' =>
                'gudang customer tujuan',

            'consignment_contract_item_id' =>
                'item kontrak Consignment',

            'sender_address' =>
                'alamat pengirim',

            'recipient_address' =>
                'alamat penerima',

            'logo' =>
                'logo label',
        ];
    }
}