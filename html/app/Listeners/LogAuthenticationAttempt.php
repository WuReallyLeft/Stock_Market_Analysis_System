<?php

namespace App\Listeners;

use App\Models\LoginLog;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Request;

class LogAuthenticationAttempt
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(object $event): void
    {
        if ($event instanceof Login) {
            LoginLog::create([
                'user_id' => $event->user->id,
                'email_attempt' => $event->user->email,
                'ip_address' => Request::ip(),
                'status' => 'success',
            ]);
        } elseif ($event instanceof Failed) {
            LoginLog::create([
                'user_id' => null, // No user ID for failed attempts
                'email_attempt' => $event->credentials['email'] ?? null,
                'ip_address' => Request::ip(),
                'status' => 'failed',
            ]);
        }
    }
}