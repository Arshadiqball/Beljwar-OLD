{{-- Extends layout --}}
@extends('admin.template.layout')

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

{{-- Content --}}
@section('content')
<div class="card mb-5">
    <div class="card-body">
        <form method="post" id="admin-form" action="{{ url('admin/coupons') }}" enctype="multipart/form-data" data-parsley-validate="true">
            <input type="hidden" name="id" value="{{ $id }}">
            @csrf()
            <div class="row">
                <div class="col-md-6 mb-2">
                    <div class="form-group">
                        <label>Coupon Title<b class="text-danger">*</b></label>
                        <input type="text" name="coupon_title" class="form-control" required data-parsley-required-message="Enter Coupon Title" value="{{ $coupon_title }}">
                    </div>
                </div>
                <div class="col-md-6 mb-2">
                    <div class="form-group">
                        <label>Coupon Code<b class="text-danger">*</b></label>
                        <input type="text" name="coupon_code" class="form-control" required data-parsley-required-message="Enter Coupon Code" value="{{ $coupon_code }}">
                    </div>
                </div>
                <div class="col-md-6 mb-2">
                    <div class="form-group">
                        <label>Coupon Amount<b class="text-danger">*</b></label>
                        <input type="number" step="0.01" name="coupon_amount" class="form-control" required data-parsley-required-message="Enter Coupon Amount" value="{{ $coupon_amount }}">
                    </div>
                </div>
                <div class="col-md-6 mb-2">
                    <div class="form-group">
                        <label>Amount Type<b class="text-danger">*</b></label>
                        <select name="amount_type" class="form-control" required>
                            <option value="1" {{ $amount_type == 1 ? 'selected' : '' }}>Fixed</option>
                            <option value="2" {{ $amount_type == 2 ? 'selected' : '' }}>Percentage</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6 mb-2">
                    <div class="form-group">
                        <label>Coupon Description</label>
                        <textarea name="coupon_description" class="form-control">{{ $coupon_description }}</textarea>
                    </div>
                </div>
                <div class="col-md-6 mb-2">
                    <div class="form-group">
                        <label>Start Date<b class="text-danger">*</b></label>
                        <input type="date" name="coupon_start_date" class="form-control" required value="{{ $coupon_start_date }}">
                    </div>
                </div>
                <div class="col-md-6 mb-2">
                    <div class="form-group">
                        <label>End Date<b class="text-danger">*</b></label>
                        <input type="date" name="coupon_end_date" class="form-control" required value="{{ $coupon_end_date }}">
                    </div>
                </div>
                <div class="col-md-6 mb-2">
                    <div class="form-group">
                        <label>Minimum Spend</label>
                        <input type="number" step="0.01" name="coupon_minimum_spend" class="form-control" value="{{ $coupon_minimum_spend }}">
                    </div>
                </div>
                <div class="col-md-6 mb-2">
                    <div class="form-group">
                        <label>Maximum Spend</label>
                        <input type="number" step="0.01" name="coupon_maximum_spend" class="form-control" value="{{ $coupon_maximum_spend }}">
                    </div>
                </div>
                <div class="col-md-6 mb-2">
                    <div class="form-group">
                        <label>Usage Per Coupon</label>
                        <input type="number" name="usage_per_coupon" class="form-control" value="{{ $usage_per_coupon }}">
                    </div>
                </div>
                <div class="col-md-6 mb-2">
                    <div class="form-group">
                        <label>Usage Per User</label>
                        <input type="number" name="usage_per_user" class="form-control" value="{{ $usage_per_user }}">
                    </div>
                </div>
                <div class="col-md-6 mb-2">
                    <div class="form-group">
                        <label>Status</label>
                        <select name="coupon_status" class="form-control">
                            <option value="1" {{ $coupon_status == 1 ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ $coupon_status == 0 ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6 mb-2">
                    <div class="form-group">
                        <label>Applied To<b class="text-danger">*</b></label>
                        <select name="applied_to" id="applied_to" class="form-control" required>
                            <option value="package" {{ $applied_to == 'package' ? 'selected' : '' }}>Package</option>
                            <option value="yatch" {{ $applied_to == 'yatch' ? 'selected' : '' }}>Yatch</option>
                        </select>
                    </div>
                </div>
                @php
                    $selectedProviderIds = [];
                    $selectedYatchIds = [];
                    if(!empty($provider_id)){
                        // Convert the comma-separated string to an array
                        $selectedProviderIds = explode(',', $provider_id);
                    }
                    if(!empty($yatch_id)){
                        // Convert the comma-separated string to an array
                        $selectedYatchIds = explode(',', $yatch_id);
                    }
                @endphp

                <?php // echo "<pre>"; print_r($selectedProviderIds); ?>

                <div class="col-md-6 mb-2" id="appliedDropdownBased">

                    <div id="yatch_providers_container" class="form-group" style="{{ $applied_to == 'yatch' ? '' : 'display: none;' }}">
                        <label>Select Yatch Providers:</label>
{{--                        <select name="provider_ids[]" id="yatch_providers" class="form-control basic-multiple yatch-select" multiple>--}}
                        <select name="provider_id" id="yatch_providers" class="form-control yatch-select">
                            <option value="">Please Select Provider</option>
                            @foreach($formattedProviders as $provider)
                                <option value="{{ $provider['id'] }}" {{ ( $applied_to == 'yatch') && in_array($provider['id'], $selectedProviderIds) ? 'selected' : '' }}>{{ $provider['name'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div id="category_container" style="{{ $applied_to == 'package' ? '' : 'display: none;' }}">
                        <label>Category</label>
                        <select name="category" id="categoryDropdown" class="form-control category-select" >
                            <option value="">Please Select Category</option>
                            @if(!empty($categories))
                                @foreach($categories as $category)
                                    <option value="{{ $category['id'] }}" {{ (isset($cat_id) && $cat_id == $category['id']) ? 'selected' : ''  }}> {{ $category['name']}}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                </div>

                <div class="col-md-12 mb-2">
                    <div class="col-md-6 mb-2" id="providerContainer" style="{{ $applied_to == 'package' ? '' : 'display: none;' }}">
                        <label>Provider</label>
                        <select name="provider[]" id="providerDropdown" class="form-control basic-multiple provider-select" multiple>
                            <option value="select_all">Select All</option>
                            @if(!empty($users))
                                @foreach($users as $user)
                                    <option value="{{ $user->id }}" {{ in_array($user->id, $selectedProviderIds) ? 'selected' : '' }}> {{ $user->name }}</option>
                                @endforeach
                            @endif

                        </select>
                    </div>
                </div>

                <div class="col-md-12 mb-2">
                    <div class="col-md-6 mb-2" id="yatchContainer" style="{{ $applied_to == 'yatch' ? '' : 'display: none;' }}">
                        <label>Yatches</label>
                        <select name="yatch_id[]" id="yatchDropdown" class="form-control basic-multiple provider-select" multiple>
                            <option value="select_all">Select All</option>
                            @if(!empty($yatchtes))
                                @foreach($yatchtes as $yatch)
                                    <option value="{{ $yatch->id }}" {{ in_array($yatch->id, $selectedYatchIds) ? 'selected' : '' }}> {{ $yatch->name }}</option>
                                @endforeach
                            @endif

                        </select>
                    </div>
                </div>

                <div class="col-md-6 mb-2">
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">Submit</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@stop

@section('script')
<script>
    App.initFormView();
    $('body').off('submit', '#admin-form');
    $('body').on('submit', '#admin-form', function(e) {
        e.preventDefault();
        var $form = $(this);
        var formData = new FormData(this);
        $(".invalid-feedback").remove();

        App.loading(true);
        $form.find('button[type="submit"]')
            .text('Saving')
            .attr('disabled', true);

        $.ajax({
            type: "POST",
            enctype: 'multipart/form-data',
            url: $form.attr('action'),
            data: formData,
            processData: false,
            contentType: false,
            cache: false,
            dataType: 'json',
            timeout: 600000,
            success: function(res) {
                App.loading(false);

                if (res['status'] == 0) {
                    if (typeof res['errors'] !== 'undefined') {
                        var error_def = $.Deferred();
                        var error_index = 0;
                        jQuery.each(res['errors'], function(e_field, e_message) {
                            if (e_message != '') {
                                $('[name="' + e_field + '"]').eq(0).addClass('is-invalid');
                                $('<div class="invalid-feedback">' + e_message + '</div>')
                                    .insertAfter($('[name="' + e_field + '"]').eq(0));
                                if (error_index == 0) {
                                    error_def.resolve();
                                }
                                error_index++;
                            }
                        });
                        error_def.done(function() {
                            var error = $form.find('.is-invalid').eq(0);
                            $('html, body').animate({
                                scrollTop: (error.offset().top - 100),
                            }, 500);
                        });
                    } else {
                        var m = res['message'];
                        App.alert(m, 'Oops!');
                    }
                } else {
                    App.alert(res['message']);
                    setTimeout(function() {
                        window.location.href = "{{ route('admin.coupons.index') }}";
                    }, 1500);
                }

                $form.find('button[type="submit"]')
                    .text('Save')
                    .attr('disabled', false);
            },
            error: function(e) {
                App.loading(false);
                $form.find('button[type="submit"]')
                    .text('Save')
                    .attr('disabled', false);
                App.alert(e.responseText, 'Oops!');
            }
        });
    });

    $(document).ready(function() {

        $('.basic-multiple').select2();
        var is_edit = '{{ !empty($is_edit) ? $is_edit : '' }}';
        $('#applied_to').change(function() {
            var selectedValue = $(this).val();

            // // Hide both dropdowns initially
            $('#category_container').hide();
            $('#yatch_providers_container').hide();

            // Make AJAX call based on selection
            if (selectedValue === 'package') {
                fetchCategories();
                $('#category_container').show();
                $('#providerContainer').show();
                $('#yatchContainer').hide();
            } else {

                $('#yatch_providers_container').show();
                $('#providerContainer').hide();
                $('#yatchContainer').show();
                if(!is_edit) {
                    $('#yatch_providers').val('');
                    $('#yatchContainer').hide();
                }
                //fetchProviders();
            }
        });

        function fetchCategories() {
            var selectedCatId = '{{ $cat_id ?? null }}';

            // AJAX call to fetch categories
            $.ajax({
                url: '{{ config('app.url') }}/admin/category/all',
                method: 'GET',
                dataType: 'json',
                success: function(data) {
                    var categorySelect = $('#categoryDropdown');
                    categorySelect.empty();

                    categorySelect.append('<option>Please Select Catgeory </option>');

                    // Iterate through each category in the data array and append options
                    $.each(data, function(index, category) {
                        var option = $('<option>', {
                            value: category.id,  // Use the category's ID as the option value
                            text: category.name  // Use the category's name as the option text
                        });

                        // Check if the category ID matches the selectedCatId (pre-select if they match)
                        if (category.id == selectedCatId) {
                            option.prop('selected', true); // Mark as selected
                        }

                        categorySelect.append(option); // Add the option to the dropdown
                    });
                },
                error: function(xhr, status, error) {
                    console.error('Error fetching categories:', error);
                }
            });
        }


        $(document).on('change', '#categoryDropdown', function() {
            // Get the selected value
            var category_id = $(this).val();

            if(category_id) {
                $('#providerDropdown').empty();
                // Perform AJAX call
                $.ajax({
                    url: '{{ config('app.url') }}/admin/users/category/' + category_id,
                    method: 'GET',
                    success: function (response) {
                        // Handle success response
                        $('#providerContainer').show();
                        $('#providerDropdown').append('<option value="select_all">Select All </option>');
                        $.each(response, function (index, user) {
                            $('#providerDropdown').append(
                                $('<option>', {
                                    value: user.id,  // Use the category's ID as the option value
                                    text: user.name  // Use the category's name as the option text
                                })
                            );
                        });
                    },
                    error: function (xhr, status, error) {
                        // Handle error
                        console.error('Error fetching data:', error);
                    }
                });
            }
        });

        /*$(document).on('change', '#providerDropdown', function() {
            var selectAllValue = "select_all";
            var selectedValues = $(this).val();

            // Check if "Select All" is selected
            if (selectedValues && selectedValues.includes(selectAllValue)) {
                // Select all options except the "Select All" option
                $('#providerDropdown option').each(function() {
                    if ($(this).val() != selectAllValue) {
                        $(this).prop('selected', true); // Select all other options
                    }
                });

                // Deselect "Select All" itself
                $('#providerDropdown option[value="select_all"]').prop('selected', false);

                // Trigger change to update the select box UI
                $('#providerDropdown').trigger('change');
            }
        });

        $(document).on('change', '#yatchDropdown', function() {
            var selectAllValue = "select_all";
            var selectedValues = $(this).val();

            // Check if "Select All" is selected
            if (selectedValues && selectedValues.includes(selectAllValue)) {
                // Select all options except the "Select All" option
                $('#yatchDropdown option').each(function() {
                    if ($(this).val() != selectAllValue) {
                        $(this).prop('selected', true); // Select all other options
                    }
                });

                // Deselect "Select All" itself
                $('#yatchDropdown option[value="select_all"]').prop('selected', false);

                // Trigger change to update the select box UI
                $('#yatchDropdown').trigger('change');
            }
        });*/


        //handle Select All functionality
        function handleSelectAll(dropdownId, selectAllValue) {
            var selectedValues = $(dropdownId).val();

            // Check if "Select All" is selected
            if (selectedValues && selectedValues.includes(selectAllValue)) {
                // Select all options except the "Select All" option
                $(dropdownId + ' option').each(function() {
                    if ($(this).val() != selectAllValue) {
                        $(this).prop('selected', true); // Select all other options
                    }
                });

                // Deselect "Select All" itself
                $(dropdownId + ' option[value="' + selectAllValue + '"]').prop('selected', false);

                // Trigger change to update the select box UI
                $(dropdownId).trigger('change');
            }
        }

        // Event listener for both dropdowns
        $(document).on('change', '#providerDropdown, #yatchDropdown', function() {
            var selectAllValue = "select_all"; // Define the value for "Select All"

            if ($(this).is('#providerDropdown')) {
                // Call the generic Select All function for provider dropdown
                handleSelectAll('#providerDropdown', selectAllValue);
            } else if ($(this).is('#yatchDropdown')) {
                // Call the generic Select All function for yacht providers dropdown
                handleSelectAll('#yatchDropdown', selectAllValue);
            }
        });


        $('#yatch_providers').change(function() {
            let userId = $(this).val();
            console.log(userId);

            $.ajax({
                url: '{{ config('app.url') }}/admin/vendors/yachts-by-user/'+userId,
                method: 'GET',
                success: function(response) {
                    // Update yacht dropdown
                    // $('#yatchDropdown').append('<option value="select_all">Select All </option>');
                    let yachtOptions = '<option value="select_all">Select All </option>';
                    response.forEach(function(yacht) {
                        yachtOptions += `<option value="${yacht.id}">${yacht.name}</option>`;
                    });
                    $('#yatchDropdown').html(yachtOptions);
                    $('#yatchContainer').show();
                }
            });
        });
    });
</script>
@stop
