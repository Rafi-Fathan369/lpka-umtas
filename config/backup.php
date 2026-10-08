<?php

return [
    // Operator-owned local directory, outside the repository and every served/upload root.
    'destination' => env('BACKUP_DESTINATION'),
    'mysqldump' => env('BACKUP_MYSQLDUMP'),
    'mysql' => env('BACKUP_MYSQL'),
    'retention_count' => (int) env('BACKUP_RETENTION_COUNT', 7),
    'minimum_free_bytes' => (int) env('BACKUP_MINIMUM_FREE_BYTES', 1073741824),
    'timeout_seconds' => (int) env('BACKUP_TIMEOUT_SECONDS', 600),
    'schedule_enabled' => (bool) env('BACKUP_SCHEDULE_ENABLED', false),
    'schedule_at' => env('BACKUP_SCHEDULE_AT', '02:00'),
    // Only enable after deployment orchestration actually pauses/drains ALL other writers.
    'writers_quiesced' => (bool) env('BACKUP_WRITERS_QUIESCED', false),
    'disks' => ['submissions', 'local', 'report_archives', 'agenda_attachments', 'public_downloads', 'public_media', 'public'],
];
