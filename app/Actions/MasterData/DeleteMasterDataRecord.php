<?php

declare(strict_types=1);

namespace App\Actions\MasterData;

use Illuminate\Database\Eloquent\Model;

class DeleteMasterDataRecord
{
    public function __invoke(Model $record): void
    {
        $record->delete();
    }
}
