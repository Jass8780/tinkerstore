<?php
/**
 * Toast Notification System
 * Shows success, error, warning, and info messages
 */
?>
<div id="toast-container" class="toast-container"></div>

<script>
// Toast Notification System
function showToast(message, type = 'info', duration = 5000) {
    const container = document.getElementById('toast-container');
    if (!container) return;
    
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    
    const iconMap = {
        success: '✓',
        error: '✕',
        warning: '⚠',
        info: 'ℹ'
    };
    
    toast.innerHTML = `
        <span style="font-size: 1.25rem;">${iconMap[type] || iconMap.info}</span>
        <span class="toast-message">${message}</span>
        <button class="toast-close" onclick="this.parentElement.remove()">×</button>
    `;
    
    container.appendChild(toast);
    
    // Auto remove after duration
    setTimeout(() => {
        toast.style.animation = 'slideInRight 0.3s ease reverse';
        setTimeout(() => toast.remove(), 300);
    }, duration);
    
    return toast;
}

// Global toast functions
window.toastSuccess = (msg) => showToast(msg, 'success');
window.toastError = (msg) => showToast(msg, 'error');
window.toastWarning = (msg) => showToast(msg, 'warning');
window.toastInfo = (msg) => showToast(msg, 'info');

// Show toasts from URL parameters
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const success = urlParams.get('success');
    const error = urlParams.get('error');
    const warning = urlParams.get('warning');
    
    if (success) {
        showToast(decodeURIComponent(success), 'success');
        // Clean URL
        window.history.replaceState({}, document.title, window.location.pathname);
    }
    if (error) {
        showToast(decodeURIComponent(error), 'error');
        window.history.replaceState({}, document.title, window.location.pathname);
    }
    if (warning) {
        showToast(decodeURIComponent(warning), 'warning');
        window.history.replaceState({}, document.title, window.location.pathname);
    }
});
</script>

