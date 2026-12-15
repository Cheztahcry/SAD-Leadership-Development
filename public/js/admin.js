$(document).ready(function () {
    const $scriptTag = $('script[src*="/js/admin.js"]');
    const currentYm = $scriptTag.data('ym') || new Date().toISOString().slice(0, 7);
    const selectedDate = $scriptTag.data('selected') || new Date().toISOString().slice(0, 10);

    function escapeHtml(str) {
        return $('<div>').text(str ?? '').html();
    }

    function normalized(value) {
        return String(value || '').trim().replace(/\s+/g, ' ');
    }

    function displayDate(value) {
        if (!value) return '';
        const dateOnly = String(value).split(/[T ]/)[0];
        const parts = dateOnly.split('-');
        return parts.length === 3 ? `${parts[1]}/${parts[2]}/${parts[0]}` : dateOnly;
    }

    function formatTime12h(timeStr) {
        if (!timeStr) return '';
        const [hStr, mStr] = timeStr.split(':');
        let h = parseInt(hStr, 10);
        if (isNaN(h)) return timeStr;
        const ampm = h >= 12 ? 'PM' : 'AM';
        h = h % 12 || 12;
        return `${h}:${mStr || '00'} ${ampm}`;
    }

    // ==========================================
    // 1. DASHBOARD FOLDER SWITCHING
    // ==========================================
    const $folderHome = $('#dashboard-folders');
    const $folderToolbar = $('#dashboardFolderToolbar');
    const $folderName = $('#activeFolderName');
    const $folderSections = $('.dashboard-folder-content');
    const $folderStats = $('#dashboardStats');
    const $folderPanels = $('.dashboard-panels');

    function showDashboardFolder(targetId) {
        const id = typeof targetId === 'string'
            ? targetId
            : decodeURIComponent(window.location.hash.slice(1));
        const $selected = id ? $folderSections.filter('#' + CSS.escape(id)) : $();
        const isOverview = !$selected.length;

        $folderHome.prop('hidden', !isOverview);
        $folderStats.prop('hidden', !isOverview);
        $folderToolbar.prop('hidden', isOverview);
        $folderName.text(!isOverview ? $selected.data('folderName') : '');

        $folderSections.each(function () {
            $(this).prop('hidden', this.id !== id);
        });

        if ($folderPanels.length) {
            const hasVisiblePanel = $folderPanels.find('.dashboard-folder-content').toArray().some(el => !el.hidden);
            $folderPanels.prop('hidden', !hasVisiblePanel);
        }
    }

    $(window).on('hashchange popstate', function () {
        showDashboardFolder();
    });
    $(window).on('pageshow', function (event) {
        if (event.originalEvent && event.originalEvent.persisted) {
            showDashboardFolder();
        }
    });

    $('.dashboard-folder, #dashboardFolderToolbar a').on('click', function (e) {
        e.preventDefault();
        const targetId = $(this).attr('href').slice(1);
        window.history.pushState(null, '', '#' + encodeURIComponent(targetId));
        showDashboardFolder(targetId);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    showDashboardFolder();

    // ==========================================
    // 2. LOAD BATCHES & NETWORK LEADERS
    // ==========================================
    let cachedNetworkLeaders = [];

    $.getJSON('/api.php/batches', function (res) {
        const $batchSelect = $('#enrolleeBatch');
        (res.records || res.data || []).forEach(function (b) {
            $batchSelect.append(`<option value="${escapeHtml(b.batch_id)}">${escapeHtml(b.batch_name)}</option>`);
        });
    });

    $.getJSON('/api.php/network-leaders', function (res) {
        cachedNetworkLeaders = res.records || res.data || [];
        const $filterSelect = $('#memberNetworkLeader');
        if ($filterSelect.length && cachedNetworkLeaders.length) {
            $filterSelect.find('option:not(:first)').remove();
            cachedNetworkLeaders.forEach(function (l) {
                const name = l.full_name || `${l.first_name || ''} ${l.last_name || ''}`.trim();
                if (name) {
                    $filterSelect.append(`<option value="${escapeHtml(name)}">${escapeHtml(name)}</option>`);
                }
            });
        }
    });

    // ==========================================
    // 3. UPCOMING EVENTS (CREATE / EDIT / DELETE)
    // ==========================================
    const $eventEditor = $('#eventEditor');
    const $eventForm = $('#eventForm');
    let cachedEvents = [];

    function resetEventForm() {
        $eventForm[0].reset();
        $('#eventId').val(0);
        $('#edate').val(selectedDate);
        $('#eventPanelTitle').text('Upcoming Events');
        $('#eventSubmitBtn').text('Add Event');
        $('#cancelEventEdit').prop('hidden', true);
        $eventEditor.removeClass('open');
    }

    $('#toggleEventForm').on('click', function () {
        if (Number($('#eventId').val()) > 0) {
            resetEventForm();
            $eventEditor.addClass('open');
            return;
        }
        $eventEditor.toggleClass('open');
    });

    $('#cancelEventEdit').on('click', resetEventForm);

    function loadEvents() {
        $.getJSON('/api.php/events', function (res) {
            cachedEvents = res.events || res.data || [];
            const today = new Date().toISOString().slice(0, 10);

            const upcomingEvents = cachedEvents
                .filter(e => (e.event_date || e.date || '') >= today)
                .sort((a, b) => {
                    const da = (a.event_date || a.date) + (a.event_time || a.time || '');
                    const db = (b.event_date || b.date) + (b.event_time || b.time || '');
                    return da.localeCompare(db);
                });
            
            renderSelectedDateEvents();
            markCalendarEvents(cachedEvents);
            $('#statUpcomingEvents').text(upcomingEvents.length);
            $('#folderEventsCount').text(upcomingEvents.length);

            const $list = $('#eventListModern').empty();
            const $empty = $('#eventsEmptyNote');

            if (!upcomingEvents.length) {
                $list.prop('hidden', true);
                $empty.prop('hidden', false);
                return;
            }

            $empty.prop('hidden', true);
            $list.prop('hidden', false);

            upcomingEvents.forEach(function (e) {
                const eventId = e.event_id || e.id;
                const dateStr = e.event_date || e.date;
                const title = e.event_title || e.title;
                const timeStr = e.event_time || e.time || '';
                const place = e.location || e.place || '';
                const d = new Date(dateStr + 'T00:00:00');
                const monthShort = isNaN(d) ? '' : d.toLocaleDateString('en-US', { month: 'short' });
                const dayNum = isNaN(d) ? '' : d.getDate();

                $list.append(`
                    <article class="event-row">
                        <div class="event-date"><small>${escapeHtml(monthShort)}</small><b>${escapeHtml(dayNum)}</b></div>
                        <div class="event-name">
                            <strong>${escapeHtml(title)}</strong>
                            <span>${escapeHtml(formatTime12h(timeStr))} · ${escapeHtml(place)}</span>
                        </div>
                        <div class="event-actions">
                            <button type="button" class="text-button js-edit-event" data-id="${escapeHtml(eventId)}">Edit</button>
                            <button type="button" class="text-button js-delete-event" data-id="${escapeHtml(eventId)}">Delete</button>
                        </div>
                    </article>
                `);
            });
        }).fail(function () {
            $('#eventListModern').prop('hidden', true);
            $('#eventsEmptyNote').prop('hidden', false);
        });
    }

    $('#eventListModern').on('click', '.js-edit-event', function () {
        const eventId = Number($(this).data('id'));
        const ev = cachedEvents.find(item => Number(item.event_id || item.id) === eventId);
        if (!ev) return;

        $('#eventId').val(eventId);
        $('#title').val(ev.event_title || ev.title || '');
        $('#edate').val(ev.event_date || ev.date || selectedDate);
        $('#etime').val(String(ev.event_time || ev.time || '09:00').slice(0, 5));
        $('#place').val(ev.location || ev.place || '');

        $('#eventPanelTitle').text('Edit Event');
        $('#eventSubmitBtn').text('Update Event');
        $('#cancelEventEdit').prop('hidden', false);
        $eventEditor.addClass('open');
        $eventEditor[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });

    $eventForm.on('submit', function (e) {
        e.preventDefault();
        const eventId = Number($('#eventId').val() || 0);
        const url = eventId > 0 ? '/api.php/events/update' : '/api.php/events/create';

        $.ajax({
            url: url,
            type: 'POST',
            dataType: 'json',
            data: $eventForm.serialize(),
            success: function (res) {
                if (window.showAppModal) window.showAppModal(eventId > 0 ? 'Event updated' : 'Event added', 'Success');
                else alert(res.message || (eventId > 0 ? 'Event updated' : 'Event added'));
                resetEventForm();
                loadEvents();
            },
            error: function (xhr) {
                const res = xhr.responseJSON;
                const message = res && res.message ? res.message : 'Unable to save event.';
                if (window.showAppModal) window.showAppModal(message, 'Unable to save event');
                else alert(message);
            }
        });
    });

    $('#eventListModern').on('click', '.js-delete-event', function () {
        if (!confirm('Delete this event?')) return;
        const eventId = $(this).data('id');
        $.ajax({
            url: '/api.php/events/delete',
            type: 'POST',
            dataType: 'json',
            data: { event_id: eventId },
            success: function (res) {
                alert(res.message || 'Event deleted.');
                loadEvents();
            },
            error: function (xhr) {
                const res = xhr.responseJSON;
                alert(res && res.message ? res.message : 'Unable to delete event.');
            }
        });
    });

    // ==========================================
    // 4. PENDING REGISTRATIONS
    // ==========================================
    function loadPendingRegistrations() {
        $.ajax({
            url: '/api.php/members/pending',
            type: 'GET',
            dataType: 'json',
            cache: false
        }).done(function (res) {
            const rows = res.records || [];
            const count = rows.length;

            $('#folderPendingCount').text(count);
            $('#pendingBadgeCount').text(`${count} awaiting review`);

            const $tbody = $('#pendingTbody').empty();

            if (count === 0) {
                $('#pendingTableWrap').prop('hidden', true);
                $('#pendingEmptyNote').prop('hidden', false);
                return;
            }

            $('#pendingTableWrap').prop('hidden', false);
            $('#pendingEmptyNote').prop('hidden', true);

            rows.forEach(function (m) {
                const id = m.member_id || m.id;
                const firstName = m.first_name || m.firstname || '';
                const lastName = m.last_name || m.surname || '';
                const submitted = m.registered_at || (m.created_at ? m.created_at.split(' ')[0] : '');
                const messengerCell = m.messenger
                    ? `<a href="${escapeHtml(m.messenger)}" target="_blank" rel="noopener">Link</a>`
                    : '—';

                const $tr = $('<tr>').append(
                    $('<td>').text(firstName),
                    $('<td>').text(m.middle_name || ''),
                    $('<td>').text(lastName),
                    $('<td>').text(m.birthday || ''),
                    $('<td>').text(m.cell_leader || ''),
                    $('<td>').text(m.network_leader || ''),
                    $('<td>').text(m.community || ''),
                    $('<td>').text(m.phone || ''),
                    $('<td>').html(messengerCell),
                    $('<td>').text(m.email || ''),
                    $('<td>').text(submitted),
                    $('<td>').append(
                        $('<button type="button" class="btn small">Approve</button>').on('click', function () {
                            reviewPendingMember(id, 'approve');
                        }),
                        ' ',
                        $('<button type="button" class="btn danger small">Reject</button>').on('click', function () {
                            reviewPendingMember(id, 'reject');
                        })
                    )
                );
                $tbody.append($tr);
            });
        });
    }

    function reviewPendingMember(memberId, action) {
        $.ajax({
            url: `/api.php/members/${action}`,
            method: 'POST',
            contentType: 'application/json',
            dataType: 'json',
            data: JSON.stringify({ member_id: memberId })
        }).done(function (res) {
            if (res.success) {
                loadPendingRegistrations();
                loadMemberResults(1);
                if (action === 'approve') {
                    if (window.showAppModal) window.showAppModal('Student approved.', 'Success');
                    else alert('Student approved.');
                }
            }
        }).fail(function (xhr) {
            const res = xhr.responseJSON;
            const message = res && res.message ? res.message : 'Unable to review this registration.';
            if (window.showAppModal) window.showAppModal(message, 'Unable to review registration');
            else alert(message);
        });
    }

    loadEvents();
    loadPendingRegistrations();

    // ==========================================
    // 5. MEMBER DIRECTORY & EDIT MEMBER FOLDER
    // ==========================================
    const $searchPanel = $('#recent');
    const $searchInput = $('#memberSearch');
    const $resultsBody = $('#memberSearchResults');
    let currentPage = 1;
    let searchTimer = null;
    let requestController = null;
    let latestRequest = 0;
    let lastMemberRecords = [];

    function highlightText(element, value, query) {
        const text = String(value || '');
        const keywords = normalized(query).split(' ').filter(Boolean);
        element.replaceChildren();
        if (!keywords.length) {
            element.textContent = text;
            return;
        }
        const haystack = text.toLocaleLowerCase();
        let position = 0;
        while (position < text.length) {
            let matchAt = -1;
            let matchedKeyword = '';
            keywords.forEach(function (keyword) {
                const found = haystack.indexOf(keyword.toLocaleLowerCase(), position);
                if (found !== -1 && (matchAt === -1 || found < matchAt)) {
                    matchAt = found;
                    matchedKeyword = keyword;
                }
            });
            if (matchAt === -1) break;
            element.appendChild(document.createTextNode(text.slice(position, matchAt)));
            const mark = document.createElement('mark');
            mark.textContent = text.slice(matchAt, matchAt + matchedKeyword.length);
            element.appendChild(mark);
            position = matchAt + matchedKeyword.length;
        }
        element.appendChild(document.createTextNode(text.slice(position)));
    }

    function renderMemberResults(payload, query) {
        const tbody = $resultsBody[0];
        tbody.replaceChildren();
        const records = payload.records || [];
        lastMemberRecords = records;

        if (!records.length) {
            tbody.innerHTML = '<tr><td colspan="11" class="empty-note">No Results Found</td></tr>';
        } else {
            records.forEach(function (member) {
                const row = document.createElement('tr');
                const columns = [
                    member.firstname, member.middle_name, member.surname, displayDate(member.birthday),
                    member.cell_leader, member.network_leader, member.community, member.phone,
                    member.email, member.messenger
                ];
                columns.forEach(function (value, index) {
                    const cell = document.createElement('td');
                    if (index === 9 && value && /^https?:\/\//i.test(value)) {
                        const link = document.createElement('a');
                        link.href = value;
                        link.target = '_blank';
                        link.rel = 'noopener noreferrer';
                        highlightText(link, value, query);
                        cell.appendChild(link);
                    } else if (index === 8 && value) {
                        const emailLink = document.createElement('a');
                        emailLink.href = 'mailto:' + value;
                        highlightText(emailLink, value, query);
                        cell.appendChild(emailLink);
                    } else {
                        highlightText(cell, value, query);
                    }
                    row.appendChild(cell);
                });
                const actionCell = document.createElement('td');
                actionCell.innerHTML = `<button type="button" class="btn ghost small js-edit-member" data-id="${member.id}">Edit</button>`;
                row.appendChild(actionCell);
                tbody.appendChild(row);
            });
        }

        const total = payload.total || 0;
        const page = payload.page || 1;
        const pages = payload.pages || 1;
        $('#statRegisteredMembers').text(total);
        $('#folderMembersCount').text(total);
        $('#memberResultCount').text(`Showing ${records.length} of ${total} matching approved members`);
        $('#memberPageInfo').text(`Page ${page} of ${pages}`);
        $('#memberPrevious').prop('disabled', page <= 1);
        $('#memberNext').prop('disabled', page >= pages);
    }

    async function loadMemberResults(page) {
        if (!$searchPanel.length || !$searchInput.length || !$resultsBody.length) return;
        currentPage = Math.max(1, page || 1);
        if (requestController) requestController.abort();
        requestController = new AbortController();
        const requestId = ++latestRequest;
        const query = normalized($searchInput.val());

        const params = new URLSearchParams({
            q: query,
            community: $('#memberCommunity').val(),
            cell_leader: $('#memberCellLeader').val(),
            network_leader: $('#memberNetworkLeader').val(),
            birthday: $('#memberBirthday').val(),
            gender: $('#memberGender').val(),
            sort: $('#memberSort').val(),
            direction: $('#memberOrder').val(),
            per_page: $('#memberPerPage').val(),
            page: String(currentPage)
        });

        $('#memberResultCount').text('Searching approved members...');
        try {
            const response = await fetch('/api.php/members?' + params.toString(), {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                signal: requestController.signal
            });
            if (!response.ok) {
                renderMemberResults({ records: [], total: 0, page: 1, pages: 1 }, query);
                return;
            }
            const payload = await response.json();
            if (requestId === latestRequest) renderMemberResults(payload, query);
        } catch (error) {
            if (error.name === 'AbortError' || requestId !== latestRequest) return;
            renderMemberResults({ records: [], total: 0, page: 1, pages: 1 }, query);
        }
    }

    if ($searchPanel.length) {
        const filterIds = ['memberCommunity', 'memberCellLeader', 'memberNetworkLeader', 'memberBirthday', 'memberGender', 'memberSort', 'memberOrder', 'memberPerPage'];
        $searchInput.on('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => loadMemberResults(1), 180);
        });
        filterIds.forEach(id => $('#' + id).on('change', () => loadMemberResults(1)));

        $('#clearMemberSearch').on('click', function () {
            $searchInput.val('').focus();
            loadMemberResults(1);
        });

        $('#resetMemberFilters').on('click', function () {
            filterIds.forEach(function (id) {
                const $el = $('#' + id);
                if (id === 'memberSort') $el.val('registered');
                else if (id === 'memberOrder') $el.val('desc');
                else if (id === 'memberPerPage') $el.val('10');
                else $el.val('');
            });
            loadMemberResults(1);
        });

        $('#memberPrevious').on('click', () => loadMemberResults(currentPage - 1));
        $('#memberNext').on('click', () => loadMemberResults(currentPage + 1));
        $('#printMembers').on('click', () => window.print());
        $('#exportMembers').on('click', function () {
            const table = document.querySelector('.member-directory-table');
            if (!table) return;
            const rows = Array.from(table.querySelectorAll('tr')).map(function (row) {
                return Array.from(row.cells).filter(function (cell) {
                    return !cell.matches('th:last-child, td:last-child');
                }).map(function (cell) {
                    const value = cell.innerText.replace(/\s+/g, ' ').trim();
                    return '"' + value.replace(/"/g, '""') + '"';
                }).join(',');
            }).filter(Boolean);
            const blob = new Blob(['\uFEFF' + rows.join('\r\n')], { type: 'text/csv;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = 'members-' + new Date().toISOString().slice(0, 10) + '.csv';
            document.body.appendChild(link);
            link.click();
            link.remove();
            URL.revokeObjectURL(url);
        });
        loadMemberResults(1);
    }

    $(document).on('click', '.js-edit-member', function () {
        const memberId = Number($(this).data('id'));
        const member = lastMemberRecords.find(m => Number(m.member_id || m.id) === memberId);
        if (!member) return;

        const communities = ['Kid', 'Teen', 'Young Adult', 'Woman', 'Man'];
        const cellLeaders = ['LD 1', 'LD 2', 'LD 3', 'LD 4'];
        const isMale = member.gender === 'M' || member.gender === 'Male';
        const isFemale = member.gender === 'F' || member.gender === 'Female';

        const communityOpts = ['<option value="">Select community</option>']
            .concat(communities.map(c =>
                `<option value="${escapeHtml(c)}" ${member.community === c ? 'selected' : ''}>${escapeHtml(c)}</option>`
            )).join('');

        const cellOpts = ['<option value="">Select cell leader</option>']
            .concat(cellLeaders.map(cl =>
                `<option value="${escapeHtml(cl)}" ${member.cell_leader === cl ? 'selected' : ''}>${escapeHtml(cl)}</option>`
            )).join('');

        const leaderOpts = ['<option value="0">Unassigned</option>']
            .concat(cachedNetworkLeaders.map(l => {
                const id = l.leader_id || l.id;
                const name = l.full_name || `${l.first_name || ''} ${l.last_name || ''}`.trim();
                const isSelected = Number(member.leader_id) === Number(id) || member.network_leader === name;
                return `<option value="${escapeHtml(id)}" ${isSelected ? 'selected' : ''}>${escapeHtml(name)}</option>`;
            })).join('');

        const regDate = String(member.registered_at || '').split(/[T ]/)[0];

        $('#editMemberContainer').html(`
            <form id="editMemberForm" class="member-edit-form">
                <input type="hidden" name="member_id" value="${escapeHtml(memberId)}">
                <input type="hidden" name="registered_at" value="${escapeHtml(regDate)}">
                <div class="row2">
                    <div class="field"><label>First Name</label><input type="text" name="first_name" value="${escapeHtml(member.firstname || '')}" required></div>
                    <div class="field"><label>Middle Name</label><input type="text" name="middle_name" value="${escapeHtml(member.middle_name || '')}"></div>
                </div>
                <div class="row2">
                    <div class="field"><label>Last Name</label><input type="text" name="surname" value="${escapeHtml(member.surname || '')}" required></div>
                    <div class="field"><label>Birthday</label><input type="date" name="birthday" value="${escapeHtml(String(member.birthday || '').split(/[T ]/)[0])}" required></div>
                </div>
                <div class="row2">
                    <div class="field"><label>Gender</label>
                        <select name="gender" required>
                            <option value="M" ${isMale ? 'selected' : ''}>Male</option>
                            <option value="F" ${isFemale ? 'selected' : ''}>Female</option>
                        </select>
                    </div>
                    <div class="field"><label>Community</label><select name="community">${communityOpts}</select></div>
                </div>
                <div class="row2">
                    <div class="field"><label>Cell Leader</label><select name="cell_leader">${cellOpts}</select></div>
                    <div class="field"><label>Network Leader</label><select name="leader_id">${leaderOpts}</select></div>
                </div>
                <div class="row2">
                    <div class="field"><label>Phone Number</label><input type="text" name="phone" maxlength="11" value="${escapeHtml(member.phone || '')}"></div>
                    <div class="field"><label>Email Address</label><input type="email" name="email" value="${escapeHtml(member.email || '')}"></div>
                </div>
                <div class="field"><label>Facebook Messenger</label><input type="url" name="messenger" value="${escapeHtml(member.messenger || '')}"></div>
                <div class="actions">
                    <button type="submit" class="btn">Save Changes</button>
                    <button type="button" class="btn danger" id="deleteMemberBtn" data-id="${escapeHtml(memberId)}">Delete Member</button>
                    <button type="button" class="btn ghost" id="cancelEditMemberBtn">Back to Members</button>
                </div>
            </form>
        `);

        window.history.pushState(null, '', '#edit-member');
        showDashboardFolder('edit-member');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    $(document).on('click', '#cancelEditMemberBtn', function () {
        window.history.pushState(null, '', '#recent');
        showDashboardFolder('recent');
    });

    $(document).on('submit', '#editMemberForm', function (e) {
        e.preventDefault();
        const formData = {};
        $(this).serializeArray().forEach(item => { formData[item.name] = item.value; });

        $.ajax({
            url: '/api.php/members/update',
            method: 'POST',
            contentType: 'application/json',
            dataType: 'json',
            data: JSON.stringify(formData)
        }).done(function (res) {
            if (window.showAppModal) window.showAppModal('Information Updated', 'Success');
            else alert(res.message || 'Information Updated');
            loadMemberResults(currentPage);
            window.history.pushState(null, '', '#recent');
            showDashboardFolder('recent');
        }).fail(function (xhr) {
            const res = xhr.responseJSON;
            alert(res && res.message ? res.message : 'Unable to update member.');
        });
    });

    $(document).on('click', '#deleteMemberBtn', function () {
        if (!confirm('Delete this member permanently?')) return;
        const memberId = Number($(this).data('id'));

        $.ajax({
            url: '/api.php/members/delete',
            method: 'POST',
            contentType: 'application/json',
            dataType: 'json',
            data: JSON.stringify({ member_id: memberId })
        }).done(function (res) {
            alert(res.message || 'Member deleted.');
            loadMemberResults(1);
            window.history.pushState(null, '', '#recent');
            showDashboardFolder('recent');
        }).fail(function (xhr) {
            const res = xhr.responseJSON;
            alert(res && res.message ? res.message : 'Unable to delete member.');
        });
    });

    // ==========================================
    // 6. RECENT ENROLLEES PANEL
    // ==========================================
    const $enrolleePanel = $('#recent-enrollees');
    if ($enrolleePanel.length) {
        let cachedEnrollees = [];

        function renderEnrollees() {
            const query = normalized($('#enrolleeSearch').val()).toLocaleLowerCase();
            const batch = String($('#enrolleeBatch').val() || '');
            const $tbody = $('#enrolleesTbody').empty();

            const filtered = cachedEnrollees.filter(function (item) {
                const fullName = `${item.first_name || ''} ${item.last_name || ''}`.trim().toLocaleLowerCase();
                const matchesName = !query || fullName.includes(query);
                const matchesBatch = !batch || String(item.batch_id) === batch;
                return matchesName && matchesBatch;
            });

            $('#folderEnrolleesCount').text(cachedEnrollees.length);
            $('#enrolleeResultCount').text(`${filtered.length} matching enrollees`);

            if (!filtered.length) {
                $tbody.append('<tr><td colspan="3" class="empty-note">No Leadership Development enrollees match this filter.</td></tr>');
                return;
            }

            filtered.forEach(function (item) {
                const fullName = `${item.first_name || ''} ${item.last_name || ''}`.trim();
                const batchName = item.batch_name || `Batch ${item.batch_id}`;
                const enrolledDate = displayDate(item.enrolled_at);

                $tbody.append(`
                    <tr>
                        <td>${escapeHtml(fullName)}</td>
                        <td><span class="tag">${escapeHtml(batchName)}</span></td>
                        <td>${escapeHtml(enrolledDate)}</td>
                    </tr>
                `);
            });
        }

        function loadRecentEnrollees() {
            $.ajax({
                url: '/api.php/enrollments',
                type: 'GET',
                dataType: 'json',
                cache: false
            }).done(function (res) {
                cachedEnrollees = res.records || res.data || [];
                renderEnrollees();
            });
        }

        $('#enrolleeSearch').on('input', renderEnrollees);
        $('#enrolleeBatch').on('change', renderEnrollees);
        loadRecentEnrollees();
    }

    // ==========================================
    // 7. FEEDBACK PANEL
    // ==========================================
    function loadFeedback() {
        const $tbody = $('#feedbackTbody');
        if (!$tbody.length) return;

        $.ajax({
            url: '/api.php/feedback',
            type: 'GET',
            dataType: 'json',
            cache: false
        }).done(function (res) {
            const rows = res.records || [];
            const totalCount = rows.length;
            const unreadCount = rows.filter(item => !item.is_read).length;

            $('#folderFeedbackCount').text(totalCount);
            $('#feedbackBadgeCount').text(
                unreadCount > 0
                    ? `${unreadCount} unread / ${totalCount} total`
                    : `${totalCount} ${totalCount === 1 ? 'submission' : 'submissions'}`
            );

            $tbody.empty();

            if (totalCount === 0) {
                $('#feedbackTableWrap').prop('hidden', true);
                $('#feedbackEmptyNote').prop('hidden', false);
                return;
            }

            $('#feedbackTableWrap').prop('hidden', false);
            $('#feedbackEmptyNote').prop('hidden', true);

            rows.forEach(function (item) {
                const id = item.feedback_id || item.id;
                const isRead = Boolean(item.is_read);
                const fullName = item.full_name || `${item.first_name || ''} ${item.last_name || ''}`.trim();
                const nameWithEmail = item.email
                    ? `${escapeHtml(fullName)}<br><small><a href="mailto:${escapeHtml(item.email)}">${escapeHtml(item.email)}</a></small>`
                    : escapeHtml(fullName);
                const attachmentCell = item.attachment_path
                    ? `<a href="${escapeHtml(item.attachment_path)}" target="_blank" rel="noopener noreferrer">View</a>`
                    : '—';
                const submittedDate = item.submitted_at
                    ? displayDate(String(item.submitted_at).split(/[T ]/)[0])
                    : '';

                const $tr = $('<tr>').toggleClass('is-read', isRead).append(
                    $('<td>').text(item.feedback_type || ''),
                    $('<td>').html(nameWithEmail),
                    $('<td>').text(item.section || ''),
                    $('<td>').text(item.message || ''),
                    $('<td>').html(attachmentCell),
                    $('<td>').text(submittedDate),
                    $('<td>').append(
                        $(`<button type="button" class="btn ${isRead ? 'ghost' : ''} small"></button>`)
                            .text(isRead ? 'Done ✓' : 'Mark as Done')
                            .on('click', function () {
                                toggleFeedbackStatus(id, !isRead);
                            }),
                        ' ',
                        $('<button type="button" class="btn danger small">Delete</button>')
                            .on('click', function () {
                                deleteFeedbackEntry(id);
                            })
                    )
                );
                $tbody.append($tr);
            });
        }).fail(function () {
            $('#feedbackTableWrap').prop('hidden', true);
            $('#feedbackEmptyNote').prop('hidden', false);
        });
    }

    function toggleFeedbackStatus(feedbackId, isRead) {
        $.ajax({
            url: '/api.php/feedback/status',
            method: 'POST',
            contentType: 'application/json',
            dataType: 'json',
            data: JSON.stringify({
                feedback_id: feedbackId,
                is_read: isRead
            })
        }).done(function (res) {
            if (res.success) {
                loadFeedback();
            }
        });
    }

    function deleteFeedbackEntry(feedbackId) {
        if (!confirm('Delete this feedback entry?')) return;

        $.ajax({
            url: '/api.php/feedback/delete',
            method: 'POST',
            contentType: 'application/json',
            dataType: 'json',
            data: JSON.stringify({ feedback_id: feedbackId })
        }).done(function (res) {
            if (res.success) {
                loadFeedback();
            }
        });
    }

    loadFeedback();
    $(window).on('feedback:created', function () {
        loadFeedback();
    });

// ==========================================
    // 8. DAILY MINISTRY ATTENDANCE CHECKLIST
    // ==========================================
    function markCalendarEvents(events) {
        const countsByDate = {};
        (events || []).forEach(function (e) {
            const d = e.event_date || e.date;
            if (d) countsByDate[d] = (countsByDate[d] || 0) + 1;
        });

        $('.cal-grid a.cal-cell').each(function () {
            const href = $(this).attr('href') || '';
            const match = href.match(/[?&]d=(\d{4}-\d{2}-\d{2})/);
            if (!match) return;
            const cellDate = match[1];
            const evCount = countsByDate[cellDate] || 0;

            $(this).find('.dot').remove();
            $(this).toggleClass('has-event', evCount > 0);
            if (evCount > 0) {
                $(this).append(`<span class="dot" title="${evCount} event(s)"></span>`);
            }
        });
    }

    function updateSelectedCalendarCount(presentCount) {
        const $selectedCell = $('.cal-grid a.cal-cell.selected');
        if (!$selectedCell.length) return;
        $selectedCell.find('.count').remove();
        if (presentCount > 0) {
            $selectedCell.append(`<span class="count" title="Present">${presentCount}</span>`);
        }
    }

    function renderSelectedDateEvents() {
        const $box = $('#selectedDateEvents');
        if (!$box.length) return;

        const dayEvents = cachedEvents.filter(e => (e.event_date || e.date) === selectedDate);
        if (!dayEvents.length) {
            $box.html('<p class="empty-note">No scheduled events on this date.</p>');
            return;
        }

        const items = dayEvents.map(e => {
            const title = e.event_title || e.title || '';
            const time = formatTime12h(e.event_time || e.time || '');
            const place = e.location || e.place || '';
            return `<div class="tag" style="margin:0 6px 10px 0;display:inline-block;">${escapeHtml(title)} · ${escapeHtml(time)} (${escapeHtml(place)})</div>`;
        }).join('');

        $box.html(items);
    }

    function updateAttendanceCounters() {
        const total = $('#attendanceCheckList input[type="checkbox"]').length;
        const present = $('#attendanceCheckList input[type="checkbox"]:checked').length;
        const rate = total > 0 ? Math.round((present / total) * 100) : 0;

        $('#attendancePresentCount').text(present);
        $('#attendanceTotalCount').text(total);
        $('#statPresentToday').text(present);
        $('#statAttendanceRate').text(`${rate}%`);
        $('#folderPresentCount').text(present);
        updateSelectedCalendarCount(present);
    }

    function loadDailyAttendance() {
        const $list = $('#attendanceCheckList');
        if (!$list.length) return;

        $('#saveAttendanceBtn').hide();

        $.ajax({
            url: '/api.php/attendance',
            type: 'GET',
            dataType: 'json',
            data: { date: selectedDate },
            cache: false
        }).done(function (res) {
            const rows = res.records || [];
            $list.empty();

            if (!rows.length) {
                $('#attendanceEmptyNote').text('No registered members yet.').show();
                $('#saveAttendanceBtn').hide();
                updateAttendanceCounters();
                return;
            }

            $('#attendanceEmptyNote').hide();
            $('#saveAttendanceBtn').show();

            rows.forEach(function (m) {
                const fullName = `${m.last_name}, ${m.first_name}${m.middle_name ? ' ' + m.middle_name : ''}`;
                const meta = [m.community, m.cell_leader].filter(Boolean).join(' · ');
                const checkedAttr = m.is_present ? 'checked' : '';

                $list.append(`
                    <label class="check-item">
                        <input type="checkbox" name="member_ids[]" value="${escapeHtml(m.member_id)}" ${checkedAttr}>
                        <span><strong>${escapeHtml(fullName)}</strong>${meta ? ` <small>(${escapeHtml(meta)})</small>` : ''}</span>
                    </label>
                `);
            });

            updateAttendanceCounters();
            renderSelectedDateEvents();
        }).fail(function (xhr) {
            $('#attendanceEmptyNote').text(`Unable to load attendance (${xhr.status}).`).show();
            $('#saveAttendanceBtn').hide();
        });
    }

    $(document).on('change', '#attendanceCheckList input[type="checkbox"]', updateAttendanceCounters);

    $('#attendanceChecklistForm').on('submit', function (e) {
        e.preventDefault();
        const memberIds = $('#attendanceCheckList input[type="checkbox"]:checked')
            .map(function () { return Number($(this).val()); })
            .get();

        $.ajax({
            url: '/api.php/attendance/save',
            method: 'POST',
            contentType: 'application/json',
            dataType: 'json',
            data: JSON.stringify({
                date: selectedDate,
                member_ids: memberIds
            }),
            success: function (res) {
                alert(res.message || 'Attendance saved.');
                updateAttendanceCounters();
            },
            error: function (xhr) {
                const res = xhr.responseJSON;
                alert(res && res.message ? res.message : 'Unable to save attendance.');
            }
        });
    });

    loadDailyAttendance();
});