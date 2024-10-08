@extends($type == 'admin' ? 'admin.template.layout' : 'vendor.template.layout')

@section('header')
<link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/datatables.css">
<link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/custom_dt_customer.css">
@stop

@section('content')

<?php $permission_id = "yatchs"; ?>
<div class="card mb-5">
    <?php /* if(get_user_permission({{$permission_id}},'c')) { */ ?>
    {{-- @if ($user_id != "all") --}}

    <div class="card-header">
        <a href="{{ route(route_name_admin_vendor($type, 'yatch.create'), ['user_id' => $user_id, 'type' => $type]) }}" class="btn-custom btn mr-2 mt-2 mb-2"><i class="fa-solid fa-plus"></i> Add New Yatch</a>
    </div>
    {{-- @endif --}}
    <?php /* } */ ?>
    <div class="card-body">

        <form id="fltr_form" action="" method="get">
            <div class="row">

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Name</label>
                            <input type="text" name="name" class="form-control" value="{{ $name }}">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Captain Name</label>
                            <input type="text" name="captain_name" class="form-control" value="{{ $captain_name }}">
                        </div>
                    </div>

                    @if ($type == 'admin')
                        <div class="col-md-6 cnd_indvl">
                            <div class="form-group">
                                <label>Vendors</label>
                                <select class="form-control" name="vendor_sel" id="vendorSelect" autocomplete="off" >
                                    <option value="">Please Select</option>
                                    @foreach ($vendors as $vendor)
                                    <option @if($vendor_sel==$vendor->user_id) selected @endif
                                       value="{{ $vendor->user_id }}">{{ $vendor->user->name }}</option>
                                    @endforeach;
                                </select>
                                <span id="mob_err"></span>
                            </div>
                        </div>
                    @endif

                    <div class="col-md-6 cnd_indvl">
                        <div class="form-group">
                            <label>Yatch Type</label>
                            <select class="form-control" name="yatch_type" autocomplete="off" "">
                                <option value="">Please chose</option>
                                @foreach ($yacht_types_master as $entry)
                                <option @if($yatch_type==$entry->id) selected @endif
                                     value="{{ $entry->id }}">{{ $entry->name }}</option>
                                @endforeach;
                            </select>
                            <span id="mob_err"></span>
                        </div>
                    </div>


                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Year/Refit</label>
                            <input type="number" name="year_refit" class="form-control frmt_number" value="{{ $year_refit }}">
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Capacity</label>
                            <input type="text" name="capacity" class="form-control" value="{{ $capacity }}">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Show in Special yatches</label>
                            <select name="show_in_special_yatches" class="form-control">
                                <option value="">Please chose</option>
                                <option {{(request()->get('show_in_special_yatches') === 'yes')?'selected':''}} value="yes">Yes</option>
                                <option {{(request()->get('show_in_special_yatches') === 'no')?'selected':''}} value="no">No</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Active Yatches</label>
                            <select name="active" class="form-control">
                                <option value="">Please chose</option>
                                <option {{request()->get('active') === 'yes' ?'selected':''}} value="yes">Yes</option>
                                <option {{request()->get('active') === 'no' ?'selected':''}} value="no">No</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <div class="row">
                                <div class="col-sm-6">
                                    <label>Size (M<sup>2</sup>)</label>
                                    <input type="text" name="size_m2" class="form-control" value="{{ $size_m2 }}" />
                                </div>
                                <div class="col-sm-6">
                                    <label>Size (Ft<sup>2</sup>)</label>
                                    <input type="text" name="size_ft2" class="form-control" value="{{ $size_ft2 }}"  />
                                </div>
                            </div>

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
                        <th>Name</th>
                        @if ($user_id == "all")
                        <th>Provider Detail</th>
                        @endif
                        <th>Percentage</th>
                        <th>Capacity</th>
                        <th>Size</th>
                        <th>Type</th>
                        <th>Captain Name</th>
                        <th>Active</th>
                        <th>Created at</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php $i = $yachts->perPage() * ($yachts->currentPage() - 1); ?>
                    @foreach ($yachts as $yatch)
                    <?php $i++; ?>
                    <tr>
                        <td>{{ $i }}</td>
                        <td>
                            <div class="d-flex align-items-center">
                                <span>
                                    {{ $yatch->name }}
                                </span>
                            </div>
                        </td>
                        @if ($user_id == "all")
                        <td>
                            <div class="d-flex align-items-center">
                                <span class="ml-3">
                                    <a href="#" class="yellow-color text-uppercase">{{ isset($yatch->user->vendor_details) && $yatch->user->vendor_details->account_type === "company" ?  $yatch->user->vendor_details->company_name : $yatch->user->name}}</a>
                                    <div>{{$yatch->user->email}}</div>
                                    <div>+{{$yatch->user->dial_code}} {{$yatch->user->phone}}</div>
                                </span>

                            </div>
                        </td>
                        @endif
                        <td>{{ round($yatch->completion_percentage, 2) }}%</td>
                        <td>{{ $yatch->capacity }}</td>
                        <td>{{ $yatch->size }}</td>
                        <td>{{ ucfirst($yatch->yatchType->name) }}</td>
                        <td>{{ $yatch->captain_name }}</td>

                        <td>
                            @php $uid=$user_id; @endphp
                            @if ($user_id == "all")
                            @php $uid=$yatch->user->id; @endphp
                            @endif
                            <label class="switch s-icons s-outline  s-outline-warning mt-2 mb-2 mr-2">
                                <input type="checkbox" class="change_status" data-id="{{ $yatch->id }}" data-url="{{ route('admin.yatch.change_status', ['type'=> $type, 'user_id'=> $uid]) }}" @if ($yatch->active) checked @endif>
                                <span class="slider round"></span>
                            </label>
                        </td>
                        <td>{{web_date_in_timezone($yatch->created_at,'d-M-Y h:i A')}}</td>


                        <td class="text-center">
                            <div class="dropdown custom-dropdown custom-dropdown-long">
                                <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink7" data-toggle="dropdown" aria-haspopup="true" aria-expanded="true">
                                    <i class="flaticon-dot-three"></i>
                                </a>

                                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="dropdownMenuLink7">
                                    @php $uid=$user_id; @endphp
                                    @if ($user_id == "all")
                                    @php $uid=$yatch->user->id; @endphp
                                    @endif
                                    <?php /* <!-- @if(get_user_permission({{$permission_id}},'u')) --> */ ?>
                                    <a class="dropdown-item" href="{{ route(route_name_admin_vendor($type, 'yatch.edit'), ['user_id' => $uid, 'id' => $yatch->id, 'type' => $type]) }}"><i class="flaticon-pencil-1"></i> Edit</a>
                                    <?php /* <!-- @endif  --> */ ?>
                                    <?php /*  <!-- @if(get_user_permission({{$permission_id}},'d')) --> */ ?>
                                    <a class="dropdown-item cstm_lst_delete_itm" data-userid="{{$uid}}" data-itemid="{{$yatch->id}}" data-csrf="{{ csrf_token() }}" data-redirect="{{ route(route_name_admin_vendor($type, 'yatch.index'), ['user_id' => $user_id, 'type' => $type]) }}" href="{{ route(route_name_admin_vendor($type, 'yatch.delete')) }}"><i class="flaticon-delete-1"></i> Delete</a>
                                    <?php /*  <!-- @endif        --> */ ?>
                                    <div class="dropdown-divider"></div>
                                    <a class="dropdown-item" href="{{route(route_name_admin_vendor($type, 'yacht_rate_schedule.edit'), ['user_id' => $uid, 'id' => $yatch->id, 'type' => $type])}}">Yatch Schedules</a>
                                    <a class="dropdown-item" href="{{route(route_name_admin_vendor($type, 'yacht_rate.index'), ['user_id' => $uid, 'id' => $yatch->id, 'type' => $type])}}">Yatch Rates</a>

                                    <a class="dropdown-item" href="{{route(route_name_admin_vendor($type, 'yatch_offers.index'), ['user_id' => $uid, 'yacht_id' => $yatch->id, 'type' => $type])}}">Yatch Offers</a>
                                    <a class="dropdown-item" href="{{ route(route_name_admin_vendor($type, 'yacht_booking.create'), ['user_id' => $uid, 'id' => $yatch->id, 'type' => $type]) }}"><i class="flaticon-pencil-1"></i>Create Booking</a>
                                </div>
                            </div>
                        </td>

                    </tr>

                    @endforeach
                </tbody>
            </table>

            <div class="mt-4">
                <span>Total {{ $yachts->total() }} entries</span>
                <div class="col-sm-12 col-md-12 pull-right">
                    <div class="dataTables_paginate paging_simple_numbers" id="example2_paginate">
                        {!! $yachts->appends(request()->input())->links('admin.template.pagination') !!}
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
