<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Bookings;
use App\Services\FirebaseService;
use App\Services\FirebasePushNotificationService;
use Illuminate\Support\Facades\Mail;

class SendBookingNotificationProvider extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-booking-notification-provider {id}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    protected $firebaseService;
    protected $notificationService;
    protected $database;

    public function __construct(FirebaseService $firebaseService,FirebasePushNotificationService $notificationService)
     {
         parent::__construct();
 
         $this->database = $firebaseService->getDatabase();
         $this->notificationService = $notificationService;
         
     }
    public function handle()
    {
        //
        $id = $this->argument("id");
        $booking = Bookings::with(['provider'])->where(['id'=>$id])->get();
        if($booking->count() > 0){
            $booking = $booking->first();
            
                $notification_id = time();
                $ntype= '';
                if($booking->booking_status == config('global.order_status_pending')){
                    $ntype = 'pending_booking_provider';
                    $title = "New Booking";
                    $description = "You have new booking";
                    if($booking->booking_type=='yatch'){
                        $this->sendYatchEmail($booking);

                    }
                    elseif($booking->booking_type=='pacakge'){
                        $this->sendPackageEmail($booking);
                    }
                }

                if($booking->booking_status == config('global.order_status_accepted')){
                    $ntype = 'booking_accepted_provider';
                    $title = "Booking Accepted";
                    $description = "Your booking #".$booking->booking_id." has been accepted";
                }
                if($booking->booking_status == config('global.order_completed')){
                    $ntype = 'booking_completed_provider';
                    $title = "Booking Completed";
                    $description = "Your booking #".$booking->booking_id." has been completed";
                }

                if($booking->booking_status == config('global.order_status_cancelled')){
                    $ntype = 'booking_cancelled_provider';
                    $title = "Booking Cancelled";
                    $description = "Your booking #".$booking->booking_id." has been cancelled";
                }

                if($ntype){
                    
                    $customer = $booking->provider;

                    if (!empty($customer->firebase_user_key)) {
                        $notification_data["Nottifications/" . $customer->firebase_user_key . "/" . $notification_id] = [
                            "title" => $title,
                            "description" => $description,
                            "notificationType" => $ntype,
                            "createdAt" => gmdate("d-m-Y H:i:s", $notification_id),
                            "order_id" => (string) $id,
                            "url" => "",
                            "imageURL" => '',
                            "read" => "0",
                            "seen" => "0",
                        ];
                        $this->database->getReference()->update($notification_data);
                    }
                    if (!empty($customer->user_device_token)) {
                        $result = $this->notificationService->sendNotification("$customer->user_device_token",
                            [
                                "title" => $title,
                                "body" => $description
                            ],
                            [
                                "type" => $ntype,
                                "notificationID" => (string)$notification_id,
                                "order_id" => (string) $id,
                                "imageURL" => "",
                            ]);
                        printr($result);
                    }
                }



            
        }
    }
    public function sendYatchEmail($booking)
    {

        $user = \App\Models\User::where(['id'=>$booking->provider])->first();
        $booking = Bookings::with(['package','yatch','booking_addons','booking_addons.addon_product','booking_products','booking_products.product','category_texts'])->where(['id'=>$booking->id])->first();
        Mail::send('emails.booking-yatch-provider', compact('user','booking'), function($message) use ($user) {
            $message->to($user->email);
            $message->subject('New Booking');
            
            
        });
    }

    public function sendPackageEmail($booking){
        $user = \App\Models\User::where(['id'=>$booking->customer])->first();
        $package_exttra_hour_price = 0;
        $booking_list = Bookings::with(['package','yatch','booking_addons','booking_addons.addon_product','booking_products','booking_products.product','category_texts'])->where(['id'=>$booking->id])->first();
        Mail::send('emails.booking-package-provider', compact('user','booking_list', 'package_exttra_hour_price'), function($message) use ($user) {
            $message->to($user->email);
            $message->subject('New Booking');
            
            
        });
    }
}
