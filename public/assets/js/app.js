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
        const sidebar = document.getElementById('appSidebar');
        const body = document.body;
        let previousBodyOverflow = null;

        function setSidebarOpen(isOpen) {
            if (isOpen) {
                if (!body.classList.contains('sidebar-open')) {
                    previousBodyOverflow = body.style.overflow;
                    body.style.overflow = 'hidden';
                    body.classList.add('sidebar-open');
                }
            } else if (body.classList.contains('sidebar-open')) {
                body.classList.remove('sidebar-open');
                if (previousBodyOverflow !== null) {
                    body.style.overflow = previousBodyOverflow;
                    previousBodyOverflow = null;
                }
            }

            if (toggleBtn) {
                toggleBtn.setAttribute('aria-expanded', String(isOpen));
                toggleBtn.setAttribute('aria-label', isOpen ? 'Đóng menu' : 'Mở menu');
            }
        }

        if (toggleBtn) {
            toggleBtn.addEventListener('click', function () {
                setSidebarOpen(!body.classList.contains('sidebar-open'));
            });
        }

        if (backdrop) {
            backdrop.addEventListener('click', function () {
                setSidebarOpen(false);
            });
        }

        if (sidebar) {
            sidebar.querySelectorAll('a[href]').forEach(function (link) {
                link.addEventListener('click', function () {
                    setSidebarOpen(false);
                });
            });
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && body.classList.contains('sidebar-open')) {
                setSidebarOpen(false);
            }
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth >= 992 && body.classList.contains('sidebar-open')) {
                setSidebarOpen(false);
            }
        });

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
