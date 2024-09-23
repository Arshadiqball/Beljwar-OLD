@extends($type == 'admin' ? 'admin.template.layout' : 'vendor.template.layout')
@section('header')

@stop
@section('content')

<form method="post" id="admin-form" action="{{ route(route_name_admin_vendor($type, 'yatch_offers.save'), ['user_id' => $user_id, 'type' => $type, 'yacht_id' => $yacht_id]) }}" enctype="multipart/form-data" data-parsley-validate="true">

    <div class="card mb-5">
        <div class="card-body">
            <div class="">
                <input type="hidden" name="id" id="cid" value="{{ $id }}">
                <input type="hidden" name="user_id" id="cid" value="{{ $user_id }}">
                @csrf()

                <div class="row">

                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Offer title<b class="text-danger">*</b></label>
                            <input type="text" name="name" class="form-control" required data-parsley-required-message="Enter Yatch Name" value="{{ $name }}">
                        </div>
                    </div>
                    
                        <div class="col-md-4 form-group">
                            <albel>Offer Type</label>
                            <select class="form-control form-control-sm" name="offer_type" >
                                <option {{($offer_type=='percentage')?'selected':''}} value="percentage">Percentage</option>
                                <option {{($offer_type=='fixed')?'selected':''}} value="fixed">Fixed</option>
                            </select>
                        </div>
                   

                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Value<b class="text-danger">*</b></label>
                            <input type="number" name="price" class="form-control frmt_price" required data-parsley-required-message="Enter Value" value="{{ $price }}">
                        </div>
                    </div>

                    <!-- <div class="col-md-4">
                        <div class="form-group">
                            <label>Offer Price</label>
                            <input type="number" name="offer_price" class="form-control frmt_price" data-parsley-required-message="Enter Offer Price" value="{{ $offer_price }}">
                        </div>
                    </div> -->


                    <div class="col-12">
                        <div class="form-group">
                            <label>Description<b class="text-danger">*</b></label>
                            <textarea rows="4" name="description" class="form-control editor" required data-parsley-required-message="Enter description">{{ $description }}</textarea>
                        </div>
                    </div>
        

                </div>

            </div>
      
        </div>
    </div>



    <div class="card mb-5">
        <h5 class="card-header">Media</h5>
        <div class="card-body">
            <div class="row">

            <div class="col-md-6 cond_comp">
                    <div class="form-group">
                        <label>Image</label><br>

                        <input type="file" name="image" class="form-control" data-role="file-image" data-preview="image-preview" data-parsley-trigger="change" accept="image/jpeg, image/png, image/gif" data-parsley-fileextension="jpg,png,gif,jpeg" data-parsley-fileextension-message="Only files with type jpg,png,gif,jpeg are supported">
                        <span class="text-info">Upload image of any dimension</span>
                        <br><br>
                        <img id="image-preview" style="width:100px; height:90px;" class="img-responsive" @if ($image) src="{{ get_uploaded_image_url($image, 'yacht_offers') }}" @endif>

                    </div>
                </div>


            </div>


        </div>
    </div>



    <div class="card mb-5">
        <div class="card-body">
            <div class="row">

                <div class="col-md-12 mt-2">
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">Submit</button>
                    </div>
                </div>

            </div>


        </div>
    </div>

</form>
@stop
@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>



<script>
    App.initFormView();
    // $(document).ready(function() {
    //     if (!$("#cid").val()) {
    //         $(".b_img_div").removeClass("d-none");
    //     }
    // });
    // $(".parent_cat").change(function() {
    //     if (!$(this).val()) {
    //         $(".b_img_div").removeClass("d-none");
    //     } else {
    //         $(".b_img_div").addClass("d-none");
    //     }
    // });


    $(document).ready(function() {
        $('.select2').select2();
    });




    $('body').off('submit', '#admin-form');
    $('body').on('submit', '#admin-form', function(e) {
        e.preventDefault();
        var $form = $(this);
        var formData = new FormData(this);
        $(".invalid-feedback").remove();


        // If the offer price is greater than the price then show error
        var price = $('[name="price"]').val();
        var offer_price = $('[name="offer_price"]').val();
        //parse as double
        price = parseFloat(price);
        offer_price = parseFloat(offer_price);
        if (offer_price > price) {
            $('[name="offer_price"]').addClass('is-invalid');
            $('<div class="invalid-feedback">Offer price should be less than price</div>')
                .insertAfter($('[name="offer_price"]'));
            var error = $form.find('.is-invalid').eq(0);
            $('html, body').animate({
                scrollTop: (error.offset().top - 100),
            }, 500);
            return false;
        }
        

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
            timeout: 600000,
            dataType: 'json',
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
                        var m = res['message'] ||
                            'Unable to save category. Please try again later.';
                        App.alert(m, 'Oops!');
                    }
                } else {
                    App.alert(res['message'], 'Success!');
                    setTimeout(function() {

                        window.location.href = "{{ route(route_name_admin_vendor($type, 'yatch_offers.index'), ['user_id' => $user_id, 'type' => $type, 'yacht_id'=> $yacht_id]) }}";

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
</script>

<script src="{{ asset('admin-assets/plugins/editors/tinymce/tinymce.min.js') }}"></script>
<script src="{{ asset('admin-assets/plugins/editors/tinymce/editor_tinymce.js') }}"></script>
<script>
    tinymce.init({
        mode: "specific_textareas",
        editor_selector: "editor",
        plugins: ' fullscreen autolink lists table link',
        toolbar: ' fullscreen fontcolor code pageembed numlist bullist table link',
        relative_urls: false,
        remove_script_host: false,
        convert_urls: true,
        toolbar_mode: 'floating',
        tinycomments_mode: 'embedded',
        tinycomments_author: 'MODA',
        images_upload_url: '{{url("admin/editorImageUpload")}}',
        setup: function(editor) {
            editor.on('change', function() {
                tinymce.triggerSave();
            });
        }
    });
    
    Fancybox.bind('[data-fancybox]', {
        //
      }); 
</script>
/*<style>*/
/*    .del-product-img {*/
/*        cursor: pointer;*/
/*        color: red;*/
/*        font-size: 12px;*/
/*        margin-top: 5px;*/
/*        font-size: large;*/
/*        transition: all 0.3s;*/
/*    }*/

/*    .del-product-img:hover {*/
/*        color: black*/
/*    }*/

/*    .del-product-img svg {*/
/*        margin-right: 5px;*/
/*    }*/
/*</style>*/
@stop