<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml"
    xmlns:o="urn:schemas-microsoft-com:office:office">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Beljwar</title>
</head>

<body style="margin: 0; color: #fff; background: #1BD1EA;">

    <div marginwidth="0" marginheight="0">
    <div marginwidth="0" marginheight="0" id="" dir="ltr" style="background-color: #1BD1EA;  margin:0;padding:20px 0 20px 0;width:100%; margin: 0;">

    <table border="0" cellpadding="0" cellspacing="0" height="100%" width="100%" style="background-color: #1BD1EA;">
        <tbody>
            <tr>
                <td align="center" valign="top">
                    <table border="0" cellpadding="0" cellspacing="0" width="600" style="background:#1BD1EA;border-radius:10px!important;overflow: hidden;">
                        <tbody>
                            <tr>
                                <td style="background: #0D4752;">
                                    <div style="padding: 15px 20px; background:#0D4752; padding-bottom: 15px;">
                                        <table style="background:#0D4752; font-family: Roboto,RobotoDraft,Helvetica,Arial,sans-serif;font-size:14px;width: 100%;">
                                            <tbody>
                                                <tr>
                                                    <td>
                                                        
                                                        <img src="{{ url("/images/user-logo.png")}}" alt="" style="max-width: 120px; margin-bottom: 0px; ">
                                                    </td>

                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </td>
                            </tr>
                        <tr>
                            <td align="center" valign="top" style="background: #fff;">
                                <table border="0" cellpadding="0" cellspacing="0" width="600" style="background: #fff;">
                                    <tbody>
                                    <tr>
                                        <td valign="top" style="background-color: #fff;   padding:0;">
                                            <table border="0" cellpadding="20" cellspacing="0" width="100%" style="font-family: Roboto,RobotoDraft,Helvetica,Arial,sans-serif;">
                                                <tbody>
                                                <tr>
                                                    <td valign="top" style="padding-bottom: 0px;">

                                                        <div  style="color:#000;font-family: Roboto,RobotoDraft,Helvetica,Arial,sans-serif;font-size:14px;line-height:150%;text-align:left;margin-top: 0px">
                                                            <h4 style="font-weight: 600; font-size: 18px; color: #000;margin-top: 0;">Dear {{$user->name ?? $user->first_name . ' ' . $user->last_name}},</h4>
                                                            <p style="margin:0 0 14px; font-size: 16px; line-height: 26px; color: #000; text-align: left;"> Your rescedule request processed
                                                                @if($booking_list->reschedule_price > 0)
                                                                You will get an extra amount of {{$booking_list->reschedule_price}} on the bording time
                                                            @endif
                                                            
                                                            @if($booking_list->reschedule_refund_amount > 0)
                                                                Please pay refund of  {{$booking_list->reschedule_refund_amount}} after completing the reservation
                                                            @endif
                                                            </p>
                                                            <h4 style="font-weight: 600; font-size: 18px; color: #0D4752;margin-top: 0; margin-bottom: 10px;">Customer Details</h4>
                                                            <table width="100%" style="line-height: 28px; font-size: 14px;" cellpadding="0" cellspacing="0" role="presentation">
                                                                <tbody>
                                                                    <tr>
                                                                        <td style="width: 40%;border: 1px solid #eee; padding: 5px;">Customer Name :</td>
                                                                        <th style="border: 1px solid #eee; padding: 5px; text-align: right">{{$booking->first_name}} {{$booking->last_name}}</th>
                                                                    </tr>
                                                                    <tr>
                                                                        <td style="width: 40%;border: 1px solid #eee; padding: 5px;">Customer Phone Number:</td>
                                                                        <th style="border: 1px solid #eee; padding: 5px; text-align: right"> +{{$booking->dial_code}} {{$booking->phone_number}} </th>
                                                                    </tr>
                                                                    <tr>
                                                                        <td style="width: 40%;border: 1px solid #eee; padding: 5px;">Customer Email:</td>
                                                                        <th style="border: 1px solid #eee; padding: 5px; text-align: right">{{$booking->email}}</th>
                                                                    </tr>
                                                                </tbody>
                                                            </table>
                                                            <h4 style="font-weight: 600; font-size: 18px; color: #0D4752;margin-top: 0; margin-bottom: 10px;">Booking Details</h4>
                                                            
                                                            <table width="100%" style="line-height: 28px; font-size: 14px;" cellpadding="0" cellspacing="0" role="presentation">
                                                                <tbody>
                                                                    
                                                                    <tr>
                                                                        <td style="width: 40%;border: 1px solid #eee; padding: 5px;">Yacht Name:</td>
                                                                        <th style="border: 1px solid #eee; padding: 5px; text-align: right">{{$booking->yatch->name}}</th>
                                                                    </tr>
                                                                    <tr>
                                                                        <td style="width: 40%;border: 1px solid #eee; padding: 5px;">Location :</td>
                                                                        <th style="border: 1px solid #eee; padding: 5px; text-align: right">{{$booking->yatch->location}}</th>
                                                                    </tr>
                                                                    <tr>
                                                                        <td style="width: 40%;border: 1px solid #eee; padding: 5px;">Number of Guest:</td>
                                                                        <th style="border: 1px solid #eee; padding: 5px; text-align: right">{{$booking->yatch->capacity}}</th>
                                                                    </tr>
                                                                    <tr>
                                                                        <td style="width: 40%;border: 1px solid #eee; padding: 5px;">Schedule Date and Time:</td>
                                                                        <th style="border: 1px solid #eee; padding: 5px; text-align: right">{{web_date_in_timezone($booking->booking_date,'d-M-Y')}}, {{date('h:i:s A', strtotime($booking->slot_from))}} - {{date('h:i:s A', strtotime($booking->slot_to))}}</th>
                                                                    </tr>
                                                                    <tr>
                                                                        <td style="width: 40%;border: 1px solid #eee; padding: 5px;">Duration:</td>
                                                                        @php
                                                                        // Ensure you're only working with time parts
                                                                        $startTime = strtotime(date('H:i:s', strtotime($booking->slot_from)));
                                                                        $endTime = strtotime(date('H:i:s', strtotime($booking->slot_to)));

                                                                        // Calculate the difference in seconds
                                                                        $timeDifferenceInSeconds = $endTime - $startTime;

                                                                        // Handle potential negative difference if time crosses midnight
                                                                        if ($timeDifferenceInSeconds < 0) {
                                                                            // Add 24 hours to the end time
                                                                            $timeDifferenceInSeconds += 24 * 3600;
                                                                        }

                                                                        // Convert the difference to hours
                                                                        $hours = $timeDifferenceInSeconds / 3600;


                                                                        @endphp
                                                                        <th style="border: 1px solid #eee; padding: 5px; text-align: right">{{$hours}}Hrs</th>
                                                                    </tr>
                                                                    <tr>
                                                                        <td style="width: 40%;border: 1px solid #eee; padding: 5px;">Yacht Price:</td>
                                                                        <th style="border: 1px solid #eee; padding: 5px; text-align: right">AED {{$booking->sub_total}}</th>
                                                                    </tr>
                                                                    @if(isset($booking->discount) && $booking->discount > 0)
                                                                        <tr>
                                                                            <td style="width: 40%;border: 1px solid #eee; padding: 5px;">Discount:</td>
                                                                            <th style="border: 1px solid #eee; padding: 5px; text-align: right">AED {{$booking->discount}}</th>
                                                                        </tr>
                                                                    @endif

                                                                    <tr>
                                                                        <td style="width: 40%;border: 1px solid #eee; padding: 5px;">VAT:</td>
                                                                        <th style="border: 1px solid #eee; padding: 5px; text-align: right">AED {{$booking->tax}}</th>
                                                                    </tr>
                                                                    <tr>
                                                                        <th style="width: 40%;border: 1px solid #eee; padding: 5px;">Prev Grand Total:</th>
                                                                        <th style="border: 1px solid #eee; padding: 5px; text-align: right">AED {{$booking->grand_total}}</th>
                                                                    </tr>
                                                                    @if($booking_list->reschedule_price > 0)
                                                                     <tr>
                                                                        <th style="width: 40%;border: 1px solid #eee; padding: 5px;">Extra Amount to pay:</th>
                                                                        <th style="border: 1px solid #eee; padding: 5px; text-align: right">AED {{(float)$booking_list->reschedule_price}}</th>
                                                                    </tr>
                                                                    @endif
                                                                    
                                                                    @if($booking_list->reschedule_refund_amount > 0)
                                                                    <tr>
                                                                        <th style="width: 40%;border: 1px solid #eee; padding: 5px;">Refund Amount on Reschedule:</th>
                                                                        <th style="border: 1px solid #eee; padding: 5px; text-align: right">AED {{(float)$booking_list->reschedule_refund_amount}}</th>
                                                                    </tr>
                                                                    @endif
                                                                    
                                                                    @if($booking_list->new_grand_total > 0)
                                                                    <tr>
                                                                        <th style="width: 40%;border: 1px solid #eee; padding: 5px;">Grand Total:</th>
                                                                        <th style="border: 1px solid #eee; padding: 5px; text-align: right">AED {{(float)$booking_list->new_grand_total}}</th>
                                                                    </tr>
                                                                    @endif
                                                                </tbody>
                                                            </table>


                                                            <h4 style="font-weight: 600; font-size: 18px; color: #0D4752;margin-top: 15px; margin-bottom: 10px;">Captain Details</h4>


                                                            <table width="100%" style="line-height: 28px; font-size: 14px;" cellpadding="0" cellspacing="0" role="presentation">
                                                                <tbody>
                                                                    <tr>
                                                                        <td style="width: 40%;border: 1px solid #eee; padding: 5px;">Captain Name :</td>
                                                                        <th style="border: 1px solid #eee; padding: 5px; text-align: right">{{$booking->yatch->captain_name}}</th>
                                                                    </tr>
                                                                    <tr>
                                                                        <td style="width: 40%;border: 1px solid #eee; padding: 5px;">Captain Phone Number:</td>
                                                                        <th style="border: 1px solid #eee; padding: 5px; text-align: right">+{{$booking->yatch->captain_dial_code}} {{$booking->yatch->captain_phone}}</th>
                                                                    </tr>
                                                                </tbody>
                                                            </table>

                                                            
                                                            <p style="margin:20px 0 14px; font-size: 16px; line-height: 26px; color: #000; text-align: left;">
                                                                Best regards,
                                                                <br>
                                                                Beljwar Team
                                                            </p>



                                                        </div>
                                                    </td>
                                                </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                        <tr>
                            <td style="background: #0D4752;">
                                <div style="padding: 20px; background: #0D4752;">
                                    <table style="background: #0D4752; font-family: Roboto,RobotoDraft,Helvetica,Arial,sans-serif;font-size:14px;width: 100%;">
                                        <tbody>

                                            <tr>
                                                <td style="width: 100%;" colspan="2">
                                                    <table style="font-size: 16px; width: 100%;">
                                                        <tbody>


                                                            <tr>
                                                                <td colspan="2" valign="middle"
                                                                    style="padding:0;border:0;color:#fff;font-family:Arial;font-size:12px;line-height:125%;text-align:center; background: #0D4752;">
                                                                    <p style="color: #fff; padding-top: 20px; font-style: 16px; margin-top: 0px">
                                                                        © 2024 Beljwar. All Rights Reserved.</p>
                                                                </td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </td>
            </tr>

        </tbody>
    </table>

</div>
</div>

</body>

</html>
