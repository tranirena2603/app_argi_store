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
        },

        notify: function (message, type = 'warning') {
            const allowedTypes = ['success', 'danger', 'warning', 'info'];
            const notifyType = allowedTypes.includes(type) ? type : 'info';
            const icons = {
                success: 'bi-check-circle-fill',
                danger: 'bi-exclamation-triangle-fill',
                warning: 'bi-exclamation-circle-fill',
                info: 'bi-info-circle-fill'
            };
            const titles = {
                success: 'Thành công',
                danger: 'Có lỗi xảy ra',
                warning: 'Cảnh báo',
                info: 'Thông báo'
            };

            let overlay = document.getElementById('agriNotifyOverlay');
            if (!overlay) {
                overlay = document.createElement('div');
                overlay.id = 'agriNotifyOverlay';
                overlay.className = 'agri-notify-overlay';
                overlay.setAttribute('role', 'presentation');
                document.body.appendChild(overlay);
            }

            const alert = document.createElement('div');
            alert.className = 'agri-notify agri-notify-' + notifyType;
            alert.setAttribute('role', 'alert');
            alert.setAttribute('aria-live', 'assertive');
            alert.innerHTML =
                '<div class="agri-notify-icon"><i class="bi ' + icons[notifyType] + '"></i></div>' +
                '<div class="agri-notify-content">' +
                    '<div class="agri-notify-title">' + titles[notifyType] + '</div>' +
                    '<div class="agri-notify-message"></div>' +
                '</div>' +
                '<button type="button" class="agri-notify-close" aria-label="Đóng">' +
                    '<i class="bi bi-x-lg"></i>' +
                '</button>';
            alert.querySelector('.agri-notify-message').textContent = String(message || '');

            overlay.replaceChildren(alert);

            const close = function () {
                alert.classList.add('agri-notify-leaving');
                setTimeout(function () {
                    alert.remove();
                    if (!overlay.children.length) {
                        overlay.classList.remove('agri-notify-visible');
                    }
                }, 180);
            };

            alert.querySelector('.agri-notify-close').addEventListener('click', close);
            overlay.onclick = function (event) {
                if (event.target === overlay) close();
            };

            overlay.classList.add('agri-notify-visible');
            clearTimeout(overlay._agriNotifyTimer);
            overlay._agriNotifyTimer = setTimeout(close, 5000);
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        const toggleBtn = document.getElementById('sidebarToggleBtn');
        const backdrop = document.getElementById('sidebarBackdrop');
        const sidebar = document.getElementById('appSidebar');
        const menuSearch = document.getElementById('sidebarMenuSearch');
        const menuEmpty = document.getElementById('sidebarMenuEmpty');
        const body = document.body;
        let previousBodyOverflow = null;

        if (menuSearch && sidebar && menuEmpty) {
            const menuSections = Array.from(sidebar.querySelectorAll('.sidebar-nav-section'));
            const normalizeSearchText = function (value) {
                return value.normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .replace(/đ/g, 'd')
                    .replace(/Đ/g, 'd')
                    .toLowerCase();
            };

            menuSearch.addEventListener('input', function () {
                const term = normalizeSearchText(menuSearch.value.trim());
                let visibleCount = 0;

                menuSections.forEach(function (section) {
                    const links = Array.from(section.querySelectorAll('.sidebar-link'));
                    let sectionVisibleCount = 0;

                    links.forEach(function (link) {
                        const label = link.querySelector('span');
                        const visible = term === '' || normalizeSearchText(label.textContent).includes(term);
                        link.hidden = !visible;
                        if (visible) sectionVisibleCount++;
                    });

                    section.hidden = sectionVisibleCount === 0;
                    visibleCount += sectionVisibleCount;
                });

                menuEmpty.hidden = visibleCount > 0;
            });
        }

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

        // Ngan gui lap lai va giu trang thai nut dong bo tren cac form
        document.querySelectorAll('form').forEach(function (form) {
            form.addEventListener('submit', function () {
                if (form.dataset.submitting === 'true') {
                    return;
                }

                form.dataset.submitting = 'true';
                form.querySelectorAll('button[type="submit"]').forEach(function (button) {
                    button.disabled = true;
                    button.setAttribute('aria-busy', 'true');
                });
            });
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
