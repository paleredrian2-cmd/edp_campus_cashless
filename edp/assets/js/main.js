// Toast notifications
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 25px;
        border-radius: 8px;
        color: white;
        font-weight: 500;
        z-index: 9999;
        display: flex;
        align-items: center;
        gap: 10px;
        animation: slideIn 0.3s ease;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    `;
    
    const colors = {
        success: '#28a745',
        error: '#dc3545',
        warning: '#ffc107',
        info: '#6CA2D5'
    };
    
    toast.style.background = colors[type] || colors.success;
    
    const icons = {
        success: 'fa-check-circle',
        error: 'fa-times-circle',
        warning: 'fa-exclamation-triangle',
        info: 'fa-info-circle'
    };
    
    toast.innerHTML = `<i class="fas ${icons[type] || icons.success}"></i> ${message}`;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Modal functions
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

// Close modal on overlay click
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.style.display = 'none';
        document.body.style.overflow = '';
    }
});

// Close modal on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay').forEach(modal => {
            modal.style.display = 'none';
        });
        document.body.style.overflow = '';
    }
});

// AJAX helper
function ajaxRequest(url, method, data, callback) {
    const xhr = new XMLHttpRequest();
    xhr.open(method, url, true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    let requestData = data;
    if (csrfToken) {
        xhr.setRequestHeader('X-CSRF-Token', csrfToken);
        // Keep the token in the form body too, so the server can validate it
        // even if an intermediary or server configuration drops custom headers.
        requestData = `${data ? `${data}&` : ''}csrf_token=${encodeURIComponent(csrfToken)}`;
    }
    
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                try {
                    const response = JSON.parse(xhr.responseText);
                    callback(response);
                } catch(e) {
                    console.error('JSON parse error:', e);
                    showToast('An error occurred', 'error');
                }
            } else {
                let message = 'Server error: ' + xhr.status;
                try {
                    const response = JSON.parse(xhr.responseText);
                    if (response.message) message = response.message;
                } catch (e) {
                    // Keep the HTTP status message when the server did not return JSON.
                }
                showToast(message, 'error');
            }
        }
    };
    
    xhr.send(requestData);
}

const appEventHandlers = {
    user_created: [
        function(event) {
            console.log('Handler 1: User record saved.', {
                name: event.name,
                email: event.email,
                role: event.role,
                status: event.status,
                time: event.timestamp
            });
        },
        function(event) {
            console.log('Handler 2: User activity logged.', {
                userId: event.userId,
                action: 'Create User',
                role: event.role,
                time: event.timestamp
            });
        },
        (event) => {
            console.log('Lambda: New user detected for ' + event.email + '.', {
                name: event.name,
                role: event.role,
                time: event.timestamp
            });
        }
    ],
    vendor_saved: [
        function(event) {
            console.log('Handler 1: Vendor profile validated.', {
                vendor: event.name,
                category: event.category,
                status: event.status,
                time: event.timestamp
            });
        },
        function(event) {
            console.log('Handler 2: Vendor status updated.', {
                vendorId: event.vendorId,
                action: 'Save Vendor',
                time: event.timestamp
            });
        },
        (event) => {
            console.log('Lambda: Vendor notification prepared for ' + event.name + '.', {
                email: event.email || 'not provided',
                status: event.status,
                time: event.timestamp
            });
        }
    ],
    user_deleted: [
        function(event) {
            console.log('Handler 1: User deletion request logged.', {
                userId: event.userId,
                deletedBy: event.deletedBy,
                time: event.timestamp
            });
        },
        function(event) {
            console.log('Handler 2: Related records scheduled for cleanup.', {
                userId: event.userId,
                action: 'Delete User',
                time: event.timestamp
            });
        },
        (event) => {
            console.log('Lambda: Deletion notice sent for user ' + event.userId + '.', {
                deletedBy: event.deletedBy,
                time: event.timestamp
            });
        }
    ],
    vendor_deleted: [
        function(event) {
            console.log('Handler 1: Vendor deletion request logged.', {
                vendorId: event.vendorId,
                time: event.timestamp
            });
        },
        function(event) {
            console.log('Handler 2: Vendor data cleanup initialized.', {
                vendorId: event.vendorId,
                action: 'Delete Vendor',
                time: event.timestamp
            });
        },
        (event) => {
            console.log('Lambda: Deletion notification queued for vendor ' + event.vendorId + '.', {
                deletedBy: event.deletedBy,
                time: event.timestamp
            });
        }
    ],
    log_deleted: [
        function(event) {
            console.log('Handler 1: Log purge request captured.', {
                logId: event.logId,
                time: event.timestamp
            });
        },
        function(event) {
            console.log('Handler 2: Audit trail updated after deletion.', {
                logId: event.logId,
                action: 'Delete Log',
                time: event.timestamp
            });
        },
        (event) => {
            console.log('Lambda: Log removal acknowledged for ' + event.logId + '.', {
                actor: event.actor || 'system',
                time: event.timestamp
            });
        }
    ]
};

function dispatchAppEvent(eventName, eventData = {}) {
    const event = {
        name: eventName,
        timestamp: new Date().toISOString(),
        ...eventData
    };

    console.log('Event: ' + eventName, event);

    const handlers = appEventHandlers[eventName] || [];
    handlers.forEach((handler, index) => {
        console.log('Handler ' + (index + 1) + ': ' + eventName + ' response fired.');
        handler(event);
    });

    return event;
}

// Confirm delete dialog
function confirmDelete(title, text, callback) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: title,
            text: text,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                callback();
            }
        });
    } else {
        if (confirm(text)) {
            callback();
        }
    }
}

// Live search in tables
function setupLiveSearch(inputId, tableId, columnIndices) {
    const input = document.getElementById(inputId);
    const table = document.getElementById(tableId);
    if (!input || !table) return;
    
    input.addEventListener('input', function() {
        const filter = this.value.toLowerCase();
        const rows = table.querySelectorAll('tbody tr');
        
        rows.forEach(row => {
            let text = '';
            columnIndices.forEach(idx => {
                const cell = row.cells[idx];
                if (cell) text += cell.textContent.toLowerCase() + ' ';
            });
            row.style.display = text.includes(filter) ? '' : 'none';
        });
    });
}

// Form validation
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return true;
    
    const required = form.querySelectorAll('[required]');
    let valid = true;
    
    required.forEach(field => {
        if (!field.value.trim()) {
            field.style.borderColor = '#dc3545';
            valid = false;
        } else {
            field.style.borderColor = '';
        }
    });
    
    if (!valid) {
        showToast('Please fill in all required fields', 'warning');
    }
    
    return valid;
}

// Auto-hide alerts
setTimeout(() => {
    document.querySelectorAll('.error-msg, .toast').forEach(el => {
        if (!el.classList.contains('success') || el.style.display === 'flex') {
            el.style.transition = 'opacity 0.5s';
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 500);
        }
    });
}, 5000);

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes slideOut {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
`;
document.head.appendChild(style);
