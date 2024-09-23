@extends('admin.template.layout')

@section('header')
<link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/datatables.css">
<link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/custom_dt_customer.css">
<style>
    .rating {
    font-size: 24px; /* Adjust the size of the stars */
    color: #FFD700; /* Gold color for the stars */
}

.rating i {
    margin-right: 2px; /* Spacing between stars */
}

.fas.fa-star, 
.fas.fa-star-half-alt {
    color: #FFD700; /* Gold color for full and half stars */
}

.far.fa-star {
    color: #ddd; /* Light gray color for empty stars */
}

    </style>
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



        <div class="table-responsive mt-5">
            <table class="table table-condensed table-striped" id="example2">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Booking Id</th>
                        <th>Booked By</th>
                        <th>Provider</th>
                        <th>Amount</th>
                        <th style="width: 300.9px;">Rating</th>  
                        <th>Review</th>
                        <th>Action</th>
                        
                    </tr>
                </thead>
                <tbody>
                    <?php $i = $booking_list->perPage() * ($booking_list->currentPage() - 1); ?>
                    @foreach ($booking_list as $booking)
                    <?php $i++; ?>
                    <tr>
                        <td>{{ $i }}</td>
                        <td>{{ $booking->booking_id }}</td>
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


                        
                        <td>{{ $booking->grand_total }} AED</td>

                        <td class="rating" data-rating="{{ $booking->rating }}"></td>
                        <td>
                            {{ $booking->review}}
                        </td>
                        <td class="text-center">
                            @if($booking->booking_type=='yatch')
                            <a href="{{ route('admin.yacht_booking.view_v2', [ 'id' => $booking->id]) }}" class="btn btn-icon btn-primary"><i class="fa-regular fa-eye"></i></a>
                            @else
                            <a href="{{ route('admin.package_booking.view_v2', [ 'id' => $booking->id]) }}" class="btn btn-icon btn-primary"><i class="fa-regular fa-eye"></i></a>
                            @endif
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
<script>
    App.initFormView();

    function renderStars(rating) {
    let starsHtml = '';
    const fullStars = Math.floor(rating);
    const halfStar = (rating % 1) >= 0.5;
    const emptyStars = 5 - fullStars - (halfStar ? 1 : 0);

    for (let i = 0; i < fullStars; i++) {
        starsHtml += '<i class="fas fa-star"></i>';
    }

    if (halfStar) {
        starsHtml += '<i class="fas fa-star-half-alt"></i>';
    }

    for (let i = 0; i < emptyStars; i++) {
        starsHtml += '<i class="far fa-star"></i>';
    }

    return starsHtml;
}

$(document).ready(function() {
    $('.rating').each(function() {
        const rating = $(this).data('rating');
        const starsHtml = renderStars(rating);
        $(this).html(starsHtml);
    });
});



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
</script>
@stop