function updateStatus(type, id, currentStatus) {
    const newStatus = currentStatus === 'Active' ? 'InActive' : 'Active';
    const button = document.querySelector(`[data-${type}-id="${id}"]`);
    
    if (button) {
        button.disabled = true;
    }

    fetch('includes/ajax_handlers.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `type=${type}&id=${id}&status=${newStatus}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            // Update button appearance
            if (button) {
                button.classList.remove('btn-success', 'btn-danger');
                button.classList.add(newStatus === 'Active' ? 'btn-success' : 'btn-danger');
                button.innerHTML = `<i class="bx bx-power-off"></i> ${newStatus}`;
                button.dataset.status = newStatus;
            }

            // Update status badge if exists
            const statusBadge = document.querySelector(`#status-badge-${type}-${id}`);
            if (statusBadge) {
                statusBadge.classList.remove('bg-success', 'bg-danger');
                statusBadge.classList.add(newStatus === 'Active' ? 'bg-success' : 'bg-danger');
                statusBadge.textContent = newStatus;
            }

            // Show success message
            showAlert('success', data.message);
        } else {
            showAlert('danger', data.message);
        }
    })
    .catch(error => {
        showAlert('danger', 'Error updating status: ' + error.message);
    })
    .finally(() => {
        if (button) {
            button.disabled = false;
        }
    });
}

function showAlert(type, message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    `;
    
    const mainContent = document.querySelector('.main-content');
    if (mainContent) {
        mainContent.insertBefore(alertDiv, mainContent.firstChild);
        
        // Auto dismiss after 3 seconds
        setTimeout(() => {
            alertDiv.remove();
        }, 3000);
    }
} 