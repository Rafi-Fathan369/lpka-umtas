<?php

return [
    // The local Windows distribution is private and excluded from Git.
    'qpdf_binary' => env('QPDF_BINARY', PHP_OS_FAMILY === 'Windows'
        ? storage_path('app/tools/qpdf/distribution/bin/qpdf.exe')
        : 'qpdf'),
];
