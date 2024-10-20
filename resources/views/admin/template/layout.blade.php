@extends('template.backend-Dashboard')

@section('header')
<link href="{{ asset('') }}admin-assets/assets/css/support-chat.css" rel="stylesheet" type="text/css" />
<link href="{{ asset('') }}admin-assets/plugins/maps/vector/jvector/jquery-jvectormap-2.0.3.css" rel="stylesheet" type="text/css" />
<link href="{{ asset('') }}admin-assets/plugins/charts/chartist/chartist.css" rel="stylesheet" type="text/css">
<link href="{{ asset('') }}admin-assets/assets/css/default-dashboard/style.css" rel="stylesheet" type="text/css" />

@stop


@section('sidebar_ul')
<ul class="nav-links">

    <li>
        <div class="iocn-link">
            <a href="{{route('admin.dashboard')}}">
                <i class='bx bx-tachometer'></i>
                <span class="link_name">Dashboard</span>
            </a>

        </div>

    </li>


    <li>
        <div class="iocn-link">
            <a href="#">
                <i class='bx bx-user-circle'></i>
                <span class="link_name">Users</span>
            </a>
            <i class='bx bxs-chevron-down arrow'></i>
        </div>
        <ul class="sub-menu">

            <li>
                <a href="{{ url('admin/customers') }}">Customers </a>
            </li>

            <li>
                <a href="{{ url('admin/vendors') }}"> Providers </a>
            </li>

        </ul>
    </li>
     <li>
         <div class="iocn-link">
                <a href="{{ route('admin.yatch.index', ['type'=> 'admin', 'user_id'=> 'all']) }}"><i class='bx bx-tachometer'></i>
                <span class="link_name">All Yatches</span></a>
        </div>
            </li>
            <li>
                <div class="iocn-link">
                <a href="{{route('admin.package.index', ['type'=> 'admin', 'user_id'=> 'all'])}}"><i class='bx bx-tachometer'></i>
                <span class="link_name">All Packages</span></a>
                </div>
            </li>

    <li>
        <div class="iocn-link">
            <a href="#">
                <i class='bx bx-cube'></i>
                <span class="link_name">Masters</span>
            </a>
            <i class='bx bxs-chevron-down arrow'></i>
        </div>
        <ul class="sub-menu">
            <li>
                <a href="{{ url('admin/coupons') }}">Coupons </a>
            </li>
            <li>
                <a href="{{ url('admin/country') }}">Country </a>
            </li>
            <li>
                <a href="{{ url('admin/where_did_you_hear_about_us') }}">Where did you hear about us? </a>
            </li>
            <li>
                <a href="{{ url('admin/category') }}">Package Category </a>
            </li>
            <li>
                <a href="{{ url('admin/addon-category') }}">Addon Category </a>
            </li>
            <li>
                <a href="{{ url('admin/facilities') }}">Facilities </a>
            </li>

            <li>
                <a href="{{ route('admin.vendors.yacht_type.index') }}">Yacht Type </a>
            </li>

        </ul>
    </li>


    <li>
        <div class="iocn-link">
            <a href="#">
                <i class='bx bx-user-circle'></i>
                <span class="link_name">Booking</span>
            </a>
            <i class='bx bxs-chevron-down arrow'></i>
        </div>
        <ul class="sub-menu">

          

            <li>
                <a href="{{ route('admin.yacht_booking.index_v2', ['type' => 'Admin', 'user_id' => 'all', 'editstatus' => 'true']) }}">Yatch Booking </a>
            </li>

            <li>
                <a href="{{ route('admin.modify_request.index', ['type' => 'Admin', 'user_id' => 'all', 'editstatus' => 'true']) }}">Modify Request </a>
            </li>

            <li>
                <a href="{{ route('admin.package_booking.index_v2', ['type' => 'Admin', 'user_id' => 'all', 'editstatus' => 'true']) }}">Package Booking </a>
            </li>

            <li>
                <a href="{{ route('admin.booking_reviews.index') }}">Reviews</a>
            </li>

        </ul>
    </li>


    <li>
        <div class="iocn-link">
            <a href="#">
                <i class='bx bx-file'></i>
                <span class="link_name">Pages</span>
            </a>
            <i class='bx bxs-chevron-down arrow'></i>
        </div>
        <ul class="sub-menu">
            <li>
                <a class="link_name" href="#">Pages</a>
            </li>

            @if(get_user_permission('cms','r'))
            <li>
                <a href="{{ route('admin.cms_pages') }}"> CMS Pages </a>
            </li>
            @endif
           <li><a href="{{route('admin.faq')}}">Faq</a></li>

            @if(get_user_permission('settings','u'))
            <li>
                <a href="{{ route('admin.settings') }}"> Settings </a>
            </li>
            @endif
        </ul>
    </li>


    @if(get_user_permission('reporting_vendors','r') || get_user_permission('reporting_customers','r') || get_user_permission('reporting_vendors_booking','r'))
    <li class="">
        <div class="iocn-link">
            <a href="#">
                <i class='bx bxs-report'></i>
                <span class="link_name">Reports</span>
            </a>
            <i class='bx bxs-chevron-down arrow'></i>
        </div>
        <ul class="sub-menu">
            <li>
                <a class="link_name" href="#">Reports</a>
            </li>


            @if(get_user_permission('reporting_vendors','r'))
            <li>
                <a href="{{ route('admin.vendors', ['reporting'=> 'true']) }}">Providers</a>
            </li>
            @endif
            @if(get_user_permission('reporting_customers','r'))
            <li>
                <a href="{{ route('admin.customers.index', ['reporting'=> 'true']) }}">Customers</a>
            </li>
            @endif
            @if(get_user_permission('customers_booking_order','r'))
            <li>
                <a href="{{ route('admin.yacht_booking.index_v2', ['type' => 'Admin', 'user_id' => 'all', 'editstatus' => 'true', 'reporting' => 'true']) }}">Yatch Booking </a>
            </li>
            @endif
            @if(get_user_permission('reporting_vendors_booking','r'))
            <li>
                <a href="{{ route('admin.package_booking.index_v2', ['type' => 'Admin', 'user_id' => 'all', 'editstatus' => 'true', 'reporting' => 'true']) }}">Package Booking </a>
            </li>
            @endif


        </ul>
    </li>
    @endif

