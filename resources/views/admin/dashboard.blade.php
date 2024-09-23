@extends('admin.template.layout')


@section('content')

<style>
    .card.rounded {
        border-radius: 15px !important;
        transition: 0.3s all ease-in-out;
    }

    .card.rounded:hover {
        transform: translateY(-5px);
    }

    .avatar {
        height: 3rem;
        width: 3rem
    }

    .avatar-title {
        -webkit-box-align: center;
        -ms-flex-align: center;
        align-items: center;
        background-color: #1f58c7;
        color: #fff;
        display: -webkit-box;
        display: -ms-flexbox;
        display: flex;
        font-weight: 500;
        height: 100%;
        -webkit-box-pack: center;
        -ms-flex-pack: center;
        justify-content: center;
        width: 100%;
    }

    .font-size-24 {
        font-size: 24px !important;
    }

    .font-size-15 {
        font-size: 15px !important;
    }

    h6.font-size-15 {
        color: #35415a;
    }

    .avatar-title.bg-primary-subtle {
        background: #1BD1EA !important;
    }

    .avatar-title.bg-primary {
        background: #b3ebf3 !important;
    }

    .avatar-title.bg-blue {
        background: #1D3466 !important;
    }

    .avatar-title.bg-black {
        background: #000 !important;
    }
</style>

@php
use App\Models\Vendor\YachtOrder;
@endphp

<div class="row mt-4">


    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <a href="{{route('admin.vendors')}}" class="card rounded overflow-hidden">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="avatar">
                        <div class="avatar-title rounded bg-primary">
                            <!--<i class="bx bx-check-shield font-size-24 mb-0 text-white"></i>-->
                            <img src="{{ asset('') }}admin-assets/assets/img/provider.svg" height="24">

                        </div>
                    </div>

                    <div class="flex-grow-1 ml-3">
                        <h6 class="mb-0 font-size-15">Total Providers</h6>
                    </div>
                </div>
                <div>
                    <h4 class="mt-2 pt-1 mb-0 h1">
                        {{ $total_vendors }}
                    </h4>
                </div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <a href="{{route('admin.vendors', ['status'=> 1])}}" class="card rounded overflow-hidden">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="avatar">
                        <div class="avatar-title rounded bg-black">
                            <!--<i class="bx bx-check-shield font-size-24 mb-0 text-white"></i>-->
                            <img src="{{ asset('') }}admin-assets/assets/img/provider-active.svg" style="filter:invert(1);" height="24">
                        </div>
                    </div>

                    <div class="flex-grow-1 ml-3">
                        <h6 class="mb-0 font-size-15">Active Providers</h6>
                    </div>
                </div>
                <div>
                    <h4 class="mt-2 pt-1 mb-0 h1">
                        {{$active_vendors}}
                    </h4>
                </div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <a href="{{route('admin.yatch.index', ['type'=> 'admin', 'user_id'=> 'all'])}}" class="card rounded overflow-hidden">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="avatar">
                        <div class="avatar-title rounded bg-blue">
                            <!--<i class="bx bx-check-shield font-size-24 mb-0 text-white"></i>-->
                            <img src="{{ asset('') }}admin-assets/assets/img/yatch.svg" style="filter:invert(1);" height="24">
                        </div>
                    </div>

                    <div class="flex-grow-1 ml-3">
                        <h6 class="mb-0 font-size-15">Number Of Yachts</h6>
                    </div>
                </div>
                <div>
                    <h4 class="mt-2 pt-1 mb-0 h1">
                        {{$total_yatchs}}
                    </h4>
                </div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <a href="{{route('admin.package.index', ['type'=> 'admin', 'user_id'=> 'all'])}}" class="card rounded overflow-hidden">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="avatar">
                        <div class="avatar-title rounded bg-black">
                            <!--<i class="bx bx-check-shield font-size-24 mb-0 text-white"></i>-->
                            <img src="{{ asset('') }}admin-assets/assets/img/package.svg" style="filter:invert(1);" height="24">
                        </div>
                    </div>

                    <div class="flex-grow-1 ml-3">
                        <h6 class="mb-0 font-size-15">Total Packages</h6>
                    </div>
                </div>
                <div>
                    <h4 class="mt-2 pt-1 mb-0 h1">
                        {{$total_packages}}
                    </h4>
                </div>
            </div>
        </a>
    </div>


    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <a href="{{route('admin.customers.index')}}" class="card rounded overflow-hidden">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="avatar">
                        <div class="avatar-title rounded bg-primary-subtle">
                            <i class="bx bx-user font-size-24 mb-0 text-white"></i>
                        </div>
                    </div>

                    <div class="flex-grow-1 ml-3">
                        <h6 class="mb-0 font-size-15">Number Of Customers</h6>
                    </div>
                </div>
                <div>
                    <h4 class="mt-2 pt-1 mb-0 h1">
                        {{$total_customers}}
                    </h4>
                </div>
            </div>
        </a>
    </div>


    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <a href="{{ route('admin.yacht_booking.index_v2', ['type' => 'Admin', 'user_id' => 'all', 'editstatus' => 'true']) }}" class="card rounded overflow-hidden">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="avatar">
                        <div class="avatar-title rounded bg-warning">
                            <!--<i class="bx bx-check-shield font-size-24 mb-0 text-white"></i>-->
                            <img src="{{ asset('') }}admin-assets/assets/img/booking.svg" height="24">
                        </div>
                    </div>

                    <div class="flex-grow-1 ml-3">
                        <h6 class="mb-0 font-size-15">Total Yacht Booking</h6>
                    </div>
                </div>
                <div>
                    <h4 class="mt-2 pt-1 mb-0 h1">
                        {{$total_yacht_orders}}
                    </h4>
                </div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <a href="{{ route('admin.package_booking.index_v2', ['type' => 'Admin', 'user_id' => 'all', 'editstatus' => 'true']) }}" class="card rounded overflow-hidden">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="avatar">
                        <div class="avatar-title rounded bg-success">
                            <!--<i class='bx bx-calendar-plus font-size-24 mb-0 text-white'></i>-->
                            <img src="{{ asset('') }}admin-assets/assets/img/booking-today.svg" style="filter:invert(1);" height="24">
                        </div>
                    </div>

                    <div class="flex-grow-1 ml-3">
                        <h6 class="mb-0 font-size-15">Total Package Booking</h6>
                    </div>
                </div>
                <div>
                    <h4 class="mt-2 pt-1 mb-0 h1">
                        {{$total_package_orders}}
                    </h4>
                </div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <a href="{{route('admin.facilities.index')}}" class="card rounded overflow-hidden">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="avatar">
                        <div class="avatar-title rounded bg-primary">
                            <!--<i class="bx bx-check-shield font-size-24 mb-0 text-white"></i>-->
                            <img src="{{ asset('') }}admin-assets/assets/img/facilities.svg" height="24">

                        </div>
                    </div>

                    <div class="flex-grow-1 ml-3">
                        <h6 class="mb-0 font-size-15">Facilitites</h6>
                    </div>
                </div>
                <div>
                    <h4 class="mt-2 pt-1 mb-0 h1">
                        {{$total_facilities}}
                    </h4>
                </div>
            </div>
        </a>
    </div>



