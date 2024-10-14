<div class="modal fade" id="deleteModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Reschedule Appointment</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="deleteForm">
                    @csrf()
                    <input type="hidden" name="id"  value="{{ $booking['id'] }}">
                    <input type="hidden" name="yatch_id" id="yatch_id" value="{{ $booking['yatch_id'] }}">

                    <h3>Are you sure?</h3>
                    <p>You want to delete reschedule request</p>

                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="saveDeleteBtn">Delete</button>
            </div>
        </div>
    </div>
</div>

<script>

    // Handle save changes button
    $('#saveDeleteBtn').on('click', function() {
        var formData = $('#deleteForm').serialize(); // Serialize form data

        // Perform AJAX call to submit form
        $.ajax({
            url: '{{ config("app.url") }}/admin/customers/package_booking/delete',
            method: 'POST',
            data: formData,
            headers: {
                'X-CSRF-TOKEN': $('input[name="_token"]').val()
            },
            success: function(response) {
                // Handle success
                $('#deleteModal').modal('hide');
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