</ul>
@stop


@section('right_bar_dropdown')
<div class="dropdown">
    <button class="dropdown-toggle" type="button" id="dropdownMenuButton" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
        <span class="profile-name">Hi, Admin</span>
        <img src="{{ asset('') }}admin-assets/assets/img/profile-icon.svg" alt="mdo" width="32" height="32" class="rounded-circle">
    </button>
    <div class="dropdown-menu" aria-labelledby="dropdownMenuButton">
        <a class="dropdown-item" href="{{ url('admin/dashboard') }}"><i class='bx bx-grid-alt'></i> Dashboard</a>
        <a class="dropdown-item" href="{{ url('admin/change_password') }}"><i class='bx bxs-key'></i> Change Password</a>
        <a class="dropdown-item" href="{{ url('admin/logout') }}"><i class='bx bx-log-out'></i>
            Log Out</a>
    </div>
</div>
@stop

<!--<style>-->
<!--    .home-section footer {-->
<!--        bottom: auto !important;-->
<!--    }-->

<!--    .table>tbody>tr>td {-->
<!--        white-space: nowrap;-->
<!--    }-->
<!--</style>-->

<!--<div class="row">-->
<!--    <div class="col-12">-->
<!--        @section('content')-->
<!--        @yield('content')-->
<!--        @stop-->
<!--    </div>-->
<!--</div>-->


@section('footer')
<script src="{{asset('')}}admin-assets/plugins/charts/chartist/chartist.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js" integrity="sha512-ElRFoEQdI5Ht6kZvyzXhYG9NqjtkmlkfYk0wr6wHxU9JEHakS7UJZNeml5ALk+8IKlU6jDgMabC3vkumRokgJA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0-rc"></script>
<script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.umd.js"></script>

@stop
