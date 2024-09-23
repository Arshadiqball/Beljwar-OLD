@extends('admin.template.layout')

@section('header')
<link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/datatables.css">
<link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/custom_dt_customer.css">
@stop

@section('content')

<?php $permission_id = "yatch_booking"; ?>


<div class="card mb-5">
    <?php /* if(get_user_permission({{$permission_id}},'c')) { */ ?>
    <?php /* } */ ?>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-condensed table-striped" id="example2">
                <thead>
                    <tr>
                        <th>#</th>
                        @if ($user_id == "all")
                        <th>Booked By</th>
                        @endif
                        <th>Yatch Name</th>
                        <th>Amount</th>
                        <th>Booking Status</th>
                        <th>Booking Date</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 0; ?>
                    @foreach ($bookings as $booking)
                    <?php $i++; ?>
                    <tr>
                        <td>{{ $i }}</td>
                        @if ($user_id == "all")
                        <td>
                            <div class="d-flex align-items-center">
                                <span class="ml-3">
                                    <a href="#" class="yellow-color">{{$booking->user->name}}</a>
                                    <div>{{$booking->user->email}}</div>
                                </span>

                            </div>
                        </td>
                        @endif
                        <td>{{ $booking->yatch->name }}</td>
                        <td>{{ $booking->amount }} AED</td>
                        <td>{{ $booking->booking_status }}</td>
                        <td>{{web_date_in_timezone($booking->booking_date,'d-M-Y h:i A')}}</td>

                        <td class="text-center">
                            <!--<div class="dropdown custom-dropdown">-->
                            <!--    <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink7" data-toggle="dropdown" aria-haspopup="true" aria-expanded="true">-->
                            <!--        <i class="flaticon-dot-three"></i>-->
                            <!--    </a>-->

                            <!--    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="dropdownMenuLink7">-->
                                    <?php /* <!-- @if(get_user_permission({{$permission_id}},'u')) --> */ ?>
                            <!--        <a class="dropdown-item" href="{{ route('admin.yatch_booking.view', ['user_id' => $user_id, 'type' => 'admin', 'id' => $booking->id]) }}"><i class="flaticon-pencil-1"></i> View</a>-->

                            <!--    </div>-->
                            <!--</div>-->
                            <a href="{{ route('admin.yatch_booking.view', ['user_id' => $user_id, 'type' => 'admin', 'id' => $booking->id]) }}" class="btn btn-icon btn-primary"><i class="fa-regular fa-eye"></i></a>
                        </td>

                    </tr>

                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@stop

@section('script')
<script src="{{ asset('') }}admin-assets/plugins/table/datatable/datatables.js"></script>
<script>
    App.initFormView();


    $('#example2').DataTable({
        "paging": true,
        "searching": true,
        "ordering": true,
        "info": true,
        "autoWidth": true,
        "responsive": true,
    });
</script>
@stop