</div>

<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="card">
            <h5 class="card-header">Users</h5>
            <div class="card-body">
                <canvas id="barChart" height="200"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6 mb-4">
        <div class="card">
            <h5 class="card-header">Highest Day & Hour</h5>
            <div class="card-body">
                <canvas id="highest-hour-day" height="200"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6 mb-4">
        <div class="card">
            <h5 class="card-header">Lowest Day & Hour</h5>
            <div class="card-body">
                <canvas id="lowest-hour-day" height="200"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6 mb-4">
        <div class="card">
            <h5 class="card-header">Profit</h5>
            <div class="card-body">
                <canvas id="profit" height="200"></canvas>
            </div>
        </div>
    </div>
    <div class="col-12 mb-4" style="display:none;">
        <div class="card">
            <h5 class="card-header">Latest Bookings</h5>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th scope="col">Booking Number</th>
                                <th scope="col">Booking Type</th>
                                <th scope="col">Booked By</th>
                                <th scope="col">Provider</th>
                                <th scope="col">Amount</th>
                                <th scope="col">Booking Status</th>
                                <th scope="col">Booking Date</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $i = 0; ?>
                            @foreach ($latestOrders as $booking)
                            <?php $i++; ?>

                            <tr>

                                <td>{{ $i }}</td>
                                <td>{{ $booking->order_number }}</td>
                                <td>{{ ucfirst($booking->type) }}</td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="ml-3">
                                            <a class="yellow-color">{{$booking->user->name}}</a>
                                            <div>{{$booking->user->email}}</div>
                                        </span>

                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="ml-3">
                                            <a class="yellow-color">{{$booking->provider_details['name']}}</a>
                                            <div>{{$booking->provider_details['email']}}</div>
                                        </span>

                                    </div>
                                </td>

                                <td>{{ $booking->grand_total_w_tax }} AED</td>
                                <td>
                                    @if($booking->status == "confirmed")
                                    <span class="badge badge-success">Confirmed</span>
                                    @elseif($booking->status == "completed")
                                    <span class="badge badge-success">Completed</span>
                                    @elseif($booking->status == "upcoming")
                                    <span class="badge badge-warning">Upcoming</span>
                                    @elseif($booking->status == "cancelled")
                                    <span class="badge badge-danger">Cancelled</span>
                                    @endif
                                </td>
                                <td>{{web_date_in_timezone($booking->date,'d-M-Y')}}</td>
                                <td class="text-center">
                                    <a href="{{ $booking->viewLink }}" class="btn btn-icon btn-primary"><i class="fa-regular fa-eye"></i></a>
                                </td>
                            </tr>
                            @endforeach

                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@stop
