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
                            <div class="form-group">
                                <label>Date</label>
                                <input type="date" class="form-control" name="date" id="rescheduleDate" value="{{ $booking['booking_date'] }}" min="{{ date('Y-m-d') }}" />
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label for="slotFrom">Select From:</label>
                            <input type="text" name="slot_from" id="slotFrom" class="form-control" readonly>
                        </div>

                        <div class="col-md-6 mb-2">
                            <label for="slotTo">Select To:</label>
                            <input type="text" name="slot_to" id="slotTo" class="form-control" readonly>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12 mb-2">
                            <div class="form-group">
                                <label>Select Slot</label>
                                <div id="slotButtons">
                                    @foreach($slots as $slot)
                                        <button type="button" class="btn btn-outline-primary slot-button" {{ (!$slot['is_available']) ? 'disabled' : ''}}>
                                            {{ $slot['slot_from'].'-'.$slot['slot_to'] }}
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
    $(document).ready(function() {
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
                yacht_id: yachtId,
                date: selectedDate,
                package_id: packageId,
                slot_from:slot_from,
                _token: $('input[name="_token"]').val()
            },
            success: function(response) {
                // Clear the previous slot buttons
                $('#slotButtonsContainer').empty();

                // Iterate over the response slots and create buttons
                $.each(response.slots, function(index, slot) {
                    var button = '<button type="button" class="btn btn-outline-primary slot-button" data-slot-id="' + slot.id + '">' + slot.time + '</button>';
                    $('#slotButtonsContainer').append(button); // Append each button to the container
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

    // Handle save changes button
    $('#saveChangesBtn').on('click', function() {
        var formData = $('#rescheduleForm').serialize(); // Serialize form data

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
