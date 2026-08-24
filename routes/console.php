<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('send:test-email {email}', function ($email) {
    Mail::to($email)->send(new \App\Mail\TestMail());
    $this->info("Test email sent successfully to {$email}!");
})->purpose('Send a test email to verify SMTP connection');
