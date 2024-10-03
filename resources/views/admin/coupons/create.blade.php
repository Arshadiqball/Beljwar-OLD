{{-- Extends layout --}}
@extends('admin.template.layout')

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
                        <select name="applied_to" class="form-control" required>
                            <option value="package" {{ $applied_to == 'package' ? 'selected' : '' }}>Package</option>
                            <option value="yatch" {{ $applied_to == 'yatch' ? 'selected' : '' }}>Yatch</option>
                            <option value="package_category" {{ $applied_to == 'package_category' ? 'selected' : '' }}>Package Category</option>
                        </select>
                    </div>
                </div>

                <!-- Placeholder for Yatch Providers dropdown -->
                <div id="yatch_providers_container" style="display:none;">
                    <label>Select Yatch Providers:</label>
                    <select id="yatch_providers" class="form-control" multiple></select>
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
    // Ensure the #applied_to element exists before attaching the event listener
    const appliedToElement = $('#applied_to');
    
    if (appliedToElement.length) {
        appliedToElement.change(function() {
            if ($(this).val() === 'yatch') {
                // Show the Yatch Providers dropdown
                $('#yatch_providers_container').show();

                // Fetch Yatch providers via AJAX
                fetchYatchProviders();
            } else {
                // Hide the Yatch Providers dropdown
                $('#yatch_providers_container').hide();
            }
        });
    }

    function fetchYatchProviders() {
        $.ajax({
            url: "{{ route('admin.yatch.providers') }}", 
            type: 'GET',
            success: function(data) {
                // Clear previous options
                $('#yatch_providers').empty();

                // Populate Yatch providers in the select dropdown
                $.each(data.providers, function(index, provider) {
                    $('#yatch_providers').append('<option value="' + provider.id + '">' + provider.name + '</option>');
                });
            },
            error: function(error) {
                console.log('Error fetching Yatch providers:', error);
            }
        });
    }
});


</script>
@stop
