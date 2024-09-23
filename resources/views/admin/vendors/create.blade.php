@extends('admin.template.layout')
@section('header')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.css" />
<style>
    .form-check-input {
        width: 20px;
        height: 20px;
        /*margin-top: .25em;*/
        vertical-align: top;
        background-color: #fff;
        background-repeat: no-repeat;
        background-position: center;
        background-size: contain;
        border: 1px solid rgba(0, 0, 0, .25);
        -webkit-appearance: none;
        -moz-appearance: none;
        appearance: none;
        -webkit-print-color-adjust: exact;
        color-adjust: exact;
        border-radius: 50rem;
    }

    .form-check-input:checked {
        background-color: #1BD1EA;
        border-color: #1BD1EA;
    }

    .form-check-input:checked[type=checkbox] {
        background-image: url("<?php echo asset(' admin-assets/assets/img/tick.svg'); ?>");
        background-size: 70%;
    }

    .form-check {
        display: flex;
        align-items: center;
    }

    .form-check-label {
        margin-left: 10px;
    }

    .disable_radio_w {
        pointer-events: none;
        opacity: 0.6;
        cursor: not-allowed;
    }
</style>
@stop
@section('content')
<form method="post" id="admin-form" action="{{ route('admin.vendors.save') }}" enctype="multipart/form-data" data-parsley-validate="true">
    <div class="card mb-5">
        <div class="card-body">
            <div class="">
                <input type="hidden" name="id" id="cid" value="{{ $id }}">
                @csrf()

                <div class="row">

                    <div class="col-md-12 mb-4">
                        <div class="form-group ">
                            <label class="d-block">Account type<b class="text-danger">*</b></label>
                            <div class="d-inline-flex @if ($id) disable_radio_w @endif" style="gap:20px">

                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="account_type" id="account_type_individual" value="individual" {{ $account_type == 'individual' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="account_type_individual">
                                        Individual
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="account_type" id="account_type_company" value="company" {{ $account_type == 'company' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="account_type_company">
                                        Company
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6 cond_comp" id="company_name_wrap">
                        <div class="form-group">
                            <label>Company Name<b class="text-danger">*</b></label>
                            <input type="text" name="company_name" class="form-control" required data-parsley-required-message="Enter Company Name" value="{{ $company_name }}">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>
                                <span id="name_label">Name</span><b class="text-danger">*</b>
                            </label>
                            <input type="text" name="name" class="form-control" required data-parsley-required-message="Enter Name" value="{{ $name }}">
                        </div>
                    </div>

                    <div class="col-md-6 cnd_indvl">
                        <div class="form-group">
                            <label>Family Name<b class="text-danger">*</b></label>
                            <input type="text" name="family_name" class="form-control" required data-parsley-required-message="Enter Family Name" value="{{ $family_name }}">
                        </div>
                    </div>


                    <div class="col-md-6 cnd_indvl">
                        <div class="form-group">
                            <label>Where did you hear about us?<b class="text-danger">*</b></label>
                            <select class="form-control" name="hear_about_us" autocomplete="off" required data-parsley-required-message="">
                                <option value="">Please chose</option>
                                @foreach ($hear_about_us_master as $entry)
                                <option @if($id) @if($hear_about_us==$entry->id) selected @endif
                                    @endif value="{{ $entry->id }}">{{ $entry->name }}</option>
                                @endforeach;
                            </select>
                            <span id="mob_err"></span>
                        </div>
                    </div>


                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Email Address<b class="text-danger">*</b></label>
                            <input type="email" name="email" class="form-control" required data-parsley-required-message="Enter Email Address" value="{{ $email }}" @if($id) disabled @endif>
                        </div>
                    </div>




                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Phone No<b class="text-danger">*</b></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <select class="form-control jqv-input product_catd select2" name="dial_code" data-role="select2" data-placeholder="Select Code" data-allow-clear="true" required data-parsley-required-message="Select Code">
                                        @foreach ($countries as $cnt)
                                        <option @if($id) @if($dial_code==$cnt->dial_code) selected @endif
                                            @endif value="{{ $cnt->dial_code }}">+{{ $cnt->dial_code }}</option>
                                        @endforeach;
                                    </select>
                                </div>
                                <input autocomplete="off" type="number" class="form-control frmt_number" name="phone" value="{{empty($phone) ? '': $phone}}" data-jqv-required="true" required data-parsley-required-message="Enter Phone number" data-parsley-type="digits" data-parsley-minlength="5" data-parsley-maxlength="12" data-parsley-trigger="keyup">
                            </div>
                            <span id="mob_err"></span>
                        </div>
                    </div>


                    <div class="col-md-6 cnd_indvl">
                        <div class="form-group">
                            <label>Nationality<b class="text-danger">*</b></label>
                            <select class="form-control" name="nationality" autocomplete="off" required data-parsley-required-message="">
                                <option value="">Select nationality</option>
                                @foreach ($countries as $cnt)
                                <option @if($id) @if($nationality==$cnt->id) selected @endif
                                    @endif value="{{ $cnt->id }}">{{ $cnt->name }}</option>
                                @endforeach;
                            </select>
                            <span id="mob_err"></span>
                        </div>
                    </div>


                    <div class="col-md-4 cnd_indvl">
                        <div class="form-group">
                            <label>Username<b class="text-danger">*</b></label>
                            <input type="text" name="username" class="form-control" required data-parsley-required-message="Enter Username" value="{{ $username }}" @if($id) disabled @endif>
                        </div>
                    </div>

                    <div class="col-md-4 cnd_indvl" id="gender_wrap">
                        <div class="form-group">
                            <label>Gender<b class="text-danger">*</b></label>
                            <select name="gender" class="form-control" required data-parsley-required-message="Select Gender">
                                <option value="male" {{ $gender == 'male' ? 'selected' : '' }}>Male</option>
                                <option value="female" {{ $gender == 'female' ? 'selected' : '' }}>Female</option>
                                <option value="other" {{ $gender == 'other' ? 'selected' : '' }}>Other</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-4 cnd_indvl" id="date_of_birth_wrap">
                        <div class="form-group">
                            <label>Date Of Birth <span style="color:red;">*<span></span></span></label>
                            <input type="text" class="dob form-control flatpickr-input w-100" data-date-format="dd-mm-yyyy" name="date_of_birth" value="{{ empty($date_of_birth) ? '' : date('Y-m-d', strtotime($date_of_birth))}}" required data-max-date='today' data-parsley-required-message="Enter Date of Birth">
                        </div>
                    </div>






                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Password </label>
                            <div class="input-group mb-3">
                                <input type="password" class="form-control" id="password" name="password" data-jqv-maxlength="50" value="" data-parsley-minlength="8" autocomplete="off" data-parsley-errors-container="#p1_err" autocomplete="new-password">
                                <div class="input-group-append" style="cursor: pointer">
                                    <span class="input-group-text" onclick="password_show_hide();">
                                        <i class="fas fa-eye d-none" id="show_eye"></i>
                                        <i class="fas fa-eye-slash" id="hide_eye"></i>
                                    </span>
                                </div>
                            </div>
                            <span id="p1_err"></span>
                        </div>

                    </div>


                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Confirm Password </label>
                            <div class="input-group mb-3">
                                <input type="password" class="form-control" name="confirm_password" data-jqv-maxlength="50" value="" data-parsley-minlength="8" data-parsley-equalto="#password" autocomplete="off" data-parsley-required-message="Please re-enter your new password." data-parsley-required-if="#password" id="password2" data-parsley-errors-container="#p2_err" autocomplete="new-password">
                                <div class="input-group-append" style="cursor: pointer">
                                    <span class="input-group-text" onclick="password_show_hide2();">
                                        <i class="fas fa-eye d-none" id="show_eye2"></i>
                                        <i class="fas fa-eye-slash" id="hide_eye2"></i>
                                    </span>
                                </div>
                            </div>
                            <span id="p2_err"></span>
                        </div>

                    </div>



                </div>

            </div>

            <div class="col-xs-12 col-sm-6">
            </div>
        </div>
    </div>

    <div class="card mb-5 cond_comp">
        <h5 class="card-header">More Details</h5>
        <div class="card-body">
            <div class="row">


                <div class="form-group col-md-12 ">
                    <label class="control-label">Enter the location or Drag the marker<b class="text-danger">*</b></label>
                    <input type="text" name="location_name" id="txt_location" class="form-control autocomplete cond_comp" placeholder="Location" required data-parsley-required-message="Enter Location" @if($location_name) value="{{$location_name}}" @endif>
                    <input class="cond_comp" type="hidden" id="location" name="location">
                </div>
                <div class="form-group col-md-12">
                    <div id="map_canvas" style="height: 200px;width:100%;"></div>
                </div>


                <div class="col-md-6 cond_comp">
                    <div class="form-group">
                        <!--<label>Add Represent Details (Optional)</label>-->
                        <!--<div class="form-check">-->
                        <!--    <input id="add_repsent_details" type="checkbox" class="form-check-input" name="is_represent" value="1" <?php echo $is_represent ? 'checked' : ''; ?>>-->
                        <!--</div>-->
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="1" id="add_repsent_details" <?php echo $is_represent ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="add_repsent_details">
                                Add Representative Details (Optional)
                            </label>
                        </div>
                    </div>
                </div>



            </div>


        </div>
    </div>

    <div id="represent_details_w">
        <div class="card mb-5 cond_comp">
            <h5 class="card-header">Representative Details</h5>
            <div class="card-body">
                <div class="row">
                    <!--<div class="col-12">-->
                    <!--    <h3>Represent Details</h3>-->
                    <!--</div>-->

                    <div class="col-lg-4">
                        <div class="form-group">
                            <label>Full Name<b class="text-danger">*</b></label>
                            <input type="text" name="rep_name" class="form-control" required data-parsley-required-message="Enter Name" value="{{ $rep_name }}">
                        </div>
                    </div>


                    <div class="col-lg-4">
                        <div class="form-group">
                            <label>Email Address<b class="text-danger">*</b></label>
                            <input type="email" name="rep_email" class="form-control" required data-parsley-required-message="Enter Email Address" value="{{ $rep_email }}">
                        </div>
                    </div>


                    <div class="col-lg-4">
                        <div class="form-group">
                            <label>Phone No<b class="text-danger">*</b></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <select class="form-control jqv-input product_catd rep_dial_code" name="rep_dial_code" data-role="select2" data-placeholder="Select Code" data-allow-clear="true" required data-parsley-required-message="Select Code">
                                        @foreach ($countries as $cnt)
                                        <option @if($id) @if($rep_dial_code==$cnt->dial_code) selected @endif
                                            @endif value="{{ $cnt->dial_code }}">+{{ $cnt->dial_code }}</option>
                                        @endforeach;
                                    </select>
                                </div>
                                <input autocomplete="off" type="number" class="form-control frmt_number" name="rep_phone" value="{{empty($rep_phone) ? '': $rep_phone}}" data-jqv-required="true" required data-parsley-required-message="Enter Phone number" data-parsley-type="digits" data-parsley-minlength="5" data-parsley-maxlength="12" data-parsley-trigger="keyup">
                            </div>
                            <span id="mob_err"></span>
                        </div>
                    </div>



                </div>

            </div>


        </div>
    </div>


    <div class="card mb-5 cond_comp">
        <h5 class="card-header">Media</h5>
        <div class="card-body">
            <div class="row">

                <div class="col-md-6 cond_comp">
                    <div class="form-group">
                        <label>Company Logo</label><br>

                        <input type="file" name="logo" class="form-control" data-role="file-image" data-preview="image-preview" data-parsley-trigger="change" accept="image/jpeg, image/png, image/gif" data-parsley-fileextension="jpg,png,gif,jpeg" data-parsley-fileextension-message="Only files with type jpg,png,gif,jpeg are supported">
                        <span class="text-info">Upload image with dimension 300x300</span>
                        <br><br>

                        <div class="position-relative d-inline-block prev_div">
                            <img id="image-preview" style="width:100px; height:90px;" class="img-responsive" @if ($logo) src="{{ get_uploaded_image_url($logo, 'vendor_user') }}" @endif>
                            
                            @if ($logo)
                            <div class="del-product-img s2 d-none" data-role="product-img-trash" data-imgtype="logo"><svg class="svg-inline--fa fa-trash-can" aria-hidden="true" focusable="false" data-prefix="far" data-icon="trash-can" role="img" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512" data-fa-i2svg="">
                                    <path fill="currentColor" d="M160 400C160 408.8 152.8 416 144 416C135.2 416 128 408.8 128 400V192C128 183.2 135.2 176 144 176C152.8 176 160 183.2 160 192V400zM240 400C240 408.8 232.8 416 224 416C215.2 416 208 408.8 208 400V192C208 183.2 215.2 176 224 176C232.8 176 240 183.2 240 192V400zM320 400C320 408.8 312.8 416 304 416C295.2 416 288 408.8 288 400V192C288 183.2 295.2 176 304 176C312.8 176 320 183.2 320 192V400zM317.5 24.94L354.2 80H424C437.3 80 448 90.75 448 104C448 117.3 437.3 128 424 128H416V432C416 476.2 380.2 512 336 512H112C67.82 512 32 476.2 32 432V128H24C10.75 128 0 117.3 0 104C0 90.75 10.75 80 24 80H93.82L130.5 24.94C140.9 9.357 158.4 0 177.1 0H270.9C289.6 0 307.1 9.358 317.5 24.94H317.5zM151.5 80H296.5L277.5 51.56C276 49.34 273.5 48 270.9 48H177.1C174.5 48 171.1 49.34 170.5 51.56L151.5 80zM80 432C80 449.7 94.33 464 112 464H336C353.7 464 368 449.7 368 432V128H80V432z"></path>
                                </svg>
                            </div>
                            @endif
                            
                        </div>
                    </div>
                </div>

                <div class="col-md-6 cond_comp">
                    <div class="form-group">
                        <label>Trade License</label>


                        <input type="file" name="trade_license" class="form-control" data-parsley-trigger="change" accept="application/pdf, image/jpeg, image/png, image/gif" data-parsley-fileextension="pdf,jpg,png,gif,jpeg" data-parsley-fileextension-message="Only files with type pdf,jpg,png,gif,jpeg are supported" data-parsley-max-file-size="10120" data-parsley-max-file-size-message="Max file size should be 10MB" onchange="updateFileName(this)">
                    </div>
                    @if($trade_license)
                    <div class="position-relative d-inline-block prev_div">
                        <a href="{{get_uploaded_image_url($trade_license, 'vendor_user')}}" target="_blank" class="prev_link badge badge-primary p-3"> View</a>
                        <div class="del-product-img s2" data-role="product-img-trash" data-imgtype="trade_license"><svg class="svg-inline--fa fa-trash-can" aria-hidden="true" focusable="false" data-prefix="far" data-icon="trash-can" role="img" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512" data-fa-i2svg="">
                                <path fill="currentColor" d="M160 400C160 408.8 152.8 416 144 416C135.2 416 128 408.8 128 400V192C128 183.2 135.2 176 144 176C152.8 176 160 183.2 160 192V400zM240 400C240 408.8 232.8 416 224 416C215.2 416 208 408.8 208 400V192C208 183.2 215.2 176 224 176C232.8 176 240 183.2 240 192V400zM320 400C320 408.8 312.8 416 304 416C295.2 416 288 408.8 288 400V192C288 183.2 295.2 176 304 176C312.8 176 320 183.2 320 192V400zM317.5 24.94L354.2 80H424C437.3 80 448 90.75 448 104C448 117.3 437.3 128 424 128H416V432C416 476.2 380.2 512 336 512H112C67.82 512 32 476.2 32 432V128H24C10.75 128 0 117.3 0 104C0 90.75 10.75 80 24 80H93.82L130.5 24.94C140.9 9.357 158.4 0 177.1 0H270.9C289.6 0 307.1 9.358 317.5 24.94H317.5zM151.5 80H296.5L277.5 51.56C276 49.34 273.5 48 270.9 48H177.1C174.5 48 171.1 49.34 170.5 51.56L151.5 80zM80 432C80 449.7 94.33 464 112 464H336C353.7 464 368 449.7 368 432V128H80V432z"></path>
                            </svg>
                        </div>
                    </div>
                    @endif
                    <script>
                        // On file change then update the name
                        function updateFileName(input) {
                            var fileName = input.files[0].name;
                            document.getElementById('file-name').textContent = fileName;
                        }
                    </script>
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

<script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.umd.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    Fancybox.bind('[data-fancybox]', {
        //
    });
    $(document).ready(function() {
        $('.select2').select2();

        $('.ret_applicable').change(function() {
            if ($(this).val() == 1) {
                $('.ret_within_div').removeClass('d-none');
                $('.ret_within_inp').attr('required', '');
            } else {
                $('.ret_within_div').addClass('d-none');
                $('.ret_within_inp').removeAttr('required');
            }
        });

    });
</script>

<script type="text/javascript" src="https://maps.googleapis.com/maps/api/js?key=AIzaSyD12qKppGVDn6Y5QPwpO5liu8326w9jNwY&v=weekly&libraries=places"> </script>
<script>
    var currentLat = <?php echo $lattitude ? $lattitude : 25.204819 ?>;
    var currentLong = <?php echo $longitude ? $longitude : 55.270931 ?>;
    $("#location").val(currentLat + "," + currentLong);
    currentlocation = {
        "lat": currentLat,
        "lng": currentLong,
    };
    initMap();
    initAutocomplete();

    function initMap() {
        map2 = new google.maps.Map(document.getElementById('map_canvas'), {
            center: {
                lat: currentlocation.lat,
                lng: currentlocation.lng
            },
            zoom: 14,
            gestureHandling: 'greedy',
            mapTypeControl: false,
            mapTypeControlOptions: {
                style: google.maps.MapTypeControlStyle.DROPDOWN_MENU
            },
            streetViewControlOptions: {
                position: google.maps.ControlPosition.LEFT_BOTTOM
            },
        });

        geocoder = new google.maps.Geocoder();

        // geocoder2 = new google.maps.Geocoder;
        usermarker = new google.maps.Marker({
            position: {
                lat: currentlocation.lat,
                lng: currentlocation.lng
            },
            map: map2,
            draggable: true,

            animation: google.maps.Animation.BOUNCE
        });


        //map click
        google.maps.event.addListener(map2, 'click', function(event) {
            updatepostition(event.latLng, "movemarker");
            //drag end event
            usermarker.addListener('dragend', function(event) {
                // alert();
                updatepostition(event.latLng, "movemarker");

            });
        });

        //drag end event
        usermarker.addListener('dragend', function(event) {
            // alert();
            updatepostition(event.latLng);

        });
    }
    updatepostition = function(position, movemarker) {
        geocodePosition(position);
        usermarker.setPosition(position);
        map2.panTo(position);
        map2.setZoom(15);
        let createLatLong = position.lat() + "," + position.lng();
        console.log("Address Lat/long=" + createLatLong);
        $("#location").val(createLatLong);
    }

    function geocodePosition(pos) {
        geocoder.geocode({
            latLng: pos
        }, function(responses) {
            if (responses && responses.length > 0) {
                usermarker.formatted_address = responses[0].formatted_address;
            } else {
                usermarker.formatted_address = 'Cannot determine address at this location.';
            }
            $('#txt_location').val(usermarker.formatted_address);
        });
    }

    function initAutocomplete() {
        // Create the search box and link it to the UI element.
        var input2 = document.getElementById('txt_location');
        var searchBox2 = new google.maps.places.SearchBox(input2);

        map2.addListener('bounds_changed', function() {
            searchBox2.setBounds(map2.getBounds());
        });

        searchBox2.addListener('places_changed', function() {
            var places2 = searchBox2.getPlaces();

            if (places2.length == 0) {
                return;
            }
            $('#txt_location').val(input2.value)

            var bounds2 = new google.maps.LatLngBounds();
            places2.forEach(function(place) {
                if (!place.geometry) {
                    console.log("Returned place contains no geometry");
                    return;
                }

                updatepostition(place.geometry.location);

                if (place.geometry.viewport) {
                    // Only geocodes have viewport.
                    bounds2.union(place.geometry.viewport);
                } else {
                    bounds2.extend(place.geometry.location);
                }
            });
            map2.fitBounds(bounds2);
        });
    }
    updatepostition = function(position, movemarker) {
        console.log(position);
        geocodePosition(position);
        usermarker.setPosition(position);
        map2.panTo(position);
        map2.setZoom(15);
        let createLatLong = position.lat() + "," + position.lng();
        // console.log("Address Lat/long="+createLatLong);
        $("#location").val(createLatLong);
    }
</script>





<script>
    const id = <?php echo $id ? $id : "''"; ?>;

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




    // --------- On server image delete click then delete the image ----------

    $(document).on('click', '.del-product-img', function(e) {
        var img_type = $(this).data('imgtype');
        var _this = $(this);
        App.confirm('Confirm Delete', 'You will not be able to undo if you delete the media!', function() {
            // Gather form data
            var formData = {
                "_token": "{{ csrf_token() }}",
                "img_type": img_type,
                "user_id": "{{ $id }}",
                // Add other form fields as needed
            };

            // Perform AJAX request
            var ajxReq = $.ajax({
                url: "{{ route(route_name_admin_vendor('admin', 'vendors.delete_media')) }}",
                type: 'post',
                dataType: 'json',
                data: formData, // Pass form data to the request
                success: function(res) {
                    if (res['status'] == 1) {
                        // Add sucess message alert
                        App.alert(res['message'], 'Success!');
                        _this.closest('.prev_div').find("img").attr('src', "");
                        _this.closest('.prev_div').find(".del-product-img, .prev_link").remove();
                    } else {
                        App.alert(res['message'] || 'Unable to delete the media.', 'Oops!');
                    }
                },
                error: function(jqXhr, textStatus, errorMessage) {
                    App.alert(errorMessage || 'An error occurred while deleting the media.', 'Oops!');
                }
            });
        });
    });

    // ----------------------------------------------------


    // On is_company change then hide/show fields
    $(document).ready(function() {



        const disableFields = ($selector) => {
            $selector.find("select, input").each(function() {
                if ($(this).attr('required')) {
                    $(this).attr('temp-required', 'true');
                    $(this).removeAttr('required');
                }


                $(this).prop("disabled", true);
            });
        }

        const enableFields = ($selector) => {
            $selector.find("select, input").each(function() {
                if ($(this).attr('temp-required')) {
                    $(this).attr('required', 'true');
                    $(this).removeAttr('temp-required');
                }

                // if it dit not have temp-disabled attr then dsiable it
                $(this).prop("disabled", false);

                // if have the id then disable the username field
                if ($(this).attr('name') == 'username') {

                    // if the id is set then disable the username field
                    if (id) {
                        $(this).prop("disabled", true);
                    }
                }

            });
        }


        // On is_company change show/hide the company name field
        // on account_type radio input field change
        const $account_type = $(`input[name="account_type"]`);
        $account_type.change(function() {

            const selectedValue = $('input[name="account_type"]:checked').val();

            if (selectedValue == "company") {
                //$("#company_name_wrap").show();
                // $("#date_of_birth_wrap").hide().find("input").removeAttr('required'); // remove the required attribute
                // $("#gender_wrap").hide().find("select").removeAttr('required');
                $("#name_label").text('Owner Name');

                // Loop through the cond_comp class and inside each div loop through all select and input fields and enable those
                $(".cond_comp").each(function() {
                    $(this).show();

                    // Enable the company fields
                    enableFields($(this))

                });

                // Loop through the cnd_indvl class and inside each div loop through all select and input fields and disable those
                $(".cnd_indvl").each(function() {
                    $(this).hide();

                    // Disable the individual fields
                    disableFields($(this))

                });


                // remove the required attribute

            } else {
                $("#name_label").text('Name')
                // $("#company_name_wrap").hide().find("input").removeAttr('required');
                // $("#date_of_birth_wrap").show().find("input").attr('required', 'true');
                // $("#gender_wrap").show().find("select").attr('required', 'true');

                // Loop through the cond_comp class and inside each div loop through all select and input fields and disable those
                $(".cond_comp").each(function() {
                    $(this).hide();

                    // Loop through the select, input fields if it have the required attr then add it to the temporary attr and remove the required attr and add the disabled attr
                    disableFields($(this))

                });

                // Loop through the cnd_indvl class and inside each div loop through all select and input fields and enable those
                $(".cnd_indvl").each(function() {
                    $(this).show();

                    // Enable the inddividual fields
                    enableFields($(this));
                });

            }
        });


        // trigger the change event on init
        $account_type.trigger('change');



        // ------ On add represent details change ------
        $represent_details_w = $("#represent_details_w").html();
        $rep_name = $('[name="rep_name"]').val();
        $rep_email = $('[name="rep_email"]').val();
        $rep_dial_code = $('[name="rep_dial_code"]').val();
        $rep_phone = $('[name="rep_phone"]').val();

        $("#add_repsent_details").change(function() {
            if ($(this).is(':checked')) {

                // add represent_details_w html to the div
                $("#represent_details_w").html($represent_details_w);

                // restore the user entered values
                $('[name="rep_name"]').val($rep_name);
                $('[name="rep_email"]').val($rep_email);
                $('[name="rep_dial_code"]').val($rep_dial_code);



            } else {

                // preserve the user entererd values
                $rep_name = $('[name="rep_name"]').val();
                $rep_email = $('[name="rep_email"]').val();
                $rep_dial_code = $('[name="rep_dial_code"]').val();
                $rep_phone = $('[name="rep_phone"]').val();

                // remove the represent details
                $("#represent_details_w").html('');

            }

            // select 2 on the rep_dial_code
            $('.rep_dial_code').select2();
        });

        // trigger the change event on init
        $("#add_repsent_details").trigger('change');
        // ------------------------------
    });


    function password_show_hide2() {
        var x2 = document.getElementById("password2");
        var show_eye2 = document.getElementById("show_eye2");
        var hide_eye2 = document.getElementById("hide_eye2");
        show_eye2.classList.remove("d-none");
        if (x2.type === "password") {
            x2.type = "text";
            hide_eye2.style.display = "none";
            show_eye2.style.display = "block";
        } else {
            x2.type = "password";
            hide_eye2.style.display = "block";
            show_eye2.style.display = "none";
        }
    }






    $('body').off('submit', '#admin-form');
    $('body').on('submit', '#admin-form', function(e) {
        e.preventDefault();
        var $form = $(this);
        var formData = new FormData(this);
        $(".invalid-feedback").remove();


        // If password and confirm password is not matched then show the error
        if ($('#password').val() != $('#password2').val()) {
            $('#password2').addClass('is-invalid');
            $('<div class="invalid-feedback">Password and Confirm Password does not match</div>')
                .insertAfter($('#password2'));
            return false;
        }

        App.loading(true);
        $form.find('button[type="submit"]')
            .text('Saving')
            .attr('disabled', true);

        var parent_tree = $('option:selected', "#parent_id").attr('data-tree');
        formData.append("parent_tree", parent_tree);


        // add_represent_details if selected then set the value 1 else set 0
        if ($("#add_repsent_details").is(':checked')) {
            formData.set('is_represent', 1);
        } else {
            formData.set('is_represent', 0);
        }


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
                    }

                    // If provided the message then show it
                    if (res['message']) {
                        App.alert(res['message'], 'Oops!');
                    }
                } else {
                    App.alert(res['message'], 'Success!');
                    setTimeout(function() {

                        window.location.href = "{{ route('admin.vendors') }}";

                        // If id is provided then reload the page else redirect to the list page
                        // if ('{{ $id }}') {
                        //     location.reload();
                        // } else {
                        //     window.location.href = "{{ route('admin.vendors') }}";
                        // }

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

@stop