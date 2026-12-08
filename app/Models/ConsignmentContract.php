<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ConsignmentContract extends Model
{
    /*
    |--------------------------------------------------------------------------
    | NAMA TABEL
    |--------------------------------------------------------------------------
    */

    protected $table = 'consignment_contracts';

    /*
    |--------------------------------------------------------------------------
    | STATUS KONTRAK
    |--------------------------------------------------------------------------
    */

    public const STATUS_ACTIVE = 'active';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    /*
    |--------------------------------------------------------------------------
    | FIELD YANG DAPAT DISIMPAN
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'uuid',
        'contract_number',
        'contract_date',
        'customer_id',
        'contract_file_path',
        'contract_file_name',
        'status',
        'notes',
        'created_by',
    ];

    protected $attributes = [
        'status' => self::STATUS_ACTIVE,
    ];

    /*
    |--------------------------------------------------------------------------
    | DATA CASTING
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'contract_date' => 'date',
            'customer_id' => 'integer',
            'created_by' => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | GENERATE UUID KONTRAK
    |--------------------------------------------------------------------------
    */

    protected static function booted(): void
    {
        static::creating(function (self $contract) {

            if (empty($contract->uuid)) {

                $contract->uuid = (string) Str::uuid();
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | ROUTE MODEL BINDING
    |--------------------------------------------------------------------------
    */

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI CUSTOMER
    |--------------------------------------------------------------------------
    */

    public function customer(): BelongsTo
    {
        return $this->belongsTo(
            BusinessPartner::class,
            'customer_id'
        )->withTrashed();
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI DAFTAR ITEM KONTRAK
    |--------------------------------------------------------------------------
    */

    public function items(): HasMany
    {
        return $this->hasMany(
            ConsignmentContractItem::class,
            'consignment_contract_id'
        )->orderBy('id');
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI BERITA ACARA PEMAKAIAN
    |--------------------------------------------------------------------------
    */

    public function usages(): HasMany
    {
        return $this->hasMany(
            ConsignmentUsage::class,
            'consignment_contract_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI PEMBUAT KONTRAK
    |--------------------------------------------------------------------------
    */

    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PEMERIKSAAN STATUS KONTRAK
    |--------------------------------------------------------------------------
    */

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /*
    |--------------------------------------------------------------------------
    | LABEL STATUS KONTRAK
    |--------------------------------------------------------------------------
    */

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {

            self::STATUS_ACTIVE => 'Aktif',

            self::STATUS_COMPLETED => 'Selesai',

            self::STATUS_CANCELLED => 'Dibatalkan',

            default => 'Tidak diketahui',
        };
    }
}