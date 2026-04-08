# Multi-Threaded Campaign Mail System Setup Guide

## Overview

This implementation provides a robust multi-threaded mail system with checkpoint support for pausing and resuming campaigns.

## Components

### Database Tables
Run migrations to create required tables:
```bash
php artisan migrate
```

This creates:
- `campaign_checkpoints` - Tracks campaign progress
- `campaign_worker_statuses` - Monitors worker health
- `thread_messages` - Inter-worker communication

### Models
- `CampaignCheckpoint` - Progress tracking
- `CampaignWorkerStatus` - Worker monitoring
- `ThreadMessage` - Message passing

### Services
- `CampaignCheckpointService` - Checkpoint operations
- `InterThreadMessenger` - Worker communication

### Jobs
Located in `app/Jobs/Workers/`:
- `CampaignOrchestrator` - Master orchestrator
- `MailQueueWorker` - Queue processor
- `MailSenderWorker` - Email sender
- `RetryHandlerWorker` - Retry logic
- `MailListenerWorker` - Reply/bounce listener

## Local Development Setup

### 1. Queue Configuration

Update your `.env` file:
```env
QUEUE_CONNECTION=database
DB_QUEUE_CONNECTION=mysql
```

Or use sync for testing:
```env
QUEUE_CONNECTION=sync
```

### 2. Run Queue Workers

In separate terminal windows, run each queue:

```bash
# Terminal 1: Orchestrator
php artisan queue:work database --queue=campaign-orchestrator --sleep=3 --tries=1 --timeout=3600

# Terminal 2: Queue Workers (run multiple)
php artisan queue:work database --queue=mail-queue-worker --sleep=2 --tries=1 --timeout=1800

# Terminal 3: Senders (run multiple)
php artisan queue:work database --queue=mail-sender --sleep=1 --tries=3 --timeout=1800

# Terminal 4: Retry Handler
php artisan queue:work database --queue=retry-handler --sleep=10 --tries=1 --timeout=1800

# Terminal 5: Mail Listener
php artisan queue:work database --queue=mail-listener --sleep=30 --tries=1 --timeout=1800

# Terminal 6: Reply Processor
php artisan queue:work database --queue=reply-processing --sleep=5 --tries=3 --timeout=90
```

Or use a process manager like Supervisor (Linux/Mac) or Laravel Horizon for management.

### 3. Using Supervisor (Recommended for Production/Mac)

#### macOS Setup with Supervisor

Install Supervisor:
```bash
# Using Homebrew
brew install supervisor
```

Create config:
```bash
mkdir -p /usr/local/etc/supervisor.d
```

Edit `/usr/local/etc/supervisor.d/campaign-workers.conf` and add the config from `config/supervisor/campaign-workers.conf`, adjusting paths:

```ini
; Update these paths to match your project:
; /var/www/outreach → /Users/macbookpro/Downloads/project/laravel/globex/outreachshariz/outreach
; www-data → your user (check with `whoami`)
```

Start Supervisor:
```bash
# Start supervisor daemon
supervisord -c /usr/local/etc/supervisord.conf

# Reload configuration
supervisorctl -c /usr/local/etc/supervisord.conf reread
supervisorctl -c /usr/local/etc/supervisord.conf update

# Start all workers
supervisorctl -c /usr/local/etc/supervisord.conf start all

# View status
supervisorctl -c /usr/local/etc/supervisord.conf status
```

## Campaign Management Commands

### Launch Campaign
```bash
php artisan campaign:launch {campaign_id_or_slug}
php artisan campaign:launch my-campaign --workers=3 --batch-size=50 --force
```

Options:
- `--batch-size` - Emails per batch (default: 50)
- `--workers` - Number of worker threads (default: 3)
- `--force` - Force launch if already running

### Monitor Campaign
```bash
# View current status
php artisan campaign:status {campaign_id}

# Watch in real-time (refreshes every 5 seconds)
php artisan campaign:status {campaign_id} --watch --interval=5
```

Shows:
- Campaign progress percentage
- Processed/failed/remaining bloggers
- Email stats (queued, sent, failed)
- Worker health and status
- ETA for completion

### Pause Campaign
```bash
php artisan campaign:pause {campaign_id}
php artisan campaign:pause my-campaign --reason="Manual pause for review"
php artisan campaign:pause my-campaign --force
```

Creates a checkpoint and saves progress state.

### Resume Campaign
```bash
php artisan campaign:resume {campaign_id}
php artisan campaign:resume my-campaign --workers=5 --force
```

Resumes from last checkpoint, continues where it left off.

### Monitor Workers
```bash
# View all workers
php artisan campaign:workers

# View workers for specific campaign
php artisan campaign:workers {campaign_id}

# Check health and mark dead workers
php artisan campaign:workers --check-health

# Cleanup old worker data
php artisan campaign:workers --cleanup

# Show thread messages
php artisan campaign:workers {campaign_id} --messages
```

