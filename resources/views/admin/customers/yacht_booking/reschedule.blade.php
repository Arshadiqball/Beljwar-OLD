<style>
    .slot-button {
        margin: 5px;
    }

    .slot-button.btn-primary {
        background-color: #007bff;
        color: white;
    }

    .slot-button.btn-outline-primary {
        border-color: #007bff;
        color: #007bff;
    }
    button.btn.btn-outline-primary.slot-button:disabled {
        background-color: #959595 !important;
    }
</style>
<div class="modal fade" id="resheduleModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Reschedule Appointment</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="rescheduleForm">
                    @csrf()
                    <input type="hidden" name="id"  value="{{ $booking['id'] }}">
                    <input type="hidden" name="yatch_id" id="yatch_id" value="{{ $booking['yatch_id'] }}">

                    <div class="row">
                        @if($booking->package_id > 0)
                        <div class="col-md-6 mb-2">
                        <p>Package Duration : {{$booking->package->duration}} hours</p>
                        </div>
                        @endif
                        <div class="col-md-12 mb-2">
                            <div class="form-group">
                                <label>Reason for Reschedule</label>
                                <textarea name="reschedule_reason" class="form-control" id="rescheduleReason"></textarea>
                                <div id="cancelReasonError" class="text-danger" style="display:none;"></div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12 mb-2">
                            <div id="dateWrapper"  class="form-group">
                                <label for="rescheduleDate">Reschedule Date:</label>
                                <input type="text" name="date" id="rescheduleDate" class="form-control form-control-sm flatpickr-input" placeholder="" aria-controls="column-filter" value="{{ date('Y-m-d', strtotime($booking['booking_date'])) }}" readonly="readonly">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label for="slotFrom">Select From:</label>
                            <select class="form-control" name="slot_from" >
                                <option value="">Select Start Time</option>
                                @foreach($slots as $slot)
                                    @if($slot['is_available'])
                                        <option value="{{ date('h:i A', strtotime($slot['slot_from'])) }}">{{ date('h:i A', strtotime($slot['slot_from'])) }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6 mb-2">
                            <label for="slotTo">Select To:</label>
                            <select class="form-control" name="slot_to" >
                                <option value="">Select End Time  </option>
                                @foreach($slots as $slot)
                                    @if($slot['is_available'])
                                        <option value="{{ date('h:i A', strtotime($slot['slot_to'])) }}">{{ date('h:i A', strtotime($slot['slot_to'])) }}</option>
                                    @endif
                                @endforeach

                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12 mb-2">
                            <div class="form-group">
                                <label>Select Slot</label>
                                <div id="slotButtons">
                                    @foreach($full_slots as $slot)
                                        <button type="button" class="btn btn-outline-primary slot-button" {{ (!$slot['is_available']) ? 'disabled' : ''}}>
                                            {{ date('h:i A', strtotime($slot['slot_from'])) }}
                                        </button>
                                    @endforeach
                                </div>
                    <input type="hidden" name="slot" id="selectedSlot">
                            </div>
                        </div>
                    </div>
                </form>
                <div class="error"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="saveChangesBtn">Save changes</button>
            </div>
        </div>
    </div>
</div>


<script>
    flatpickr("#rescheduleDate", {
        dateFormat: "Y-m-d",
        minDate: "{{ date('Y-m-d') }}",
    });

    document.getElementById('dateWrapper').addEventListener('click', function() {
        document.getElementById('rescheduleDate').click();
    });

    // Disable slot_to until slot_from is selected
    $('select[name="slot_to"]').prop('disabled', true);
    
    if (typeof availableSlots === 'undefined') {
        let availableSlots = [];
    }
 
    $('#rescheduleDate').on('change', function () {
        var selectedDate = $(this).val();
        var yachtId = '{{ $booking['yatch_id'] }}';
        var package_id = '{{ $booking['package_id'] }}';
        var booking_id = '{{ $booking['id'] }}';
        // Make an AJAX request to fetch slots for the selected date
        $.ajax({
            url: '{{ config("app.url") }}/admin/customers/package_booking/get-available-slots',
            method: 'POST',
            data: {
                yatch_id: yachtId,
                date: selectedDate,
                package_id:package_id,
                booking_id:booking_id,
                _token: $('input[name="_token"]').val()
            },
            success: function (response) {
                availableSlots = response.slots;
                // Clear previous slot buttons and dropdown options
                $('#slotButtons').empty();
                $('select[name="slot_from"]').empty().append('<option value="">Select Start Time</option>');
                $('select[name="slot_to"]').empty().append('<option value="">Select End Time</option>');

                // Populate slot_from options and buttons
                $.each(response.slots, function (index, slot) {
                    var slotFromTime = slot.slot_from;
                    var slotToTime = slot.slot_to;
                    var button = `<button type="button" class="btn btn-outline-primary slot-button" data-slot-id="${slotFromTime}">${slotFromTime}-${slotToTime}</button>`;
                    var fromOption = `<option value="${slotFromTime}">${slotFromTime}</option>`;
                    $('#slotButtons').append(button);
                    $('select[name="slot_from"]').append(fromOption);
                });

                // Clear slot_from and slot_to options
                $('select[name="slot_from"]').empty().append('<option value="">Select Start Time</option>');
                $('select[name="slot_to"]').empty().append('<option value="">Select End Time</option>');


                // Populate slot_from options
                availableSlots.forEach(slot => {
                    var fromOption = `<option value="${slot.slot_from}">${slot.slot_from}</option>`;
                    $('select[name="slot_from"]').append(fromOption);
                });

                // Disable slot_to until a slot_from is selected
                $('select[name="slot_to"]').prop('disabled', true);

                // Re-attach click event to slot buttons
                $('.slot-button').on('click', function () {
                    $('.slot-button').removeClass('btn-primary').addClass('btn-outline-primary');
                    $(this).removeClass('btn-outline-primary').addClass('btn-primary');
                    $('#selectedSlot').val($(this).text());
                });
            },
            error: function (xhr, status, error) {
                console.error('Error fetching slots:', error);
            }
        });
    });

    $('select[name="slot_from"]').on('change', function () {
        const selectedFromTime = $(this).val();
        const slotToSelect = $('select[name="slot_to"]');
        
        // Clear previous options and disable initially
        slotToSelect.empty().append('<option value="">Select End Time</option>').prop('disabled', true);
        var selectedDate = $('#rescheduleDate').val();
        var yachtId = '{{ $booking['yatch_id'] }}';
        var package_id = '{{ $booking['package_id'] }}';
        var booking_id = '{{ $booking['id'] }}';
        // Make an AJAX request to fetch slots for the selected date
        $.ajax({
            url: '{{ config("app.url") }}/admin/customers/package_booking/get-available-slots',
            method: 'POST',
            data: {
                yatch_id: yachtId,
                date: selectedDate,
                package_id:package_id,
                slot_from:selectedFromTime,
                booking_id:booking_id,
                _token: $('input[name="_token"]').val()
            },
            success: function (response) {
                availableSlots = response.slots;
                // Clear previous slot buttons and dropdown options
                //$('#slotButtons').empty();
                
                $('select[name="slot_to"]').empty().append('<option value="">Select End Time</option>');

                // Populate slot_from options and buttons
                $.each(response.full_slots, function (index, slot) {
                    var slotFromTime = slot.slot_from;
                    var slotToTime = slot.slot_to;
                    
                    var button = `<button type="button" class="btn btn-outline-primary slot-button" data-slot-id="${slotFromTime}">${slotFromTime}</button>`;
                    var fromOption = `<option value="${slotToTime}">${slotToTime}</option>`;
                    //$('#slotButtons').append(button);
                    if(slot.is_available == 0) return false;
                    $('select[name="slot_to"]').append(fromOption);
                });

                slotToSelect.prop('disabled', false);


                
            },
            error: function (xhr, status, error) {
                console.error('Error fetching slots:', error);
            }
        });
    });
    $('select[name="slot_from-old"]').on('change', function () {
        const selectedFromTime = $(this).val();
        const slotToSelect = $('select[name="slot_to"]');
        
        // Clear previous options and disable initially
        slotToSelect.empty().append('<option value="">Select End Time</option>').prop('disabled', true);

        if (selectedFromTime) {
            let foundStart = false;

            // Loop through available slots to find matching consecutive times
            availableSlots.forEach((slot, index) => {
                if (slot.slot_from === selectedFromTime) {
                    foundStart = true; // Start adding options from selected slot_from
                }

                if (foundStart) {
                    const nextSlot = availableSlots[index + 1];

                    // Add the slot_to value to the dropdown
                    slotToSelect.append(`<option value="${slot.slot_from}">${slot.slot_from}</option>`);

                    // Stop adding if the next slot is not consecutive
                    if (!nextSlot || nextSlot.slot_from !== slot.slot_from) {
                        return false; // Break the loop if not consecutive
                    }
                }
            });

            // Enable the slot_to dropdown
            slotToSelect.prop('disabled', false);
        }
    });


    function calculateOneHourLater(time) {
        const [hour, minute, period] = time.match(/(\d+):(\d+) (\w+)/).slice(1);
        let date = new Date();
        date.setHours(period === 'PM' ? parseInt(hour) + 12 : hour);
        date.setMinutes(minute);
        date.setMinutes(date.getMinutes() + 60); // Add one hour

        const newHour = date.getHours() % 12 || 12; // Convert to 12-hour format
        const newMinute = String(date.getMinutes()).padStart(2, '0');
        const newPeriod = date.getHours() >= 12 ? 'PM' : 'AM';

        return `${newHour}:${newMinute} ${newPeriod}`;
    }

    // Handle save changes button
    $('#saveChangesBtn').on('click', function() {
        var formData = $('#rescheduleForm').serializeArray(); 
        // var selectedSlot = $('#selectedSlot').val(); 
        // if (!selectedSlot) {
        //     alert('No slot selected!');
        //     return;
        // }

        // formData = formData.map(function(item) {
        //     if (item.name === 'slot_from') { 
        //         item.value = selectedSlot; 
        //     } else if(item.name === 'slot_to') {
        //         item.value = calculateOneHourLater(selectedSlot);
        //     }
        //     return item;
        // });

        // Perform AJAX call to submit form
        $.ajax({
            url: '{{ config("app.url") }}/admin/customers/package_booking/reschedule',
            method: 'POST',
            data: formData,
            headers: {
                'X-CSRF-TOKEN': $('input[name="_token"]').val()
            },
            success: function(response) {
                if(response.success) {
                    // Handle success
                    
                    $('#resheduleModal').modal('hide');
                    alert('Appointment rescheduled successfully');
                    window.location.reload();
                } else{
                    $('.error').append(response.message);
                }
            },
            error: function(xhr, status, error) {
                console.error('Error saving changes:', error);

                // Display error messages returned from backend
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    let errorMessages = xhr.responseJSON.errors;
                    $.each(errorMessages, function(field, messages) {
                        // Create a div for error message
                        let errorDiv = $('<div class="error-message text-danger"></div>').text(messages.join(', '));
                        // Append the error message below the corresponding field
                        $('[name="' + field + '"]').after(errorDiv);
                    });
                }
            }
        });
    });

</script>
