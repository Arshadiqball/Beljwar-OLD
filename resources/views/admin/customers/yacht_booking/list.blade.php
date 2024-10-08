@extends('admin.template.layout')

@section('header')
<link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/datatables.css">
<link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/custom_dt_customer.css">
@stop

@section('content')

@php

use App\Models\Vendor\YachtOrder;

$permission_id = "yacht_booking";
if (!function_exists('get_userId_13')) {
function get_userId_13($booking, $user_id)
{
return ($user_id == "all") ? $booking->vendor_id : $user_id;
}
}

@endphp



<div class="card mb-5">
    <?php /* if(get_user_permission({{$permission_id}},'c')) { */ ?>
    <?php /* } */ ?>
    <div class="card-body">


        <form id="fltr_form" action="" method="get">
            <input type="hidden" name="reporting" value="{{ request()->get('reporting') }}">
            <div class="row">

                @if($user_id == 'all')
                <div class="col-md-3 form-group">
                    <label>Customer Name</label>
                    <input type="search" name="customer_name" class="form-control form-control-sm" placeholder="" aria-controls="column-filter" value="{{ request()->get('customer_name') }}">
                </div>
                @endif

                @if($user_id == 'all')
                <div class="col-md-3 form-group">
                    <label>Customer Email</label>
                    <input type="search" name="customer_email" class="form-control form-control-sm" placeholder="" aria-controls="column-filter" value="{{ request()->get('customer_email') }}">
                </div>
                @endif


                <div class="col-md-3 form-group">
                    <label>Provider Name</label>
                    <input type="search" name="vendor_name" class="form-control form-control-sm" placeholder="" aria-controls="column-filter" value="{{ request()->get('vendor_name') }}">
                </div>

                <div class="col-md-3 form-group">
                    <label>Provider Email</label>
                    <input type="search" name="vendor_email" class="form-control form-control-sm" placeholder="" aria-controls="column-filter" value="{{ request()->get('vendor_email') }}">
                </div>


                <div class="col-md-3 form-group">
                    <label>Yacht Name</label>
                    <input type="search" name="yacht_name" class="form-control form-control-sm" placeholder="" aria-controls="column-filter" value="{{ request()->get('yacht_name') }}">
                </div>


                <div class="col-md-3 form-group">
                    <label>Booking Status</label>
                    <select name="booking_status" class="form-control form-control-sm">
                        <option value="">All</option>
                        <option value="upcoming" @if (request()->get('booking_status') == 'upcoming') selected @endif>Upcoming</option>
                        <option value="confirmed" @if (request()->get('booking_status') == 'confirmed') selected @endif>Confirmed</option>
                        <option value="completed" @if (request()->get('booking_status') == 'completed') selected @endif>Completed</option>
                        <option value="cancelled" @if (request()->get('booking_status') == 'cancelled') selected @endif>Cancelled</option>
                    </select>
                </div>



                <div class="col-md-3 form-group">
                    <label class="w-100">Booking Date From:</label>
                    <input type="text" name="from_date" id="from_date" class="form-control form-control-sm flatpickr-input" placeholder="" aria-controls="column-filter" value="{{ request()->get('from_date') }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="w-100">Booking Date To:</label>
                    <input type="text" name="to_date" id="to_date" class="form-control form-control-sm flatpickr-input" placeholder="" aria-controls="column-filter" value="{{ request()->get('to_date') }}">

                </div>


                <div class="col-md-3 form-group">
                    <label>Order min amount</label>
                    <input type="number" name="order_min_amount" class="form-control form-control-sm fmt_price" placeholder="" aria-controls="column-filter" value="{{ request()->get('order_min_amount') }}">
                </div>

                <div class="col-md-3 form-group">
                    <label>Order max amount</label>
                    <input type="number" name="order_max_amount" class="form-control form-control-sm fmt_price" placeholder="" aria-controls="column-filter" value="{{ request()->get('order_max_amount') }}">
                </div>

                <div class="col-md-4 mt-4">

                    <button type="submit" class="btn btn-primary mt-1">Filter</button>
                    <button id="reset" type="button" class="btn btn-primary mt-1 ml-2 fltr_form_reset">Reset</button>
                    @if(isset($_GET['reporting']) && $_GET['reporting'] == 'true')
                    <a type="button" href="#" class="btn btn-primary btn-export fltr_form_export mt-1 ml-2">Export</a>
                    @endif
                </div>
            </div>
        </form>

        <div class="table-responsive mt-5">
            <table class="table table-condensed table-striped" id="example2">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Order Number</th>
                        <th>Booked By</th>
                        <th>Provider</th>
                        <th>Yacht Name</th>
                        <th>Amount</th>
                        <th>Booking Status</th>
                        <th>Booking Date</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = $bookings->perPage() * ($bookings->currentPage() - 1); ?>
                    @foreach ($bookings as $booking)
                    <?php $i++; ?>
                    <tr>
                        <td>{{ $i }}</td>
                        <td>{{ $booking->order_number }}</td>

                        <td>
                            <div class="d-flex align-items-center">
                                <span class="ml-3">
                                    <a href="#" class="yellow-color">{{$booking->user->name}}</a>
                                    <div>{{$booking->user->email}}</div>
                                </span>

                            </div>
                        </td>

                        <td>
                            <div class="d-flex align-items-center">
                                <span class="ml-3">
                                    <a href="#" class="yellow-color">{{$booking->yacht->user->name}}</a>
                                    <div>{{$booking->yacht->user->email}}</div>
                                </span>

                            </div>
                        </td>


                        <td><span class="text-uppercase">{{ $booking->yacht->name }}</span></td>
                        <td>{{ YachtOrder::GrandTotalAmount($booking) }} AED</td>
                        <td>

                            @if ($editstatus)

                            <select class="form-control" name="status" id="status" data-bookingid="{{$booking->id}}" data-url="{{ route('admin.yacht_booking.change_status', ['type'=> 'admin', 'user_id'=> $booking->vendor_id]) }}">
                                <option value="{{$booking->status}}" selected>{{ucfirst($booking->status)}}</option>
                               @php
                                   $nextStatus = nextBookingStatus($booking->status);
                               @endphp

                               @if ($nextStatus)
                                   <option value="{{$nextStatus}}">{{ucfirst($nextStatus)}}</option>

                               @endif

                            </select>
                            @else
                            <span class="text-uppercase">{{ $booking->status }}</span>
                            @endif


                        </td>
                        <td>{{web_date_in_timezone($booking->date,'d-M-Y')}}</td>


                        <td class="text-center">
                            <a href="{{ route('admin.yacht_booking.view', ['user_id' => $booking->user->id , 'type' => 'admin', 'id' => $booking->id]) }}" class="btn btn-icon btn-primary"><i class="fa-regular fa-eye"></i></a>
                        </td>

                    </tr>

                    @endforeach
                </tbody>
            </table>

            <div class="mt-4">
                <span>Total {{ $bookings->total() }} entries</span>
                <div class="col-sm-12 col-md-12 pull-right">
                    <div class="dataTables_paginate paging_simple_numbers" id="example2_paginate">
                        {!! $bookings->appends(request()->input())->links('admin.template.pagination') !!}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('script')
