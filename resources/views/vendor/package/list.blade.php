@extends($type == 'admin' ? 'admin.template.layout' : 'vendor.template.layout')

@section('header')
<link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/datatables.css">
<link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/custom_dt_customer.css">
@stop

@section('content')

<?php $permission_id = "vendor_package"; ?>
<div class="card mb-5">
    <?php /* if(get_user_permission({{$permission_id}},'c')) { */ ?>
    {{-- @if ($user_id != "all") --}}
    <div class="card-header">
        <a href="{{ route(route_name_admin_vendor($type, 'package.create'), ['user_id' => $user_id, 'type' => $type]) }}" class="btn-custom btn mr-2 mt-2 mb-2"><i class="fa-solid fa-plus"></i> Add New Package</a>
    </div>
    {{-- @endif --}}
    <?php /* } */ ?>
    <div class="card-body">
        <form id="fltr_form" action="" method="get">
            <div class="row">

                <div class="col-md-6">
                    <div class="form-group">
                        <label>Name</label>
                        <input type="text" name="name" class="form-control"  data-parsley-required-message="Enter Package Name" value="{{ $name }}">
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label>Sub Title</label>
                        <input type="text" name="sub_title" class="form-control"  data-parsley-required-message="Enter Sub Title" value="{{ $sub_title }}">
                    </div>
                </div>

                @if ($type == 'admin')
                    <div class="col-md-4 cnd_indvl">
                        <div class="form-group">
                            <label>Vendors</label>
                            <select class="form-control" name="vendor_id" id="vendorSelect" autocomplete="off" >
                                <option value="">Please Select</option>
                                @foreach ($vendors as $vendor)
                                <option @if($vendor_id==$vendor->user_id) selected @endif
                                     value="{{ $vendor->user_id }}">{{ $vendor->user->name }}</option>
                                @endforeach;
                            </select>
                            <span id="mob_err"></span>
                        </div>
                    </div>
                @endif

                <div class="col-md-4 cnd_indvl"> 
                    <div class="form-group">
                        <label>Yatch    <div class="spinner-border spinner-border-sm d-none" id="spinner-yatch" role="status">
                                            <span class="sr-only">Loading...</span>
                                        </div>
                        </label>
                        <select class="form-control" name="yatch_id" id="yachtSelect">
                            <option value="">Please Select</option>
                            @foreach ($yatches as $yatch)
                            <option  @if($yatch_id==$yatch->id) selected @endif
                            value="{{ $yatch->id }}">{{ $yatch->name }}</option>
                            @endforeach;
                        </select>
                        <span id="mob_err"></span>
                    </div>
                </div>


                <div class="col-md-4">
                    <div class="form-group">
                        <label>Price</label>
                        <input type="number" name="price" class="form-control frmt_price"  data-parsley-required-message="Enter price" value="{{ $price }}">
                    </div>
                </div>


                <div class="col-md-4">
                    <div class="form-group">
                        <label>Offer Price</label>
                        <input type="number" name="offer_price" class="form-control frmt_price" data-parsley-required-message="Enter offer price" value="{{ $offer_price }}">
                    </div>
                </div>


                <div class="col-md-4">
                    <div class="form-group">
                        <label>Package Category</label>
                        <select class="form-control jqv-input product_catd" name="categories">
                            <option value="">Select Categories</option>
                            @foreach($package_categories as $key => $val)
                            @if ($val->sub->count() > 0)
                            <optgroup label="{{  $val->name }}">
                                @foreach($val->sub as $sub)
                                <option data-style="background-color: #ff0000;" value="{{ $sub->id }}" {{ in_array($sub->id, $categories) ? 'selected' : '' }}>
                                    {!! str_repeat('&nbsp;', 4) !!} {{ $sub->name }}
                                </option>
                                @endforeach
                            </optgroup>
                            @else
                            
                            <option value="{{ $val->id }}" {{ $val->id == $categories ? 'selected' : '' }}>
                                {{ $val->name }}
                            </option>
                            @endif
                            @endforeach
                        </select>
                    </div>
                </div>


                <div class="col-md-4">
                    <div class="form-group">
                        <label>Addons</label>
                        <select class="form-control jqv-input product_catd"  name="addons" >
                            <option value="">Please chose</option>
                            @foreach($addons_master as $key => $val)
                            <option value="{{ $val['id'] }}" {{ $val['id'] == $addons ? 'selected' : '' }}>
                                {{ $val['name'] }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label>Facilities</label>
                        <select class="form-control jqv-input product_catd" name="facilities">
                            <option value="">Please chose</option>
                            @foreach($facilities_master as $key => $val)
                            <option value="{{ $val['id'] }}" {{ $val['id'] == $facilities ? 'selected' : '' }}>
                                {{ $val['name'] }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>


                <div class="col-md-4 mt-4">

                    <button type="submit" class="btn btn-primary mt-1">Filter</button>
                    <button id="reset" type="button" class="btn btn-primary mt-1 ml-2 fltr_form_reset">Reset</button>

                </div>

            </div>
        </form>

        <div class="table-responsive mt-5">
            <table class="table table-condensed table-striped" id="example2">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Title</th>
                        <th>Percentage</th>
                        @if ($user_id == "all")
                        <th>Provider Detail</th>
                        @endif
                        <th>Price</th>
                        <th>Active</th>
                        <th>Created Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>

                <?php $i = $packages->perPage() * ($packages->currentPage() - 1); ?>

                    @foreach ($packages as $package)
                    <?php $i++; ?>
                    <tr>
                        <td>{{ $i }}</td>
                        <td>
                            <div class="d-flex align-items-center">
                                <span>
                                    {{ $package->name }}
                                </span>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center">
                                <span>
                                {{ round($package->completion_percentage, 2) }}%
                                </span>
                            </div>
                        </td>

                        @if ($user_id == "all")
                        <td>
                            <div class="d-flex align-items-center">
                                <span class="ml-3">
                                    <a href="#" class="yellow-color text-uppercase">{{ $package->user->vendor_details->account_type === "company" ?  $package->user->vendor_details->company_name : $package->user->name}}</a>
                                    <div>{{$package->user->email}}</div>
                                    <div>+{{$package->user->dial_code}} {{$package->user->phone}}</div>
                                </span>

                            </div>
                        </td>
                        @endif

                        <td>{{ $package->price }}</td>

                        <td>
                            @php $uid=$user_id; @endphp
                            @if ($user_id == "all")
                            @php $uid=$package->user->id; @endphp
                            @endif
                            <label class="switch s-icons s-outline  s-outline-warning mt-2 mb-2 mr-2">
                                <input type="checkbox" class="change_status" data-id="{{ $package->id }}" data-url="{{ route('admin.package.change_status', ['type'=> $type, 'user_id'=> $uid]) }}" @if ($package->active) checked @endif>
                                <span class="slider round"></span>
                            </label>
                        </td>

                        <td>
                            {{web_date_in_timezone($package->created_at,'d-M-Y h:i A')}}
                        </td>
                        <td class="text-center">
                            <div class="dropdown custom-dropdown">
                                <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink7" data-toggle="dropdown" aria-haspopup="true" aria-expanded="true">
                                    <i class="flaticon-dot-three"></i>
                                </a>

                                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="dropdownMenuLink7">
                                    @php $uid=$user_id; @endphp
                                    @if ($user_id == "all")
                                    @php $uid=$package->user->id; @endphp
                                    @endif
                                    <?php /* <!-- @if(get_user_permission({{$permission_id}},'u')) --> */ ?>
                                    <a class="dropdown-item" href="{{ route(route_name_admin_vendor($type, 'package.edit'), ['user_id' => $uid, 'id' => $package->id, 'type' => $type]) }}"><i class="flaticon-pencil-1"></i> Edit</a>
                                    <?php /* <!-- @endif  --> */ ?>
                                    <?php /*  <!-- @if(get_user_permission({{$permission_id}},'d')) --> */ ?>
                                    <a class="dropdown-item cstm_lst_delete_itm" data-userid="{{$uid}}" data-itemid="{{$package->id}}" data-csrf="{{ csrf_token() }}" data-redirect="{{ route(route_name_admin_vendor($type, 'package.index'), ['user_id' => $user_id, 'type' => $type]) }}" href="{{ route(route_name_admin_vendor($type, 'package.delete')) }}"><i class="flaticon-delete-1"></i> Delete</a>

                                    <!-- <a class="dropdown-item" href="{{ route(route_name_admin_vendor($type, 'package_booking.create'), ['user_id' => $uid, 'id' => $package->id, 'type' => $type]) }}"><i class="flaticon-pencil-1"></i>Create Booking</a> -->
                                    <?php /*  <!-- @endif        --> */ ?>
                                </div>
                            </div>
                        </td>

                    </tr>

                    @endforeach
                </tbody>
            </table>

            <div class="mt-4">
                <span>Total {{ $packages->total() }} entries</span>
                <div class="col-sm-12 col-md-12 pull-right">
                    <div class="dataTables_paginate paging_simple_numbers" id="example2_paginate">
                        {!! $packages->appends(request()->input())->links('admin.template.pagination') !!}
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

    // --------- On delete facility item -------

    // Handle record delete
    $('body').off('click', '.delete_item');
    $('body').on('click', '.delete_item', function(e) {
        e.preventDefault();
        var msg = $(this).data('message') || 'Are you sure that you want to delete this record?';
        var href = "{{route('vendor.facilities.delete')}}";

        const facilityId = $(this).attr("data-facilityId");

        App.confirm('Confirm Delete', msg, function() {
            // Gather form data
            var formData = {
                "_token": "{{ csrf_token() }}",
                "facilityGroupId": facilityId
                // Add other form fields as needed
            };

            // Perform AJAX request
            var ajxReq = $.ajax({
                url: href,
                type: 'post',
                dataType: 'json',
                data: formData, // Pass form data to the request
                success: function(res) {
                    if (res['status'] == 1) {
                        App.alert(res['message'] || 'Deleted successfully', 'Success!');

                        setTimeout(function() {

                            // Move to location
                            window.location.href = "{{ route('vendor.facilities.index') }}";

                        }, 1500);


                    } else {
                        App.alert(res['message'] || 'Unable to delete the record.', 'Failed!');
                    }
                },
                error: function(jqXhr, textStatus, errorMessage) {
                    // Handle error if needed
                }
            });
        });


    });


    // -----------------------------------------



    $('#example2').DataTable({
        "paging": false,
        "searching": false,
        "ordering": false,
        "info": false,
        "autoWidth": true,
        "responsive": true,
    });


    $(document).ready(function () {

        const type = `{{ $type }}`
        if(type === 'admin'){
            $('#vendorSelect').on('change', function () {
                var userId = $(this).val();
                if (userId) {
                    // $('#spinner-yatch').removeClass('d-none');
                    $.ajax({
                        url: '/api/v1/package_related_by_user_id/' +  userId, // Route to fetch data for all selects
                        type: 'GET',
                        // beforeSend: function() {
                        //     $('#spinner-yatch').show();
                        // },
                        success: function (response) {
                            console.log('response',response);
                            // Update yatch Select
                            $('#yachtSelect').empty().append('<option value="">Please Select</option>');
                            $.each(response.yatches, function (key, yatch) {
                                console.log('this tach select', yatch , $('#yachtSelect'));
                                $('#yachtSelect').append('<option value="' + yatch.id + '">' + yatch.name + '</option>');
                            });
                            $('#')

                            // Update addons_master Select
                            $('#addons_master').empty().append('<option value="">Please Select</option>');
                            $.each(response.addons_master, function (key, addon) {
                                $('#addons_master').append('<option value="' + addon.id + '">' + addon.name + '</option>');
                            });

                            // Similarly, update other selects
                        },
                        error: function (error) {
                            console.log(error);
                        },
                        // complete: function() {
                        //     console.log('finsihed',$('#spinner-yatch'));
                        //     $('#spinner-yatch').addClass('d-none');
                        // }
                    });
                } else {
                    $('#yachtSelect addons_master').empty().append('<option value="">Please select a vendor first</option>');
                }
            });
        }
    });


</script>
@stop
