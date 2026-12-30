<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Daily Backups
    |--------------------------------------------------------------------------
    |
    | The "app:backup" command saves the database and uploaded files in one ZIP
    | file. Point the path at another drive or a synced folder so a disk failure
    | cannot remove the backups too. Set a password to encrypt the ZIP files.
    |
    */

    'path' => env('BACKUP_PATH') ?: storage_path('app/backups'),

    'keep_days' => (int) env('BACKUP_KEEP_DAYS', 7),

    'password' => env('BACKUP_PASSWORD'),

    'mysqldump' => env('BACKUP_MYSQLDUMP', 'mysqldump'),

];
