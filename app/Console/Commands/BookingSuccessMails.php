<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use App\Models\Bookings;
use App\Models\Vendor\VendorPackage;
use App\Models\User;
use DB,Validator,DateTime;

class BookingSuccessMails extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:booking-success-mails {id}';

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
        //printr($booking->toArray());
        $user_id= $booking->user_id;
        $user=User::find($user_id);
        
        $package_exttra_hour_price = $booking->package_extra_hours;
        if (!empty($booking->package_id)) {
                        $package = VendorPackage::find($booking->package_id);
                        $booking_list = $booking;

                        $mailbody =  view("emails.booking-package",compact('booking_list', 'user', 'package', 'package_exttra_hour_price'));
                        send_email($user->email,'New Booking',$mailbody);
                        
                        if($user->email != $booking->email){
                            echo $booking->email;
                            $mailbody =  view("emails.booking-package_someone",compact('booking_list', 'user', 'package', 'package_exttra_hour_price'));
                            send_email($booking->email,'New Booking',$mailbody);
                        }
                        
                        $mailbody =  view("emails.booking-package-provider",compact('booking_list', 'user', 'package', 'package_exttra_hour_price'));
                        send_email(User::find($booking->provider_user_id)->email,'New Booking',$mailbody);
                    
                    } else {
                        $mailbody =  view("emails.booking-yatch",compact('booking', 'user'));
                        send_email($user->email,'New Booking',$mailbody);
                        
                        if($user->email != $booking->email){
                            $mailbody =  view("emails.booking-yatch_someone",compact('booking', 'user'));
                            send_email($booking->email,'New Booking',$mailbody);
                        }
                        $mailbody =  view("emails.booking-yatch-provider",compact('booking', 'user'));
                        send_email(User::find($booking->provider_user_id)->email,'New Booking',$mailbody);
                    
                    }
                    
                    try{
                        $name = $user->name ?? $user->first_name . ' ' . $user->last_name;
                            
                        if (!empty($booking->package_id)) {
                            $package = VendorPackage::find($booking->package_id);
                            $total = (string) ((int)$booking->grand_total);
                
                            $wp_message = "Dear {$name},
                            
                            Thank you for booking with Beljwar! We’re excited to confirm your reservation. Below are your booking details:
                            
                            Booking Details:
                            
                            Package Name: {$package->name}
                            Yacht Name: {$yatch->name}
                            Location: {$package->location}
                            Number of Guests: {$yatch->capacity}
                            Schedule Date and Time: " . web_date_in_timezone($booking->booking_date, 'd-M-Y') . ", " . date('h:i:s A', strtotime($booking->slot_from)) . " - " . date('h:i:s A', strtotime($booking->slot_to)) . "
                            Package Price: AED {$booking->sub_total}
                            Addons: AED {$booking->add_on_total}
                            Extra Products: AED {$booking->extra_product_prices}
                            Discount: AED {$booking->discount}";
                            // Add Extra Products if applicable
                            if (!empty($booking->coupon_discount) && $booking->coupon_discount != 0) {
                                $wp_message .= "Coupon Discount: AED {$booking->coupon_discount}";
                            }
                            $wp_message = "VAT: AED {$booking->tax}
                            Extra Hours: {$package_exttra_hour_price}
                            Grand Total: AED {$total}
                            
                            Captain Details:
                            
                            Captain Name: {$yatch->captain_name}
                            Captain Phone Number: +{$yatch->captain_dial_code} {$yatch->captain_phone}
                            
                            Best regards,
                            Beljwar Team";
                            
                        } else{
                            
                            $wp_message = "Dear {$name},

                                Thank you for booking with Beljwar! We’re excited to confirm your reservation. Below are your booking details:

                                Booking Details:

                                Yacht Name: {$yatch->name}
                                Location: {$yatch->location}
                                Number of Guests: {$yatch->capacity}
                                Schedule Date and Time: " . web_date_in_timezone($booking->booking_date, 'd-M-Y') . ", " . date('h:i:s A', strtotime($booking->slot_from)) . " - " . date('h:i:s A', strtotime($booking->slot_to)) . "
                                Yacht Price: AED {$booking->sub_total}";

                                // Add Extra Products if applicable
                                if (!empty($booking->extra_product_prices) && $booking->extra_product_prices != 0) {
                                    $wp_message .= "\nExtra Products: AED {$booking->extra_product_prices}";
                                }

                                // Add Discount if applicable
                                if (!empty($booking->discount) && $booking->discount != 0) {
                                    $wp_message .= "\nDiscount: AED {$booking->discount}";
                                }

                                $wp_message .= "
                                VAT: AED {$booking->tax}
                                Grand Total: AED {$booking->grand_total}

                                Captain Details:

                                Captain Name: {$yatch->captain_name}
                                Captain Phone Number: +{$yatch->captain_dial_code} {$yatch->captain_phone}

                                Best regards,
                                Beljwar Team";


                        }
                            
                        // Now send the message using sendMessage function
                        $response = $this->sendMessage('+'. $booking->dial_code . $booking->phone_number, $wp_message);
                        Log::error('General Exception', [
                            'message' => $response
                        ]);
                        } catch (\GuzzleHttp\Exception\RequestException $e) {
                            // Catch and log Guzzle HTTP request exceptions
                            Log::error('Guzzle Request Exception', [
                                'message' => $e->getMessage(),
                                'request' => $e->getRequest(),
                                'response' => $e->hasResponse() ? $e->getResponse()->getBody()->getContents() : null
                            ]);
                        } catch (\Exception $e) {
                            // Catch all other exceptions and log them
                            Log::error('General Exception', [
                                'message' => $e->getMessage(),
                                'trace' => $e->getTraceAsString()
                            ]);
                        }
    }
}
