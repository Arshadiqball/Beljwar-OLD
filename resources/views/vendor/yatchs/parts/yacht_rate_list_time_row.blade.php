<?php

use App\Http\Controllers\vendor\YacthRateController;

$noRatesSetMsg = "No rates set!";

// Get today date in 27 Mar 2024 format
$todayDate = date('d M Y');

// Get today day full name
$todayDayName = date('l');
$current_day=isset($current_day)?$current_day:'';

?>

<div class="row <?php echo isset($class) ? $class : ""; ?>">
    <div class="col-12 mb-4">
        <div class="d-flex justify-content-between gap-2 align-items-center">
            <h5 class="mb-0"><b>{{$title}}</b>
            @if (isset($date) && $date)
                -  {{date('d M Y', strtotime($date))}} ({{date('l', strtotime($date))}})
            @endif
            </h5>
            <div class="action-btns" data-type="{{$db['type']}}"  data-data="{{$db['data']}}" data-id="{{$db['id']}}" data-dbdata="{{isset($data) ? json_encode($data) : null }}" data-current_data={{isset($normal_rates[$current_day])?$normal_rates[$current_day]:''}} >
                <a href="#!" class="edit-btn"><i class="fa-regular fa-pen-to-square"></i></a>
                @if($data and $deleteBtn)
                <a href="#!" class="delete-btn"><i class="fa-regular fa-trash-can"></i></a>
                @endif


            </div>
        </div>
    </div>
    <!--<div class="col-4 mb-4 text-end">-->

    <!--</div>-->
    <div class="col-4 mb-4 text-center">
        <div class="time-slot-rates">
            <img src="{{ asset('') }}admin-assets/assets/img/morning.svg" />
            <h6>Morning</h6>
                    @if (isset($normal_rates[$current_day]))
                        @foreach($normal_rates[$current_day] as $cuurent_time)
                        <ul class="timings">
                            <li><?php echo date("h:i A", strtotime($cuurent_time->morning_from)); ?></li>
                            <li><?php echo date("h:i A", strtotime($cuurent_time->morning_to)); ?></li>
                        </ul>
                        <p class="mb-0">{{$cuurent_time->morning_rate}} AED/hr</p>
                        @endforeach
                    @elseif(isset($todayRates) && !empty($todayRates))
                        <ul class="timings">
                            <li><?php echo date("h:i A", strtotime($todayRates->morning_from)); ?></li>
                            <li><?php echo date("h:i A", strtotime($todayRates->morning_to)); ?></li>
                        </ul>
                        <p class="mb-0">{{$todayRates->morning_rate}} AED/hr</p>
                    @else

                    <p class="mb-0">{{$noRatesSetMsg}}</p>

                    @endif


                    

        </div>
    </div>
    <div class="col-4 mb-4 text-center">
        <div class="time-slot-rates">
            <img src="{{ asset('') }}admin-assets/assets/img/afternoon.svg" />
            <h6>Afternoon</h6>

            @if (isset($normal_rates[$current_day]))
                @foreach($normal_rates[$current_day] as $cuurent_time)
                <ul class="timings">
                    <li><?php echo date("h:i A", strtotime($cuurent_time->afternoon_from)); ?></li>
                    <li><?php echo date("h:i A", strtotime($cuurent_time->afternoon_to)); ?></li>
                </ul>
                <p class="mb-0">{{$cuurent_time->afternoon_rate}} AED/hr</p>
                @endforeach
            @elseif(isset($todayRates) && !empty($todayRates))
                        <ul class="timings">
                            <li><?php echo date("h:i A", strtotime($todayRates->afternoon_from)); ?></li>
                            <li><?php echo date("h:i A", strtotime($todayRates->afternoon_to)); ?></li>
                        </ul>
                        <p class="mb-0">{{$todayRates->afternoon_rate}} AED/hr</p>

            @else

            <p class="mb-0">{{$noRatesSetMsg}}</p>

            @endif

        </div>
    </div>
    <div class="col-4 mb-4 text-center">
        <div class="time-slot-rates">
            <img src="{{ asset('') }}admin-assets/assets/img/evening.svg" />
            <h6>Evening</h6>
            @if (isset($normal_rates[$current_day]))
                @foreach($normal_rates[$current_day] as $cuurent_time)
                <ul class="timings">
                    <li><?php echo date("h:i A", strtotime($cuurent_time->evening_from)); ?></li>
                    <li><?php echo date("h:i A", strtotime($cuurent_time->evening_to)); ?></li>
                </ul>
                <p class="mb-0">{{$cuurent_time->evening_rate}} AED/hr</p>
                @endforeach
            @elseif(isset($todayRates) && !empty($todayRates))
                <ul class="timings">
                    <li><?php echo date("h:i A", strtotime($todayRates->evening_from)); ?></li>
                    <li><?php echo date("h:i A", strtotime($todayRates->evening_to)); ?></li>
                </ul>
                <p class="mb-0">{{$todayRates->evening_rate}} AED/hr</p>
            

            @else

            <p class="mb-0">{{$noRatesSetMsg}}</p>

            @endif

        </div>
    </div>

    @if (isset($overRide) && $overRide)

    <div class="col-12">
        <div class="d-flex justify-content-between gap-2 align-items-center">
            <h6 class="mb-0">{{$overRide['text']}}</h6>
            <div class="toggle"><input class="override" data-type="{{$overRide['type']}}" type="checkbox" id="1" <?php echo ($overRide['val'] == 1) ? 'checked' : ''; ?> /><label for="1">1</label></div>
        </div>
    </div>

    @endif


</div>