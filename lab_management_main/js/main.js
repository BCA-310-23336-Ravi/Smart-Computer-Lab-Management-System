// ============================================================
// main.js — Smart Lab Management System
// ============================================================

// — Sidebar toggle for mobile —
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
}

// — Toast Notifications —
function showToast(message, type = 'success') {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    const icons = { success: '✓', error: '✕', warning: '⚠' };
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `<span>${icons[type] || '•'}</span> ${message}`;
    container.appendChild(toast);
    setTimeout(() => { toast.style.opacity = '0'; toast.style.transform = 'translateX(40px)'; setTimeout(() => toast.remove(), 300); }, 3000);
}

// — Modal helpers —
function openModal(id) {
    document.getElementById(id).classList.add('active');
    document.body.style.overflow = 'hidden';
}
function closeModal(id) {
    document.getElementById(id).classList.remove('active');
    document.body.style.overflow = '';
}
// Close modal on overlay click
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('active');
        document.body.style.overflow = '';
    }
});

// — Confirm delete —
function confirmDelete(msg) {
    return confirm(msg || 'Are you sure you want to delete this? This action cannot be undone.');
}

// — Live table search —
function initTableSearch(inputId, tableId) {
    const input = document.getElementById(inputId);
    const table = document.getElementById(tableId);
    if (!input || !table) return;
    input.addEventListener('input', function() {
        const q = this.value.toLowerCase();
        table.querySelectorAll('tbody tr').forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
}

// — Attendance page logic —
function initAttendancePage() {
    // When status radio changes, enable/disable PC select
    document.querySelectorAll('.status-radio-group').forEach(group => {
        group.querySelectorAll('input[type=radio]').forEach(radio => {
            radio.addEventListener('change', function() {
                const row = this.closest('tr');
                const pcSelect = row.querySelector('.pc-select');
                if (!pcSelect) return;
                if (this.value === 'present') {
                    pcSelect.disabled = false;
                } else {
                    pcSelect.disabled = true;
                    pcSelect.value = '';
                }
                updateRowColor(row, this.value);
            });
        });
    });

    // Mark All Present button
    const markAllBtn = document.getElementById('mark-all-present');
    if (markAllBtn) {
        markAllBtn.addEventListener('click', function() {
            const pcSelects = document.querySelectorAll('.pc-select');
            let pcIndex = 0;

            document.querySelectorAll('.status-radio-group').forEach(group => {
                const presentRadio = group.querySelector('input[value=present]');
                if (presentRadio) {
                    presentRadio.checked = true;
                    const row = presentRadio.closest('tr');
                    const pcSelect = row.querySelector('.pc-select');
                    if (pcSelect) {
                        pcSelect.disabled = false;
                        // Auto-assign next available PC
                        if (pcSelect.options.length > 1) {
                            // Skip blank option (index 0)
                            while (pcIndex < pcSelects.length && isOptionUsed(pcSelects, pcSelect.options[pcIndex + 1]?.value)) {
                                pcIndex++;
                            }
                            if (pcSelect.options[pcIndex + 1]) {
                                pcSelect.selectedIndex = pcIndex + 1;
                                pcIndex++;
                            }
                        }
                    }
                    updateRowColor(row, 'present');
                }
            });
        });
    }

    // Auto-assign PCs button
    const autoBtn = document.getElementById('auto-assign-pcs');
    if (autoBtn) {
        autoBtn.addEventListener('click', function() {
            let pcOptionIndex = 1; // skip blank
            document.querySelectorAll('tr').forEach(row => {
                const presentRadio = row.querySelector('input[value=present]');
                if (presentRadio && presentRadio.checked) {
                    const pcSelect = row.querySelector('.pc-select');
                    if (pcSelect && !pcSelect.disabled) {
                        // Find next unused option
                        while (pcOptionIndex < pcSelect.options.length) {
                            const val = pcSelect.options[pcOptionIndex].value;
                            if (val) { pcSelect.value = val; pcOptionIndex++; break; }
                            pcOptionIndex++;
                        }
                    }
                }
            });
        });
    }

    // PC dropdown duplicate prevention
    document.querySelectorAll('.pc-select').forEach(sel => {
        sel.addEventListener('change', function() {
            preventDuplicatePC(this);
        });
    });
}

function isOptionUsed(selects, val) {
    if (!val) return true;
    for (let s of selects) {
        if (!s.disabled && s.value === val) return true;
    }
    return false;
}

function preventDuplicatePC(changedSelect) {
    const chosen = changedSelect.value;
    if (!chosen) return;
    document.querySelectorAll('.pc-select').forEach(sel => {
        if (sel !== changedSelect && sel.value === chosen) {
            sel.value = '';
            showToast(`PC ${chosen} was already selected. Please choose a different one.`, 'warning');
        }
    });
}

function updateRowColor(row, status) {
    row.classList.remove('att-row-present', 'att-row-absent');
    if (status === 'present') row.classList.add('att-row-present');
    if (status === 'absent')  row.classList.add('att-row-absent');
}

// — Page init —
document.addEventListener('DOMContentLoaded', function() {
    // Init search if elements exist
    initTableSearch('search-input', 'main-table');
    // Init attendance
    initAttendancePage();
    // Set today's date display in topbar
    const el = document.getElementById('topbar-date');
    if (el) {
        const now = new Date();
        el.textContent = now.toLocaleDateString('en-IN', { weekday:'short', year:'numeric', month:'short', day:'numeric' });
    }
    // Auto-dismiss alerts
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(a => { a.style.opacity='0'; a.style.transition='opacity 0.5s'; setTimeout(()=>a.remove(),500); });
    }, 4000);
});
