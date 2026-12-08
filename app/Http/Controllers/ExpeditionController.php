<?php

namespace App\Http\Controllers;

use App\Models\Expedition;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ExpeditionController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | DAFTAR MASTER EKSPEDISI
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $expeditions = Expedition::query()
            ->withCount('deliveryOrders')
            ->when($search !== '', function ($query) use ($search) {

                $query->where(
                    'company_name',
                    'like',
                    '%' . $search . '%'
                );
            })
            ->orderByDesc('is_active')
            ->orderBy('company_name')
            ->paginate(15)
            ->withQueryString();

        return view('expeditions.index', [
            'expeditions' => $expeditions,
            'search' => $search,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | TAMBAH PERUSAHAAN EKSPEDISI
    |--------------------------------------------------------------------------
    */

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateExpedition($request);

        Expedition::create($data);

        return redirect()
            ->route('expeditions.index')
            ->with(
                'success',
                'Perusahaan ekspedisi berhasil ditambahkan.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | HALAMAN EDIT EKSPEDISI
    |--------------------------------------------------------------------------
    */

    public function edit(Expedition $expedition): View
    {
        $expedition->loadCount('deliveryOrders');

        return view('expeditions.edit', [
            'expedition' => $expedition,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE EKSPEDISI
    |--------------------------------------------------------------------------
    |
    | Perubahan nama, kategori, dan status perusahaan
    | tidak mengubah snapshot pada Delivery Order lama.
    |
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        Expedition $expedition
    ): RedirectResponse {

        $data = $this->validateExpedition($request);

        $expedition->update($data);

        return redirect()
            ->route('expeditions.index')
            ->with(
                'success',
                'Data ekspedisi berhasil diperbarui.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | HAPUS EKSPEDISI
    |--------------------------------------------------------------------------
    |
    | Ekspedisi hanya dapat dihapus apabila belum
    | digunakan pada dokumen Delivery Order.
    |
    | Ekspedisi yang memiliki histori pengiriman
    | dapat dinonaktifkan melalui halaman edit.
    |
    |--------------------------------------------------------------------------
    */

    public function destroy(
        Expedition $expedition
    ): RedirectResponse {

        $expeditionId = $expedition->getKey();

        try {

            DB::transaction(function () use ($expeditionId) {

                /*
                |--------------------------------------------------------------------------
                | LOCK MASTER EKSPEDISI
                |--------------------------------------------------------------------------
                */

                $lockedExpedition = Expedition::query()
                    ->whereKey($expeditionId)
                    ->lockForUpdate()
                    ->firstOrFail();

                /*
                |--------------------------------------------------------------------------
                | PERIKSA HISTORI DELIVERY ORDER
                |--------------------------------------------------------------------------
                */

                $deliveryOrderCount =
                    $lockedExpedition
                        ->deliveryOrders()
                        ->count();

                if ($deliveryOrderCount > 0) {

                    throw ValidationException::withMessages([
                        'expedition' =>
                            'Perusahaan ekspedisi '
                            . $lockedExpedition->company_name
                            . ' tidak dapat dihapus karena sudah digunakan pada '
                            . $deliveryOrderCount
                            . ' dokumen Delivery Order. '
                            . 'Silakan nonaktifkan perusahaan melalui halaman edit.',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | HAPUS JIKA BELUM MEMILIKI HISTORI
                |--------------------------------------------------------------------------
                */

                $lockedExpedition->delete();
            });

        } catch (QueryException $exception) {

            /*
            |--------------------------------------------------------------------------
            | PERLINDUNGAN FOREIGN KEY
            |--------------------------------------------------------------------------
            |
            | Menangani apabila terdapat referensi DO
            | yang menyebabkan penghapusan ditolak database.
            |
            |--------------------------------------------------------------------------
            */

            $existingExpedition = Expedition::query()
                ->find($expeditionId);

            if (
                $existingExpedition
                && $existingExpedition->hasDeliveryOrders()
            ) {

                return redirect()
                    ->route('expeditions.index')
                    ->withErrors([
                        'expedition' =>
                            'Perusahaan ekspedisi tidak dapat dihapus karena sudah memiliki histori Delivery Order. Silakan nonaktifkan perusahaan tersebut.',
                    ]);
            }

            /*
            | Error database lainnya tetap diteruskan
            | agar tidak menyembunyikan masalah sistem.
            */

            throw $exception;
        }

        return redirect()
            ->route('expeditions.index')
            ->with(
                'success',
                'Data ekspedisi berhasil dihapus.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI DATA EKSPEDISI
    |--------------------------------------------------------------------------
    */

    private function validateExpedition(
        Request $request
    ): array {

        $validated = $request->validate([
            'company_name' => [
                'required',
                'string',
                'max:150',
            ],

            'supports_air' => [
                'nullable',
                'boolean',
            ],

            'supports_sea' => [
                'nullable',
                'boolean',
            ],

            'supports_land' => [
                'nullable',
                'boolean',
            ],

            'is_active' => [
                'nullable',
                'boolean',
            ],
        ]);

        $data = [
            'company_name' =>
                trim($validated['company_name']),

            'supports_air' =>
                $request->boolean('supports_air'),

            'supports_sea' =>
                $request->boolean('supports_sea'),

            'supports_land' =>
                $request->boolean('supports_land'),

            'is_active' =>
                $request->boolean('is_active'),
        ];

        /*
        |--------------------------------------------------------------------------
        | VALIDASI NAMA PERUSAHAAN
        |--------------------------------------------------------------------------
        */

        if ($data['company_name'] === '') {

            throw ValidationException::withMessages([
                'company_name' =>
                    'Nama perusahaan ekspedisi wajib diisi.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | MINIMAL SATU KATEGORI PENGIRIMAN
        |--------------------------------------------------------------------------
        */

        if (
            ! $data['supports_air']
            && ! $data['supports_sea']
            && ! $data['supports_land']
        ) {

            throw ValidationException::withMessages([
                'supports_air' =>
                    'Pilih minimal satu kategori pengiriman: Udara, Laut, atau Darat.',
            ]);
        }

        return $data;
    }
}