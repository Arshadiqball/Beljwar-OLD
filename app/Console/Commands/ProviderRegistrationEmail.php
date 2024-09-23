<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class ProviderRegistrationEmail extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-provider-registration-email {user_id}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $user_id = $this->argument('user_id');
        $user = \App\Models\User::where(['id'=>$user_id])->get();
        if($user->count() > 0){
          $user = $user->first();
          $this->sendEmail($user);
        }
    }

    public function sendEmail($user)
    {
        Mail::send('emails.provider-email', compact('user',), function($message) use ($user) {
            $message->to($user->email);
            $message->subject('Registration Confirmation');
            
            
        });
    }
}
