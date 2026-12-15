<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** @property int $id */
#[Fillable(['user_id', 'action', 'auditable_type', 'auditable_id', 'ip_address', 'user_agent', 'metadata'])]
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    /** @var bool */
    public $timestamps = true;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['metadata' => 'array', 'created_at' => 'immutable_datetime'];
    }

    protected static function booted(): void
    {
        static::updating(static function (): never {
            throw new LogicException('Entri audit tidak dapat diubah.');
        });

        static::deleting(static function (): never {
            throw new LogicException('Entri audit tidak dapat dihapus.');
        });
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
