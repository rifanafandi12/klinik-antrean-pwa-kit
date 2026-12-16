<?php

declare(strict_types=1);

namespace App\Enums;

enum VisitSource: string
{
    case Counter = 'counter';
    case Online = 'online';
}
