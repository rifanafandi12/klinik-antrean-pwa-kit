<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'pairing_token_hash',
    'pairing_expires_at',
    'paired_at',
    'display_cookie_hash',
    'display_expires_at',
    'revoked_at',
])]
class DisplayPairing extends Model
{
    public const COOKIE_NAME = 'klinik_display';

    public const COOKIE_LIFETIME_MINUTES = 60 * 24 * 30;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'pairing_expires_at' => 'immutable_datetime',
            'paired_at' => 'immutable_datetime',
            'display_expires_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
        ];
    }
}
