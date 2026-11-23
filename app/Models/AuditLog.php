<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'election_id', 'action', 'description', 'meta', 'ip_address'];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    protected static function booted(): void
    {
        // Log audit tidak boleh diubah atau dihapus lewat aplikasi
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }

    public static function record(string $action, ?Election $election, string $description, array $meta = []): void
    {
        static::create([
            'user_id' => auth('web')->id(),
            'election_id' => $election?->id,
            'action' => $action,
            'description' => $description,
            'meta' => $meta ?: null,
            'ip_address' => request()->ip(),
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }
}