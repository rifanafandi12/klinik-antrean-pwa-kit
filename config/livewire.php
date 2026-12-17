<?php

declare(strict_types=1);

return [
    'csp_safe' => true,
    'temporary_file_upload' => [
        'middleware' => ['auth', 'throttle:60,1'],
    ],
];
