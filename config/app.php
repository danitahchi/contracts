<?php
/**
 * Application settings.
 * To override values without editing this file, create config/app.local.php returning an array of keys to replace.
 */
return [
    'name'                => 'Contract Management System',
    'short_name'          => 'Contracts',
    'version'             => '1.0.0',
    'timezone'            => 'UTC',
    'debug'               => false,           // true shows exception details; never enable in production
    'sys_user'            => 'admin',         // value written to sys_user columns (no login in this app)
    'date_format'         => 'd/m/Y',
    'datetime_format'     => 'd/m/Y H:i',
    'contract_ref_prefix' => 'CT-',
    'expiring_days'       => 30,              // "expiring soon" window used by the dashboard
    'per_page_options'    => [10, 25, 50, 100],
    'per_page_default'    => 25,

    // Attachments
    'upload_dir'          => dirname(__DIR__) . '/uploads',
    'upload_max_bytes'    => 20 * 1024 * 1024,
    // extension => allowed MIME types detected by finfo
    'upload_types'        => [
        'pdf'  => ['application/pdf'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'gif'  => ['image/gif'],
        'webp' => ['image/webp'],
        'txt'  => ['text/plain'],
        'csv'  => ['text/plain', 'text/csv', 'application/csv'],
        'rtf'  => ['text/rtf', 'application/rtf'],
        'doc'  => ['application/msword', 'application/vnd.ms-office', 'application/octet-stream', 'application/CDFV2'],
        'xls'  => ['application/vnd.ms-excel', 'application/vnd.ms-office', 'application/octet-stream', 'application/CDFV2'],
        'ppt'  => ['application/vnd.ms-powerpoint', 'application/vnd.ms-office', 'application/octet-stream', 'application/CDFV2'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'],
        'odt'  => ['application/vnd.oasis.opendocument.text', 'application/zip'],
        'ods'  => ['application/vnd.oasis.opendocument.spreadsheet', 'application/zip'],
        'zip'  => ['application/zip', 'application/x-zip-compressed'],
    ],
    // Types that may be shown inline in the browser (preview)
    'preview_types'       => ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'txt', 'csv'],
];
