/**
 * AJMVPS CENTRAL HOSTEL MANAGEMENT SYSTEM
 * Client-Side Interactivity & Helper Scripts (script.js)
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Auto-dismiss Bootstrap Alerts after 6 seconds
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            try {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            } catch (e) {
                // Ignore if already dismissed
            }
        }, 6000);
    });

    // 2. Initialize Tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});

/**
 * Toggle Password Field Visibility
 * @param {string} inputId 
 * @param {HTMLElement} btn 
 */
function togglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    
    if (input.type === 'password') {
        input.type = 'text';
        if (btn) {
            btn.innerHTML = '<i class="fa fa-eye-slash text-muted"></i>';
        }
    } else {
        input.type = 'password';
        if (btn) {
            btn.innerHTML = '<i class="fa fa-eye text-muted"></i>';
        }
    }
}

/**
 * Quick Fill Demo Credentials for Presentations & Testing
 * @param {string} role 'student' or 'admin'
 */
function fillDemoCredentials(role) {
    if (role === 'student') {
        const userInput = document.getElementById('student_identifier');
        const passInput = document.getElementById('student_password');
        if (userInput) userInput.value = 'STU-2024-001';
        if (passInput) passInput.value = 'student123';
    } else if (role === 'admin') {
        const userInput = document.getElementById('admin_username');
        const passInput = document.getElementById('admin_password');
        if (userInput) userInput.value = 'admin';
        if (passInput) passInput.value = 'admin123';
    }
}

/**
 * Instant Search and Filter HTML Table Rows
 * @param {string} searchInputId 
 * @param {string} tableBodyId 
 */
function filterTable(searchInputId, tableBodyId) {
    const input = document.getElementById(searchInputId);
    const tbody = document.getElementById(tableBodyId);
    if (!input || !tbody) return;

    const filter = input.value.toLowerCase().trim();
    const rows = tbody.getElementsByTagName('tr');

    for (let i = 0; i < rows.length; i++) {
        const rowText = rows[i].textContent || rows[i].innerText;
        if (rowText.toLowerCase().indexOf(filter) > -1) {
            rows[i].style.display = '';
        } else {
            rows[i].style.display = 'none';
        }
    }
}

/**
 * Mark All Attendance Radio / Checkbox Buttons in Attendance Matrix
 * @param {string} status 'Present', 'Absent', or 'Leave'
 */
function markAllAttendance(status) {
    const inputs = document.querySelectorAll(`input[type="radio"][value="${status}"]`);
    inputs.forEach(function (radio) {
        radio.checked = true;
    });
}

/**
 * Print Printable Section (Receipts, Reports, Student dossier)
 */
function printReport() {
    window.print();
}

/**
 * Pre-populate Room Allocation Modal
 * @param {number} studentId 
 * @param {string} studentName 
 * @param {string} currentRoom 
 */
function openRoomAllocation(studentId, studentName, currentRoom) {
    const stuIdInput = document.getElementById('alloc_student_id');
    const stuNameInput = document.getElementById('alloc_student_name');
    const roomSelect = document.getElementById('alloc_room_number');

    if (stuIdInput) stuIdInput.value = studentId;
    if (stuNameInput) stuNameInput.value = studentName;
    if (roomSelect && currentRoom) roomSelect.value = currentRoom;

    const modalEl = document.getElementById('allocateRoomModal');
    if (modalEl) {
        const modal = new bootstrap.Modal(modalEl);
        modal.show();
    }
}

/**
 * Filter Room Matrix Cards by Status
 * @param {string} status 'all', 'available', 'occupied'
 */
function filterRooms(status) {
    const cards = document.querySelectorAll('.room-card-item');
    cards.forEach(function (card) {
        if (status === 'all') {
            card.style.display = '';
        } else {
            const cardStatus = card.getAttribute('data-status');
            if (cardStatus === status) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        }
    });

    // Update active button state
    const buttons = document.querySelectorAll('.room-filter-btn');
    buttons.forEach(function (btn) {
        btn.classList.remove('active', 'btn-navy');
        btn.classList.add('btn-outline-secondary');
    });
    const activeBtn = document.getElementById('btn-filter-' + status);
    if (activeBtn) {
        activeBtn.classList.remove('btn-outline-secondary');
        activeBtn.classList.add('active', 'btn-navy');
    }
}
