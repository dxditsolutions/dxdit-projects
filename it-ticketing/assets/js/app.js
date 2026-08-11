/**
 * IT Helpdesk - interactiuni si tranzitii
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        document.body.classList.remove('page-loading');
        initSidebarToggle();
        initStaticToasts();
        initCommentForm();
        initStatusQuickUpdate();
        initSmoothLinks();
    });

    // ---------- Sidebar (mobile) ----------
    function initSidebarToggle() {
        var toggle = document.getElementById('sidebarToggle');
        var sidebar = document.querySelector('.sidebar');
        if (!toggle || !sidebar) return;

        toggle.addEventListener('click', function () {
            sidebar.classList.toggle('open');
        });

        document.addEventListener('click', function (e) {
            if (sidebar.classList.contains('open') && !sidebar.contains(e.target) && e.target !== toggle) {
                sidebar.classList.remove('open');
            }
        });
    }

    // ---------- Toasts ----------
    function toast(message, type) {
        var container = document.getElementById('toast-container');
        if (!container) return;
        var el = document.createElement('div');
        el.className = 'toast toast-' + (type || 'success');
        el.textContent = message;
        container.appendChild(el);
        setTimeout(function () {
            el.classList.add('toast-out');
            setTimeout(function () { el.remove(); }, 260);
        }, 3200);
    }
    window.appToast = toast;

    function initStaticToasts() {
        document.querySelectorAll('.toast-static').forEach(function (el) {
            setTimeout(function () {
                el.classList.add('toast-out');
                setTimeout(function () { el.remove(); }, 260);
            }, 3800);
        });
    }

    // ---------- Fade transition on internal navigation ----------
    function initSmoothLinks() {
        document.querySelectorAll('a[href]').forEach(function (link) {
            var href = link.getAttribute('href');
            if (!href || href.startsWith('#') || link.target === '_blank') return;
            if (link.hostname && link.hostname !== window.location.hostname) return;

            link.addEventListener('click', function (e) {
                if (e.metaKey || e.ctrlKey || e.shiftKey) return;
                e.preventDefault();
                document.body.style.opacity = '0';
                setTimeout(function () { window.location.href = href; }, 150);
            });
        });
    }

    // ---------- Comment form (AJAX, cu fallback normal submit) ----------
    function initCommentForm() {
        var form = document.getElementById('commentForm');
        if (!form || !window.fetch) return;

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var textarea = form.querySelector('textarea[name="comment"]');
            var text = textarea.value.trim();
            if (!text) return;

            var submitBtn = form.querySelector('button[type="submit"]');
            submitBtn.disabled = true;

            var formData = new FormData(form);
            formData.set('ticket_id', form.dataset.ticketId);

            fetch(findApiUrl('add_comment.php'), {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
            })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    submitBtn.disabled = false;
                    if (!data.ok) {
                        toast(data.error || 'Eroare la trimiterea comentariului.', 'error');
                        return;
                    }
                    appendComment(data.comment);
                    textarea.value = '';
                    toast('Comentariu adaugat.', 'success');
                })
                .catch(function () {
                    submitBtn.disabled = false;
                    form.submit();
                });
        });
    }

    function appendComment(c) {
        var list = document.getElementById('commentList');
        if (!list) return;
        var emptyHint = list.querySelector('.empty-hint');
        if (emptyHint) emptyHint.remove();

        var wrap = document.createElement('div');
        wrap.className = 'comment fade-in';

        var initial = c.author_name ? c.author_name.charAt(0).toUpperCase() : '?';
        var staffTag = c.author_role !== 'user'
            ? '<span class="tag-staff">' + capitalize(c.author_role) + '</span>'
            : '';

        wrap.innerHTML =
            '<div class="comment-avatar">' + escapeHtml(initial) + '</div>' +
            '<div class="comment-body">' +
                '<div class="comment-head">' +
                    '<strong>' + escapeHtml(c.author_name) + '</strong>' + staffTag +
                    '<span class="comment-date">' + escapeHtml(c.created_at_formatted) + '</span>' +
                '</div>' +
                '<p>' + escapeHtml(c.comment).replace(/\n/g, '<br>') + '</p>' +
            '</div>';

        list.appendChild(wrap);
        wrap.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    // ---------- Quick status update (staff) ----------
    function initStatusQuickUpdate() {
        var select = document.querySelector('.status-select');
        if (!select || !window.fetch) return;

        select.addEventListener('change', function () {
            var ticketId = document.querySelector('.comment-form') ? document.querySelector('.comment-form').dataset.ticketId : null;
            if (!ticketId) return;

            var csrfInput = document.querySelector('input[name="csrf_token"]');
            var formData = new FormData();
            formData.set('ticket_id', ticketId);
            formData.set('status', select.value);
            formData.set('csrf_token', csrfInput ? csrfInput.value : '');

            fetch(findApiUrl('update_status.php'), {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
            })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (!data.ok) {
                        toast(data.error || 'Eroare la actualizare.', 'error');
                        return;
                    }
                    var badge = document.getElementById('badgeStatus');
                    if (badge) {
                        badge.className = 'badge badge-status status-' + data.status + ' pulse';
                        badge.textContent = data.status_label;
                    }
                    toast('Status actualizat: ' + data.status_label, 'success');
                });
        });
    }

    function findApiUrl(file) {
        var path = window.location.pathname;
        var base = path.substring(0, path.lastIndexOf('/'));
        // Paginile din admin/ sunt intr-un subfolder; ticket_view.php e la radacina.
        return base.endsWith('/admin') ? base + '/../api/' + file : base + '/api/' + file;
    }

    function capitalize(s) {
        return s ? s.charAt(0).toUpperCase() + s.slice(1) : s;
    }

    function escapeHtml(str) {
        var div = document.createElement('div');
        div.textContent = str == null ? '' : str;
        return div.innerHTML;
    }
})();
