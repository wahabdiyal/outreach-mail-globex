<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Mailbox Connection
    |--------------------------------------------------------------------------
    */
    'default' => env('MAILBOX_DRIVER', 'imap'),

    /*
    |--------------------------------------------------------------------------
    | Mailbox Connections
    |--------------------------------------------------------------------------
    */
    'connections' => [
        'imap' => [
            'host' => env('IMAP_HOST', 'imap.gmail.com'),
            'port' => env('IMAP_PORT', 993),
            'encryption' => env('IMAP_ENCRYPTION', 'ssl'),
            'username' => env('IMAP_USERNAME'),
            'password' => env('IMAP_PASSWORD'),
            'validate_cert' => env('IMAP_VALIDATE_CERT', true),
            'protocol' => env('IMAP_PROTOCOL', 'imap'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Fetch Settings
    |--------------------------------------------------------------------------
    */
    'fetch' => [
        'folder' => env('IMAP_FOLDER', 'INBOX'),
        'limit' => env('IMAP_FETCH_LIMIT', 50),
        'mark_as_read' => env('IMAP_MARK_AS_READ', false),
        'delete_after_processing' => env('IMAP_DELETE_AFTER', false),
        'fetch_interval' => env('IMAP_FETCH_INTERVAL', 5), // minutes
    ],

    /*
    |--------------------------------------------------------------------------
    | Email Processing
    |--------------------------------------------------------------------------
    */
    'processing' => [
        'auto_process' => env('MAILBOX_AUTO_PROCESS', true),
        'match_by' => 'email', // email or domain
        'ignore_auto_replies' => true,
        'min_body_length' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Filters
    |--------------------------------------------------------------------------
    */
    'filters' => [
        'from_domains' => [], // Only fetch from these domains
        'exclude_domains' => ['noreply.com', 'mailer-daemon'],
        'subject_contains' => [], // Only if subject contains these words
        'since_date' => null, // Fetch emails since this date
    ],
];
