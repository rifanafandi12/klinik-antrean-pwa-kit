<?php

declare(strict_types=1);

namespace App\Actions\MasterData;

use App\Models\Setting;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SaveMasterDataRecord
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /** @param array<string, mixed> $attributes */
    public function __invoke(Model $record, array $attributes): Model
    {
        return DB::transaction(function () use ($record, $attributes): Model {
            $record->fill($attributes);
            $changedFields = array_keys($record->getDirty());
            $record->save();

            $actor = Auth::user();
            if ($record instanceof Setting && $changedFields !== []) {
                $this->auditLogger->record(
                    'settings.changed',
                    $actor instanceof User ? $actor : null,
                    $record,
                    $changedFields,
                );
            }

            return $record;
        });
    }
}
