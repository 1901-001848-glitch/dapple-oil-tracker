<!-- Toast Notification System -->
<style>
    .toast-container {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        display: flex;
        flex-direction: column;
        gap: 10px;
        max-width: 400px;
    }
    
    .toast {
        background: white;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        padding: 16px;
        display: flex;
        align-items: flex-start;
        gap: 12px;
        animation: slideIn 0.3s ease-out;
        position: relative;
        overflow: hidden;
    }
    
    .toast::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 4px;
    }
    
    .toast.success::before {
        background: #10b981;
    }
    
    .toast.error::before {
        background: #ef4444;
    }
    
    .toast.warning::before {
        background: #f59e0b;
    }
    
    .toast.info::before {
        background: #3b82f6;
    }
    
    .toast-icon {
        flex-shrink: 0;
        width: 24px;
        height: 24px;
    }
    
    .toast-content {
        flex: 1;
    }
    
    .toast-title {
        font-weight: 600;
        font-size: 14px;
        margin-bottom: 4px;
    }
    
    .toast.success .toast-title {
        color: #10b981;
    }
    
    .toast.error .toast-title {
        color: #ef4444;
    }
    
    .toast.warning .toast-title {
        color: #f59e0b;
    }
    
    .toast.info .toast-title {
        color: #3b82f6;
    }
    
    .toast-message {
        font-size: 13px;
        color: #6b7280;
        line-height: 1.5;
    }
    
    .toast-close {
        flex-shrink: 0;
        width: 20px;
        height: 20px;
        background: transparent;
        border: none;
        cursor: pointer;
        color: #9ca3af;
        font-size: 18px;
        line-height: 1;
        padding: 0;
        transition: color 0.2s;
    }
    
    .toast-close:hover {
        color: #4b5563;
    }
    
    .toast-progress {
        position: absolute;
        bottom: 0;
        left: 0;
        height: 3px;
        background: currentColor;
        opacity: 0.3;
        animation: progress 5s linear forwards;
    }
    
    .toast.success .toast-progress {
        color: #10b981;
    }
    
    .toast.error .toast-progress {
        color: #ef4444;
    }
    
    .toast.warning .toast-progress {
        color: #f59e0b;
    }
    
    .toast.info .toast-progress {
        color: #3b82f6;
    }
    
    @keyframes slideIn {
        from {
            transform: translateX(400px);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(400px);
            opacity: 0;
        }
    }
    
    @keyframes progress {
        from {
            width: 100%;
        }
        to {
            width: 0%;
        }
    }
    
    .toast.removing {
        animation: slideOut 0.3s ease-out forwards;
    }
    
    @media (max-width: 640px) {
        .toast-container {
            left: 10px;
            right: 10px;
            max-width: none;
        }
    }
</style>

<div id="toastContainer" class="toast-container"></div>

<script>
    const ToastManager = {
        container: null,
        toasts: [],
        
        init() {
            this.container = document.getElementById('toastContainer');
        },
        
        show(type, title, message, duration = 5000) {
            if (!this.container) this.init();
            
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            
            const icons = {
                success: `<svg class="toast-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="color: #10b981;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>`,
                error: `<svg class="toast-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="color: #ef4444;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>`,
                warning: `<svg class="toast-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="color: #f59e0b;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>`,
                info: `<svg class="toast-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="color: #3b82f6;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>`
            };
            
            toast.innerHTML = `
                ${icons[type]}
                <div class="toast-content">
                    <div class="toast-title">${title}</div>
                    <div class="toast-message">${message}</div>
                </div>
                <button class="toast-close" onclick="ToastManager.close(this.parentElement)">&times;</button>
                ${duration > 0 ? '<div class="toast-progress"></div>' : ''}
            `;
            
            this.container.appendChild(toast);
            this.toasts.push(toast);
            
            // Auto remove after duration
            if (duration > 0) {
                setTimeout(() => {
                    this.close(toast);
                }, duration);
            }
            
            return toast;
        },
        
        close(toast) {
            toast.classList.add('removing');
            setTimeout(() => {
                if (toast.parentElement) {
                    toast.parentElement.removeChild(toast);
                }
                const index = this.toasts.indexOf(toast);
                if (index > -1) {
                    this.toasts.splice(index, 1);
                }
            }, 300);
        },
        
        success(title, message, duration) {
            return this.show('success', title, message, duration);
        },
        
        error(title, message, duration) {
            return this.show('error', title, message, duration);
        },
        
        warning(title, message, duration) {
            return this.show('warning', title, message, duration);
        },
        
        info(title, message, duration) {
            return this.show('info', title, message, duration);
        },
        
        clearAll() {
            this.toasts.forEach(toast => this.close(toast));
        }
    };
    
    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        ToastManager.init();
    });
    
    // Helper functions for easy access
    function showToast(type, title, message, duration = 5000) {
        ToastManager.show(type, title, message, duration);
    }
    
    function showSuccess(message, duration = 5000) {
        ToastManager.success('Success', message, duration);
    }
    
    function showError(message, duration = 5000) {
        ToastManager.error('Error', message, duration);
    }
    
    function showWarning(message, duration = 5000) {
        ToastManager.warning('Warning', message, duration);
    }
    
    function showInfo(message, duration = 5000) {
        ToastManager.info('Info', message, duration);
    }
</script>
