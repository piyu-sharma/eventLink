<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class TestEmail extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:test-email {email? : The email address to send to}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test email configuration by sending a test email';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = $this->argument('email') ?? 'ben.b.boisclair@gmail.com';

        $this->info('Testing email configuration...');
        $this->info('Sending to: '.$email);

        try {
            Mail::raw('This is a test email from EventLink. If you receive this, your email configuration is working correctly!', function ($message) use ($email) {
                $message->to($email)
                    ->subject('EventLink - Test Email');
            });

            $this->info('✅ Test email sent successfully!');
            $this->info('Check your inbox at: '.$email);

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error('❌ Failed to send email!');
            $this->error('Error: '.$e->getMessage());

            return Command::FAILURE;
        }
    }
}
