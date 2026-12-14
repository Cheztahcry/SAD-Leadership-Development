(function () {
  function escapeHtml(str) {
    var div = document.createElement('div');
    div.textContent = str == null ? '' : String(str);
    return div.innerHTML;
  }

  function formatLongDate(dateStr) {
    if (!dateStr) return '—';
    var clean = String(dateStr).split(/[T ]/)[0];
    var parts = clean.split('-');
    if (parts.length !== 3) return clean;
    var dateObj = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
    return dateObj.toLocaleDateString('en-US', {
      month: 'short',
      day: 'numeric',
      year: 'numeric'
    });
  }

  function shortBatchLabel(batchName, batchId) {
    if (!batchName) return 'Batch ' + batchId;
    var match = String(batchName).match(/^(Batch\s*\d+)/i);
    return match ? match[1] : batchName;
  }

  var isAdminView = Boolean(document.getElementById('enroll-student-form'));
  var allEnrollments = [];
  var allMembers = [];

  // Map student full name -> latest enrollment so member rows show "Currently Batch X"
  function buildEnrollmentLookup() {
    var map = {};
    allEnrollments.forEach(function (item) {
      var key = ((item.first_name || '') + ' ' + (item.last_name || '')).trim().toLocaleLowerCase();
      if (key && !map[key]) {
        map[key] = item;
      }
    });
    return map;
  }

  // 1. Register of Students for Leadership Development (/api.php/enrollments)
  var studentSearch = document.getElementById('student-search');
  var batchFilter = document.getElementById('batch-filter');
  var studentFilterForm = document.getElementById('student-register-filter');
  var studentRegisterTbody = document.getElementById('studentRegisterTbody');
  var studentRegisterCount = document.getElementById('studentRegisterCount');
  var folderStudentCount = document.getElementById('folderStudentCount');

  function renderStudentRegister() {
    if (!studentRegisterTbody) return;
    var query = studentSearch ? studentSearch.value.trim().toLocaleLowerCase() : '';
    var selectedBatch = batchFilter ? String(batchFilter.value) : '0';

    var filtered = allEnrollments.filter(function (row) {
      var fullName = ((row.first_name || '') + ' ' + (row.last_name || '')).trim().toLocaleLowerCase();
      var batchName = (row.batch_name || '').toLocaleLowerCase();
      var matchesText = !query || fullName.includes(query) || batchName.includes(query);
      var matchesBatch = selectedBatch === '0' || selectedBatch === '' || String(row.batch_id) === selectedBatch;
      return matchesText && matchesBatch;
    });

    if (studentRegisterCount) {
      studentRegisterCount.textContent = filtered.length + ' enrolled';
    }
    if (folderStudentCount) {
      folderStudentCount.textContent = allEnrollments.length + (allEnrollments.length === 1 ? ' student' : ' students');
    }

    if (!filtered.length) {
      studentRegisterTbody.innerHTML =
        '<tr id="student-search-empty"><td colspan="' + (isAdminView ? '4' : '2') + '" class="empty-note">No Leadership Development students match this search.</td></tr>';
      return;
    }

    studentRegisterTbody.innerHTML = filtered.map(function (row) {
      var fullName = escapeHtml(((row.first_name || '') + ' ' + (row.last_name || '')).trim());
      var badgeText = escapeHtml(shortBatchLabel(row.batch_name, row.batch_id));
      var batchPill = '<span class="tag batch-tag" title="' + escapeHtml(row.batch_name || '') + '">' + badgeText + '</span>';

      if (!isAdminView) {
        return '<tr><td>' + fullName + '</td><td>' + batchPill + '</td></tr>';
      }

      var enrolledDate = escapeHtml(formatLongDate(row.enrolled_at));
      var completed = Number(row.lessons_completed || 0);
      var lessonPill = '<span class="tag new">' + completed + ' / 10</span>';

      return (
        '<tr>' +
          '<td>' + fullName + '</td>' +
          '<td>' + batchPill + '</td>' +
          '<td>' + enrolledDate + '</td>' +
          '<td>' + lessonPill + '</td>' +
        '</tr>'
      );
    }).join('');
  }

  // 2. Scheduled Class Sessions (/api.php/class-sessions)
  var sessionSearch = document.getElementById('session-search');
  var sessionClear = document.getElementById('sessionSearchClear');
  var sessionFilterForm = document.getElementById('session-filter-form');
  var scheduledSessionsTbody = document.getElementById('scheduledSessionsTbody');
  var sessionResultCount = document.getElementById('session-result-count');
  var folderSessionCount = document.getElementById('folderSessionCount');
  var allSessions = [];

  function renderScheduledSessions() {
    if (!scheduledSessionsTbody) return;
    var query = sessionSearch ? sessionSearch.value.trim().toLocaleLowerCase() : '';
    if (sessionClear) sessionClear.hidden = query === '';

    var filtered = allSessions.filter(function (s) {
      var haystack = [
        s.lesson_no,
        s.lesson_title,
        s.teacher_name,
        s.teacher_first_name,
        s.teacher_last_name,
        s.batch_name,
        s.delivery_mode,
        s.room_type
      ].join(' ').toLocaleLowerCase();
      return !query || haystack.includes(query);
    });

    if (sessionResultCount) {
      sessionResultCount.textContent = filtered.length + (filtered.length === 1 ? ' session' : ' sessions');
    }
    if (folderSessionCount) {
      folderSessionCount.textContent = allSessions.length + (allSessions.length === 1 ? ' session' : ' sessions');
    }

    if (!filtered.length) {
      scheduledSessionsTbody.innerHTML =
        '<tr id="session-search-empty"><td colspan="6" class="empty-note">No class sessions have been scheduled yet.</td></tr>';
      return;
    }

    scheduledSessionsTbody.innerHTML = filtered.map(function (s) {
      var lessonLabel = s.lesson_no
        ? 'Lesson ' + escapeHtml(s.lesson_no) + (s.lesson_title ? ': ' + escapeHtml(s.lesson_title) : '')
        : escapeHtml(s.lesson_title || '—');
      var teacherLabel = escapeHtml(
        s.teacher_name || ((s.teacher_first_name || '') + ' ' + (s.teacher_last_name || '')).trim() || '—'
      );
      var batchLabel = escapeHtml(s.batch_name || '—');
      var dateLabel = escapeHtml(formatLongDate(s.class_date));
      var modeLabel = escapeHtml(s.delivery_mode || '—');
      var roomLabel = escapeHtml(s.room_type || '—');

      return (
        '<tr>' +
          '<td>' + lessonLabel + '</td>' +
          '<td>' + teacherLabel + '</td>' +
          '<td>' + batchLabel + '</td>' +
          '<td>' + dateLabel + '</td>' +
          '<td>' + modeLabel + '</td>' +
          '<td>' + roomLabel + '</td>' +
        '</tr>'
      );
    }).join('');
  }

  // 3. Admin Enrollment Form (/api.php/members, /api.php/batches, /api.php/enrollments/create)
  var enrollForm = document.getElementById('enroll-student-form');
  var renderMemberChecklist = function () {};

  if (enrollForm) {
    var batchSelect = document.getElementById('batch-id');
    var enrollButton = document.getElementById('enroll-student-submit');
    var memberSearch = document.getElementById('member-list-search');
    var memberList = document.getElementById('enrollment-member-list');
    var selectVisible = document.getElementById('select-visible-members');
    var selectedCount = document.getElementById('selected-member-count');
    var registeredMemberCount = document.getElementById('registeredMemberCount');
    var noMembersHint = document.getElementById('noMembersHint');

    function getMemberRows() {
      return Array.prototype.slice.call(memberList.querySelectorAll('.enrollment-member-row'));
    }

    function updateEnrollmentControls() {
      var memberRows = getMemberRows();
      var selected = memberList.querySelectorAll('input[name="member_ids[]"]:checked').length;
      var visibleRows = memberRows.filter(function (row) { return !row.hidden; });
      var checkedVisible = visibleRows.filter(function (row) { return row.querySelector('input').checked; }).length;
      selectedCount.textContent = selected + (selected === 1 ? ' user selected' : ' users selected');
      selectVisible.checked = visibleRows.length > 0 && checkedVisible === visibleRows.length;
      selectVisible.indeterminate = checkedVisible > 0 && checkedVisible < visibleRows.length;
      enrollButton.disabled = selected === 0 || batchSelect.value === '';
    }

    renderMemberChecklist = function () {
      var checkedIds = {};
      memberList.querySelectorAll('input[name="member_ids[]"]:checked').forEach(function (cb) {
        checkedIds[String(cb.value)] = true;
      });

      if (registeredMemberCount) {
        registeredMemberCount.textContent = allMembers.length + ' registered ' + (allMembers.length === 1 ? 'user' : 'users');
      }
      if (noMembersHint) {
        noMembersHint.hidden = allMembers.length > 0;
      }

      if (!allMembers.length) {
        memberList.innerHTML = '<p class="empty-note" id="enrollmentMembersEmpty">No registered members are available.</p>';
        updateEnrollmentControls();
        return;
      }

      var enrollmentMap = buildEnrollmentLookup();
      var currentQuery = memberSearch ? memberSearch.value.trim().toLocaleLowerCase() : '';

      memberList.innerHTML = allMembers.map(function (m) {
        var id = String(m.member_id || m.id);
        var first = m.firstname || m.first_name || '';
        var last = m.surname || m.last_name || '';
        var displayName = [first, m.middle_name, last].filter(Boolean).join(' ');
        var lookupKey = (first + ' ' + last).trim().toLocaleLowerCase();
        var existing = enrollmentMap[lookupKey];

        var statusBadge = existing
          ? '<span class="tag is-enrolled">Currently ' + escapeHtml(shortBatchLabel(existing.batch_name, existing.batch_id)) + '</span>'
          : '<span class="tag not-enrolled">Not enrolled</span>';

        var isHidden = currentQuery && !displayName.toLocaleLowerCase().includes(currentQuery);
        var isChecked = Boolean(checkedIds[id]);

        return (
          '<label class="enrollment-member-row" data-member-name="' + escapeHtml(displayName) + '"' + (isHidden ? ' hidden' : '') + '>' +
            '<span class="enrollment-member-main">' +
              '<input type="checkbox" name="member_ids[]" value="' + escapeHtml(id) + '"' + (isChecked ? ' checked' : '') + '>' +
              '<strong>' + escapeHtml(displayName) + '</strong>' +
            '</span>' +
            statusBadge +
          '</label>'
        );
      }).join('');

      updateEnrollmentControls();
    };

    async function loadApprovedMembersForEnrollment() {
      try {
        var res = await fetch('/api.php/members?per_page=200&sort=name&direction=asc', {
          headers: { Accept: 'application/json' },
          cache: 'no-store'
        });
        if (!res.ok) return;
        var payload = await res.json();
        allMembers = payload.records || [];
        renderMemberChecklist();
      } catch (err) {
        console.error('Failed to load approved members:', err);
      }
    }

    async function loadBatches() {
      try {
        var res = await fetch('/api.php/batches', { headers: { Accept: 'application/json' }, cache: 'no-store' });
        if (!res.ok) return;
        var payload = await res.json();
        var batches = payload.data || [];

        batchSelect.innerHTML = '<option value="">Choose a batch</option>';
        batches.forEach(function (b) {
          if (b.is_enrollment_open) {
            var opt = document.createElement('option');
            opt.value = b.batch_id;
            opt.textContent = b.batch_name + ' (Level ' + b.ld_level_no + ')';
            batchSelect.appendChild(opt);
          }
        });

        if (batchFilter) {
          batchFilter.innerHTML = '<option value="0">All batches</option>';
          batches.forEach(function (b) {
            var opt = document.createElement('option');
            opt.value = b.batch_id;
            opt.textContent = b.batch_name;
            batchFilter.appendChild(opt);
          });
        }

        updateEnrollmentControls();
      } catch (err) {
        console.error('Failed to load batches:', err);
      }
    }

    memberSearch.addEventListener('input', function () {
      var query = memberSearch.value.trim().toLocaleLowerCase();
      getMemberRows().forEach(function (row) {
        row.hidden = !row.dataset.memberName.toLocaleLowerCase().includes(query);
      });
      updateEnrollmentControls();
    });

    memberList.addEventListener('change', updateEnrollmentControls);
    batchSelect.addEventListener('change', updateEnrollmentControls);

    selectVisible.addEventListener('change', function () {
      getMemberRows().forEach(function (row) {
        if (!row.hidden) row.querySelector('input').checked = selectVisible.checked;
      });
      updateEnrollmentControls();
    });

    enrollForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      var checkedBoxes = Array.prototype.slice.call(
        memberList.querySelectorAll('input[name="member_ids[]"]:checked')
      );
      var memberIds = checkedBoxes.map(function (cb) { return Number(cb.value); });
      var batchId = Number(batchSelect.value);

      if (!memberIds.length || !batchId) return;

      enrollButton.disabled = true;
      enrollButton.textContent = 'Assigning...';

      try {
        var res = await fetch('/api.php/enrollments/create', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
          body: JSON.stringify({ batch_id: batchId, member_ids: memberIds })
        });
        var result = await res.json();
        if (!res.ok || !result.success) {
          throw new Error(result.message || 'Unable to enroll selected students.');
        }

        alert(result.message || 'Students enrolled successfully.');
        memberList.querySelectorAll('input[name="member_ids[]"]:checked').forEach(function (cb) {
          cb.checked = false;
        });
        selectVisible.checked = false;
        selectVisible.indeterminate = false;
        await loadEnrollments();
      } catch (err) {
        alert(err.message || 'Unable to enroll selected students.');
      } finally {
        enrollButton.textContent = 'Assign Batch';
        updateEnrollmentControls();
      }
    });

    loadApprovedMembersForEnrollment();
    loadBatches();
  }

  async function loadEnrollments() {
    try {
      var res = await fetch('/api.php/enrollments', { headers: { Accept: 'application/json' }, cache: 'no-store' });
      if (!res.ok) return;
      var payload = await res.json();
      allEnrollments = payload.records || payload.data || [];
      renderStudentRegister();
      renderMemberChecklist();
    } catch (err) {
      console.error('Failed to load enrollments:', err);
    }
  }

  async function loadScheduledSessions() {
    try {
      var res = await fetch('/api.php/class-sessions', { headers: { Accept: 'application/json' }, cache: 'no-store' });
      if (!res.ok) return;
      var payload = await res.json();
      allSessions = payload.records || payload.data || [];
      renderScheduledSessions();
    } catch (err) {
      console.error('Failed to load class sessions:', err);
    }
  }

  if (studentSearch) studentSearch.addEventListener('input', renderStudentRegister);
  if (batchFilter) batchFilter.addEventListener('change', renderStudentRegister);
  if (studentFilterForm) {
    studentFilterForm.addEventListener('submit', function (e) {
      e.preventDefault();
      renderStudentRegister();
    });
  }

  if (sessionSearch) sessionSearch.addEventListener('input', renderScheduledSessions);
  if (sessionClear) {
    sessionClear.addEventListener('click', function () {
      sessionSearch.value = '';
      renderScheduledSessions();
    });
  }
  if (sessionFilterForm) {
    sessionFilterForm.addEventListener('submit', function (e) {
      e.preventDefault();
      renderScheduledSessions();
    });
  }

  loadEnrollments();
  loadScheduledSessions();

  // 4. Folder Switching
  var folderNav = document.querySelector('.ld-folders');
  if (!folderNav) return;

  var folderHome = document.getElementById('leadership-folders');
  var folderToolbar = document.getElementById('leadershipFolderToolbar');
  var activeFolderName = document.getElementById('activeLeadershipFolderName');
  var adminGrid = document.querySelector('.admin-grid');
  var contentIds = ['enroll-student', 'class-session-management', 'student-register', 'scheduled-sessions'];
  var contents = contentIds.map(function (id) {
    return document.getElementById(id);
  }).filter(Boolean);
  document.body.classList.add('ld-folder-mode');

  function showFolder(folderId, smooth) {
    if (!folderId || folderId === 'leadership-folders') {
      contents.forEach(function (section) {
        section.hidden = true;
        section.classList.remove('is-open');
      });
      folderNav.querySelectorAll('.ld-folder').forEach(function (item) { item.classList.remove('active'); });
      if (folderHome) folderHome.hidden = false;
      if (folderToolbar) folderToolbar.hidden = true;
      if (adminGrid) adminGrid.hidden = true;
      if (smooth && folderHome) folderHome.scrollIntoView({ behavior: 'smooth', block: 'start' });
      return;
    }

    var target = document.getElementById(folderId);
    var activeLink = Array.prototype.find.call(folderNav.querySelectorAll('.ld-folder'), function (item) {
      return item.hash === '#' + folderId;
    });
    if (!target || !activeLink) {
      showFolder('leadership-folders', smooth);
      return;
    }
    contents.forEach(function (section) {
      section.hidden = true;
      section.classList.remove('is-open');
    });
    folderNav.querySelectorAll('.ld-folder').forEach(function (item) {
      item.classList.remove('active');
    });
    if (folderHome) folderHome.hidden = true;
    if (folderToolbar) folderToolbar.hidden = false;
    if (activeFolderName) activeFolderName.textContent = target.dataset.folderName || activeLink.textContent.trim();
    if (adminGrid) {
      var isAdminTarget = target.closest('.admin-grid') === adminGrid;
      adminGrid.hidden = !isAdminTarget;
      if (isAdminTarget) {
        adminGrid.querySelectorAll('.card').forEach(function (card) {
          card.hidden = card !== target;
        });
      } else {
        adminGrid.querySelectorAll('.card').forEach(function (card) {
          card.hidden = false;
        });
      }
    }
    target.hidden = false;
    target.classList.add('is-open');
    activeLink.classList.add('active');
    if (smooth) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  folderNav.querySelectorAll('.ld-folder').forEach(function (link) {
    link.addEventListener('click', function (event) {
      if (!link.hash || link.pathname !== window.location.pathname) return;
      event.preventDefault();
      history.pushState(null, '', link.hash);
      showFolder(link.hash.slice(1), true);
    });
  });

  var allFoldersLink = folderToolbar.querySelector('a');
  allFoldersLink.addEventListener('click', function (event) {
    event.preventDefault();
    history.pushState(null, '', '#leadership-folders');
    showFolder('leadership-folders', true);
  });
  window.addEventListener('popstate', function () { showFolder(window.location.hash.slice(1), false); });
  showFolder(window.location.hash.slice(1), false);
})();