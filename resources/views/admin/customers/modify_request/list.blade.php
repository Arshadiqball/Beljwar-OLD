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
                        <option value="0" @if (request()->get('booking_status') == '0') selected @endif>Upcoming</option>
                        <option value="1" @if (request()->get('booking_status') == '1') selected @endif>Confirmed</option>
                        <option value="2" @if (request()->get('booking_status') == '2') selected @endif>Completed</option>
                        <option value="10" @if (request()->get('booking_status') == '10') selected @endif>Cancelled</option>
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
                    <?php $i = $booking_list->perPage() * ($booking_list->currentPage() - 1); ?>
                    @foreach ($booking_list as $booking)
                    <?php $i++; ?>
                    <tr>
                        <td>{{ $i }}</td>
                        <td>{{$booking->booking_id}}</td>

                        <td>
                            <div class="d-flex align-items-center">
                                <span class="ml-3">
                                    <a href="#" class="yellow-color">{{$booking->first_name.' '.$booking->last_name}}</a>
                                    <div>{{$booking->email}}</div>
                                </span>

                            </div>
                        </td>

                        <td>
                            <div class="d-flex align-items-center">
                                <span class="ml-3">
                                    <a href="#" class="yellow-color">{{$booking->provider->name}}</a>
                                    <div>{{$booking->provider->email}}</div>
                                </span>

                            </div>
                        </td>


                        <td>{{ $booking->yatch->name ?? $booking->package->yatch->name ?? "" }}</td>
                        <td>{{ $booking->grand_total }} AED</td>

                        <td>



                            @if ($editstatus)

                            <select class="form-control" name="status" id="status" data-bookingid="{{$booking->id}}" data-url="{{ route('admin.change_booking.status') }}">
                                <option value="{{$booking->booking_status}}" selected>{{ucfirst(get_booking_status_text($booking->booking_status))}}</option>

                                @php
                                $nextStatus = nextBookingStatusUpdated($booking->booking_status);

                                @endphp

                                @if ($nextStatus)
                                <option value="{{$nextStatus}}">{{ucfirst(get_booking_status_text($nextStatus))}}</option>

                                @endif

                            </select>
                            @else
                            <span class="text-uppercase">{{ ucfirst(get_booking_status_text($booking->booking_status)) }} (R)</span>
                            @endif

                        </td>


                        <td>
                            {{web_date_in_timezone($booking->booking_date,'d-M-Y')}}<br>
                            {{ date("h:i A", strtotime($booking->slot_from))}}-{{ date("h:i A", strtotime($booking->slot_to))}}
                        </td>


                        <td class="text-center">

                            <div class="dropdown">
                                <button class="btn btn-primary dropdown-toggle" type="button" id="dropdownMenuButton" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    ....
                                </button>
                                <div class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                                    <a class="dropdown-item" href="{{ route('admin.modify_request.view', [ 'id' => $booking->id]) }}">View</a>
                                    @if($booking->booking_status == 1)
                                        <a class="dropdown-item" id="rescheduleBtn" href="javascript:void(0);" data-id="{{$booking->id}}">Reshedule</a>
                                        <a class="dropdown-item" id="cancelBtn" href="javascript:void(0);" data-id="{{$booking->id}}">Cancel</a>
                                    @endif
                                    <a class="dropdown-item text-danger" id="deleteBtn" href="javascript:void(0);" data-id="{{$booking->id}}">Delete</a>
                                </div>
                            </div>


{{--                            <a href="{{ route('admin.yacht_booking.view_v2', [ 'id' => $booking->id]) }}" class="btn btn-icon btn-primary"><i class="fa-regular fa-eye"></i></a>--}}
                        </td>

                    </tr>

                    @endforeach
                </tbody>
            </table>


            <div class="mt-4">
                <span>Total {{ $booking_list->total() }} entries</span>
                <div class="col-sm-12 col-md-12 pull-right">
                    <div class="dataTables_paginate paging_simple_numbers" id="example2_paginate">
                        {!! $booking_list->appends(request()->input())->links('admin.template.pagination') !!}
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@stop

@section('script')
<script src="{{ asset('') }}admin-assets/plugins/table/datatable/datatables.js"></script>
<script src="{{ asset('') }}admin-assets/js/flatpicker-validation.js"></script>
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

    $(document).on('click', '#rescheduleBtn', function() {
        var bookingId = $(this).data('id'); // Get appointment ID from the clicked link

        // Perform AJAX call to fetch the modal HTML
        $.ajax({
            url: '{{ config('app.url') }}/admin/customers/package_booking/' + bookingId + '/reschedule',
            method: 'GET',
            success: function(response) {
                // Remove existing modal if any
                $('#resheduleModal').remove();

                // Append the new modal to the body
                $('body').append(response.html);

                // Show the modal
                $('#resheduleModal').modal('show');
            },
            error: function(xhr, status, error) {
                console.error('Error fetching modal:', error);
            }
        });
    });

    $(document).on('click', '#cancelBtn', function() {
        var bookingId = $(this).data('id'); // Get appointment ID from the clicked link

        // Perform AJAX call to fetch the modal HTML
        $.ajax({
            url: '{{ config('app.url') }}/admin/customers/package_booking/' + bookingId + '/cancel',
            method: 'GET',
            success: function(response) {
                // Remove existing modal if any
                $('#cancelModal').remove();

                // Append the new modal to the body
                $('body').append(response.html);

                // Show the modal
                $('#cancelModal').modal('show');
            },
            error: function(xhr, status, error) {
                console.error('Error fetching modal:', error);
            }
        });
    });

    $(document).on('click', '#deleteBtn', function() {
        var bookingId = $(this).data('id'); 

        $.ajax({
            url: '{{ config('app.url') }}/admin/customers/package_booking/' + bookingId + '/delete',
            method: 'DELETE',
            success: function(response) {
                // Remove any existing modal
                $('#deleteModal').remove();

                // Append the new delete modal to the body
                $('body').append(response.html);

                // Show the modal
                $('#deleteModal').modal('show');
            },
            error: function(xhr, status, error) {
                console.error('Error fetching delete modal:', error);
            }
        });
    });

    // Handle the confirmation of delete
    $(document).on('click', '#confirmDeleteBtn', function() {
        var bookingId = $(this).data('id'); // Get the booking ID from the confirm button

        // Perform AJAX call to delete the booking
        $.ajax({
            url: '{{ config('app.url') }}/admin/customers/package_booking/' + bookingId + '/delete',
            method: 'DELETE',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.status == 1) {
                    alert('Booking deleted successfully.');
                    location.reload();  // Reload the page or remove the deleted item from the DOM
                } else {
                    alert('Error deleting booking.');
                }
            },
            error: function(xhr, status, error) {
                alert('Error deleting booking.');
            }
        });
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