## Key Features

### Checkpoint System
- Saves progress at configurable intervals
- Allows pause/resume without losing work
- Tracks processed bloggers, emails, runtime
- Automatic failure recovery

### Multi-Threaded Workers

**CampaignOrchestrator**
- Coordinates all other workers
- Monitors worker health
- Respawns dead workers
- Manages campaign lifecycle

**MailQueueWorker** (3+ instances)
- Monitors `SentEmail` table for queued emails
- Dispatches to senders
- Respects rate limiting

**MailSenderWorker** (5+ instances)
- SMTP connection pooling
- Tracks daily Gmail limits
- Handles failures with exponential backoff
- Updates campaign stats

**RetryHandlerWorker** (2+ instances)
- Handles failed email retries
- Configurable exponential backoff
- Max retry attempts enforcement

**MailListenerWorker** (2+ instances)
- Monitors for bounces (mailer-daemon)
- Fetches new replies from Gmail
- Auto-blacklists bounced emails
- Triggers reply processing

### Inter-Thread Communication
- Thread-safe message queue (database)
- Message types: job events, status updates, errors, shutdown requests
- Acknowledgment system for critical messages
- Message TTL and expiration cleanup

### Rate Limiting
Configurable in `config/mailing.php`:
- Emails per minute
- Emails per hour
- Delay between individual emails
- Gmail daily account limits

### Retry Logic
- Exponential backoff: 60s → 120s → 240s
- Configurable max retries
- Automatic failed email requeuing

### Health Monitoring
- Heartbeat mechanism (every 30 seconds)
- Automatic stale worker detection
- Dead worker respawning
- Memory and CPU tracking

## Configuration

Edit `config/mailing.php` to customize:

```php
'batch_size' => 50,
'workers' => [
    'queue' => 3,
    'sender' => 5,
    'retry' => 2,
    'listener' => 2,
],
'heartbeat_interval' => 30,
'max_retries' => 3,
'initial_retry_delay' => 60,
'retry_delay_multiplier' => 2,
```

Or use `.env` variables:
```env
CAMPAIGN_BATCH_SIZE=50
CAMPAIGN_SENDER_WORKERS=5
CAMPAIGN_MAX_RETRIES=3
CAMPAIGN_EMAIL_DELAY=3
GMAIL_DAILY_LIMIT=100
```

## Database Indexes

The system uses indexes on:
- `campaign_checkpoints(campaign_id, state)`
- `campaign_worker_statuses(campaign_id, worker_type)`
- `thread_messages(campaign_id, message_type, is_processed)`
- `sent_emails(campaign_id, status)`

## Logging

Logs go to `storage/logs/`:
- `campaign-orchestrator.log`
- `mail-queue-worker.log`
- `mail-sender.log`
- `retry-handler.log`
- `mail-listener.log`
- `reply-processor.log`

Enable detailed logging in `config/mailing.php`:
```php
'logging' => [
    'detailed_logging' => true,
]
```

## Troubleshooting

### Workers not starting
```bash
php artisan queue:failed
php artisan queue:failed:show
php artisan queue:retry all
```

### Checkpoint issues
```bash
# View checkpoints
php artisan tinker
>>> App\Models\CampaignCheckpoint::where('campaign_id', 1)->get();

# View worker statuses
>>> App\Models\CampaignWorkerStatus::where('campaign_id', 1)->get();

# View thread messages
>>> App\Models\ThreadMessage::where('campaign_id', 1)->get();
```

### Clear stale data
```bash
php artisan campaign:workers --cleanup
```

### Reset campaign
```bash
# Pause the campaign
php artisan campaign:pause {id}

# Delete checkpoint and workers
>>> CampaignCheckpoint::where('campaign_id', 1)->delete();
>>> CampaignWorkerStatus::where('campaign_id', 1)->delete();
>>> ThreadMessage::where('campaign_id', 1)->delete();

# Relaunch
php artisan campaign:launch {id}
```

## Performance Tips

1. **Adjust worker count** based on CPU cores and Gmail accounts
2. **Increase batch size** for faster processing (larger memory use)
3. **Use Redis** for queue (faster than database)
4. **Monitor heartbeats** - indicates worker issues
5. **Rate limit appropriately** to avoid Gmail API throttling

## API Integration

You can also control campaigns programmatically:

```php
use App\Models\Campaign;
use App\Services\CampaignCheckpointService;

$campaign = Campaign::find(1);

// Launch
$campaign->launch();

// Get progress
$progress = $campaign->getCheckpointProgress();

// Pause
$campaign->pause('Manual review needed');

// Resume
$campaign->resume();

// Get stats
$stats = app(CampaignCheckpointService::class)->getCampaignStats($campaign);
```

## Support

For issues or questions, check:
- Logs in `storage/logs/`
- Database tables for state
- Thread messages for communication
- Worker status for health
