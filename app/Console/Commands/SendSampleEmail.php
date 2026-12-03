<?php

namespace App\Console\Commands;

use App\Mail\Sample;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

#[Signature('mail:sample {address : Who receives the email}')]
#[Description('Put a sample email in the queue, to check that emails leave')]
class SendSampleEmail extends Command
{
    public function handle(): void
    {
        Mail::to($this->argument('address'))->queue(new Sample);

        $this->info('The email is in the queue. It leaves when the scheduled task runs, in at most one minute.');
    }
}
