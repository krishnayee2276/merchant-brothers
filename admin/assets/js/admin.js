/**
 * Merchant Brothers – Admin Panel JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {

    /* ── Sidebar toggle (desktop collapse) ──────────────── */
    const sidebar      = document.getElementById('sidebar');
    const mainContent  = document.getElementById('main-content');
    const sidebarToggle = document.getElementById('sidebar-toggle');

    if (sidebarToggle && sidebar && mainContent) {
        const COLLAPSED_KEY = 'mb_sidebar_collapsed';
        // Restore state
        if (localStorage.getItem(COLLAPSED_KEY) === '1') {
            sidebar.classList.add('collapsed');
            mainContent.classList.add('expanded');
        }
        sidebarToggle.addEventListener('click', function () {
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');
            localStorage.setItem(
                COLLAPSED_KEY,
                sidebar.classList.contains('collapsed') ? '1' : '0'
            );
        });
    }

    /* ── Mobile sidebar toggle ──────────────────────────── */
    const mobileMenuBtn = document.getElementById('mobile-menu-btn');
    const mobileOverlay = document.getElementById('mobile-overlay');

    if (mobileMenuBtn && sidebar) {
        mobileMenuBtn.addEventListener('click', function () {
            sidebar.classList.toggle('mobile-open');
            if (mobileOverlay) mobileOverlay.classList.toggle('active');
        });
    }
    if (mobileOverlay && sidebar) {
        mobileOverlay.addEventListener('click', function () {
            sidebar.classList.remove('mobile-open');
            mobileOverlay.classList.remove('active');
        });
    }

    /* ── Image preview on file input change ─────────────── */
    document.querySelectorAll('.image-input').forEach(function (input) {
        input.addEventListener('change', function () {
            const previewId = this.getAttribute('data-preview');
            const preview   = document.getElementById(previewId);
            if (!preview) return;
            const file = this.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = function (e) {
                preview.src     = e.target.result;
                preview.style.display = 'block';
            };
            reader.readAsDataURL(file);
        });
    });

    /* ── Gallery preview on multiple file input ─────────── */
    const galleryInput = document.getElementById('gallery-input');
    const galleryGrid  = document.getElementById('gallery-preview');
    if (galleryInput && galleryGrid) {
        galleryInput.addEventListener('change', function () {
            galleryGrid.innerHTML = '';
            Array.from(this.files).forEach(function (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    galleryGrid.appendChild(img);
                };
                reader.readAsDataURL(file);
            });
        });
    }

    /* ── Auto-generate slug from title ──────────────────── */
    const nameInput = document.getElementById('input-name');
    const slugInput = document.getElementById('input-slug');
    if (nameInput && slugInput && slugInput.value === '') {
        nameInput.addEventListener('input', function () {
            slugInput.value = this.value
                .toLowerCase()
                .replace(/[^\w\s-]/g, '')
                .replace(/[\s_]+/g, '-')
                .replace(/^-+|-+$/g, '');
        });
    }

    /* ── Branded In-App Toast System ──────────────────────── */
    const toastContainer = document.getElementById('mb-toast-container');
    const activeToastKeys = new Set();

    function escapeToastText(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    const MBToast = {
        show: function (type, message, duration) {
            if (!toastContainer || !message) return;
            const cleanType = ['success', 'error', 'warning', 'info'].includes(type) ? type : 'info';
            const cleanMsg = String(message).trim();
            if (!cleanMsg) return;

            const dedupeKey = cleanType + '::' + cleanMsg;
            if (activeToastKeys.has(dedupeKey)) return;
            activeToastKeys.add(dedupeKey);

            const styles = {
                success: { wrap: 'bg-white border-emerald-500 text-gray-800', iconBg: 'bg-emerald-50 text-emerald-600', icon: 'fa-circle-check', role: 'status' },
                error:   { wrap: 'bg-white border-red-500 text-gray-800',     iconBg: 'bg-red-50 text-red-600',         icon: 'fa-circle-xmark', role: 'alert' },
                warning: { wrap: 'bg-white border-amber-500 text-gray-800',   iconBg: 'bg-amber-50 text-amber-600',     icon: 'fa-triangle-exclamation', role: 'status' },
                info:    { wrap: 'bg-white border-brand-dark text-gray-800',  iconBg: 'bg-brand-dark/10 text-brand-dark', icon: 'fa-circle-info', role: 'status' }
            };
            const cfg = styles[cleanType];

            const el = document.createElement('div');
            el.setAttribute('role', cfg.role);
            el.className = 'mb-toast pointer-events-auto border-l-4 rounded-xl shadow-lg border border-gray-100 p-3.5 flex items-start gap-3 transition-all duration-200 translate-y-1 opacity-0 ' + cfg.wrap;
            el.innerHTML =
                '<div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 ' + cfg.iconBg + '">' +
                    '<i class="fa-solid ' + cfg.icon + ' text-sm"></i>' +
                '</div>' +
                '<div class="flex-1 min-w-0 pt-0.5">' +
                    '<p class="text-xs sm:text-sm font-medium text-gray-800 leading-snug">' + escapeToastText(cleanMsg) + '</p>' +
                '</div>' +
                '<button type="button" aria-label="Close notification" class="mb-toast-close text-gray-400 hover:text-gray-700 p-1 rounded-lg hover:bg-gray-100 transition-colors shrink-0">' +
                    '<i class="fa-solid fa-xmark text-xs"></i>' +
                '</button>';

            toastContainer.appendChild(el);
            requestAnimationFrame(function () {
                el.classList.remove('translate-y-1', 'opacity-0');
            });

            let removed = false;
            const dismiss = function () {
                if (removed) return;
                removed = true;
                activeToastKeys.delete(dedupeKey);
                el.classList.add('opacity-0', 'translate-y-1');
                setTimeout(function () { el.remove(); }, 200);
            };

            el.querySelector('.mb-toast-close').addEventListener('click', dismiss);
            const timeoutMs = typeof duration === 'number' ? duration : (cleanType === 'error' ? 6000 : 4500);
            if (timeoutMs > 0) {
                setTimeout(dismiss, timeoutMs);
            }
        }
    };
    window.MBToast = MBToast;

    // Trigger toasts for server-rendered PHP flash messages
    document.querySelectorAll('[data-mb-flash-message]').forEach(function (node) {
        const type = node.getAttribute('data-mb-flash-type') || 'info';
        const msg  = node.getAttribute('data-mb-flash-message') || '';
        MBToast.show(type, msg);
        node.remove();
    });

    /* ── Branded Confirmation Modal (replaces native confirm()) ─ */
    const confirmModal   = document.getElementById('mb-confirm-modal');
    const confirmTitle   = document.getElementById('mb-confirm-title');
    const confirmMsg     = document.getElementById('mb-confirm-message');
    const confirmCancel  = document.getElementById('mb-confirm-cancel');
    const confirmSubmit  = document.getElementById('mb-confirm-submit');
    const confirmLabel   = document.getElementById('mb-confirm-label');
    const confirmSpinner = document.getElementById('mb-confirm-spinner');
    const confirmIcon    = document.getElementById('mb-confirm-icon');
    const confirmIconWrap = document.getElementById('mb-confirm-icon-wrap');

    let pendingAction = null;
    let isConfirmSubmitting = false;
    let lastFocusedEl = null;

    function openConfirmModal(opts) {
        if (!confirmModal) return;
        isConfirmSubmitting = false;
        lastFocusedEl = document.activeElement;
        pendingAction = opts.onConfirm;

        confirmTitle.textContent = opts.title || 'Confirm Action';
        confirmMsg.textContent   = opts.message || 'Are you sure you want to proceed?';
        confirmLabel.textContent = opts.label || 'Delete';

        const variant = opts.variant || 'danger';
        if (variant === 'danger') {
            confirmSubmit.className = 'inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-400 disabled:opacity-60 disabled:cursor-not-allowed transition-colors shadow-sm';
            confirmIconWrap.className = 'w-11 h-11 rounded-xl bg-red-50 text-red-600 flex items-center justify-center shrink-0';
            confirmIcon.className = 'fa-solid fa-triangle-exclamation text-lg';
        } else {
            confirmSubmit.className = 'inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-brand-dark hover:bg-brand-medium focus:outline-none focus:ring-2 focus:ring-brand-medium disabled:opacity-60 disabled:cursor-not-allowed transition-colors shadow-sm';
            confirmIconWrap.className = 'w-11 h-11 rounded-xl bg-brand-dark/10 text-brand-dark flex items-center justify-center shrink-0';
            confirmIcon.className = 'fa-solid fa-circle-question text-lg';
        }

        confirmCancel.disabled = false;
        confirmSubmit.disabled = false;
        confirmSpinner.classList.add('hidden');
        confirmModal.classList.remove('hidden');
        confirmModal.classList.add('flex');
        confirmCancel.focus();
    }

    function closeConfirmModal() {
        if (!confirmModal || isConfirmSubmitting) return;
        confirmModal.classList.add('hidden');
        confirmModal.classList.remove('flex');
        pendingAction = null;
        if (lastFocusedEl && typeof lastFocusedEl.focus === 'function') {
            lastFocusedEl.focus();
        }
    }

    if (confirmModal && confirmCancel && confirmSubmit) {
        confirmCancel.addEventListener('click', closeConfirmModal);
        confirmModal.addEventListener('click', function (e) {
            if (e.target === confirmModal) closeConfirmModal();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !confirmModal.classList.contains('hidden')) {
                closeConfirmModal();
            }
        });
        confirmSubmit.addEventListener('click', function () {
            if (isConfirmSubmitting || typeof pendingAction !== 'function') return;
            isConfirmSubmitting = true;
            confirmCancel.disabled = true;
            confirmSubmit.disabled = true;
            confirmSpinner.classList.remove('hidden');
            confirmLabel.textContent = 'Processing…';
            pendingAction();
        });
    }

    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('.btn-delete, [data-confirm-trigger]');
        if (!trigger) return;
        e.preventDefault();
        const href = trigger.getAttribute('href');
        const form = trigger.closest('form');
        openConfirmModal({
            title:   trigger.getAttribute('data-confirm-title')   || 'Delete Item?',
            message: trigger.getAttribute('data-confirm-message') || 'Are you sure you want to delete this item? This action cannot be undone.',
            label:   trigger.getAttribute('data-confirm-label')   || 'Delete',
            variant: trigger.getAttribute('data-confirm-variant') || 'danger',
            onConfirm: function () {
                if (href) {
                    window.location.href = href;
                } else if (form) {
                    form.submit();
                }
            }
        });
    });

    /* ── Progressive Submit Loading Indicator on Admin Forms ─ */
    document.querySelectorAll('main form[method="POST"]').forEach(function (form) {
        form.addEventListener('submit', function () {
            const btn = form.querySelector('button[type="submit"]');
            if (btn && !btn.disabled) {
                btn.disabled = true;
                btn.classList.add('opacity-75', 'cursor-wait');
            }
        });
    });

    /* ── Highlight active sidebar link ──────────────────── */
    const currentPath = window.location.pathname;
    document.querySelectorAll('.sidebar-nav-link').forEach(function (link) {
        const href = link.getAttribute('href');
        if (href && (currentPath === href || currentPath.startsWith(href) && href !== '/merchant-brothers/admin/dashboard.php')) {
            link.classList.add('bg-white/15', 'text-white');
            link.classList.remove('text-white/75');
        }
    });

    /* ── Top-bar Notification Bell Dropdown & AJAX Actions ─ */
    const notifWrapper  = document.getElementById('notif-wrapper');
    const notifBellBtn  = document.getElementById('notif-bell-btn');
    const notifDropdown = document.getElementById('notif-dropdown');
    const notifBadge    = document.getElementById('notif-badge');
    const notifSideBadge = document.getElementById('sidebar-notif-badge');
    const notifDropCnt  = document.getElementById('notif-dropdown-count');
    const markAllBtn    = document.getElementById('notif-mark-all-btn');

    function updateNotifBadges(unread) {
        const count = Math.max(0, parseInt(unread, 10) || 0);
        if (notifBadge) {
            if (count > 0) {
                notifBadge.textContent = count > 99 ? '99+' : String(count);
                notifBadge.classList.remove('hidden');
            } else {
                notifBadge.textContent = '0';
                notifBadge.classList.add('hidden');
            }
        }
        if (notifSideBadge) {
            if (count > 0) {
                notifSideBadge.textContent = String(count);
                notifSideBadge.classList.remove('hidden');
            } else {
                notifSideBadge.classList.add('hidden');
            }
        }
        if (notifDropCnt) {
            if (count > 0) {
                notifDropCnt.textContent = count + ' unread';
            } else {
                notifDropCnt.classList.add('hidden');
            }
        }
        if (markAllBtn && count === 0) {
            markAllBtn.classList.add('hidden');
        }
    }

    if (notifBellBtn && notifDropdown && notifWrapper) {
        notifBellBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            const isHidden = notifDropdown.classList.toggle('hidden');
            notifBellBtn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
        });

        document.addEventListener('click', function (e) {
            if (!notifWrapper.contains(e.target)) {
                notifDropdown.classList.add('hidden');
                notifBellBtn.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                notifDropdown.classList.add('hidden');
                notifBellBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    document.querySelectorAll('.notif-mark-one-btn').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            const id   = btn.getAttribute('data-id');
            const csrf = btn.getAttribute('data-csrf');
            const body = new URLSearchParams({ action: 'mark_read', id: id, csrf_token: csrf, ajax: '1' });
            fetch('/merchant-brothers/admin/notifications/action.php', {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: body
            }).then(function (r) { return r.json(); })
              .then(function (data) {
                  if (data && data.ok) {
                      const row = btn.closest('.notif-item');
                      if (row) {
                          row.classList.remove('bg-amber-50/40');
                          const dot = row.querySelector('.notif-dot');
                          if (dot) dot.remove();
                      }
                      btn.remove();
                      updateNotifBadges(data.unread);
                      MBToast.show('success', 'Notification marked as read.');
                  } else {
                      MBToast.show('error', (data && data.error) ? data.error : 'Unable to mark notification as read.');
                  }
              }).catch(function () {
                  MBToast.show('error', 'Network error while updating notification.');
              });
        });
    });

    if (markAllBtn) {
        markAllBtn.addEventListener('click', function (e) {
            e.preventDefault();
            const csrf = markAllBtn.getAttribute('data-csrf');
            const body = new URLSearchParams({ action: 'mark_all_read', csrf_token: csrf, ajax: '1' });
            fetch('/merchant-brothers/admin/notifications/action.php', {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: body
            }).then(function (r) { return r.json(); })
              .then(function (data) {
                  if (data && data.ok) {
                      document.querySelectorAll('.notif-item').forEach(function (row) {
                          row.classList.remove('bg-amber-50/40');
                          const dot = row.querySelector('.notif-dot');
                          if (dot) dot.remove();
                      });
                      document.querySelectorAll('.notif-mark-one-btn').forEach(function (b) { b.remove(); });
                      updateNotifBadges(0);
                      MBToast.show('success', 'All notifications marked as read.');
                  } else {
                      MBToast.show('error', (data && data.error) ? data.error : 'Unable to mark notifications as read.');
                  }
              }).catch(function () {
                  MBToast.show('error', 'Network error while updating notifications.');
              });
        });
    }

});
