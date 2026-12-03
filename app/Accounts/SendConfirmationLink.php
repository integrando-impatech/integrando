<?php

namespace App\Accounts;

use App\Enums\Role;
use App\Mail\ConfirmAddress;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * The page puts this job in the queue for any address, so its answer says nothing about accounts.
 */
class SendConfirmationLink implements ShouldQueue
{
    use Queueable;

    public function __construct(private string $email) {}

    public function handle(): void
    {
        $user = User::firstWhere('email', $this->email);

        // A tutor whom an admin created confirms the address when choosing the first password.
        if ($user?->role === Role::Student && ! $user->isConfirmed()) {
            Mail::to($user->email)->queue(new ConfirmAddress(
                AccountLink::to('confirm-email', $user, now()->addHour()),
            ));
        }
    }
}
