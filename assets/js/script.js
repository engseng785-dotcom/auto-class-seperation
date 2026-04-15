// Auto Class Separation System - JavaScript Functions

// Global variables
let currentLanguage = 'en';

// Initialize the system
document.addEventListener('DOMContentLoaded', function() {
    initializeSystem();
    setupEventListeners();
});

// Initialize system components
function initializeSystem() {
    // Set current language
    currentLanguage = document.documentElement.lang || 'en';
    
    // Initialize tooltips
    if (typeof bootstrap !== 'undefined') {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }
    
    // Initialize popovers
    if (typeof bootstrap !== 'undefined') {
        var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
        var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
            return new bootstrap.Popover(popoverTriggerEl);
        });
    }
}

// Setup event listeners
function setupEventListeners() {
    // Form validation
    setupFormValidation();
    
    // Table sorting
    setupTableSorting();
    
    // Search functionality
    setupSearchFunctionality();
    
    // Auto-save functionality
    setupAutoSave();
}

// Form validation
function setupFormValidation() {
    const forms = document.querySelectorAll('form[data-validate]');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateForm(this)) {
                e.preventDefault();
                showAlert('Please fill all required fields correctly.', 'danger');
            }
        });
    });
}

// Validate form
function validateForm(form) {
    let isValid = true;
    const requiredFields = form.querySelectorAll('[required]');
    
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            field.classList.add('is-invalid');
            isValid = false;
        } else {
            field.classList.remove('is-invalid');
        }
    });
    
    return isValid;
}

// Table sorting functionality
function setupTableSorting() {
    const sortableHeaders = document.querySelectorAll('th[data-sortable]');
    sortableHeaders.forEach(header => {
        header.addEventListener('click', function() {
            const table = this.closest('table');
            const columnIndex = Array.from(this.parentElement.children).indexOf(this);
            const isAscending = this.classList.contains('sort-asc');
            
            sortTable(table, columnIndex, !isAscending);
            
            // Update sort indicators
            sortableHeaders.forEach(h => {
                h.classList.remove('sort-asc', 'sort-desc');
            });
            this.classList.add(isAscending ? 'sort-desc' : 'sort-asc');
        });
    });
}

// Sort table
function sortTable(table, columnIndex, ascending) {
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    
    rows.sort((a, b) => {
        const aValue = a.children[columnIndex].textContent.trim();
        const bValue = b.children[columnIndex].textContent.trim();
        
        // Try to convert to numbers for numeric sorting
        const aNum = parseFloat(aValue);
        const bNum = parseFloat(bValue);
        
        if (!isNaN(aNum) && !isNaN(bNum)) {
            return ascending ? aNum - bNum : bNum - aNum;
        }
        
        // String sorting
        if (ascending) {
            return aValue.localeCompare(bValue);
        } else {
            return bValue.localeCompare(aValue);
        }
    });
    
    // Reorder rows
    rows.forEach(row => tbody.appendChild(row));
}

// Search functionality
function setupSearchFunctionality() {
    const searchInputs = document.querySelectorAll('.table-search');
    searchInputs.forEach(input => {
        input.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const table = this.closest('.card').querySelector('table');
            const rows = table.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    });
}

// Auto-save functionality
function setupAutoSave() {
    const autoSaveInputs = document.querySelectorAll('[data-auto-save]');
    autoSaveInputs.forEach(input => {
        let timeout;
        input.addEventListener('input', function() {
            clearTimeout(timeout);
            timeout = setTimeout(() => {
                autoSaveField(this);
            }, 1000);
        });
    });
}

// Auto-save field
function autoSaveField(input) {
    const form = input.closest('form');
    const formData = new FormData(form);
    
    // Show saving indicator
    input.classList.add('saving');
    
    fetch(form.action, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('Changes saved automatically!', 'success');
        } else {
            showAlert('Auto-save failed: ' + data.message, 'danger');
        }
    })
    .catch(error => {
        showAlert('Auto-save error: ' + error.message, 'danger');
    })
    .finally(() => {
        input.classList.remove('saving');
    });
}

// Show alert message
function showAlert(message, type = 'info') {
    const alertContainer = document.querySelector('.alert-container') || createAlertContainer();
    
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade show`;
    alert.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    alertContainer.appendChild(alert);
    
    // Auto-dismiss after 5 seconds
    setTimeout(() => {
        if (alert.parentNode) {
            alert.remove();
        }
    }, 5000);
}

// Create alert container
function createAlertContainer() {
    const container = document.createElement('div');
    container.className = 'alert-container position-fixed top-0 end-0 p-3';
    container.style.zIndex = '1060';
    document.body.appendChild(container);
    return container;
}

// Export table to Excel
function exportTableToExcel(tableId, filename = 'export') {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    const ws = XLSX.utils.table_to_sheet(table);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Sheet1');
    
    XLSX.writeFile(wb, filename + '.xlsx');
}

// Export table to PDF
function exportTableToPDF(tableId, filename = 'export') {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    const doc = new jsPDF();
    
    // Add title
    doc.setFontSize(16);
    doc.text('Auto Class Separation System Report', 20, 20);
    
    // Add table
    doc.autoTable({
        html: '#' + tableId,
        startY: 30,
        theme: 'grid',
        headStyles: {
            fillColor: [102, 126, 234],
            textColor: 255
        }
    });
    
    doc.save(filename + '.pdf');
}

// Debug assignment function
function debugAssignment() {
    const modal = new bootstrap.Modal(document.getElementById('debugModal'));
    modal.show();
    
    // Load debug information
    loadDebugInfo();
}

// Load debug information
function loadDebugInfo() {
    fetch('api/debug_assignment.php')
        .then(response => response.json())
        .then(data => {
            document.getElementById('debugContent').innerHTML = data.html;
        })
        .catch(error => {
            document.getElementById('debugContent').innerHTML = 'Error loading debug information: ' + error.message;
        });
}

// Manual assignment function
function manualAssign(studentId, studentName, currentClassGroupId) {
    document.getElementById('manual_student_id').value = studentId;
    document.getElementById('manual_student_name').textContent = studentName;
    document.getElementById('manual_class_group_id').value = currentClassGroupId || '';
    
    const modal = new bootstrap.Modal(document.getElementById('manualAssignmentModal'));
    modal.show();
}

// Generate PDF report
function generatePDF() {
    // Open server-side PDF report generator
    window.open('report_pdf.php', '_blank');
}

// Generate Excel export
function generateExcel() {
    // Open server-side Excel report generator
    window.open('report_excel.php', '_blank');
}

// Utility functions
function formatNumber(num) {
    return new Intl.NumberFormat().format(num);
}

function formatDate(date) {
    return new Intl.DateTimeFormat().format(new Date(date));
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Chart.js configuration
if (typeof Chart !== 'undefined') {
    Chart.defaults.font.family = "'Segoe UI', Tahoma, Geneva, Verdana, sans-serif";
    Chart.defaults.font.size = 12;
    Chart.defaults.color = '#6c757d';
    
    Chart.defaults.plugins.tooltip.backgroundColor = 'rgba(0, 0, 0, 0.8)';
    Chart.defaults.plugins.tooltip.titleColor = '#ffffff';
    Chart.defaults.plugins.tooltip.bodyColor = '#ffffff';
    
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.padding = 20;
}

// Export functions to global scope
window.exportTableToExcel = exportTableToExcel;
window.exportTableToPDF = exportTableToPDF;
window.debugAssignment = debugAssignment;
window.manualAssign = manualAssign;
window.generatePDF = generatePDF;
window.generateExcel = generateExcel;
