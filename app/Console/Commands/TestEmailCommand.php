<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Mail\TestMail;
use Illuminate\Support\Facades\Mail;

class TestEmailCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'send:test-email {email}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send a test email to verify SMTP connection';

    /**
     * Execute the console command.
     */
    public function handle($email)
    {
        Mail::to($email)->send(new TestMail());

        $this->info("Test email sent successfully to {$email}!");
    }
}
