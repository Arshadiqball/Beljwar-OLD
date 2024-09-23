@extends($type == 'admin' ? 'admin.template.layout' : 'vendor.template.layout')

@section('header')
<link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/datatables.css">
<link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/custom_dt_customer.css">
@stop

@section('content')

<?php $permission_id = "yatchs"; ?>
<div class="card mb-5">
    <?php /* if(get_user_permission({{$permission_id}},'c')) { */ ?>
    <div class="card-header">
        <a href="{{ route(route_name_admin_vendor($type, 'yatch_offers.create'), ['user_id' => $user_id, 'type' => $type, 'yacht_id'=> $yacht_id]) }}" class="btn-custom btn mr-2 mt-2 mb-2"><i class="fa-solid fa-plus"></i> Add New Yatch Offer</a>
    </div>
    <?php /* } */ ?>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-condensed table-striped" id="example2">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Offer Type</th>
                        <th>Active</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 0; ?>
                    @foreach ($offers as $offer)
                    <?php $i++; ?>
                    <tr>
                        <td>{{ $i }}</td>
                        <td>
                            <div class="d-flex align-items-center">
                                <span>
                                    {{ $offer->name }}
                                </span>
                            </div>
                        </td>
                        <td>{{ $offer->price }} AED</td>
                        <td>{{ $offer->offer_type }}</td>

                        <td>
                            <label class="switch s-icons s-outline  s-outline-warning mt-2 mb-2 mr-2">
                                <input type="checkbox" class="change_status" data-id="{{ $offer->id }}" data-url="{{ route(route_name_admin_vendor($type, 'yatch_offers.change_status'), ['user_id' => $user_id, 'yacht_id' => $yacht_id, 'type' => $type]) }}" @if ($offer->status) checked @endif>
                                <span class="slider round"></span>
                            </label>
                        </td>

                        <td class="text-center">
                            <div class="dropdown custom-dropdown custom-dropdown-long">
                                <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink7" data-toggle="dropdown" aria-haspopup="true" aria-expanded="true">
                                    <i class="flaticon-dot-three"></i>
                                </a>

                                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="dropdownMenuLink7">
                                    <?php /* <!-- @if(get_user_permission({{$permission_id}},'u')) --> */ ?>
                                    <a class="dropdown-item" href="{{ route(route_name_admin_vendor($type, 'yatch_offers.edit'), ['user_id' => $user_id, 'yacht_id' => $yacht_id, 'type' => $type, 'id'=> $offer->id]) }}"><i class="flaticon-pencil-1"></i> Edit</a>
                                    <a class="dropdown-item cstm_lst_delete_itm" data-userid="dummy" data-itemid="{{$offer->id}}" data-csrf="{{ csrf_token() }}" data-redirect="{{ route(route_name_admin_vendor($type, 'yatch_offers.index'), ['user_id' => $user_id, 'type' => $type, 'yacht_id' => $yacht_id]) }}" href="{{ route(route_name_admin_vendor($type, 'yatch_offers.delete'), ['user_id' => $user_id, 'type' => $type, 'yacht_id'=> $yacht_id]) }}"><i class="flaticon-delete-1"></i> Delete</a>
                                </div>
                            </div>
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