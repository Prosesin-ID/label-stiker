<?php

namespace App\Http\Controllers;

use App\Models\OperationalCategory;
use App\Models\OperationalItem;
use App\Models\OperationalLocation;
use App\Models\OperationalNeed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OperationalMasterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | MASTER DATA OPERASIONAL
    |--------------------------------------------------------------------------
    */

    public function index(): View
    {
        return view('operational-masters.index', [
            'needs' => OperationalNeed::query()
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->get(),

            'categories' => OperationalCategory::query()
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->get(),

            'locations' => OperationalLocation::query()
                ->orderByDesc('is_active')
                ->orderBy('code')
                ->get(),

            'items' => OperationalItem::query()
                ->with('category')
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->get(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN KEBUTUHAN OPERASIONAL
    |--------------------------------------------------------------------------
    */

    public function storeNeed(Request $request): RedirectResponse
    {
        $this->prepareInput(
            $request,
            'need-create'
        );

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('operational_needs', 'name'),
            ],
        ], $this->messages(), [
            'name' => 'nama kebutuhan',
        ]);

        OperationalNeed::create([
            'name' => $data['name'],
            'is_active' => true,
        ]);

        return $this->success(
            'Kebutuhan operasional berhasil ditambahkan.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE KEBUTUHAN OPERASIONAL
    |--------------------------------------------------------------------------
    */

    public function updateNeed(
        Request $request,
        OperationalNeed $need
    ): RedirectResponse {
        $this->prepareInput(
            $request,
            'need-edit-' . $need->id
        );

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('operational_needs', 'name')
                    ->ignore($need->id),
            ],

            'is_active' => [
                'nullable',
                'boolean',
            ],
        ], $this->messages(), [
            'name' => 'nama kebutuhan',
            'is_active' => 'status kebutuhan',
        ]);

        $need->update([
            'name' => $data['name'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return $this->success(
            'Kebutuhan operasional berhasil diperbarui.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN KATEGORI OPERASIONAL
    |--------------------------------------------------------------------------
    */

    public function storeCategory(
        Request $request
    ): RedirectResponse {
        $this->prepareInput(
            $request,
            'category-create'
        );

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('operational_categories', 'name'),
            ],
        ], $this->messages(), [
            'name' => 'nama kategori',
        ]);

        OperationalCategory::create([
            'name' => $data['name'],
            'is_active' => true,
        ]);

        return $this->success(
            'Kategori operasional berhasil ditambahkan.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE KATEGORI OPERASIONAL
    |--------------------------------------------------------------------------
    */

    public function updateCategory(
        Request $request,
        OperationalCategory $category
    ): RedirectResponse {
        $this->prepareInput(
            $request,
            'category-edit-' . $category->id
        );

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('operational_categories', 'name')
                    ->ignore($category->id),
            ],

            'is_active' => [
                'nullable',
                'boolean',
            ],
        ], $this->messages(), [
            'name' => 'nama kategori',
            'is_active' => 'status kategori',
        ]);

        $category->update([
            'name' => $data['name'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return $this->success(
            'Kategori operasional berhasil diperbarui.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN LOKASI OPERASIONAL
    |--------------------------------------------------------------------------
    */

    public function storeLocation(
        Request $request
    ): RedirectResponse {
        $this->prepareInput(
            $request,
            'location-create'
        );

        $data = $request->validate([
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('operational_locations', 'code'),
            ],

            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'address' => [
                'nullable',
                'string',
                'max:500',
            ],
        ], $this->messages(), [
            'code' => 'kode lokasi',
            'name' => 'nama lokasi',
            'address' => 'alamat lokasi',
        ]);

        OperationalLocation::create([
            'code' => $data['code'],
            'name' => $data['name'],
            'address' => $data['address'] ?? null,
            'is_active' => true,
        ]);

        return $this->success(
            'Lokasi operasional berhasil ditambahkan.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE LOKASI OPERASIONAL
    |--------------------------------------------------------------------------
    */

    public function updateLocation(
        Request $request,
        OperationalLocation $location
    ): RedirectResponse {
        $this->prepareInput(
            $request,
            'location-edit-' . $location->id
        );

        $data = $request->validate([
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('operational_locations', 'code')
                    ->ignore($location->id),
            ],

            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'address' => [
                'nullable',
                'string',
                'max:500',
            ],

            'is_active' => [
                'nullable',
                'boolean',
            ],
        ], $this->messages(), [
            'code' => 'kode lokasi',
            'name' => 'nama lokasi',
            'address' => 'alamat lokasi',
            'is_active' => 'status lokasi',
        ]);

        $location->update([
            'code' => $data['code'],
            'name' => $data['name'],
            'address' => $data['address'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return $this->success(
            'Lokasi operasional berhasil diperbarui.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN ITEM OPERASIONAL
    |--------------------------------------------------------------------------
    */

    public function storeItem(
        Request $request
    ): RedirectResponse {
        $this->prepareInput(
            $request,
            'item-create'
        );

        $data = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('operational_items', 'code'),
            ],

            'name' => [
                'required',
                'string',
                'max:200',
            ],

            'category_id' => [
                'nullable',
                'integer',

                Rule::exists(
                    'operational_categories',
                    'id'
                )->where('is_active', true),
            ],
        ], array_merge($this->messages(), [
            'category_id.exists' =>
                'Kategori yang dipilih tidak tersedia atau sudah nonaktif.',
        ]), [
            'code' => 'kode item',
            'name' => 'nama item',
            'category_id' => 'kategori operasional',
        ]);

        OperationalItem::create([
            'code' => $data['code'],
            'name' => $data['name'],
            'category_id' => $data['category_id'] ?? null,
            'is_active' => true,
        ]);

        return $this->success(
            'Item operasional berhasil ditambahkan.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE ITEM OPERASIONAL
    |--------------------------------------------------------------------------
    */

    public function updateItem(
        Request $request,
        OperationalItem $item
    ): RedirectResponse {
        $this->prepareInput(
            $request,
            'item-edit-' . $item->id
        );

        /*
        |----------------------------------------------------------------------
        | VALIDASI KATEGORI
        |----------------------------------------------------------------------
        |
        | Kategori aktif dapat dipilih.
        |
        | Kategori nonaktif hanya diperbolehkan apabila merupakan
        | kategori yang sebelumnya sudah terhubung dengan item ini.
        |
        */

        $categoryRule = Rule::exists(
            'operational_categories',
            'id'
        )->where(function ($query) use ($item) {
            $query->where(function ($categoryQuery) use ($item) {
                $categoryQuery->where('is_active', true);

                if ($item->category_id !== null) {
                    $categoryQuery->orWhere(
                        'id',
                        $item->category_id
                    );
                }
            });
        });

        $data = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('operational_items', 'code')
                    ->ignore($item->id),
            ],

            'name' => [
                'required',
                'string',
                'max:200',
            ],

            'category_id' => [
                'nullable',
                'integer',
                $categoryRule,
            ],

            'is_active' => [
                'nullable',
                'boolean',
            ],
        ], array_merge($this->messages(), [
            'category_id.exists' =>
                'Kategori yang dipilih tidak tersedia atau sudah nonaktif.',
        ]), [
            'code' => 'kode item',
            'name' => 'nama item',
            'category_id' => 'kategori operasional',
            'is_active' => 'status item',
        ]);

        $item->update([
            'code' => $data['code'],
            'name' => $data['name'],
            'category_id' => $data['category_id'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return $this->success(
            'Item operasional berhasil diperbarui.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | NORMALISASI INPUT SEBELUM VALIDASI
    |--------------------------------------------------------------------------
    */

    private function prepareInput(
        Request $request,
        string $form
    ): void {
        $normalized = [
            '_operational_form' => $form,
        ];

        /*
        |----------------------------------------------------------------------
        | NORMALISASI NAMA
        |----------------------------------------------------------------------
        */

        if (is_string($request->input('name'))) {
            $normalized['name'] = trim(
                $request->input('name')
            );
        }

        /*
        |----------------------------------------------------------------------
        | NORMALISASI KODE
        |----------------------------------------------------------------------
        */

        if (is_string($request->input('code'))) {
            $normalized['code'] = strtoupper(
                trim($request->input('code'))
            );
        }

        /*
        |----------------------------------------------------------------------
        | NORMALISASI ALAMAT
        |----------------------------------------------------------------------
        */

        if (is_string($request->input('address'))) {
            $address = trim(
                $request->input('address')
            );

            $normalized['address'] =
                $address !== '' ? $address : null;
        }

        /*
        |----------------------------------------------------------------------
        | NORMALISASI KATEGORI KOSONG
        |----------------------------------------------------------------------
        */

        if ($request->input('category_id') === '') {
            $normalized['category_id'] = null;
        }

        /*
        |----------------------------------------------------------------------
        | STATUS CHECKBOX
        |----------------------------------------------------------------------
        |
        | Checkbox yang tidak dicentang dianggap nonaktif.
        | Nilai ini juga digunakan untuk mempertahankan input
        | apabila terjadi kesalahan validasi pada form edit.
        |
        */

        if (
            str_starts_with($form, 'need-edit-') ||
            str_starts_with($form, 'category-edit-') ||
            str_starts_with($form, 'location-edit-') ||
            str_starts_with($form, 'item-edit-')
        ) {
            if (!$request->has('is_active')) {
                $normalized['is_active'] = '0';
            }
        }

        $request->merge($normalized);
    }

    /*
    |--------------------------------------------------------------------------
    | PESAN VALIDASI
    |--------------------------------------------------------------------------
    */

    private function messages(): array
    {
        return [
            'required' =>
                ':attribute wajib diisi.',

            'string' =>
                ':attribute harus berupa teks.',

            'max.string' =>
                ':attribute maksimal :max karakter.',

            'unique' =>
                ':attribute sudah digunakan. Silakan gunakan data lain.',

            'integer' =>
                ':attribute tidak valid.',

            'boolean' =>
                ':attribute tidak valid.',

            'exists' =>
                ':attribute yang dipilih tidak tersedia.',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | RESPONSE SUKSES
    |--------------------------------------------------------------------------
    */

    private function success(
        string $message
    ): RedirectResponse {
        return redirect()
            ->route('operational-masters.index')
            ->with('success', $message);
    }
}