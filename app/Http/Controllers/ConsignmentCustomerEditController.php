<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ConsignmentCustomerEditController extends Controller
{
    public function update(Request $request, int $customer)
    {
        // Pastikan pelanggan yang akan diedit tersedia.
        abort_unless(
            DB::table('customers')->where('id', $customer)->exists(),
            404,
            'Data pelanggan tidak ditemukan.'
        );

        // Hapus spasi berlebih di awal dan akhir input.
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'code' => trim((string) $request->input('code')),
        ]);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('customers', 'code')->ignore($customer, 'id'),
            ],
            'return_product_id' => [
                'nullable',
                'integer',
            ],
        ], [
            'name.required' => 'Nama pelanggan wajib diisi.',
            'code.required' => 'Kode pelanggan wajib diisi.',
            'code.unique' => 'Kode pelanggan sudah digunakan pelanggan lain.',
            'name.max' => 'Nama pelanggan terlalu panjang.',
            'code.max' => 'Kode pelanggan terlalu panjang.',
        ]);

        $data = [
            'name' => $validated['name'],
            'code' => $validated['code'],
        ];

        // Perbarui waktu perubahan apabila kolom tersedia.
        if (Schema::hasColumn('customers', 'updated_at')) {
            $data['updated_at'] = now();
        }

        // Perbarui pelanggan berdasarkan ID, bukan kode.
        DB::table('customers')
            ->where('id', $customer)
            ->update($data);

        // Kembali ke halaman consignment dengan filter tetap terpilih.
        $params = [
            'customer_id' => $customer,
        ];

        if (!empty($validated['return_product_id'])) {
            $params['product_id'] = $validated['return_product_id'];
        }

        return redirect()
            ->route('consignment-customer.index', $params)
            ->with('success', 'Data pelanggan berhasil diperbarui.');
    }
}
