/**
 * AGRI STORE - Global Frontend Helper (CSRF Fetch API, Sidebar, Utilities)
 */
(function () {
    'use strict';

    window.AgriApp = {
        getCsrfToken: function () {
            const meta = document.querySelector('meta[name="csrf-token"]');
            return meta ? meta.getAttribute('content') : '';
        },

        fetchJson: async function (url, options = {}) {
            const headers = Object.assign({
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': this.getCsrfToken()
            }, options.headers || {});

            const response = await fetch(url, Object.assign({}, options, { headers }));
            const data = await response.json().catch(() => ({
                success: false,
                message: 'Phản hồi từ máy chủ không hợp lệ.'
            }));

            if (!response.ok && data && typeof data.success === 'undefined') {
                data.success = false;
            }
            return data;
        },

        formatMoney: function (value) {
            const num = Number(value || 0);
            return new Intl.NumberFormat('vi-VN').format(Math.round(num)) + ' ₫';
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        const toggleBtn = document.getElementById('sidebarToggleBtn');
        const backdrop = document.getElementById('sidebarBackdrop');

        if (toggleBtn) {
            toggleBtn.addEventListener('click', function () {
                document.body.classList.toggle('sidebar-open');
            });
        }

        if (backdrop) {
            backdrop.addEventListener('click', function () {
                document.body.classList.remove('sidebar-open');
            });
        }

        // Tu dong an flash alert sau 5 giay
        document.querySelectorAll('.alert-auto-dismiss').forEach(function (alertEl) {
            setTimeout(function () {
                if (typeof bootstrap !== 'undefined' && bootstrap.Alert) {
                    const bsAlert = bootstrap.Alert.getOrCreateInstance(alertEl);
                    bsAlert.close();
                }
            }, 5000);
        });
    });
})();
const quickAccess = document.getElementById('quickAccessContent');
const quickAccessHeader = document.querySelector('.demo-login-header');

if (quickAccess && quickAccessHeader) {
    quickAccess.addEventListener('show.bs.collapse', () => {
        quickAccessHeader.setAttribute('aria-expanded', 'true');
    });

    quickAccess.addEventListener('hide.bs.collapse', () => {
        quickAccessHeader.setAttribute('aria-expanded', 'false');
    });
}
