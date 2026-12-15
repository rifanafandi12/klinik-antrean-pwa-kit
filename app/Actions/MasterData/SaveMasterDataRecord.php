<?php

declare(strict_types=1);

namespace App\Actions\MasterData;

use Illuminate\Database\Eloquent\Model;

class SaveMasterDataRecord
{
    /** @param array<string, mixed> $attributes */
    public function __invoke(Model $record, array $attributes): Model
    {
        $record->fill($attributes);
        $record->save();

        return $record;
    }
}
