<div class="modal fade" id="cancelModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Reschedule Appointment</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="cancelForm">
                    @csrf()
                    <input type="hidden" name="id"  value="{{ $booking['id'] }}">
                    <input type="hidden" name="yatch_id" id="yatch_id" value="{{ $booking['yatch_id'] }}">

                    <h3>Are you sure?</h3>
                    <p>You want to cancel booking</p>
                    <div class="row">
                        <div class="col-md-12 mb-2">
                            <div class="form-group">
                                <label>Reason for Cancel</label>
                                <textarea name="cancel_reason" class="form-control" id="cancel_reason"></textarea>
                                <div id="cancelReasonError" class="text-danger" style="display:none;"></div>
                            </div>
                        </div>
                    </div>

                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="saveCancelBtn">Save changes</button>
            </div>
        </div>
    </div>
</div>

<script>

    // Handle save changes button
    $('#saveCancelBtn').on('click', function() {
        var formData = $('#cancelForm').serialize(); // Serialize form data

        // Perform AJAX call to submit form
        $.ajax({
            url: '{{ config("app.url") }}/admin/customers/package_booking/cancel',
            method: 'POST',
            data: formData,
            headers: {
                'X-CSRF-TOKEN': $('input[name="_token"]').val()
            },
            success: function(response) {
                // Handle success
                alert('Appointment cancelled successfully');
                $('#cancelModal').modal('hide');
                location.reload();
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
