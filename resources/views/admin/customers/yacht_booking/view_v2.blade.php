@extends('admin.template.layout')

@section('header')
<link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/datatables.css">
<link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/custom_dt_customer.css">

<style>
    .card {
        /* border: #f9af14 5px solid; */
        border: #1BD1EA 1px solid;
        border-radius: 15px;
        overflow: hidden;
        /*height: 100%;*/
    }

    .addon-list hr:last-child {
        display: none;
    }

    .addon-list h6,
    .card-body h6 {
        color: #1D3466;
        margin: 0;
        font-size: 16px;
        line-height: normal;
    }

    .guest-hours-list .hours {
        line-height: normal;
        padding: 10px 14px;
        border: 1px solid #eee;
        background: #eee;
        display: block;
        border-radius: 50rem;
    }

    .guest-hours-list .small-border {
        content: '';
        position: absolute;
        z-index: 0;
        top: 0;
        left: 0;
        margin: auto;
        right: auto;
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .guest-hours-list .small-border hr {
        width: 200px;
        margin-left: 0;
        border-top: 1.5px dashed #e3e2e2;
    }

    .card-header {
        background: #1bd1ea;
        color: #fff;
    }

    span.text-muted {
        margin-bottom: 5px;
        display: inline-block;
    }

    hr {
        margin-top: 15px;
        margin-bottom: 15px;
        border-top: 1px solid #f1f3f1;
    }
</style>
@stop


<?php

use App\Models\Vendor\YachtOrder;

?>

@section('content')

<?php $permission_id = "yatch_booking_view"; ?>


<div class="row">
    <div class="col-12 mb-4">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    @if ($booking->yatch->photos->count() > 0)
                    <img class="img-fluid" src="{{ get_uploaded_image_url($booking->yatch->photos[0]->filename, 'yatch') }}" style="width: 120px; border-radius: 8px; margin-right: 10px">
                    @endif
                    <h3 class="mb-0">{{$booking->yatch->name}}</h3>
                </div>
            </div>
        </div>
    </div>
    @php
    
    @endphp
    <div class="col-lg-6 mb-4">

        <div class="card">
            <h5 class="card-header mb-0">Booking Details</h5>
            <div class="card-body">
                <input type="hidden" name="user_id" id="cid" value="{{$booking->yatch->id }}">
                @csrf()
                <div class="row">
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between guest-hours-list">
                            <div>
                                <span class="text-muted">Booking Id</span>
                                <h6>#{{$booking->booking_id}}</h6>
                            </div>
                            <div class="text-right">
                                <span class="text-muted">Yacht Price</span>
                                <h6>{{$booking->grand_total}} AED</h6>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <hr>
                    </div>
                    {{-- <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between guest-hours-list">
                            <div>
                                <span class="text-muted">Yacht Rate Type</span>
                                <h6>{{ucfirst($booking->rates_type)}}</h6>
                            </div>
                            <div class="text-right">
                                <span class="text-muted">Yacht hourly rate</span><br>
                                <span class="badge badge-primary mb-0 text-capitalize" style="padding: 2px 6px; font-size: 16px; display: block; margin-left: auto; width: fit-content;">{{$booking->rate}}</span>
                            </div>
                        </div>
                    </div> --}}
                    {{-- <div class="col-12">
                        <hr>
                    </div> --}}
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between guest-hours-list">
                            <div>
                                <span class="text-muted">Booking Date</span>
                                <h6>{{web_date_in_timezone($booking->booking_date,'d-M-Y')}}</h6>
                            </div>
                            <div class="text-right">
                                <span class="text-muted">Booking Status</span><br>
                                {{-- <span class="badge badge-primary mb-0 text-capitalize" style="padding: 2px 6px; font-size: 16px; display: block; margin-left: auto; width: fit-content;">{{get_booking_status_text($booking->booking_status)}}</span> --}}
                                <select class="form-control" name="status" id="status" data-bookingid="{{$booking->id}}" data-url="{{ route('admin.change_booking.status') }}">
                                    <option value="{{$booking->booking_status}}" selected>{{ucfirst(get_booking_status_text($booking->booking_status))}}</option>
    
                                    @php
                                    $nextStatus = nextBookingStatusUpdated($booking->booking_status);
                                   
                                    @endphp
    
                                    @if ($nextStatus)
                                    <option value="{{$nextStatus}}">{{ucfirst(get_booking_status_text($nextStatus))}}</option>
    
                                    @endif
    
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <hr>

                <div class="row mt-3 align-items-center">
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between guest-hours-list">
                            <div class="small-border">
                                <hr style="margin-top: 20px;">
                            </div>
                            <div>
                                <span class="text-muted">Check in</span>
                                <h6>{{date('h:i:s A', strtotime($booking->slot_from))}}</h6>
                            </div>
                            <div class="hours position-relative">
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
                                <h6 class="position-relative mb-0 ">{{$hours}} hours</h6>

                            </div>

                            <div class="text-right">
                                <span class="text-muted">Check out</span>
                                <h6>{{date('h:i:s A', strtotime($booking->slot_to))}}</h6>
                            </div>


                        </div>
                    </div>
                    <div class="col-12">
                        <hr>
                    </div>
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">

                            <div>
                                <span class="text-muted">Date</span>
                                <h6>{{web_date_in_timezone($booking->booking_date,'d-M-Y h:i A')}}</h6>
                            </div>

                            <div class="text-right">
                                <span class="text-muted">No. of Guests</span>
                                <h6>{{$booking->yatch->capacity}}</h6>
                            </div>


                        </div>
                    </div>
                </div>

                <hr>

                <div class="d-flex align-items-center mt-3">
                    <!-- <svg width="60px" height="60px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 2c-4.4 0-8 3.6-8 8 0 5.4 7 11.5 7.3 11.8.2.1.5.2.7.2.2 0 .5-.1.7-.2.3-.3 7.3-6.4 7.3-11.8 0-4.4-3.6-8-8-8zm0 17.7c-2.1-2-6-6.3-6-9.7 0-3.3 2.7-6 6-6s6 2.7 6 6-3.9 7.7-6 9.7zM12 6c-2.2 0-4 1.8-4 4s1.8 4 4 4 4-1.8 4-4-1.8-4-4-4zm0 6c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2z" fill="#0D0D0D" />
                    </svg> -->
                    <div class="d-inline-block w-100">
                        <span class="text-muted">Starting Point</span>
                        <h6><a>{{$booking->yatch->location}}</a></h6>
                        <div>
                            <div id="map_canvas" style="height: 200px;width:100%;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>





        <!--<div class="card mt-3">-->
        <!--    <div class="card-body">-->
        <!--        <div class="d-flex align-items-center">-->
        <!--            <svg width="60px" height="60px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 2c-4.4 0-8 3.6-8 8 0 5.4 7 11.5 7.3 11.8.2.1.5.2.7.2.2 0 .5-.1.7-.2.3-.3 7.3-6.4 7.3-11.8 0-4.4-3.6-8-8-8zm0 17.7c-2.1-2-6-6.3-6-9.7 0-3.3 2.7-6 6-6s6 2.7 6 6-3.9 7.7-6 9.7zM12 6c-2.2 0-4 1.8-4 4s1.8 4 4 4 4-1.8 4-4-1.8-4-4-4zm0 6c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2z" fill="#0D0D0D"/></svg>-->
        <!--            <div>-->
        <!--                <span class="text-muted">Pickup Point</span>-->
        <!--                <h6>Dubai - UAE</h6>-->
        <!--            </div>-->
        <!--        </div>-->
        <!--    </div>-->
        <!--</div>-->

        <!--<div class="card mt-3">-->
        <!--    <h5 class="card-header mb-0">Chech In & Out, Guest Details</h5>-->
        <!--    <div class="card-body">-->
        <!--        <div class="row align-items-center">-->
        <!--            <div class="col-12">-->
        <!--                <div class="d-flex align-items-center justify-content-between guest-hours-list">-->
        <!--                    <div class="small-border"> <hr></div>-->
        <!--                    <div>-->
        <!--                        <span>Check in</span>-->
        <!--                        <h6>05:00 PM</h6>-->
        <!--                    </div>-->
        <!--                    <div class="hours position-relative">-->
        <!--                        <h6 class="position-relative mb-0 ">3 hours</h6>-->
        <!--                    </div>-->

        <!--                    <div class="text-right">-->
        <!--                        <span>Check out</span>-->
        <!--                        <h6>08:00 PM</h6>-->
        <!--                    </div>-->


        <!--                </div>-->
        <!--            </div>-->
        <!--            <div class="col-12">-->
        <!--                <hr>-->
        <!--            </div>-->
        <!--            <div class="col-12">-->
        <!--                <div class="d-flex align-items-center justify-content-between">-->

        <!--                    <div>-->
        <!--                        <span>Date</span>-->
        <!--                        <h6>15 Mar 2024</h6>-->
        <!--                    </div>-->

        <!--                    <div class="text-right">-->
        <!--                        <span>No. of Guests</span>-->
        <!--                        <h6>4 Adults & 0 Childern</h6>-->
        <!--                    </div>-->


        <!--                </div>-->
        <!--            </div>-->
        <!--        </div>-->
        <!--    </div>-->
        <!--</div>-->
    </div>

    <div class="col-lg-6 mb-4">
        <div class="card">
            <h5 class="card-header mb-0">Customer Details</h5>
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-lg-8">
                        <div class="">
                            <div>
                                <span class="text-muted">Name</span>
                                <h6>
                                    {{$booking->first_name}} {{$booking->last_name}}

                                </h6>
                            </div>
                            <hr>
                            <div>
                                <span class="text-muted">Email</span>
                                <h6>
                                    {{$booking->email}}
                                </h6>
                            </div>
                            <hr>
                            <div>
                                <span class="text-muted">Phone Number</span>
                                <h6>
                                    +{{str_replace("+","",$booking->dial_code)}}{{$booking->phone_number}} 
                                </h6>
                            </div>
                        </div>
                    </div>
                    

                </div>
            </div>
        </div>


        <div class="card mt-3">
            <h5 class="card-header mb-0">Yatch Details</h5>
            <div class="card-body">
                <input type="hidden" name="user_id" id="cid" value="{{ $booking->yatch->id }}">
                @csrf()
                <div class="row align-items-center">

                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span>Name</span>
                                <h6>{{$booking->yatch->name}}</h6>
                            </div>

                            <div class="text-right">
                                <span>Size</span>
                                <h6>{{$booking->yatch->size_m2}} M<sup>2</sup>  ({{$booking->yatch->size_ft2}} Ft<sup>2</sup> )</h6>
                            </div>


                        </div>
                    </div>
                    <div class="col-12">
                        <hr>
                    </div>
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">

                            <div>
                                <span>Capacity</span>
                                <h6>{{$booking->yatch->capacity}}</h6>
                            </div>

                            <div class="text-right">
                                <span>Type</span>
                                <h6>{{$booking->yatch->yatchType->name}}</h6>
                            </div>


                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <h5 class="card-header mb-0">Captain Details</h5>
            <div class="card-body">
                <div class="row align-items-center">

                    <div class="col-lg-8">
                        <div class="">
                            <div>
                                <span class="text-muted">Name</span>
                                <h6>{{$booking->yatch->captain_name}}</h6>
                            </div>
                            <hr>
                            <div>
                                <span class="text-muted">Phone Number</span>
                                <h6>+{{$booking->yatch->captain_dial_code}} {{$booking->yatch->captain_phone}}</h6>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 d-none">
                        <div class="text-right">

                            <img src="{{ get_uploaded_image_url('', 'vendor_user') }}" class="img-fluid" style="border-radius:10px; width: 100px; height: 100px; border: 1px solid #1bd1ea;">
                        </div>
                    </div>
                </div>
            </div>
        </div>



        <div class="card mt-3">
            <h5 class="card-header mb-0">Price Details</h5>
            <div class="card-body">
                <div class="row align-items-center">

                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span>Yacht Price</span>
                            </div>

                            <div class="text-right">
                                <h6>AED {{$booking->sub_total}}</h6>
                            </div>


                        </div>
                    </div>
                    <div class="col-12">
                        <hr>
                    </div>
                    @if($booking->extra_product_prices > 0 )
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span>Extra Products</span>
                            </div>

                            <div class="text-right">
                                <h6>AED {{$booking->extra_product_prices}}</h6>
                            </div>
                        </div>
                    </div>
                    @endif
                    @if($booking->discount >0 )
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span>discount</span>
                            </div>

                            <div class="text-right">
                                <h6>AED {{$booking->discount}}</h6>
                            </div>
                        </div>
                    </div>
                    @endif

                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span>Tax</span>
                            </div>

                            <div class="text-right">
                                <h6>AED {{$booking->tax}}</h6>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <hr>
                    </div>
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h5 class="mb-0" style="color: #1D3466;">Grand Total</h5>
                            </div>

                            <div class="text-right">
                                <h5>AED {{$booking->grand_total}}</h5>
                            </div>
                        </div>
                    </div>
                    
                    @if($booking->is_rescheduled == 1)
                <div class="col-12">
                        <hr>
                    </div>
                    <h3 class="d-flex align-items-center justify-content-between">Reschedule Details</h3>
                    <div class="col-12">
                        <hr>
                    </div>
                    @if($booking->add_on_total > 0)
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span>Addons</span>
                            </div>

                            <div class="text-right">
                                <h6>AED {{$booking->add_on_total}}</h6>
                            </div>
                        </div>
                    </div>
                    @endif
                    @if($booking->extra_product_prices > 0)
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span>Extra Products</span>
                            </div>

                            <div class="text-right">
                                <h6>AED {{$booking->extra_product_prices}}</h6>
                            </div>
                        </div>
                    </div>
                    @endif
                    @if($booking->discount > 0)
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span>discount</span>
                            </div>

                            <div class="text-right">
                                <h6>AED {{$booking->discount}}</h6>
                            </div>
                        </div>
                    </div>
                    @endif
                    
                    @if($booking->reschedule_extra_hours_price > 0)
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span>Extra Hours Price</span>
                            </div>

                            <div class="text-right">
                                <h6>AED {{$booking->reschedule_extra_hours_price}}</h6>
                            </div>
                        </div>
                    </div>
                    @endif
                    @if($booking->reschedule_tax > 0)
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span>Tax</span>
                            </div>

                            <div class="text-right">
                                <h6>AED {{$booking->reschedule_tax}}</h6>
                            </div>
                        </div>
                    </div>
                    @endif
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h5 class="mb-0" style="color: #1D3466;">New Grand Total</h5>
                            </div>

                            <div class="text-right">
                                <h5>AED {{$booking->new_grand_total}}</h5>
                            </div>
                        </div>
                    </div>
                     
                    
                    @if($booking->reschedule_refund_amount > 0)
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h5 class="mb-0" style="color: #1D3466;">Rescheduled Refund</h5>
                            </div>

                            <div class="text-right">
                                <h5>AED {{$booking->reschedule_refund_amount}}</h5>
                            </div>
                        </div>
                    </div>
                    @endif
                    
                    @if($booking->reschedule_price > 0)
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h5 class="mb-0" style="color: #1D3466;">Rescheduled Exra Amount</h5>
                            </div>

                            <div class="text-right">
                                <h5>AED {{$booking->reschedule_price}}</h5>
                            </div>
                        </div>
                    </div>
                    @endif
                @endif
                @if($booking->refund > 0)
                <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h5 class="mb-0" style="color: #1D3466;">Refund amount on cancellation</h5>
                            </div>

                            <div class="text-right">
                                <h5>AED {{$booking->refund}}</h5>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h5 class="mb-0" style="color: #1D3466;">Refund Choice</h5>
                            </div>

                            <div class="text-right">
                                <h5>{{$booking->refund_choice}}</h5>
                            </div>
                        </div>
                    </div>
                @endif

                </div>
            </div>
        </div>
    </div>


    @stop

    @section('script')
    <script type="text/javascript" src="https://maps.googleapis.com/maps/api/js?key=AIzaSyD12qKppGVDn6Y5QPwpO5liu8326w9jNwY&v=weekly&libraries=places"></script>
    <script src="{{ asset('') }}admin-assets/plugins/table/datatable/datatables.js"></script>




    <script>
        App.initFormView();



        $('body').off('submit', '#admin-form');
        $('body').on('submit', '#admin-form', function(e) {
            e.preventDefault();
            var $form = $(this);
            var formData = new FormData(this);
            $(".invalid-feedback").remove();

            App.loading(true);
            $form.find('button[type="submit"]')
                .text('Saving')
                .attr('disabled', true);

            var parent_tree = $('option:selected', "#parent_id").attr('data-tree');
            formData.append("parent_tree", parent_tree);

            // @todo, remove the below two lines after implementing the google map api
            formData.set('location', '234235, 34365645');
            formData.set('location_name', 'Al Safa St Downtown Dubai - Dubai United Arab Emirates');

            // Add_represent_details if selected then set the value 1 else set 0
            formData.set('is_social', $("#is_social").is(':checked') ? 1 : 0);


            // Save form data
            $.ajax({
                type: "POST",
                enctype: 'multipart/form-data',
                url: $form.attr('action'),
                data: formData,
                processData: false,
                contentType: false,
                cache: false,
                timeout: 600000,
                dataType: 'json',
                success: function(res) {
                    App.loading(false);

                    if (res['status'] == 0) {
                        if (typeof res['errors'] !== 'undefined') {
                            var error_def = $.Deferred();
                            var error_index = 0;
                            jQuery.each(res['errors'], function(e_field, e_message) {
                                if (e_message != '') {
                                    $('[name="' + e_field + '"]').eq(0).addClass('is-invalid');
                                    $('<div class="invalid-feedback">' + e_message + '</div>')
                                        .insertAfter($('[name="' + e_field + '"]').eq(0));
                                    if (error_index == 0) {
                                        error_def.resolve();
                                    }
                                    error_index++;
                                }
                            });
                            error_def.done(function() {
                                var error = $form.find('.is-invalid').eq(0);
                                $('html, body').animate({
                                    scrollTop: (error.offset().top - 100),
                                }, 500);
                            });
                        }

                        // If provided the message then show it
                        if (res['message']) {
                            App.alert(res['message'], 'Oops!');
                        }
                    } else {
                        App.alert(res['message'], 'Success!');

                    }

                    $form.find('button[type="submit"]')
                        .text('Save')
                        .attr('disabled', false);
                },
                error: function(e) {
                    App.loading(false);
                    $form.find('button[type="submit"]')
                        .text('Save')
                        .attr('disabled', false);
                    App.alert(e.responseText, 'Oops!');
                }
            });
        });


        $('#example2').DataTable({
            "paging": true,
            "searching": true,
            "ordering": true,
            "info": true,
            "autoWidth": true,
            "responsive": true,
        });
        $(document).on('change', '#status', function() {


        var status = $(this).val();
        var bookingid = $(this).data('bookingid');
        var url = $(this).data('url');

        // first ask for the confirmation Using App.confirm function
        App.confirm("Confirm status change", "Are you sure you want to change the status?", function(confirmed) {
            if (confirmed) {

                var data = {
                    status: status,
                    orderId: bookingid,
                    _token: '{{ csrf_token() }}'
                };
                $.ajax({
                    url: url,
                    type: 'POST',
                    data: data,
                    // type json
                    dataType: 'json',
                    success: function(response) {
                        if (response.status == '1') {
                            App.alert(response.message, 'Success');
                            setTimeout(function() {
                                location.reload();
                            }, 1000);
                        } else {
                            App.alert(response.message, 'Oops');
                        }
                    },
                    error: function(response) {
                        App.alert('Something went wrong', 'Oops');
                    }
                });

            }

        });


        });
    </script>


    <script>
        var currentLat = <?php echo $booking->yatch->latitude; ?>;
        var currentLong = <?php echo $booking->yatch->longitude; ?>;

        currentlocation = {
            "lat": currentLat,
            "lng": currentLong,
        };

        initMap();

        function initMap() {
            map2 = new google.maps.Map(document.getElementById('map_canvas'), {
                center: {
                    lat: currentlocation.lat,
                    lng: currentlocation.lng
                },
                zoom: 14,
                gestureHandling: 'greedy',
                mapTypeControl: false,
                mapTypeControlOptions: {
                    style: google.maps.MapTypeControlStyle.DROPDOWN_MENU
                },
                streetViewControlOptions: {
                    position: google.maps.ControlPosition.LEFT_BOTTOM
                },
            });

            geocoder = new google.maps.Geocoder();

            // geocoder2 = new google.maps.Geocoder;
            usermarker = new google.maps.Marker({
                position: {
                    lat: currentlocation.lat,
                    lng: currentlocation.lng
                },
                map: map2,
                draggable: true,

                animation: google.maps.Animation.BOUNCE
            });



        }
    </script>
    @stop