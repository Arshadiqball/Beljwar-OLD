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

use App\Models\Vendor\PackageOrder;

?>

@section('content')

<?php $permission_id = "yatch_booking_view"; ?>
@php
$trashed=0;
$package=$booking_list->package;
if(empty($package)){
$package=getTrashedPackage($booking_list->package_id);
$trashed=1;
}

@endphp

<div class="row">
    <div class="col-12 mb-4">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <img class="img-fluid" src="{{($packgFirststImg)? get_uploaded_image_url($packgFirststImg, 'packages'):asset('').'admin-assets/assets/img/beljwar-logo.svg' }}" style="width: 120px; border-radius: 8px; margin-right: 10px">
                    <h3 class="mb-0">{{($package)? $package->name:' Deleted' }} {{($trashed==1)?'deleted':''}}</h3>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-6 mb-4">

        <div class="card">
            <h5 class="card-header mb-0">Booking Details</h5>
            <div class="card-body">
                <input type="hidden" name="user_id" id="cid" value="{{ $booking_list->id }}">
                @csrf()
                <div class="row">
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between guest-hours-list">
                            <div>
                                <span class="text-muted">Booking Id</span>
                                <h6>#{{$booking_list->booking_id}}</h6>
                            </div>
                            <div class="text-right">
                                <span class="text-muted">Package Price</span>
                                <h6>{{($package)? $package->price:' Deleted' }}  AED {{($trashed==1)?'deleted':''}}</h6>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <hr>
                    </div>
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between guest-hours-list">
                            <div>
                                <span class="text-muted">Booking Date</span>
                                <h6>{{web_date_in_timezone($booking_list->booking_date,'d-M-Y')}}</h6>
                            </div>
                            <div class="text-right">
                                <span class="text-muted">Booking Status</span><br>
                                {{-- <span class="badge badge-primary mb-0 text-capitalize" style="padding: 2px 6px; font-size: 16px; display: block; margin-left: auto; width: fit-content;">{{get_booking_status_text($booking_list->booking_status)}}</span>
                             --}}
                             <select class="form-control" name="status" id="status" data-bookingid="{{$booking_list->id}}" data-url="{{ route('admin.change_booking.status') }}">
                                <option value="{{$booking_list->booking_status}}" selected>{{ucfirst(get_booking_status_text($booking_list->booking_status))}}</option>

                                @php
                                $nextStatus = nextBookingStatusUpdated($booking_list->booking_status);
                               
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
                                <h6>{{date('h:i:s A', strtotime($booking_list->slot_from))}}</h6>
                            </div>
                            <div class="hours position-relative">
                                @php
                                // Ensure you're only working with time parts
                                $startTime = strtotime(date('H:i:s', strtotime($booking_list->slot_from)));
                                $endTime = strtotime(date('H:i:s', strtotime($booking_list->slot_to)));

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
                                <h6>{{date('h:i:s A', strtotime($booking_list->slot_to))}}</h6>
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
                                <h6>{{web_date_in_timezone($booking_list->booking_date,'d-M-Y')}}</h6>
                            </div>

                            <div class="text-right">
                                <span class="text-muted">No. of Guests</span>
                                <h6>{{$booking_list->yatch->capacity}}</h6>
                            </div>


                        </div>
                    </div>
                </div>

                <hr>

                <div class="row mt-3 align-items-center">
                    <div class="col-12">
                        <h5 class="mb-3">Addons</h5>
                    </div>
                    <div class="col-12 addon-list">
                        @if(!empty($booking_list->booking_addons))
                        
                        @foreach($booking_list->booking_addons as $bookingAddon)
                        @php
                        $quantity=$bookingAddon->quantity;
                        
                        
                        @endphp
                        <div class="d-flex align-items-center justify-content-between">

                            <h6> <img src="{{$bookingAddon->addon_product->image_url}}"  style="border: 1px solid #1bd1ea;width: 40px; height: 40px; object-fit: cover; margin-right: 10px; border-radius: 5px;" class="img-fluid"> {{ $bookingAddon->addon_product->name }}</h6>
                            <!-- <h6> {{ $bookingAddon->price }} AED</h6> -->
                            <h6>Qty: x {{$quantity}}</h6>

                        </div>

                        @if ($bookingAddon->remarks)
                            <div class="d-flex align-items-center justify-content-between mt-2">
                                <p><strong>Remarks:</strong> {{ucfirst($bookingAddon->remarks)}}</p>
                            </div>
                        @endif
                       
                        
                        <hr>
                        @endforeach
                        @endif
                        @if (count($booking_list->booking_addons) == 0)
                        <div class="d-flex align-items-center justify-content-between">
                            <h6>No Addons selected while order</h6>
                        </div>
                            
                        @endif
                    </div>
                </div>


                <hr>

                <div class="row mt-3 align-items-center">
                    <div class="col-12">
                        <h5 class="mb-3">Products</h5>
                    </div>
                    <div class="col-12 addon-list">
                        @if($booking_list->booking_products)
                        @foreach($booking_list->booking_products as $bookingProduct)
                        @php
                        //dd($bookingProduct);
                        @endphp
                        
                        <div class="d-flex align-items-center justify-content-between">

                            <h6> <img src="{{ get_uploaded_image_url($bookingProduct->product->image, 'products') }}" style="border: 1px solid #1bd1ea;width: 40px; height: 40px; object-fit: cover; margin-right: 10px; border-radius: 5px;" class="img-fluid"> {{ ucfirst($bookingProduct->product->name) }}</h6>
                            <h6> {{ $bookingProduct->product->price }} AED</h6>
                            <h6>Qty: x {{$bookingProduct->quantity}}</h6>

                        </div> 

                        {{-- @if ($bookingProduct->remarks)
                            <div class="d-flex align-items-center justify-content-between mt-2">
                                <p><strong>Remarks:</strong> {{ucfirst($bookingProduct->remarks)}}</p>
                            </div>
                        @endif --}}
                        
                        
                        <hr>
                        @endforeach
                        @endif

                        @if (count($booking_list->booking_products) == 0)
                        {{-- <div class="d-flex align-items-center justify-content-between">
                            <h6>No products selected while order</h6>
                        </div> --}}
                            
                        @endif
                    </div>
                </div>

                <hr>
                <div class="d-flex align-items-center mt-3">
                   
                    <div class="d-inline-block w-100">
                        <span class="text-muted">Starting Point</span>
                        <h6><a>{{($package)? $package->location:' Deleted' }} {{($trashed==1)?'deleted':''}}</a></h6>
                        <div>
                            <div id="map_canvas" style="height: 200px;width:100%;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>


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
                                   
                                    {{$booking_list->first_name}} {{$booking_list->last_name}}
                                    

                                </h6>
                            </div>
                            <hr>
                            <div>
                                <span class="text-muted">Email</span>
                                <h6>
                                   
                                    {{$booking_list->email}}
                                    
                                </h6>
                            </div>
                            <hr>
                            <div>
                                <span class="text-muted">Phone Number</span>
                                <h6>

                                   
                                    +{{str_replace("+","",$booking_list->dial_code)}}{{$booking_list->phone_number}} 
                                   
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
                <input type="hidden" name="user_id" id="cid" value="{{ $booking_list->id }}">
                @csrf()
                <div class="row align-items-center">

                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span>Name</span>
                                <h6>{{$booking_list->yatch->name}}</h6>
                            </div>

                            <div class="text-right">
                                <span>Size</span>
                                <h6>{{$booking_list->yatch->size_m2}} M<sup>2</sup>  ({{$booking_list->yatch->size_ft2}} Ft<sup>2</sup> )</h6>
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
                                <h6>{{$booking_list->yatch->capacity}}</h6>
                            </div>

                            <div class="text-right">
                                <span>Type</span>
                                <h6>{{$booking_list->yatch->yatchType->name}}</h6>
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
                                <h6>{{$booking_list->yatch->captain_name}}</h6>
                            </div>
                            <hr>
                            <div>
                                <span class="text-muted">Phone Number</span>
                                <h6>+{{$booking_list->yatch->captain_dial_code}} {{$booking_list->yatch->captain_phone}}</h6>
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
                                <span>Package price</span>
                            </div>

                            <div class="text-right">
                                <h6>AED {{$booking_list->sub_total}}</h6>
                            </div>


                        </div>
                    </div>
                    <div class="col-12">
                        <hr>
                    </div>
                     @if($booking_list->add_on_total > 0)
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span>Addons</span>
                            </div>

                            <div class="text-right">
                                <h6>AED {{$booking_list->add_on_total}}</h6>
                            </div>
                        </div>
                    </div>
                    @endif
                    @if($booking_list->extra_product_prices > 0)
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span>Extra Products</span>
                            </div>

                            <div class="text-right">
                                <h6>AED {{$booking_list->extra_product_prices}}</h6>
                            </div>
                        </div>
                    </div>
                    @endif
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span>Extra Hour Price</span>
                            </div>

                            <div class="text-right">
                                <h6>AED {{$booking_list->package_extra_hours}}</h6>
                            </div>
                        </div>
                    </div>
                    @if($booking_list->coupon_discount > 0)
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span>coupon discount</span>
                            </div>

                            <div class="text-right">
                                <h6>AED {{$booking_list->coupon_discount}}</h6>
                            </div>
                        </div>
                    </div>
                    @endif
                     @if($booking_list->discount > 0)
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span>discount</span>
                            </div>

                            <div class="text-right">
                                <h6>AED {{$booking_list->discount}}</h6>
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
                                <h6>AED {{$booking_list->tax}}</h6>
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
                                <h5>AED {{$booking_list->grand_total}}</h5>
                            </div>
                        </div>
                    </div>
                    
                @if($booking_list->is_rescheduled == 1)
                <div class="col-12">
                        <hr>
                    </div>
                    <h3 class="d-flex align-items-center justify-content-between">Reschedule Details</h3>
                    <div class="col-12">
                        <hr>
                    </div>
                    @if($booking_list->add_on_total > 0)
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span>Addons</span>
                            </div>

                            <div class="text-right">
                                <h6>AED {{$booking_list->add_on_total}}</h6>
                            </div>
                        </div>
                    </div>
                    @endif
                    @if($booking_list->extra_product_prices > 0)
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span>Extra Products</span>
                            </div>

                            <div class="text-right">
                                <h6>AED {{$booking_list->extra_product_prices}}</h6>
                            </div>
                        </div>
                    </div>
                    @endif
                    @if($booking_list->discount > 0)
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span>discount</span>
                            </div>

                            <div class="text-right">
                                <h6>AED {{$booking_list->discount}}</h6>
                            </div>
                        </div>
                    </div>
                    @endif
                    @if($booking_list->reschedule_extra_hours_price > 0)
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span>Extra Hours Price</span>
                            </div>

                            <div class="text-right">
                                <h6>AED {{$booking_list->reschedule_extra_hours_price}}</h6>
                            </div>
                        </div>
                    </div>
                    @endif
                    @if($booking_list->reschedule_tax > 0)
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span>Tax</span>
                            </div>

                            <div class="text-right">
                                <h6>AED {{$booking_list->reschedule_tax}}</h6>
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
                                <h5>AED {{$booking_list->new_grand_total}}</h5>
                            </div>
                        </div>
                    </div>
                     
                    
                    @if($booking_list->reschedule_refund_amount > 0)
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h5 class="mb-0" style="color: #1D3466;">Rescheduled Refund</h5>
                            </div>

                            <div class="text-right">
                                <h5>AED {{$booking_list->reschedule_refund_amount}}</h5>
                            </div>
                        </div>
                    </div>
                    @endif
                    
                    @if($booking_list->reschedule_price > 0)
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h5 class="mb-0" style="color: #1D3466;">Rescheduled Exra Amount</h5>
                            </div>

                            <div class="text-right">
                                <h5>AED {{$booking_list->refund_choice}}</h5>
                            </div>
                        </div>
                    </div>
                    @endif
                @endif
                
                @if($booking_list->refund > 0)
                <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h5 class="mb-0" style="color: #1D3466;">Refund amount on cancellation</h5>
                            </div>

                            <div class="text-right">
                                <h5>AED {{$booking_list->refund}}</h5>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h5 class="mb-0" style="color: #1D3466;">Refund Choice</h5>
                            </div>

                            <div class="text-right">
                                <h5>{{$booking_list->refund_choice}}</h5>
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

        var currentLat = <?php echo $booking_list->package?$booking_list->package->lattitude:12324234; ?>;
        var currentLong = <?php echo $booking_list->package?$booking_list->package->longitude:32424; ?>;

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