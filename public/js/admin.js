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
        const parts = value.split('-');
        return parts.length === 3 ? `${parts[1]}/${parts[2]}/${parts[0]}` : value;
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

    // 1. Dashboard Folder Switching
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

    // 2. Load Batches into Recent Enrollees Filter (Backend Endpoint Ready)
    $.getJSON('/api.php/batches', function (res) {
        const $batchSelect = $('#enrolleeBatch');
        (res.data || []).forEach(function (b) {
            $batchSelect.append(`<option value="${b.batch_id}">${escapeHtml(b.batch_name)}</option>`);
        });
    });

    // 3. Events Panel (Connected to Backend /events)
    const $eventEditor = $('#eventEditor');
    const $eventForm = $('#eventForm');

    $('#toggleEventForm').on('click', function () {
        $eventEditor.toggleClass('open');
    });

    $('#cancelEventEdit').on('click', function () {
        $eventForm[0].reset();
        $('#eventId').val(0);
        $('#edate').val(selectedDate);
        $('#eventPanelTitle').text('Upcoming Events');
        $('#eventSubmitBtn').text('Add Event');
        $(this).prop('hidden', true);
        $eventEditor.removeClass('open');
    });

    function loadEvents() {
        $.getJSON('/api.php/events', function (res) {
            const events = res.events || res.data || [];
            const today = new Date().toISOString().slice(0, 10);

            const upcomingCount = events.filter(e => (e.event_date || e.date) >= today).length;
            $('#statUpcomingEvents').text(upcomingCount);
            $('#folderEventsCount').text(upcomingCount);

            const monthEvents = events
            .filter(e => (e.event_date || e.date || '') >= today)
            .sort((a, b) => {
                const da = (a.event_date || a.date) + (a.event_time || a.time || '');
                const db = (b.event_date || b.date) + (b.event_time || b.time || '');
                return da.localeCompare(db);
            });

            const $list = $('#eventListModern').empty();
            const $empty = $('#eventsEmptyNote');

            if (!monthEvents.length) {
                $list.prop('hidden', true);
                $empty.prop('hidden', false);
                return;
            }

            $empty.prop('hidden', true);
            $list.prop('hidden', false);

            monthEvents.forEach(function (e) {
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
                            <button type="button" class="text-button js-delete-event" data-id="${eventId}">Delete</button>
                        </div>
                    </article>
                `);
            });
        }).fail(function () {
            $('#eventListModern').prop('hidden', true);
            $('#eventsEmptyNote').prop('hidden', false);
        });
    }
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
                    ? `<a href="${$('<div>').text(m.messenger).html()}" target="_blank" rel="noopener">Link</a>`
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
                }
            });
        }

    $eventForm.on('submit', function (e) {
        e.preventDefault();
        $.ajax({
            url: '/api.php/events/create',
            type: 'POST',
            dataType: 'json',
            data: $eventForm.serialize(),
            success: function (res) {
                alert(res.message || 'Event saved.');
                $eventForm[0].reset();
                $('#edate').val(selectedDate);
                $eventEditor.removeClass('open');
                loadEvents();
            },
            error: function (xhr) {
                const res = xhr.responseJSON;
                alert(res && res.message ? res.message : 'Unable to save event.');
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
                alert(res && res.message ? res.message : 'Delete endpoint not wired yet.');
            }
        });
    });

    loadEvents();
    loadPendingRegistrations();

    // 4. Member Directory Search & Pagination (Ready for /index.php/members)
    const $searchPanel = $('#recent');
    const $searchInput = $('#memberSearch');
    const $resultsBody = $('#memberSearchResults');
    let currentPage = 1;
    let searchTimer = null;
    let requestController = null;
    let latestRequest = 0;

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
        loadMemberResults(1);
    }

    // 5. Recent Enrollees Filter (Ready for /index.php/enrollments)
    const $enrolleePanel = $('#recent-enrollees');
    if ($enrolleePanel.length) {
        function filterEnrollees() {
            const query = normalized($('#enrolleeSearch').val()).toLocaleLowerCase();
            const batch = $('#enrolleeBatch').val();
            const $rows = $enrolleePanel.find('.member-row');
            let visible = 0;

            $rows.each(function () {
                const $row = $(this);
                const matches = (!query || ($row.data('name') || '').includes(query)) &&
                    (!batch || String($row.data('batch')) === batch);
                $row.prop('hidden', !matches);
                if (matches) visible++;
            });

            $('#enrolleeResultCount').text(`${visible} matching enrollees`);
        }

        $('#enrolleeSearch').on('input', filterEnrollees);
        $('#enrolleeBatch').on('change', filterEnrollees);
    
    }
    // 6. Feedback Panel (Connected to /api.php/feedback)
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
});