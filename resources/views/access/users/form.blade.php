@extends('layouts.app')

@section('title', $managedUser->exists ? 'Edit Pengguna' : 'Tambah Pengguna')
@section('eyebrow', 'USER MANAGEMENT')
@section('heading', $managedUser->exists ? 'Edit pengguna' : 'Tambah pengguna')

@section('content')

<form method="POST"
    action="{{ $managedUser->exists ? route('users.update', $managedUser) : route('users.store') }}"
    class="panel access-form user-access-form">

    @csrf

    @if($managedUser->exists)
        @method('PUT')
    @endif

    <div class="panel-heading">
        <div>
            <p class="eyebrow">ACCOUNT</p>
            <h3>{{ $managedUser->exists ? $managedUser->name : 'Pengguna baru' }}</h3>
        </div>
    </div>

    @if($errors->any())
        <div class="error-box settings-error">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="access-form-body">

        <div class="form-grid">

            <div class="field">
                <label>Nama *</label>
                <input
                    name="name"
                    value="{{ old('name', $managedUser->name) }}"
                    required
                >
            </div>

            <div class="field">
                <label>Email *</label>
                <input
                    type="email"
                    name="email"
                    value="{{ old('email', $managedUser->email) }}"
                    required
                >
            </div>

        </div>

        <div class="field">
            <label>Role / hak akses *</label>

            <select name="role_id" required>

                <option value="">Pilih role</option>

                @foreach($roles->groupBy('portal') as $portal => $portalRoles)

                    <optgroup label="{{ strtoupper($portal) }}">

                        @foreach($portalRoles as $role)

                            <option
                                value="{{ $role->id }}"
                                @selected((int) old('role_id', $managedUser->role_id) === $role->id)
                            >
                                {{ $role->name }}
                            </option>

                        @endforeach

                    </optgroup>

                @endforeach

            </select>

            <small class="input-hint">
                Portal pengguna otomatis mengikuti portal role.
            </small>
        </div>

        {{-- AKSES GUDANG CONSIGNMENT CABANG --}}

        @if(auth()->user()->isSuperAdmin())

            @php
                $selectedBranchIds = session()->hasOldInput()
                    ? (array) old('consignment_branch_warehouse_ids', [])
                    : $assignedBranchWarehouseIds;
            @endphp

            <div class="field">

                <label>Akses Gudang Consignment Cabang</label>

                <div style="
                    border: 1px solid #dedede;
                    border-radius: 12px;
                    padding: 16px;
                    background: #fafafa;
                ">

                    @forelse($branchWarehouses as $warehouse)

                        <label style="
                            display: flex;
                            align-items: center;
                            gap: 12px;
                            padding: 12px 0;
                            cursor: pointer;
                            text-transform: none;
                        ">

                            <input
                                type="checkbox"
                                name="consignment_branch_warehouse_ids[]"
                                value="{{ $warehouse->id }}"
                                @checked(in_array($warehouse->id, $selectedBranchIds))
                                style="
                                    width: 18px;
                                    height: 18px;
                                    flex-shrink: 0;
                                    margin: 0;
                                    accent-color: #ffc107;
                                "
                            >

                            <div>
                                <strong>{{ $warehouse->name }}</strong>

                                <small style="
                                    display: block;
                                    margin-top: 4px;
                                    color: #6b7280;
                                ">
                                    Kode: {{ $warehouse->code }}
                                </small>
                            </div>

                        </label>

                    @empty

                        <p style="margin: 0; color: #6b7280;">
                            Belum ada Gudang Consignment Cabang yang aktif.
                        </p>

                    @endforelse

                </div>

                <small class="input-hint">
                    Pilih gudang cabang yang diizinkan untuk dikelola oleh pengguna.
                    Hak akses menu tetap mengikuti role yang diberikan.
                </small>

            </div>

        @endif

        <div class="form-grid">

            <div class="field">

                <label>
                    {{ $managedUser->exists ? 'Password baru (opsional)' : 'Password *' }}
                </label>

                <input
                    type="password"
                    name="password"
                    @required(!$managedUser->exists)
                >

            </div>

            <div class="field">

                <label>Konfirmasi password</label>

                <input
                    type="password"
                    name="password_confirmation"
                    @required(!$managedUser->exists)
                >

            </div>

        </div>

        <label class="active-switch">

            <input
                type="checkbox"
                name="is_active"
                value="1"
                @checked(old('is_active', $managedUser->is_active))
            >

            <span></span>

            <div>
                <strong>Akun aktif</strong>

                <small>
                    Akun nonaktif tidak dapat login ke portal mana pun.
                </small>
            </div>

        </label>

    </div>

    <div class="edit-form-actions">

        <a href="{{ route('users.index') }}"
            class="button button-ghost">
            Batal
        </a>

        <button class="button button-primary">
            Simpan pengguna
        </button>

    </div>

</form>

@endsection