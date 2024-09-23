@extends($type == 'admin' ? 'admin.template.layout' : 'vendor.template.layout')

@section('header')
<link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/datatables.css">
<link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/custom_dt_customer.css">
@stop

@section('content')

<?php $permission_id = "vendor_package"; ?>
<div class="card mb-5">
    <?php /* if(get_user_permission({{$permission_id}},'c')) { */ ?>
    @if ($user_id != "all")
    <div class="card-header">
        <a href="{{ route(route_name_admin_vendor($type, 'package.create'), ['user_id' => $user_id, 'type' => $type]) }}" class="btn-custom btn mr-2 mt-2 mb-2"><i class="fa-solid fa-plus"></i> Add New Package</a>
    </div>
    @endif
    <?php /* } */ ?>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-condensed table-striped" id="example2">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Title</th>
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
                                    <a class="dropdown-item cstm_lst_delete_itm" data-userid="{{$uid}}" data-itemid="{{$package->id}}" data-csrf="{{ csrf_token() }}" data-redirect="{{ route(route_name_admin_vendor($type, 'package.index'), ['user_id' => $uid, 'type' => $type]) }}" href="{{ route(route_name_admin_vendor($type, 'package.delete')) }}"><i class="flaticon-delete-1"></i> Delete</a>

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
</script>
@stop