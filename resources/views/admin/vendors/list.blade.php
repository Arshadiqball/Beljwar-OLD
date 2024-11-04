@extends('admin.template.layout')

@section('header')
<link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/datatables.css">
<link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/custom_dt_customer.css">
@stop

@section('content')

<?php $permission_id = "vendors"; ?>
<div class="card mb-5">
    @if(!isset($_GET['reporting']) || $_GET['reporting'] != 'true' and get_user_permission($permission_id,'c'))
    <div class="card-header">
        <a href="{{ route('admin.vendors.create') }}" class="btn-custom btn mr-2 mt-2 mb-2"><i class="fa-solid fa-plus"></i> Add New Provider</a>
    </div>
    @endif
    <div class="card-body">

        <form id="fltr_form" action="" method="get">
            <input type="hidden" name="reporting" value="{{ request()->get('reporting') }}">
            <div class="row">
                <div class="col-md-3 form-group">
                    <label class="w-100">Name</label>
                    <input type="search" name="name" class="form-control form-control-sm" placeholder="" aria-controls="column-filter" value="{{ request()->get('name') }}">
                </div>

                <div class="col-md-3 form-group">
                    <label class="w-100">Email</label>
                    <input type="search" name="email" class="form-control form-control-sm" placeholder="" aria-controls="column-filter" value="{{ request()->get('email') }}">
                </div>

                <div class="col-md-3 form-group">
                    <label>Account Type</label>
                    <select name="account_type" class="form-control form-control-sm">
                        <option value="">All</option>
                        <option value="company" {{ request()->get('account_type') === 'company' ? 'selected' : '' }}>Company</option>
                        <option value="individual" {{ request()->get('account_type') === 'individual' ? 'selected' : '' }}>Individual</option>
                    </select>
                </div>

                <div class="col-md-3 form-group">
                    <label>Yacht</label>
                    <select name="have_yacht" class="form-control form-control-sm">
                        <option value="">All</option>
                        <option value="1" {{ request()->get('have_yacht') == '1' ? 'selected' : '' }}>Have Yachtes</option>
                        <option value="0" {{ request()->get('have_yacht') === '0' ? 'selected' : '' }}>Do not have Yachtes</option>
                    </select>
                </div>

                <div class="col-md-3 form-group">
                    <label>Packages</label>
                    <select name="have_packages" class="form-control form-control-sm">
                        <option value="">All</option>
                        <option value="1" {{ request()->get('have_packages') == '1' ? 'selected' : '' }}>Have Packages</option>
                        <option value="0" {{ request()->get('have_packages') == '0' ? 'selected' : '' }}>Do not have Packages</option>
                    </select>
                </div>

                <div class="col-md-3 form-group">
                    <label>Addons</label>
                    <select name="have_addons" class="form-control form-control-sm">
                        <option value="">All</option>
                        <option value="1" {{ request()->get('have_addons') == '1' ? 'selected' : '' }}>Have Addons</option>
                        <option value="0" {{ request()->get('have_addons') == '0' ? 'selected' : '' }}>Do not have Addons</option>
                    </select>
                </div>

                <div class="col-md-3 form-group">
                    <label>Products</label>
                    <select name="have_products" class="form-control form-control-sm">
                        <option value="">All</option>
                        <option value="1" {{ request()->get('have_products') == '1' ? 'selected' : '' }}>Have Products</option>
                        <option value="0" {{ request()->get('have_products') == '0' ? 'selected' : '' }}>Do not have Products</option>
                    </select>
                </div>

                <div class="col-md-3 form-group">
                    <label>Yacht Booking</label>
                    <select name="have_yacht_booking" class="form-control form-control-sm">
                        <option value="">All</option>
                        <option value="1" {{ request()->get('have_yacht_booking') == '1' ? 'selected' : '' }}>Have Yacht Bookings</option>
                        <option value="0" {{ request()->get('have_yacht_booking') == '0' ? 'selected' : '' }}>Do not have Yacht Bookings</option>
                    </select>
                </div>

                <div class="col-md-3 form-group">
                    <label>Package Booking</label>
                    <select name="have_package_booking" class="form-control form-control-sm">
                        <option value="">All</option>
                        <option value="1" {{ request()->get('have_package_booking') == '1' ? 'selected' : '' }}>Have Package Bookings</option>
                        <option value="0" {{ request()->get('have_package_booking') == '0' ? 'selected' : '' }}>Do not have Package Bookings</option>
                    </select>
                </div>

                <div class="col-md-3 form-group">
                    <label>Gender</label>
                    <select name="gender" class="form-control form-control-sm">
                        <option value="">All</option>
                        <option value="male" {{ request()->get('gender') === 'male' ? 'selected' : '' }}>Male</option>
                        <option value="female" {{ request()->get('gender') === 'female' ? 'selected' : '' }}>Female</option>
                        <option value="other" {{ request()->get('gender') === 'other' ? 'selected' : '' }}>Other</option>
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label class="w-100">From Date:</label>
                    <input type="text" name="from_date" id="from_date" class="form-control form-control-sm flatpickr-input" placeholder="" aria-controls="column-filter" value="{{ request()->get('from_date') }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="w-100">To Date:</label>
                    <input type="text" name="to_date" id="to_date" class="form-control form-control-sm flatpickr-input" placeholder="" aria-controls="column-filter" value="{{ request()->get('to_date') }}">
                </div>
                <div class="col-md-3 form-group">
                    <label>Status</label>
                    <select name="status" class="form-control form-control-sm">
                        <option value="">All</option>
                        <option value="1" {{ request()->get('status') === '1' ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ request()->get('status') === '0' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label class="w-100">Is Verified</label>
                    <select name="verified" class="form-control form-control-sm">
                        <option value="">All</option>
                        <option value="1" {{ request()->get('verified') === '1' ? 'selected' : '' }}>Verified</option>
                        <option value="0" {{ request()->get('verified') === '0' ? 'selected' : '' }}>Un-Verified</option>
                    </select>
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

        <div class="table-responsive">
            <table class="table table-condensed table-striped" id="example2">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Provider Details</th>
                        <th>Gender</th>
                        <th>Account Type</th>
                        <th>Active</th>
                        <th>Created at</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = $vendors->perPage() * ($vendors->currentPage() - 1); ?>
                    @foreach ($vendors as $vendor)
                    <?php $i++; ?>
                    <tr>
                        <td>{{ $i }}</td>
                        <td>
                            <div class="d-flex align-items-center">
                                <span class="ml-3">
                                    <a href="#" class="yellow-color text-uppercase">{{ isset($vendor->vendor_details) && $vendor->vendor_details->account_type === "company" ?  $vendor->vendor_details->company_name : $vendor->name}}</a>
                                    <div>{{$vendor->email}}</div>
                                    <div>+{{$vendor->dial_code}} {{$vendor->phone}}</div>
                                </span>

                            </div>
                        </td>
                        <td> <span class="text-uppercase">{{ isset($vendor->vendor_details) &&  $vendor->vendor_details->gender == "male" ? "Male" : "Female"}}</span></td>
                        <td> <span class="text-uppercase">{{ isset($vendor->vendor_details) &&  $vendor->vendor_details->account_type == "individual" ? "Individual" : "Company"}}</span></td>
                        <td>
                            <label class="switch s-icons s-outline  s-outline-warning mt-2 mb-2 mr-2">
                                <input type="checkbox" class="change_status" data-id="{{ $vendor->id }}" data-url="{{ route('admin.vendors.change_status') }}" @if ($vendor->active) checked @endif>
                                <span class="slider round"></span>
                            </label>
                        </td>
                        <td>{{web_date_in_timezone($vendor->created_at,'d-M-Y h:i A')}}</td>


                        <td class="text-center">
                            <div class="dropdown custom-dropdown custom-dropdown-long">
                                <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink7" data-toggle="dropdown" aria-haspopup="true" aria-expanded="true">
                                    <i class="flaticon-dot-three"></i>
                                </a>

                                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="dropdownMenuLink7">
                                    <?php /* <!-- @if(get_user_permission({{$permission_id}},'u')) --> */ ?>
                                    <a class="dropdown-item" href="{{ url('/admin/vendors/edit/' . $vendor->id) }}"><i class="flaticon-pencil-1"></i> Edit</a>
                                    <a class="dropdown-item" href="{{ url('/admin/vendors/packages/admin/' . $vendor->id) }}"><i class="flaticon-pencil-1"></i> Packages ({{$vendor->vendor_packages_count}})</a>
                                    <a class="dropdown-item" href="{{ route('admin.package_includes.index', ['type'=> 'admin', 'user_id'=> $vendor->id]) }}"><i class="flaticon-pencil-1"></i> Package Includes {{$vendor->vendor_package_includes_count}}</a>
                                    <a class="dropdown-item" href="{{ url('/admin/vendors/yatchs/admin/' . $vendor->id) }}"><i class="flaticon-pencil-1"></i> Yatchs ({{$vendor->vendor_yatches_count}})</a>
                                    <a class="dropdown-item" href="{{ url('/admin/vendors/addons/admin/' . $vendor->id) }}"><i class="flaticon-pencil-1"></i> Addons ({{$vendor->vendor_addons_count}})</a>
                                    <a class="dropdown-item" href="{{ route(route_name_admin_vendor('admin', 'product.category'), ['user_id' => $vendor->id, 'type' => 'admin']) }}"><i class="flaticon-pencil-1"></i> Product Categories ({{$vendor->vendor_product_categories_count}})</a>
                                    <a class="dropdown-item" href="{{ route(route_name_admin_vendor('admin', 'products.index'), ['user_id' => $vendor->id, 'type' => 'admin']) }}"><i class="flaticon-pencil-1"></i> Products ({{$vendor->vendor_products_count}})</a>
                                    <a class="dropdown-item" href="{{ route('admin.package_booking.index', ['type' => 'admin', 'user_id' => 'all', 'vendorid'=> $vendor->id, 'editstatus' => 'true']) }}"><i class="flaticon-pencil-1"></i> Package Booking ({{$vendor->package_orders_count}})</a>
                                    <a class="dropdown-item" href="{{ route('admin.yacht_booking.index_v2', ['type' => 'admin', 'user_id' => 'all', 'vendorid'=> $vendor->id, 'editstatus' => 'true']) }}"><i class="flaticon-pencil-1"></i> Yatch Booking ({{$vendor->yatch_orders_count}})</a>

                                </div>
                            </div>
                        </td>

                    </tr>

                    @endforeach
                </tbody>
            </table>

            <div class="mt-4">
                <span>Total {{ $vendors->total() }} entries</span>
                <div class="col-sm-12 col-md-12 pull-right">
                    <div class="dataTables_paginate paging_simple_numbers" id="example2_paginate">
                        {!! $vendors->appends(request()->input())->links('admin.template.pagination') !!}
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
        // minDate: "today",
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
