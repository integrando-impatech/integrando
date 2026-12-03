<?php

namespace App\Accounts;

use App\Mail\ResetPassword;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * The page puts this job in the queue for any address, so its answer says nothing about accounts.
 */
class SendPasswordLink implements ShouldQueue
{
    use Queueable;

    public function __construct(private string $email) {}

    public function handle(): void
    {
        if ($user = User::firstWhere('email', $this->email)) {
            Mail::to($user->email)->queue(new ResetPassword(
                AccountLink::to('reset-password', $user, now()->addHour()),
            ));
        }
    }
}
