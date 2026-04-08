<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\CampaignController;
use App\Http\Controllers\Web\BloggerController;
use App\Http\Controllers\Web\TemplateController;
use App\Http\Controllers\Web\QuoteController;
use App\Http\Controllers\Web\GmailController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\SettingsController;
use App\Http\Controllers\Web\SystemController; 
use App\Http\Controllers\WebhookController;


// Authentication routes (if using Laravel Breeze/UI)
require __DIR__.'/auth.php';

Route::post('/webhooks/bounce', [WebhookController::class, 'handleBounce']);
Route::get('/track/open/{token}', [WebhookController::class, 'trackOpen'])->name('track.email.open');
Route::get('/track/click/{token}', [WebhookController::class, 'trackClick'])->name('track.email.click');
Route::get('/unsubscribe', [WebhookController::class, 'unsubscribe'])->name('unsubscribe');



Route::get('/', [DashboardController::class, 'index'])->name('dashboard')->middleware('auth');
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard')->middleware('auth');
Route::get('/api/dashboard/stats', [DashboardController::class, 'getStats'])->name('api.dashboard.stats');

// Campaigns
Route::middleware('auth')->prefix('campaigns')->group(function () {
    Route::get('/', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::get('/create', [CampaignController::class, 'create'])->name('campaigns.create');
    Route::post('/', [CampaignController::class, 'store'])->name('campaigns.store');
    Route::get('/{campaign}', [CampaignController::class, 'show'])->name('campaigns.show');
    Route::get('/{campaign}/edit', [CampaignController::class, 'edit'])->name('campaigns.edit');
    Route::put('/{campaign}', [CampaignController::class, 'update'])->name('campaigns.update');
    Route::delete('/{campaign}', [CampaignController::class, 'destroy'])->name('campaigns.destroy');
    
    // Campaign status routes
    Route::post('/{campaign}/launch', [CampaignController::class, 'launch'])->name('campaigns.launch');
    Route::post('/{campaign}/pause', [CampaignController::class, 'pause'])->name('campaigns.pause');
    Route::post('/{campaign}/resume', [CampaignController::class, 'resume'])->name('campaigns.resume');
    
    // Filter routes
    Route::get('/status/running', [CampaignController::class, 'running'])->name('campaigns.running');
    Route::get('/status/scheduled', [CampaignController::class, 'scheduled'])->name('campaigns.scheduled');
    Route::get('/status/completed', [CampaignController::class, 'completed'])->name('campaigns.completed');
});

// Bloggers
Route::middleware('auth')->prefix('bloggers')->group(function () {
    Route::get('/', [BloggerController::class, 'index'])->name('bloggers.index');
    Route::get('/create', [BloggerController::class, 'create'])->name('bloggers.create');
    Route::post('/', [BloggerController::class, 'store'])->name('bloggers.store');
    Route::get('/{blogger}', [BloggerController::class, 'show'])->name('bloggers.show');
    Route::get('/{blogger}/edit', [BloggerController::class, 'edit'])->name('bloggers.edit');
    Route::put('/{blogger}', [BloggerController::class, 'update'])->name('bloggers.update');
    Route::delete('/{blogger}', [BloggerController::class, 'destroy'])->name('bloggers.destroy');
    
    // Import/Export
    Route::get('/import', [BloggerController::class, 'importForm'])->name('bloggers.import');
    Route::post('/import', [BloggerController::class, 'import'])->name('bloggers.import.process');
    Route::get('/export', [BloggerController::class, 'export'])->name('bloggers.export');
    
    // Filter routes
    Route::get('/status/blacklisted', [BloggerController::class, 'blacklisted'])->name('bloggers.blacklisted');
});

// Templates
Route::middleware('auth')->prefix('templates')->group(function () {
    Route::get('/', [TemplateController::class, 'index'])->name('templates.index');
    Route::get('/create', [TemplateController::class, 'create'])->name('templates.create');
    Route::post('/', [TemplateController::class, 'store'])->name('templates.store');
    Route::get('/{template}', [TemplateController::class, 'show'])->name('templates.show');
    Route::get('/{template}/edit', [TemplateController::class, 'edit'])->name('templates.edit');
    Route::put('/{template}', [TemplateController::class, 'update'])->name('templates.update');
    Route::delete('/{template}', [TemplateController::class, 'destroy'])->name('templates.destroy');
    
    // Additional routes
    Route::post('/{template}/test', [TemplateController::class, 'sendTest'])->name('templates.test');
    Route::post('/{template}/duplicate', [TemplateController::class, 'duplicate'])->name('templates.duplicate');
    Route::get('/categories', [TemplateController::class, 'categories'])->name('templates.categories');
});

// Price Quotes
Route::middleware('auth')->prefix('quotes')->group(function () {
    Route::get('/', [QuoteController::class, 'index'])->name('quotes.index');
    Route::get('/{quote}', [QuoteController::class, 'show'])->name('quotes.show');
    Route::delete('/{quote}', [QuoteController::class, 'destroy'])->name('quotes.destroy');
    
    // Filter routes
    Route::get('/verified', [QuoteController::class, 'verified'])->name('quotes.verified');
    Route::get('/unverified', [QuoteController::class, 'unverified'])->name('quotes.unverified');
    Route::get('/reports', [QuoteController::class, 'reports'])->name('quotes.reports');
    
    // Actions
    Route::post('/{quote}/verify', [QuoteController::class, 'verify'])->name('quotes.verify');
    Route::post('/{quote}/negotiate', [QuoteController::class, 'markAsNegotiated'])->name('quotes.negotiate');
});

// Gmail Accounts
Route::middleware('auth')->prefix('gmail')->group(function () {
    Route::get('/callback', [GmailController::class, 'handleCallback']);

});
Route::middleware('auth')->prefix('gmail')->group(function () {
    Route::get('/accounts', [GmailController::class, 'index'])->name('gmail.accounts.index');
    Route::get('/accounts/create', [GmailController::class, 'create'])->name('gmail.accounts.create');
    Route::post('/accounts', [GmailController::class, 'store'])->name('gmail.accounts.store');
    Route::get('/accounts/health', [GmailController::class, 'health'])->name('gmail.accounts.health');
    Route::post('/accounts/quick-send', [GmailController::class, 'quickSendEmail'])->name('gmail.accounts.quick-send');

    Route::get('/accounts/{account}', [GmailController::class, 'show'])->name('gmail.accounts.show');
    Route::delete('/accounts/{account}', [GmailController::class, 'destroy'])->name('gmail.accounts.destroy');
    
    // Connection routes
    Route::get('/auth/url', [GmailController::class, 'getAuthUrl'])->name('gmail.auth.url');
    Route::get('/auth/callback', [GmailController::class, 'handleCallback'])->name('gmail.auth.callback');
    
    // Actions
    Route::match(['post', 'get'], '/accounts/{account}/test', [GmailController::class, 'testConnection'])->name('gmail.accounts.test');
    Route::match(['post', 'get'], '/accounts/{account}/refresh', [GmailController::class, 'refreshToken'])->name('gmail.accounts.refresh');
    Route::post('/accounts/{account}/verify', [GmailController::class, 'verifyAccount'])->name('gmail.accounts.verify');

});

// Reports
Route::middleware('auth')->prefix('reports')->group(function () {
    Route::get('/', [ReportController::class, 'dashboard'])->name('reports.dashboard');
    Route::get('/campaigns', [ReportController::class, 'campaigns'])->name('reports.campaigns');
    Route::get('/bloggers', [ReportController::class, 'bloggers'])->name('reports.bloggers');
    Route::get('/email', [ReportController::class, 'email'])->name('reports.email');
    Route::get('/export', [ReportController::class, 'export'])->name('reports.export');
});

// Settings
Route::middleware('auth')->prefix('settings')->group(function () {
    Route::get('/', [SettingsController::class, 'general'])->name('settings.general');
    Route::put('/', [SettingsController::class, 'updateGeneral'])->name('settings.general.update');
    
    Route::get('/email', [SettingsController::class, 'email'])->name('settings.email');
    Route::put('/email', [SettingsController::class, 'updateEmail'])->name('settings.email.update');
    
    Route::get('/limits', [SettingsController::class, 'limits'])->name('settings.limits');
    Route::put('/limits', [SettingsController::class, 'updateLimits'])->name('settings.limits.update');
    
    // Admin only
    Route::middleware('can:manage_users')->group(function () {
        Route::get('/users', [SettingsController::class, 'users'])->name('settings.users');
        Route::get('/users/{user}', [SettingsController::class, 'showUser'])->name('settings.users.show');
        Route::put('/users/{user}', [SettingsController::class, 'updateUser'])->name('settings.users.update');
        Route::delete('/users/{user}', [SettingsController::class, 'deleteUser'])->name('settings.users.delete');
    });
    
    Route::get('/api', [SettingsController::class, 'api'])->name('settings.api');
    Route::post('/api', [SettingsController::class, 'generateApiKey'])->name('settings.api.generate');
    Route::delete('/api/{token}', [SettingsController::class, 'revokeApiKey'])->name('settings.api.revoke');

    Route::get('/profile', [SettingsController::class, 'profile'])->name('settings.profile');
    Route::put('/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile.update');
});

// System (Admin only)
Route::middleware(['auth', 'role:admin'])->prefix('system')->group(function () {
    Route::get('/health', [SystemController::class, 'health'])->name('system.health');
    Route::get('/queue', [SystemController::class, 'queue'])->name('system.queue');
    Route::get('/logs', [SystemController::class, 'logs'])->name('system.logs');
    Route::get('/backup', [SystemController::class, 'backup'])->name('system.backup');
    Route::post('/backup/create', [SystemController::class, 'createBackup'])->name('system.backup.create');
    Route::post('/clear-cache', [SystemController::class, 'clearCache'])->name('system.clear-cache');
});


// Support pages
Route::get('/docs', function () {
    return view('docs.index');
})->name('docs')->middleware('auth');

Route::get('/help', function () {
    return view('help.index');
})->name('help')->middleware('auth');