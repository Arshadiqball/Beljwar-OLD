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
                                <input type="text" name="date" id="rescheduleDate" class="form-control form-control-sm flatpickr-input" placeholder="" aria-controls="column-filter" value="{{ date('d/m/Y', strtotime($booking['booking_date'])) }}" readonly="readonly">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label for="slotFrom">Select From:</label>
                            <select class="form-control" name="slot_from" >
                                <option value="">All</option>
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
                                <option value="">All</option>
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
                                    @foreach($slots as $slot)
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
   /* $(document).ready(function() {
        // When a slot button is clicked
        $(document).on('click', '.slot-button', function() {
            // Remove 'active' class from all slot buttons
            $('.slot-button').removeClass('btn-primary').addClass('btn-outline-primary');

            // Add 'active' class to the clicked button to highlight it
            $(this).removeClass('btn-outline-primary').addClass('btn-primary');

            // Get the text of the clicked button (slot time) and set it in the hidden input
            var selectedSlotTime = $(this).text().trim();
            $('#selectedSlot').val(selectedSlotTime);

            const [from, to] = selectedSlotTime.split('-'); // Split the time range
            document.getElementById('slotFrom').value = convertTo12HourFormat(from); // Set "from" time
            document.getElementById('slotTo').value = convertTo12HourFormat(to);
        });

        // Function to convert 24-hour time format to 12-hour format with AM/PM
        function convertTo12HourFormat(time) {
            const [hour, minute] = time.split(':');
            const hour12 = hour % 12 || 12; // Convert to 12-hour format
            const period = hour < 12 ? 'AM' : 'PM'; // Determine AM/PM
            return `${hour12}:${minute} ${period}`;
        }
    });*/

    flatpickr("#rescheduleDate", {
        dateFormat: "Y-m-d",
        minDate: "{{ date('Y-m-d') }}",
    });

    document.getElementById('dateWrapper').addEventListener('click', function() {
        document.getElementById('rescheduleDate').click();
    });


    $('#rescheduleDate').on('change', function() {
        var selectedDate    = $(this).val();
        var yachtId         = '{{ $booking['yatch_id'] }}';
        var packageId       = '{{ $booking['package_id'] }}';
        var slot_from       = '{{ $booking['slot_from'] }}';

        // Make an AJAX request to fetch slots for the selected date
        $.ajax({
            url: '{{ config("app.url") }}/admin/customers/package_booking/get-available-slots',
            method: 'POST',
            data: {
                yatch_id: yachtId,
                date: selectedDate,
                // package_id: packageId,
                // slot_from:slot_from,
                _token: $('input[name="_token"]').val()
            },
            success: function(response) {
                // Clear the previous slot buttons
                $('#slotButtons').empty();

                // Iterate over the response slots and create buttons
                $.each(response.slots, function(index, slot) {
                    var button = '<button type="button" class="btn btn-outline-primary slot-button" data-slot-id="' + slot.id + '">' + slot.time + '</button>';

                    $('#slotButtons').append(button); // Append each button to the container
                });

                // Re-attach the click event for slot buttons
                $('.slot-button').on('click', function() {
                    // Remove active class from all buttons
                    $('.slot-button').removeClass('btn-primary').addClass('btn-outline-primary');

                    // Highlight the clicked button
                    $(this).removeClass('btn-outline-primary').addClass('btn-primary');

                    // Store the selected slot
                    var selectedSlot = $(this).text();
                    $('#selectedSlot').val(selectedSlot);
                });
            },
            error: function(xhr, status, error) {
                console.error('Error fetching slots:', error);
            }
        });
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
        var formData = $('#rescheduleForm').serialize(); // Serialize form data
        var selectedSlot = $('#selectedSlot').val(); 
        if (!selectedSlot) {
            alert('No slot selected!');
            return;
        }

        formData = formData.map(function(item) {
            if (item.name === 'slot_from') { 
                item.value = selectedSlot; 
            } else if(item.name === 'slot_to') {
                item.value = calculateOneHourLater(selectedSlot);
            }
            return item;
        });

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
                    alert('Appointment rescheduled successfully');
                    $('#resheduleModal').modal('hide');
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
