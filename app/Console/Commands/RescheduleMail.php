<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Bookings;
use App\Models\Vendor\VendorPackage;
use App\Models\User;

class RescheduleMail extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:reschedule-mail {id}';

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
        //
        $id = $this->argument("id");
        $booking = Bookings::find($id);
        $user_id= $booking->user_id;
        $user=User::find($user_id);
        if (!empty($booking->package_id)) {
            $package = VendorPackage::find($booking->package_id);
            $booking_list = $booking;

            $mailbody =  view("emails.booking-package_reschedule",compact('booking_list', 'user', 'package'));
            send_email($user->email,'Reschedule Booking',$mailbody);
            
            $mailbody =  view("emails.booking-package-provider_reschedule",compact('booking_list', 'user', 'package'));
            send_email(User::find($booking->provider_user_id)->email,'Reschedule Booking',$mailbody);
        
        } else {
            $mailbody =  view("emails.booking-yatch_reschedule",compact('booking', 'user'));
            send_email($user->email,'Reschedule Booking',$mailbody);
            
            $mailbody =  view("emails.booking-yatch-provider_reschedule",compact('booking', 'user'));
            send_email(User::find($booking->provider_user_id)->email,'Reschedule Booking',$mailbody);
        
        }
    }
}
