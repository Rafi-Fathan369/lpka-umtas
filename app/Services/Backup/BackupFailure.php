<?php

namespace App\Services\Backup;

use RuntimeException;

// Only fixed operational messages cross the command/log boundary. Never wrap a raw DB/process error.
class BackupFailure extends RuntimeException {}
