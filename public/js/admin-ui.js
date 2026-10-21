// Admin pages: pop-ups, user search, student pickers, workgroup form and System Data buttons.
(function () {
    'use strict';

    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

    /* ---------- Pop-ups ---------- */

    var lastTrigger = null;

    function openModal(id, trigger) {
        var modal = document.getElementById(id);
        if (!modal) return null;
        lastTrigger = trigger || null;
        modal.hidden = false;
        document.body.classList.add('admin-modal-open');
        var first = modal.querySelector('input:not([type=hidden]):not([disabled]), select, textarea');
        if (first) first.focus();
        return modal;
    }

    function closeModal(modal) {
        modal.hidden = true;
        if (!document.querySelector('.admin-modal:not([hidden])')) {
            document.body.classList.remove('admin-modal-open');
        }
        if (lastTrigger) lastTrigger.focus();
    }

    document.addEventListener('click', function (event) {
        var opener = event.target.closest('[data-modal-open]');
        if (opener) {
            openModal(opener.getAttribute('data-modal-open'), opener);
            return;
        }
        var closer = event.target.closest('[data-modal-close]');
        if (closer) {
            closeModal(closer.closest('.admin-modal'));
            return;
        }
        if (event.target.classList.contains('admin-modal')) {
            closeModal(event.target);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') return;
        var open = document.querySelectorAll('.admin-modal:not([hidden])');
        if (open.length) closeModal(open[open.length - 1]);
    });

    // Reopen the form that failed validation, so its errors and input are visible.
    if (document.body.dataset.openModal) {
        openModal(document.body.dataset.openModal);
    }

    /* ---------- Student pickers (search + selected count) ---------- */

    function refreshPicker(picker) {
        var search = picker.querySelector('[data-picker-search]');
        var term = search ? search.value.trim().toLowerCase() : '';
        var shown = 0;
        picker.querySelectorAll('[data-picker-item]').forEach(function (item) {
            var allowed = item.dataset.outOfClass !== '1';
            var match = item.dataset.search.indexOf(term) !== -1;
            item.hidden = !(allowed && match);
            if (!item.hidden) shown++;
        });
        var none = picker.querySelector('[data-picker-none]');
        if (none) none.hidden = shown > 0;
        var count = picker.querySelector('[data-picker-count]');
        if (count) {
            var selected = 0;
            picker.querySelectorAll('[data-picker-item]').forEach(function (item) {
                var box = item.querySelector('input[type=checkbox]');
                if (item.dataset.outOfClass !== '1' && box && box.checked) selected++;
            });
            count.textContent = selected + ' selected';
        }
    }

    document.querySelectorAll('[data-picker]').forEach(function (picker) {
        picker.addEventListener('input', function () { refreshPicker(picker); });
        picker.addEventListener('change', function () { refreshPicker(picker); });
        refreshPicker(picker);
    });

    /* ---------- Workgroup form: only the chosen class's students ---------- */

    var rosterNode = document.getElementById('class-rosters');
    var rosters = {};
    try { rosters = rosterNode ? JSON.parse(rosterNode.textContent) || {} : {}; } catch (e) { rosters = {}; }

    function refreshWorkgroupForm(form) {
        var classId = form.querySelector('[data-class-select]').value;
        var roster = (rosters[classId] || []).map(String);
        var leaderSelect = form.querySelector('[data-leader-select]');
        var picker = form.querySelector('[data-picker]');
        var classIsEmpty = classId !== '' && roster.length === 0;

        form.querySelector('[data-class-hint]').hidden = classId !== '';
        form.querySelector('[data-class-empty]').hidden = !classIsEmpty;
        form.querySelectorAll('[data-class-only]').forEach(function (node) { node.hidden = classId === ''; });

        // Offer only the class's students as leader, but never silently drop the current leader.
        Array.prototype.forEach.call(leaderSelect.options, function (option) {
            if (option.value === '') return;
            var allowed = roster.indexOf(option.value) !== -1 || option.value === leaderSelect.value;
            option.hidden = !allowed;
            option.disabled = !allowed;
        });

        picker.querySelectorAll('[data-member-id]').forEach(function (item) {
            var id = item.dataset.memberId;
            var box = item.querySelector('input[type=checkbox]');
            var inClass = roster.indexOf(id) !== -1;
            var isLeader = id === leaderSelect.value;
            if (box.name) {
                // The leader is always a member; the server adds them automatically.
                if (isLeader) { box.checked = true; box.disabled = true; }
                else if (box.disabled) { box.disabled = false; }
            }
            // A ticked student outside the class stays visible with a warning, so nobody is removed by surprise.
            item.dataset.outOfClass = inClass || box.checked ? '0' : '1';
            item.querySelector('[data-leader-tag]').hidden = !isLeader;
            item.querySelector('[data-outside-tag]').hidden = inClass || !box.checked;
        });
        refreshPicker(picker);
        if (classIsEmpty) picker.querySelector('[data-picker-none]').hidden = true;

        // Warn when nobody would see the group: the class has no lecturer and none is chosen.
        var classOption = form.querySelector('[data-class-select]').selectedOptions[0];
        form.querySelector('[data-no-lecturer-hint]').hidden = !(classId !== ''
            && classOption && classOption.dataset.hasLecturer === '0'
            && form.querySelector('[data-lecturer-select]').value === '');
    }

    document.querySelectorAll('[data-workgroup-form]').forEach(function (form) {
        form.querySelector('[data-class-select]').addEventListener('change', function () { refreshWorkgroupForm(form); });
        form.querySelector('[data-leader-select]').addEventListener('change', function () { refreshWorkgroupForm(form); });
        form.querySelector('[data-lecturer-select]').addEventListener('change', function () { refreshWorkgroupForm(form); });
        form.querySelector('[data-picker]').addEventListener('change', function () { refreshWorkgroupForm(form); });
        refreshWorkgroupForm(form);
    });

    /* ---------- Subjects / Classes / Workgroups: search and filters ---------- */

    document.querySelectorAll('[data-table-filters]').forEach(function (toolbar) {
        var body = document.getElementById(toolbar.dataset.tableFilters);
        if (!body) return;
        var apply = function () {
            var wanted = {};
            toolbar.querySelectorAll('[data-filter]').forEach(function (field) {
                wanted[field.dataset.filter] = field.value.trim().toLowerCase();
            });
            var rows = body.querySelectorAll('[data-filter-row]');
            var shown = 0;
            rows.forEach(function (row) {
                var visible = Object.keys(wanted).every(function (key) {
                    if (!wanted[key]) return true;
                    var value = (row.dataset[key] || '').toLowerCase();
                    return key === 'search' ? value.indexOf(wanted[key]) !== -1 : value === wanted[key];
                });
                row.hidden = !visible;
                if (visible) shown++;
            });
            var empty = body.querySelector('[data-filter-empty]');
            if (empty) empty.hidden = shown > 0 || rows.length === 0;
        };
        toolbar.addEventListener('input', apply);
        toolbar.addEventListener('change', apply);
    });

    /* ---------- Dashboard: search and filters ---------- */

    var filters = document.querySelector('[data-user-filters]');
    if (filters) {
        var applyFilters = function () {
            var term = filters.querySelector('[data-filter=search]').value.trim().toLowerCase();
            var role = filters.querySelector('[data-filter=role]').value;
            var status = filters.querySelector('[data-filter=status]').value;
            var shown = 0;
            document.querySelectorAll('[data-user-row]').forEach(function (row) {
                var visible = row.dataset.search.indexOf(term) !== -1
                    && (!role || row.dataset.role === role)
                    && (!status || row.dataset.status === status);
                row.hidden = !visible;
                if (visible) shown++;
            });
            var empty = document.querySelector('[data-user-empty]');
            if (empty) empty.hidden = shown > 0 || document.querySelectorAll('[data-user-row]').length === 0;
        };
        filters.addEventListener('input', applyFilters);
        filters.addEventListener('change', applyFilters);
    }

    /* ---------- Dashboard: edit and delete users ---------- */

    function request(method, url, body) {
        return fetch(url, {
            method: method,
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin',
            body: body ? JSON.stringify(body) : undefined
        }).then(function (response) {
            if (response.status === 204) return { ok: true, data: {} };
            return response.json().catch(function () { return {}; }).then(function (data) {
                return { ok: response.ok, data: data };
            });
        });
    }

    function errorText(data) {
        if (data && data.errors) {
            return Object.keys(data.errors).map(function (key) { return data.errors[key][0]; }).join(' ');
        }
        return (data && data.message) || 'Something went wrong. Please try again.';
    }

    function goWithNotice(notice) {
        window.location.href = window.location.pathname + '?notice=' + notice;
    }

    // Add user: posts to the existing admin users API, then reloads with a notice.
    var createForm = document.querySelector('[data-user-create]');
    if (createForm) {
        createForm.addEventListener('submit', function (event) {
            event.preventDefault();
            var body = {};
            ['name', 'email', 'role', 'password', 'institution', 'course'].forEach(function (field) {
                body[field] = createForm.elements[field].value || null;
            });
            var submit = createForm.querySelector('[type=submit]');
            submit.disabled = true;
            request('POST', createForm.dataset.url, body).then(function (result) {
                if (result.ok) return goWithNotice('user-created');
                var box = createForm.querySelector('[data-form-errors]');
                box.textContent = errorText(result.data);
                box.hidden = false;
                submit.disabled = false;
            });
        });
    }

    var userForm = document.querySelector('[data-user-form]');
    var editUrl = null;

    document.querySelectorAll('[data-user-edit]').forEach(function (button) {
        button.addEventListener('click', function () {
            var user = JSON.parse(button.dataset.user);
            editUrl = button.dataset.url;
            ['name', 'email', 'role', 'institution', 'course'].forEach(function (field) {
                userForm.elements[field].value = user[field] || '';
            });
            userForm.elements.is_active.value = user.is_active ? '1' : '0';
            userForm.elements.password.value = '';
            userForm.querySelector('[data-form-errors]').hidden = true;
            openModal('edit-user', button);
        });
    });

    if (userForm) {
        userForm.addEventListener('submit', function (event) {
            event.preventDefault();
            var body = {
                name: userForm.elements.name.value,
                email: userForm.elements.email.value,
                role: userForm.elements.role.value,
                institution: userForm.elements.institution.value || null,
                course: userForm.elements.course.value || null,
                is_active: userForm.elements.is_active.value === '1'
            };
            if (userForm.elements.password.value) body.password = userForm.elements.password.value;
            var submit = userForm.querySelector('[type=submit]');
            submit.disabled = true;
            request('PATCH', editUrl, body).then(function (result) {
                if (result.ok) return goWithNotice('user-updated');
                var box = userForm.querySelector('[data-form-errors]');
                box.textContent = errorText(result.data);
                box.hidden = false;
                submit.disabled = false;
            });
        });
    }

    document.querySelectorAll('[data-user-delete]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!window.confirm('Delete ' + button.dataset.name + '? This cannot be undone.')) return;
            request('DELETE', button.dataset.url).then(function (result) {
                if (result.ok) return goWithNotice('user-deleted');
                var box = document.querySelector('[data-js-feedback]');
                box.textContent = errorText(result.data);
                box.hidden = false;
                box.scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
        });
    });

    /* ---------- System Data: sessions and security log ---------- */

    function cell(row, text) {
        var td = document.createElement('td');
        td.textContent = text == null ? '—' : text;
        row.appendChild(td);
    }

    document.querySelectorAll('[data-sys-sessions]').forEach(function (button) {
        button.addEventListener('click', function () {
            var modal = openModal('sessions-modal', button);
            var output = modal.querySelector('[data-sys-output]');
            output.textContent = 'Loading…';
            request('GET', button.dataset.sysSessions).then(function (result) {
                var data = result.data || {};
                if (data.status !== 'available') {
                    output.textContent = data.message || 'Active sessions are not available.';
                    return;
                }
                if (!data.sessions.length) {
                    output.textContent = 'Nobody is signed in right now.';
                    return;
                }
                var table = document.createElement('table');
                table.className = 'admin-table';
                table.innerHTML = '<thead><tr><th>User</th><th>IP address</th><th>Last activity</th></tr></thead>';
                var body = document.createElement('tbody');
                data.sessions.forEach(function (session) {
                    var row = document.createElement('tr');
                    cell(row, session.user || 'Unknown user');
                    cell(row, session.ip_address);
                    cell(row, session.last_activity);
                    body.appendChild(row);
                });
                table.appendChild(body);
                output.textContent = data.count + ' active ' + (data.count === 1 ? 'session' : 'sessions') + ':';
                output.appendChild(table);
            }).catch(function () { output.textContent = 'Could not load the sessions. Please try again.'; });
        });
    });

    // Security log as a readable table, one day at a time.
    document.querySelectorAll('[data-sys-logs]').forEach(function (button) {
        var modal = document.getElementById('logs-modal');
        var output = modal.querySelector('[data-sys-output]');
        var daySelect = modal.querySelector('[data-log-date]');

        function load(date) {
            output.textContent = 'Loading…';
            var url = button.dataset.sysLogs + (date ? '?date=' + encodeURIComponent(date) : '');
            request('GET', url).then(function (result) {
                var data = result.data || {};
                if (!result.ok) {
                    output.textContent = errorText(data);
                    return;
                }

                daySelect.textContent = '';
                (data.dates || []).forEach(function (day) {
                    var option = document.createElement('option');
                    option.value = day;
                    option.textContent = day;
                    option.selected = day === data.date;
                    daySelect.appendChild(option);
                });

                if (!data.rows || !data.rows.length) {
                    output.textContent = 'No security events on this day.';
                    return;
                }

                var table = document.createElement('table');
                table.className = 'admin-table';
                table.innerHTML = '<thead><tr><th>Time</th><th>Event</th><th>Who</th></tr></thead>';
                var body = document.createElement('tbody');
                data.rows.forEach(function (row) {
                    var tr = document.createElement('tr');
                    cell(tr, row.time);
                    var eventCell = document.createElement('td');
                    var pill = document.createElement('span');
                    pill.className = 'admin-log-event' + (row.warning ? ' admin-log-event--warn' : '');
                    pill.textContent = row.event;
                    eventCell.appendChild(pill);
                    tr.appendChild(eventCell);
                    cell(tr, row.user);
                    body.appendChild(tr);
                });
                table.appendChild(body);
                output.textContent = data.rows.length + (data.rows.length === 1 ? ' event' : ' events') + ', newest first:';
                output.appendChild(table);
            }).catch(function () { output.textContent = 'Could not load the log. Please try again.'; });
        }

        button.addEventListener('click', function () {
            openModal('logs-modal', button);
            load(null);
        });
        daySelect.addEventListener('change', function () { load(daySelect.value); });
    });
})();
