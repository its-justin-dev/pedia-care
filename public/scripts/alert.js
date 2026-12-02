
(function(window) {
    'use strict';

    const hasSwal = () => typeof window.Swal !== 'undefined' && typeof window.Swal.fire === 'function';

    const Alert = {
        toastSuccess(message, options = {}) {
            if (hasSwal()) {
                return window.Swal.fire({
                    toast: true,
                    position: options.position || 'top-end',
                    icon: 'success',
                    title: message,
                    showConfirmButton: false,
                    timer: options.timer !== undefined ? options.timer : 1500,
                    timerProgressBar: options.timerProgressBar !== false,
                    ...options
                });
            }
            return new Promise((resolve) => {
                alert('Success: ' + message);
                resolve();
            });
        },

        toastWarning(message, options = {}) {
            if (hasSwal()) {
                return window.Swal.fire({
                    toast: true,
                    position: options.position || 'top-end',
                    icon: 'warning',
                    title: message,
                    showConfirmButton: false,
                    timer: options.timer !== undefined ? options.timer : 2500,
                    timerProgressBar: options.timerProgressBar !== false,
                    ...options
                });
            }
            alert(message);
            return Promise.resolve();
        },

        toastInfo(message, options = {}) {
            if (hasSwal()) {
                return window.Swal.fire({
                    toast: true,
                    position: options.position || 'top-end',
                    icon: 'info',
                    title: message,
                    showConfirmButton: false,
                    timer: options.timer !== undefined ? options.timer : 2000,
                    timerProgressBar: options.timerProgressBar !== false,
                    ...options
                });
            }
            alert(message);
            return Promise.resolve();
        },

        toastError(message, options = {}) {
            if (hasSwal()) {
                return window.Swal.fire({
                    toast: true,
                    position: options.position || 'top-end',
                    icon: 'error',
                    title: message,
                    showConfirmButton: false,
                    timer: options.timer !== undefined ? options.timer : 3000,
                    timerProgressBar: options.timerProgressBar !== false,
                    ...options
                });
            }
            alert('Error: ' + message);
            return Promise.resolve();
        },

        success(title, text, options = {}) {
            if (hasSwal()) {
                return window.Swal.fire({
                    icon: 'success',
                    title: title,
                    text: text,
                    confirmButtonColor: '#0284c7',
                    ...options
                });
            }
            alert(title + '\n' + text);
            return Promise.resolve();
        },

        error(title, text, options = {}) {
            if (hasSwal()) {
                return window.Swal.fire({
                    icon: 'error',
                    title: title,
                    text: text,
                    confirmButtonColor: '#0284c7',
                    ...options
                });
            }
            alert(title + '\n' + text);
            return Promise.resolve();
        },

        confirm(title, text, options = {}) {
            if (hasSwal()) {
                return window.Swal.fire({
                    icon: options.icon || 'question',
                    title: title,
                    text: text,
                    showCancelButton: true,
                    confirmButtonColor: options.confirmButtonColor || '#0284c7',
                    cancelButtonColor: options.cancelButtonColor || '#64748b',
                    confirmButtonText: options.confirmButtonText || 'Confirm',
                    cancelButtonText: options.cancelButtonText || 'Cancel',
                    reverseButtons: options.reverseButtons !== undefined ? options.reverseButtons : true,
                    ...options
                });
            }
            return new Promise((resolve) => {
                const result = window.confirm(title + (text ? '\n' + text : ''));
                resolve({ isConfirmed: result });
            });
        }
    };

    window.Alert = Alert;
})(window);
