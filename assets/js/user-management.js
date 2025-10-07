$(document).ready(function() {
    // Handle status button clicks
    $('.status-btn').on('click', function() {
        const userId = $(this).data('user-id');
        const newStatus = $(this).data('status');
        const statusCell = $(this).closest('tr').find('.status-cell');
        const originalStatus = statusCell.data('current-status');
        const btnGroup = $(this).closest('.btn-group');

        // Disable all buttons in the group
        btnGroup.find('.status-btn').prop('disabled', true);
        
        // Show loading indicator
        statusCell.html('<span class="spinner-border spinner-border-sm" role="status"></span>');

        // Send AJAX request
        $.ajax({
            url: 'includes/ajax/update_user_status.php',
            method: 'POST',
            data: {
                user_id: userId,
                status: newStatus
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    // Update status cell with new status
                    statusCell.html(getStatusBadge(newStatus));
                    statusCell.data('current-status', newStatus);
                    showAlert('success', response.message);
                    
                    // Update button states
                    updateButtonStates(btnGroup, newStatus);
                } else {
                    // Revert status cell
                    statusCell.html(getStatusBadge(originalStatus));
                    showAlert('danger', response.message);
                }
            },
            error: function() {
                // Revert status cell on error
                statusCell.html(getStatusBadge(originalStatus));
                showAlert('danger', 'An error occurred while updating status');
            },
            complete: function() {
                // Re-enable all buttons
                btnGroup.find('.status-btn').prop('disabled', false);
            }
        });
    });

    // Function to show alert messages
    function showAlert(type, message) {
        const alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `;
        $('#alert-container').html(alertHtml);
        setTimeout(() => {
            $('.alert').alert('close');
        }, 5000);
    }

    // Function to get status badge HTML
    function getStatusBadge(status) {
        const badges = {
            'active': 'success',
            'inactive': 'danger',
            'pending': 'warning',
            'approved': 'info',
            'rejected': 'secondary'
        };
        return `<span class="badge bg-${badges[status]}">${status}</span>`;
    }

    // Function to update button states based on current status
    function updateButtonStates(btnGroup, currentStatus) {
        btnGroup.find('.status-btn').each(function() {
            const btnStatus = $(this).data('status');
            $(this).toggleClass('active', btnStatus === currentStatus);
        });
    }
}); 