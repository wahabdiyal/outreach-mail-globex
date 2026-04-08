<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Campaign Mail System Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the multi-threaded campaign mail system including
    | worker settings, checkpoints, and rate limiting.
    |
    */

    // Batch processing
    'batch_size' => env('CAMPAIGN_BATCH_SIZE', 50),

    // Worker configuration
    'workers' => [
        'orchestrator' => env('CAMPAIGN_ORCHESTRATOR_COUNT', 1),
        'queue' => env('CAMPAIGN_QUEUE_WORKERS', 3),
        'sender' => env('CAMPAIGN_SENDER_WORKERS', 5),
        'retry' => env('CAMPAIGN_RETRY_WORKERS', 2),
        'listener' => env('CAMPAIGN_LISTENER_WORKERS', 2),
    ],

    // Heartbeat and health monitoring
    'heartbeat_interval' => env('CAMPAIGN_HEARTBEAT_INTERVAL', 30), // seconds
    'worker_timeout' => env('CAMPAIGN_WORKER_TIMEOUT', 90), // seconds before marked unhealthy
    'max_missed_heartbeats' => env('CAMPAIGN_MAX_MISSED_HEARTBEATS', 3),

    // Checkpoint configuration
    'checkpoint_interval' => env('CAMPAIGN_CHECKPOINT_INTERVAL', 50), // emails
    'checkpoint_retention_days' => env('CAMPAIGN_CHECKPOINT_RETENTION', 30),

    // Retry configuration
    'max_retries' => env('CAMPAIGN_MAX_RETRIES', 3),
    'initial_retry_delay' => env('CAMPAIGN_INITIAL_RETRY_DELAY', 60), // seconds
    'retry_delay_multiplier' => env('CAMPAIGN_RETRY_MULTIPLIER', 2),
    'max_consecutive_failures' => env('CAMPAIGN_MAX_CONSECUTIVE_FAILURES', 10),

    // Rate limiting
    'rate_limit' => [
        'emails_per_minute' => env('CAMPAIGN_EMAILS_PER_MINUTE', 20),
        'emails_per_hour' => env('CAMPAIGN_EMAILS_PER_HOUR', 500),
        'delay_between_emails' => env('CAMPAIGN_EMAIL_DELAY', 3), // seconds
    ],

    // Gmail account settings
    'gmail' => [
        'daily_limit_per_account' => env('GMAIL_DAILY_LIMIT', 100),
        'token_refresh_buffer' => env('GMAIL_TOKEN_REFRESH_BUFFER', 300), // seconds before expiry
        'connection_timeout' => env('GMAIL_CONNECTION_TIMEOUT', 30), // seconds
    ],

    // Reply processing
    'reply_processing' => [
        'poll_interval' => env('CAMPAIGN_REPLY_POLL_INTERVAL', 60), // seconds
        'bounce_detection' => env('CAMPAIGN_BOUNCE_DETECTION', true),
        'auto_blacklist_bounces' => env('CAMPAIGN_AUTO_BLACKLIST_BOUNCES', true),
    ],

    // Thread message settings
    'messages' => [
        'default_ttl' => env('CAMPAIGN_MESSAGE_TTL', 3600), // seconds
        'cleanup_after_days' => env('CAMPAIGN_MESSAGE_CLEANUP_DAYS', 7),
    ],

    // Queue names
    'queues' => [
        'orchestrator' => 'campaign-orchestrator',
        'queue_worker' => 'mail-queue-worker',
        'sender' => 'mail-sender',
        'email_sending' => 'email-sending',
        'retry_handler' => 'retry-handler',
        'listener' => 'mail-listener',
        'reply_processing' => 'reply-processing',
    ],

    // Logging
    'logging' => [
        'channel' => env('CAMPAIGN_LOG_CHANNEL', 'daily'),
        'detailed_logging' => env('CAMPAIGN_DETAILED_LOGGING', false),
    ],

];