<script src="{{ asset('') }}admin-assets/plugins/table/datatable/datatables.js"></script>
<script>
    App.initFormView();


    // On Change Status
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


    $('body').off('submit', '#fltr_form');
    $('body').on('submit', '#fltr_form', function(e) {

        var $form = $(this);
        var formData = new FormData(this);
        $(".invalid-feedback").remove();
        $(".is-invalid").removeClass('is-invalid');

        // if from date is greater than the to date then trigger error and prevent from from submitting
        if ($form.find('input[name="from_date"]').val() != '' && $form.find('input[name="to_date"]').val() != '') {
            if (new Date($form.find('input[name="from_date"]').val()) > new Date($form.find('input[name="to_date"]').val())) {
                $form.find('input[name="from_date"]').addClass('is-invalid');
                $form.find('input[name="to_date"]').addClass('is-invalid');
                $form.find('input[name="from_date"]').after('<div class="invalid-feedback">From date should be less than to date</div>');

                // scroll to the error
                $('html, body').animate({
                    scrollTop: $form.find('.is-invalid').first().offset().top - 100
                }, 1000);

                e.preventDefault();

                return false;
            }
        }


    });


    $('#example2').DataTable({
        "paging": false,
        "searching": false,
        "ordering": false,
        "info": false,
        "autoWidth": true,
        "responsive": true,
    });


    // Initialize Flatpickr for the "from" date
    const fromDatePicker = flatpickr("#from_date", {
        minDate: "today",
        dateFormat: "d/m/Y",
        onChange: updateToDateMin // Call updateToDateMin on change
    });

    // Initialize Flatpickr for the "to" date
    const toDatePicker = flatpickr("#to_date", {
        minDate: "today",
        dateFormat: "d/m/Y",
        onChange: checkDates // Call checkDates on change
    });

    function updateToDateMin(selectedDates) {
        if (selectedDates.length > 0) {
            // Get the selected date (start date)
            const startDate = selectedDates[0];
            // Set the minimum date for the "to" date to the day after the selected start date
            toDatePicker.set('minDate', new Date(startDate.getTime() + 24 * 60 * 60 * 1000)); // +1 day
            toDatePicker.clear(); // Clear the "to" date input
        }
    }

    function checkDates() {
        const fromDateInput = document.getElementById("from_date");
        const toDateInput = document.getElementById("to_date");

        const fromDate = new Date(fromDateInput.value);
        const toDate = new Date(toDateInput.value);

        // Validate that the end date is greater than the start date
        if (fromDate && toDate && fromDate >= toDate) {
            alert("The end date must be greater than the start date.");
            toDateInput.value = ''; // Clear the to date input
        }
    }
</script>
@stop
