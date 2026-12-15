$(document).ready(function () {
    let cachedSessions = [];

    // ==========================================
    // 1. FOLDER NAVIGATION
    // ==========================================
    const $folderHome = $('#class-session-folders');
    const $toolbar = $('#classSessionFolderToolbar');
    const $folderName = $('#activeClassSessionFolderName');
    const $contents = $('.class-session-folder-content');
    const $folderLinks = $folderHome.find('.dashboard-folder');

    function showClassSessionFolder(id, smooth) {
        const $target = id ? $contents.filter('#' + CSS.escape(id)) : $();

        if (!$target.length) {
            $contents.prop('hidden', true);
            $folderLinks.removeClass('active');
            $folderHome.prop('hidden', false);
            $toolbar.prop('hidden', true);
            if (smooth && $folderHome.length) {
                $folderHome[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
            return;
        }

        $folderHome.prop('hidden', true);
        $toolbar.prop('hidden', false);
        $folderName.text($target.data('folderName') || '');
        $contents.each(function () {
            $(this).prop('hidden', this !== $target[0]);
        });
        $folderLinks.each(function () {
            $(this).toggleClass('active', this.hash === '#' + id);
        });

        if (smooth) {
            $target[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    $folderLinks.on('click', function (e) {
        e.preventDefault();
        const hash = this.hash;
        history.pushState(null, '', hash);
        showClassSessionFolder(hash.slice(1), true);
    });

    $('.ld-folders a[href^="#"]').on('click', function (e) {
        e.preventDefault();
        const hash = this.hash;
        history.pushState(null, '', hash);
        showClassSessionFolder(hash.slice(1), true);
    });

    $toolbar.find('a').on('click', function (e) {
        e.preventDefault();
        history.pushState(null, '', '#class-session-folders');
        showClassSessionFolder('class-session-folders', true);
    });

    $(window).on('popstate', function () {
        showClassSessionFolder(window.location.hash.slice(1), false);
    });

    showClassSessionFolder(window.location.hash.slice(1), false);

    // ==========================================
    // 2. HELPERS & DROPDOWNS
    // ==========================================
    function escapeHtml(value) {
        return $('<div>').text(value ?? '').html();
    }

    function formatDisplayDate(dateStr) {
        if (!dateStr) return '—';
        const parts = dateStr.split('-');
        if (parts.length !== 3) return dateStr;
        const dateObj = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
        return dateObj.toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric'
        });
    }

    function loadDropdowns() {
        $.ajax({ url: '/api.php/teachers', type: 'GET', dataType: 'json', cache: false })
            .done(function (res) {
                const rows = res.records || res.data || [];
                const $select = $('#teacher').empty();
                if (!rows.length) {
                    $select.append('<option value="">No teachers available</option>');
                    return;
                }
                rows.forEach(function (t) {
                    const id = t.teacher_id || t.id;
                    const name = t.name || `${t.first_name || ''} ${t.last_name || ''}`.trim();
                    $select.append(`<option value="${id}">${escapeHtml(name)}</option>`);
                });
            });

        $.ajax({ url: '/api.php/lessons', type: 'GET', dataType: 'json', cache: false })
            .done(function (res) {
                const rows = res.records || res.data || [];
                const $select = $('#lesson').empty();
                if (!rows.length) {
                    $select.append('<option value="">No lessons available</option>');
                    return;
                }
                rows.forEach(function (l) {
                    const id = l.lesson_id || l.id;
                    const label = l.lesson_title || (l.lesson_no ? `Lesson ${String(l.lesson_no).padStart(2, '0')}` : `Lesson #${id}`);
                    $select.append(`<option value="${id}">${escapeHtml(label)}</option>`);
                });
            });

        $.ajax({ url: '/api.php/batches', type: 'GET', dataType: 'json', cache: false })
            .done(function (res) {
                const rows = res.records || res.data || [];
                const $select = $('#batch').empty();
                if (!rows.length) {
                    $select.append('<option value="">No batches available</option>');
                    return;
                }
                rows.forEach(function (b) {
                    const id = b.batch_id || b.id;
                    const name = b.batch_name || b.name || `Batch #${id}`;
                    $select.append(`<option value="${id}">${escapeHtml(name)}</option>`);
                });
            });
    }

    // ==========================================
    // 3. LOAD & RENDER SESSION REGISTER
    // ==========================================
    function loadClassSessions() {
        $.ajax({
            url: '/api.php/class-sessions',
            type: 'GET',
            dataType: 'json',
            cache: false
        }).done(function (res) {
            cachedSessions = res.records || res.data || [];
            const count = cachedSessions.length;

            $('.js-session-count').text(`${count} session${count === 1 ? '' : 's'}`);

            const $tbody = $('#classSessionsTbody').empty();
            if (!count) {
                $tbody.append('<tr><td colspan="8" class="empty-note">No class sessions yet.</td></tr>');
                return;
            }

            cachedSessions.forEach(function (session) {
                const id = session.class_id || session.id;
                const lessonLabel = session.lesson_no
                    ? `Lesson ${String(session.lesson_no).padStart(2, '0')}: ${session.lesson_title || ''}`
                    : (session.lesson_title || `Lesson #${session.lesson_id}`);

                const $tr = $('<tr>').append(
                    $('<td>').text(lessonLabel),
                    $('<td>').text(session.teacher_name || `Teacher #${session.teacher_id}`),
                    $('<td>').text(session.batch_name || `Batch #${session.batch_id}`),
                    $('<td>').text(formatDisplayDate(session.class_date)),
                    $('<td>').text(session.delivery_mode || ''),
                    $('<td>').text(session.room_type || '—'),
                    $('<td>').html(`<a class="btn small" href="class-attendance.php?id=${id}">Take attendance</a>`),
                    $('<td>').append(
                        $(`<button type="button" class="btn small ghost js-edit-session" data-id="${id}">Edit</button>`),
                        ' ',
                        $(`<button type="button" class="btn small danger js-delete-session" data-id="${id}">Delete</button>`)
                    )
                );

                $tbody.append($tr);
            });
        }).fail(function () {
            $('#classSessionsTbody').html('<tr><td colspan="8" class="empty-note">Failed to load class sessions.</td></tr>');
        });
    }

    // ==========================================
    // 4. CREATE / UPDATE / DELETE HANDLERS
    // ==========================================
    $('#delivery').on('change', function () {
        const isOnline = $(this).val() === 'Online';
        $('#room-type').prop('disabled', isOnline);
        if (isOnline) {
            $('#room-type').val('');
        }
    }).trigger('change');
    function resetForm() {
        $('#classSessionForm')[0].reset();
        $('#sessionClassId').val(0);
        $('#sessionFormHeading').text('Create Class Session');
        $('#sessionSubmitBtn').text('Create Session');
        $('#cancelEditSessionBtn').prop('hidden', true);
    }

    $('#classSessionForm').on('submit', function (e) {
        e.preventDefault();

        const classId = parseInt($('#sessionClassId').val() || '0', 10);
        const isEdit = classId > 0;
        const url = isEdit ? '/api.php/class-sessions/update' : '/api.php/class-sessions/create';

        const payload = {
            teacher_id: $('#teacher').val(),
            lesson_id: $('#lesson').val(),
            batch_id: $('#batch').val(),
            class_date: $('#class-date').val(),
            delivery_mode: $('#delivery').val(),
            room_type: $('#room-type').val()
        };

        if (isEdit) {
            payload.class_id = classId;
        }

        $.ajax({
            url: url,
            type: 'POST',
            dataType: 'json',
            data: payload,
            success: function (res) {
                if (window.showAppModal) window.showAppModal(isEdit ? 'Class session updated.' : 'Session Created', 'Success');
                else alert(res.message || (isEdit ? 'Class session updated.' : 'Session Created'));
                resetForm();
                loadClassSessions();
                history.pushState(null, '', '#session-register');
                showClassSessionFolder('session-register', true);
            },
            error: function (xhr) {
                const res = xhr.responseJSON;
                const message = res && res.message ? res.message : `Error ${xhr.status}: Unable to save class session.`;
                if (window.showAppModal) window.showAppModal(message, 'Unable to save session');
                else alert(message);
            }
        });
    });

    $(document).on('click', '.js-edit-session', function () {
        const classId = Number($(this).data('id'));
        const session = cachedSessions.find(s => Number(s.class_id || s.id) === classId);
        if (!session) return;

        $('#sessionClassId').val(classId);
        $('#teacher').val(session.teacher_id);
        $('#lesson').val(session.lesson_id);
        $('#batch').val(session.batch_id);
        $('#class-date').val(session.class_date);
        $('#delivery').val(session.delivery_mode).trigger('change');
        $('#room-type').val(session.room_type || '');

        $('#sessionFormHeading').text('Edit Class Session');
        $('#sessionSubmitBtn').text('Update Session');
        $('#cancelEditSessionBtn').prop('hidden', false);

        history.pushState(null, '', '#create-session');
        showClassSessionFolder('create-session', true);
    });

    $('#cancelEditSessionBtn').on('click', resetForm);

    $(document).on('click', '.js-delete-session', async function () {
        const confirmed = window.confirmAppModal
            ? await window.confirmAppModal('Are you sure You want to delete this session', 'Delete class session', 'Delete')
            : confirm('Are you sure You want to delete this session');
        if (!confirmed) return;

        const classId = $(this).data('id');
        $.ajax({
            url: '/api.php/class-sessions/delete',
            type: 'POST',
            dataType: 'json',
            data: { class_id: classId },
            success: function (res) {
                if (window.showAppModal) window.showAppModal('Session deleted.', 'Success');
                else alert(res.message || 'Session deleted.');
                loadClassSessions();
            },
            error: function (xhr) {
                const res = xhr.responseJSON;
                const message = res && res.message ? res.message : `Error ${xhr.status}: Unable to delete class session.`;
                if (window.showAppModal) window.showAppModal(message, 'Unable to delete session');
                else alert(message);
            }
        });
    });

    // Initial load
    loadDropdowns();
    loadClassSessions();
});