@section('script')
<script>
    var ctx = document.getElementById("barChart").getContext('2d');
    var barChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ["Mon", "Tue", "Wed", "Thu", "Fri", "Sst", "Sun"],
            datasets: [{
                label: 'Active',
                data: [12, 19, 3, 17, 28, 24, 7],
                backgroundColor: "#1BD1EA"
            }, {
                label: 'Inactive User',
                data: [30, 29, 5, 5, 20, 3, 10],
                backgroundColor: "#1d3466"
            }]
        },

    });
</script>
<script>
    var ctx = document.getElementById("highest-hour-day").getContext('2d');


    var myChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: ["Mon", "Tue", "Wed", "Thu", "Fri", "Sst", "Sun"],

            datasets: [{
                    label: 'Highest Day', // Name the series
                    data: [30, 29, 5, 5, 20, 3, 10],
                    fill: false,
                    lineTension: 0.2,
                    borderColor: '#DE3163', // Add custom color border (Line)
                    backgroundColor: '#DE3163', // Add custom color background (Points and Fill)
                    borderWidth: 1 // Specify bar border width
                },
                {
                    label: 'Highest Hour',
                    borderColor: '#6495ED', // Add custom color border (Line)
                    backgroundColor: '#6495ED', // Add custom color background (Points and Fill)
                    borderWidth: 1, // Specify bar border width
                    fill: false,
                    data: [10, 20, 3, 2, 15, 2, 5],
                    lineTension: 0.2,

                }
            ]
        },
    });


    var ctx = document.getElementById("lowest-hour-day").getContext('2d');


    var myChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: ["Mon", "Tue", "Wed", "Thu", "Fri", "Sst", "Sun"],

            datasets: [{
                    label: 'Lowest Day', // Name the series
                    data: [30, 29, 5, 5, 20, 3, 10],
                    fill: false,
                    lineTension: 0.2,
                    borderColor: '#FF5733', // Add custom color border (Line)
                    backgroundColor: '#FF5733', // Add custom color background (Points and Fill)
                    borderWidth: 1 // Specify bar border width
                },
                {
                    label: 'Lowest Hour',
                    borderColor: '#9b51e0', // Add custom color border (Line)
                    backgroundColor: '#9b51e0', // Add custom color background (Points and Fill)
                    borderWidth: 1, // Specify bar border width
                    fill: false,
                    data: [10, 20, 3, 2, 15, 2, 5],
                    lineTension: 0.2,

                }
            ]
        },
    });

    var densityCanvas = document.getElementById("profit");



    var chartOptions = {
        scales: {
            xAxes: [{
                barPercentage: 1,
                categoryPercentage: 0.6
            }],
            yAxes: [{
                id: "y-axis-density"
            }, {
                id: "y-axis-gravity"
            }]
        }
    };

    var barChart = new Chart(densityCanvas, {
        type: 'bar',
        data: {
            labels: ["Mon", "Tue", "Wed", "Thu", "Fri", "Sst", "Sun"],

            datasets: [{
                label: 'Profit', // Name the series
                data: [30, 29, 5, 5, 20, 3, 10],
                fill: false,
                lineTension: 0.2,
                borderRadius: 5,
                borderColor: '#FF5733', // Add custom color border (Line)
                backgroundColor: '#FF5733', // Add custom color background (Points and Fill)
                borderWidth: 1 // Specify bar border width
            }, ]
        },
    });
</script>
@stop