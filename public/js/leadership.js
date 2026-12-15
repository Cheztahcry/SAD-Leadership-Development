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

  // Helper for handlers reading $_POST (BatchHandler, LessonHandler)
  async function postForm(url, dataObj) {
    var body = new URLSearchParams();
    Object.keys(dataObj).forEach(function (k) {
      if (dataObj[k] !== undefined && dataObj[k] !== null) {
        body.append(k, String(dataObj[k]));
      }
    });
    var res = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
        Accept: 'application/json'
      },
      body: body.toString()
    });
    var json = await res.json();
    if (!res.ok || !json.success) {
      throw new Error(json.message || 'Request failed.');
    }
    return json;
  }

  // Helper for handlers reading JSON (EnrollmentHandler, FacilitatorHandler)
  async function postJson(url, dataObj) {
    var res = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json'
      },
      body: JSON.stringify(dataObj)
    });
    var json = await res.json();
    if (!res.ok || !json.success) {
      throw new Error(json.message || 'Request failed.');
    }
    return json;
  }

  var isAdminView = Boolean(document.getElementById('enroll-student-form'));
  var allEnrollments = [];
  var allMembers = [];
  var allBatches = [];
  var allTeachers = [];
  var allLeaders = [];
  var allLessons = [];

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

  // ==========================================
  // 1. REGISTER OF STUDENTS (/api.php/enrollments)
  // ==========================================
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
        '<tr id="student-search-empty"><td colspan="' + (isAdminView ? '7' : '2') + '" class="empty-note">No Leadership Development students match this search.</td></tr>';
      return;
    }

    var statuses = ['Active', 'Incomplete', 'Dropped', 'Graduated'];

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
      var currentStatus = row.status || 'Active';
      var gradDateVal = row.graduation_date ? String(row.graduation_date).split(/[T ]/)[0] : '';

      var statusOptions = statuses.map(function (st) {
        return '<option value="' + st + '"' + (st === currentStatus ? ' selected' : '') + '>' + st + '</option>';
      }).join('');

      return (
        '<tr data-enrollment-id="' + escapeHtml(row.enrollment_id) + '" data-student-id="' + escapeHtml(row.student_id) + '" data-batch-id="' + escapeHtml(row.batch_id) + '">' +
          '<td>' + fullName + '</td>' +
          '<td>' + batchPill + '</td>' +
          '<td>' + enrolledDate + '</td>' +
          '<td>' + lessonPill + '</td>' +
          '<td><select class="enr-status-select">' + statusOptions + '</select></td>' +
          '<td><input type="date" class="enr-grad-date" value="' + escapeHtml(gradDateVal) + '"></td>' +
          '<td style="white-space: nowrap;">' +
            '<button type="button" class="btn small enr-save-btn">Save</button> ' +
            '<button type="button" class="btn danger small enr-delete-btn">Remove</button>' +
          '</td>' +
        '</tr>'
      );
    }).join('');
  }

  if (studentRegisterTbody && isAdminView) {
    studentRegisterTbody.addEventListener('change', function (e) {
      if (e.target.classList.contains('enr-status-select')) {
        var tr = e.target.closest('tr');
        var gradInput = tr ? tr.querySelector('.enr-grad-date') : null;
        if (gradInput && e.target.value === 'Graduated' && !gradInput.value) {
          gradInput.value = new Date().toISOString().slice(0, 10);
        }
      }
    });

    studentRegisterTbody.addEventListener('click', async function (e) {
      var tr = e.target.closest('tr[data-enrollment-id]');
      if (!tr) return;

      var enrollmentId = Number(tr.dataset.enrollmentId);
      var studentId = Number(tr.dataset.studentId);
      var batchId = Number(tr.dataset.batchId);

      if (e.target.classList.contains('enr-save-btn')) {
        var status = tr.querySelector('.enr-status-select').value;
        var graduationDate = tr.querySelector('.enr-grad-date').value;
        e.target.disabled = true;
        try {
          var res = await postJson('/api.php/enrollments/update', {
            enrollment_id: enrollmentId,
            student_id: studentId,
            batch_id: batchId,
            status: status,
            graduation_date: graduationDate || null
          });
          alert(res.message || 'Enrollment updated.');
          await loadEnrollments();
        } catch (err) {
          alert(err.message);
        } finally {
          e.target.disabled = false;
        }
      }

      if (e.target.classList.contains('enr-delete-btn')) {
        if (!confirm('Remove this student from the batch? Their class attendance for this batch will also be removed.')) {
          return;
        }
        e.target.disabled = true;
        try {
          var delRes = await postJson('/api.php/enrollments/delete', {
            enrollment_id: enrollmentId
          });
          alert(delRes.message || 'Enrollment removed.');
          await loadEnrollments();
        } catch (err) {
          alert(err.message);
          e.target.disabled = false;
        }
      }
    });
  }

  // ==========================================
  // 2. SCHEDULED CLASS SESSIONS (/api.php/class-sessions)
  // ==========================================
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

  // ==========================================
  // 3. ADMIN SETUP: BATCHES, TEACHERS, LEADERS, LESSONS
  // ==========================================
  var batchesTbody = document.getElementById('batchesTbody');
  var folderBatchCount = document.getElementById('folderBatchCount');
  var teachersTbody = document.getElementById('teachersTbody');
  var leadersTbody = document.getElementById('leadersTbody');
  var lessonsTbody = document.getElementById('lessonsTbody');

  function renderBatchesTable() {
    if (folderBatchCount) {
      folderBatchCount.textContent = allBatches.length + (allBatches.length === 1 ? ' batch' : ' batches');
    }
    if (!batchesTbody) return;
    if (!allBatches.length) {
      batchesTbody.innerHTML = '<tr><td colspan="4" class="empty-note">No batches created yet.</td></tr>';
      return;
    }
    batchesTbody.innerHTML = allBatches.map(function (b) {
      var isOpen = Boolean(b.is_enrollment_open);
      var statusBadge = isOpen
        ? '<span class="tag new">Open</span>'
        : '<span class="tag">Closed</span>';
      return (
        '<tr data-id="' + escapeHtml(b.batch_id) + '">' +
          '<td>' + escapeHtml(b.batch_name) + '</td>' +
          '<td>Level ' + escapeHtml(b.ld_level_no) + '</td>' +
          '<td>' + statusBadge + '</td>' +
          '<td style="white-space: nowrap;">' +
            '<button type="button" class="btn ghost small batch-toggle-btn">' + (isOpen ? 'Close' : 'Open') + '</button> ' +
            '<button type="button" class="btn ghost small batch-edit-btn">Edit</button> ' +
            '<button type="button" class="btn danger small batch-delete-btn">Delete</button>' +
          '</td>' +
        '</tr>'
      );
    }).join('');
  }

  function renderTeachersTable() {
    if (!teachersTbody) return;
    if (!allTeachers.length) {
      teachersTbody.innerHTML = '<tr><td colspan="2" class="empty-note">No teachers yet.</td></tr>';
      return;
    }
    teachersTbody.innerHTML = allTeachers.map(function (t) {
      var name = escapeHtml((t.first_name || '') + ' ' + (t.last_name || ''));
      return (
        '<tr data-id="' + escapeHtml(t.teacher_id) + '">' +
          '<td>' + name + '</td>' +
          '<td style="white-space: nowrap;">' +
            '<button type="button" class="btn ghost small teacher-edit-btn">Edit</button> ' +
            '<button type="button" class="btn danger small teacher-delete-btn">Delete</button>' +
          '</td>' +
        '</tr>'
      );
    }).join('');
  }

  function renderLeadersTable() {
    if (!leadersTbody) return;
    if (!allLeaders.length) {
      leadersTbody.innerHTML = '<tr><td colspan="2" class="empty-note">No network leaders yet.</td></tr>';
      return;
    }
    leadersTbody.innerHTML = allLeaders.map(function (l) {
      var name = escapeHtml((l.first_name || '') + ' ' + (l.last_name || ''));
      return (
        '<tr data-id="' + escapeHtml(l.leader_id) + '">' +
          '<td>' + name + '</td>' +
          '<td style="white-space: nowrap;">' +
            '<button type="button" class="btn ghost small leader-edit-btn">Edit</button> ' +
            '<button type="button" class="btn danger small leader-delete-btn">Delete</button>' +
          '</td>' +
        '</tr>'
      );
    }).join('');
  }

  function renderLessonsTable() {
    if (!lessonsTbody) return;
    if (!allLessons.length) {
      lessonsTbody.innerHTML = '<tr><td colspan="3" class="empty-note">No lessons created yet.</td></tr>';
      return;
    }
    lessonsTbody.innerHTML = allLessons.map(function (ls) {
      return (
        '<tr data-id="' + escapeHtml(ls.lesson_id) + '">' +
          '<td>Lesson ' + escapeHtml(ls.lesson_no) + '</td>' +
          '<td>' + escapeHtml(ls.lesson_title) + '</td>' +
          '<td style="white-space: nowrap;">' +
            '<button type="button" class="btn ghost small lesson-edit-btn">Edit</button> ' +
            '<button type="button" class="btn danger small lesson-delete-btn">Delete</button>' +
          '</td>' +
        '</tr>'
      );
    }).join('');
  }

  async function loadTeachers() {
    try {
      var res = await fetch('/api.php/teachers', { headers: { Accept: 'application/json' }, cache: 'no-store' });
      if (!res.ok) return;
      var payload = await res.json();
      allTeachers = payload.data || payload.records || [];
      renderTeachersTable();
    } catch (err) {
      console.error('Failed to load teachers:', err);
    }
  }

  async function loadLeaders() {
    try {
      var res = await fetch('/api.php/network-leaders', { headers: { Accept: 'application/json' }, cache: 'no-store' });
      if (!res.ok) return;
      var payload = await res.json();
      allLeaders = payload.data || payload.records || [];
      renderLeadersTable();
    } catch (err) {
      console.error('Failed to load network leaders:', err);
    }
  }

  async function loadLessons() {
    try {
      var res = await fetch('/api.php/lessons', { headers: { Accept: 'application/json' }, cache: 'no-store' });
      if (!res.ok) return;
      var payload = await res.json();
      allLessons = payload.data || payload.records || [];
      renderLessonsTable();
    } catch (err) {
      console.error('Failed to load lessons:', err);
    }
  }

  // ==========================================
  // 4. ADMIN ENROLLMENT FORM (/api.php/members, /api.php/batches, /api.php/enrollments/create)
  // ==========================================
  var enrollForm = document.getElementById('enroll-student-form');
  var renderMemberChecklist = function () {};
  var loadBatches = async function () {};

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

    loadBatches = async function () {
      try {
        var res = await fetch('/api.php/batches', { headers: { Accept: 'application/json' }, cache: 'no-store' });
        if (!res.ok) return;
        var payload = await res.json();
        allBatches = payload.data || [];

        batchSelect.innerHTML = '<option value="">Choose a batch</option>';
        allBatches.forEach(function (b) {
          if (b.is_enrollment_open) {
            var opt = document.createElement('option');
            opt.value = b.batch_id;
            opt.textContent = b.batch_name + ' (Level ' + b.ld_level_no + ')';
            batchSelect.appendChild(opt);
          }
        });

        if (batchFilter) {
          var prevFilter = batchFilter.value;
          batchFilter.innerHTML = '<option value="0">All batches</option>';
          allBatches.forEach(function (b) {
            var opt = document.createElement('option');
            opt.value = b.batch_id;
            opt.textContent = b.batch_name;
            batchFilter.appendChild(opt);
          });
          if (prevFilter) batchFilter.value = prevFilter;
        }

        renderBatchesTable();
        updateEnrollmentControls();
      } catch (err) {
        console.error('Failed to load batches:', err);
      }
    };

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
        var result = await postJson('/api.php/enrollments/create', {
          batch_id: batchId,
          member_ids: memberIds
        });

        if (window.showAppModal) window.showAppModal('Assigned Successfully', 'Success');
        else alert(result.message || 'Assigned Successfully');
        memberList.querySelectorAll('input[name="member_ids[]"]:checked').forEach(function (cb) {
          cb.checked = false;
        });
        selectVisible.checked = false;
        selectVisible.indeterminate = false;
        await loadEnrollments();
      } catch (err) {
        if (window.showAppModal) window.showAppModal(err.message || 'Unable to enroll selected students.', 'Unable to assign students');
        else alert(err.message || 'Unable to enroll selected students.');
      } finally {
        enrollButton.textContent = 'Assign Batch';
        updateEnrollmentControls();
      }
    });

    // --- Batch Form & Table Actions ---
    var batchForm = document.getElementById('batchForm');
    var batchEditId = document.getElementById('batchEditId');
    var batchNameInput = document.getElementById('batchNameInput');
    var batchLevelInput = document.getElementById('batchLevelInput');
    var batchOpenInput = document.getElementById('batchOpenInput');
    var batchSubmitBtn = document.getElementById('batchSubmitBtn');
    var batchCancelBtn = document.getElementById('batchCancelBtn');

    function resetBatchForm() {
      batchEditId.value = '0';
      batchNameInput.value = '';
      batchLevelInput.value = '1';
      batchOpenInput.value = '1';
      batchSubmitBtn.textContent = 'Add Batch';
      batchCancelBtn.hidden = true;
    }

    if (batchForm) {
      batchForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        var id = Number(batchEditId.value);
        try {
          var payload = {
            batch_name: batchNameInput.value.trim(),
            ld_level_no: Number(batchLevelInput.value),
            is_enrollment_open: batchOpenInput.value === '1' ? '1' : '0'
          };
          var res;
          if (id > 0) {
            payload.batch_id = id;
            res = await postForm('/api.php/batches/update', payload);
          } else {
            res = await postForm('/api.php/batches/create', payload);
          }
          alert(res.message || 'Batch saved.');
          resetBatchForm();
          await loadBatches();
        } catch (err) {
          alert(err.message);
        }
      });

      batchCancelBtn.addEventListener('click', resetBatchForm);

      batchesTbody.addEventListener('click', async function (e) {
        var tr = e.target.closest('tr[data-id]');
        if (!tr) return;
        var id = Number(tr.dataset.id);
        var batch = allBatches.find(function (b) { return Number(b.batch_id) === id; });
        if (!batch) return;

        if (e.target.classList.contains('batch-edit-btn')) {
          batchEditId.value = String(batch.batch_id);
          batchNameInput.value = batch.batch_name;
          batchLevelInput.value = String(batch.ld_level_no);
          batchOpenInput.value = batch.is_enrollment_open ? '1' : '0';
          batchSubmitBtn.textContent = 'Update Batch';
          batchCancelBtn.hidden = false;
        } else if (e.target.classList.contains('batch-toggle-btn')) {
          try {
            await postForm('/api.php/batches/update', {
              batch_id: batch.batch_id,
              batch_name: batch.batch_name,
              ld_level_no: batch.ld_level_no,
              is_enrollment_open: batch.is_enrollment_open ? '0' : '1'
            });
            await loadBatches();
          } catch (err) {
            alert(err.message);
          }
        } else if (e.target.classList.contains('batch-delete-btn')) {
          if (!confirm('Delete "' + batch.batch_name + '"? Batches with active enrollments cannot be deleted.')) return;
          try {
            var res = await postForm('/api.php/batches/delete', { batch_id: id });
            alert(res.message || 'Batch deleted.');
            await loadBatches();
          } catch (err) {
            alert(err.message);
          }
        }
      });
    }

    // --- Teacher Form & Table Actions ---
    var teacherForm = document.getElementById('teacherForm');
    var teacherEditId = document.getElementById('teacherEditId');
    var teacherFirstName = document.getElementById('teacherFirstName');
    var teacherLastName = document.getElementById('teacherLastName');
    var teacherSubmitBtn = document.getElementById('teacherSubmitBtn');
    var teacherCancelBtn = document.getElementById('teacherCancelBtn');

    function resetTeacherForm() {
      teacherEditId.value = '0';
      teacherFirstName.value = '';
      teacherLastName.value = '';
      teacherSubmitBtn.textContent = 'Add';
      teacherCancelBtn.hidden = true;
    }

    if (teacherForm) {
      teacherForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        var id = Number(teacherEditId.value);
        try {
          var payload = {
            first_name: teacherFirstName.value.trim(),
            last_name: teacherLastName.value.trim()
          };
          var res;
          if (id > 0) {
            payload.teacher_id = id;
            res = await postJson('/api.php/teachers/update', payload);
          } else {
            res = await postJson('/api.php/teachers/create', payload);
          }
          alert(res.message || 'Teacher saved.');
          resetTeacherForm();
          await loadTeachers();
        } catch (err) {
          alert(err.message);
        }
      });

      teacherCancelBtn.addEventListener('click', resetTeacherForm);

      teachersTbody.addEventListener('click', async function (e) {
        var tr = e.target.closest('tr[data-id]');
        if (!tr) return;
        var id = Number(tr.dataset.id);
        var item = allTeachers.find(function (t) { return Number(t.teacher_id) === id; });
        if (!item) return;

        if (e.target.classList.contains('teacher-edit-btn')) {
          teacherEditId.value = String(item.teacher_id);
          teacherFirstName.value = item.first_name;
          teacherLastName.value = item.last_name;
          teacherSubmitBtn.textContent = 'Update';
          teacherCancelBtn.hidden = false;
        } else if (e.target.classList.contains('teacher-delete-btn')) {
          if (!confirm('Delete teacher "' + item.first_name + ' ' + item.last_name + '"?')) return;
          try {
            var res = await postJson('/api.php/teachers/delete', { teacher_id: id });
            alert(res.message || 'Teacher deleted.');
            await loadTeachers();
          } catch (err) {
            alert(err.message);
          }
        }
      });
    }

    // --- Network Leader Form & Table Actions ---
    var leaderForm = document.getElementById('leaderForm');
    var leaderEditId = document.getElementById('leaderEditId');
    var leaderFirstName = document.getElementById('leaderFirstName');
    var leaderLastName = document.getElementById('leaderLastName');
    var leaderSubmitBtn = document.getElementById('leaderSubmitBtn');
    var leaderCancelBtn = document.getElementById('leaderCancelBtn');

    function resetLeaderForm() {
      leaderEditId.value = '0';
      leaderFirstName.value = '';
      leaderLastName.value = '';
      leaderSubmitBtn.textContent = 'Add';
      leaderCancelBtn.hidden = true;
    }

    if (leaderForm) {
      leaderForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        var id = Number(leaderEditId.value);
        try {
          var payload = {
            first_name: leaderFirstName.value.trim(),
            last_name: leaderLastName.value.trim()
          };
          var res;
          if (id > 0) {
            payload.leader_id = id;
            res = await postJson('/api.php/network-leaders/update', payload);
          } else {
            res = await postJson('/api.php/network-leaders/create', payload);
          }
          alert(res.message || 'Network leader saved.');
          resetLeaderForm();
          await loadLeaders();
        } catch (err) {
          alert(err.message);
        }
      });

      leaderCancelBtn.addEventListener('click', resetLeaderForm);

      leadersTbody.addEventListener('click', async function (e) {
        var tr = e.target.closest('tr[data-id]');
        if (!tr) return;
        var id = Number(tr.dataset.id);
        var item = allLeaders.find(function (l) { return Number(l.leader_id) === id; });
        if (!item) return;

        if (e.target.classList.contains('leader-edit-btn')) {
          leaderEditId.value = String(item.leader_id);
          leaderFirstName.value = item.first_name;
          leaderLastName.value = item.last_name;
          leaderSubmitBtn.textContent = 'Update';
          leaderCancelBtn.hidden = false;
        } else if (e.target.classList.contains('leader-delete-btn')) {
          if (!confirm('Delete network leader "' + item.first_name + ' ' + item.last_name + '"?')) return;
          try {
            var res = await postJson('/api.php/network-leaders/delete', { leader_id: id });
            alert(res.message || 'Network leader deleted.');
            await loadLeaders();
          } catch (err) {
            alert(err.message);
          }
        }
      });
    }

    // --- Lesson Form & Table Actions ---
    var lessonForm = document.getElementById('lessonForm');
    var lessonEditId = document.getElementById('lessonEditId');
    var lessonNoInput = document.getElementById('lessonNoInput');
    var lessonTitleInput = document.getElementById('lessonTitleInput');
    var lessonSubmitBtn = document.getElementById('lessonSubmitBtn');
    var lessonCancelBtn = document.getElementById('lessonCancelBtn');

    function resetLessonForm() {
      lessonEditId.value = '0';
      lessonNoInput.value = '';
      lessonTitleInput.value = '';
      lessonSubmitBtn.textContent = 'Add Lesson';
      lessonCancelBtn.hidden = true;
    }

    if (lessonForm) {
      lessonForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        var id = Number(lessonEditId.value);
        try {
          var payload = {
            lesson_no: Number(lessonNoInput.value),
            lesson_title: lessonTitleInput.value.trim()
          };
          var res;
          if (id > 0) {
            payload.lesson_id = id;
            res = await postForm('/api.php/lessons/update', payload);
          } else {
            res = await postForm('/api.php/lessons/create', payload);
          }
          alert(res.message || 'Lesson saved.');
          resetLessonForm();
          await loadLessons();
        } catch (err) {
          alert(err.message);
        }
      });

      lessonCancelBtn.addEventListener('click', resetLessonForm);

      lessonsTbody.addEventListener('click', async function (e) {
        var tr = e.target.closest('tr[data-id]');
        if (!tr) return;
        var id = Number(tr.dataset.id);
        var item = allLessons.find(function (ls) { return Number(ls.lesson_id) === id; });
        if (!item) return;

        if (e.target.classList.contains('lesson-edit-btn')) {
          lessonEditId.value = String(item.lesson_id);
          lessonNoInput.value = String(item.lesson_no);
          lessonTitleInput.value = item.lesson_title;
          lessonSubmitBtn.textContent = 'Update Lesson';
          lessonCancelBtn.hidden = false;
        } else if (e.target.classList.contains('lesson-delete-btn')) {
          if (!confirm('Delete Lesson ' + item.lesson_no + '?')) return;
          try {
            var res = await postForm('/api.php/lessons/delete', { lesson_id: id });
            alert(res.message || 'Lesson deleted.');
            await loadLessons();
          } catch (err) {
            alert(err.message);
          }
        }
      });
    }

    loadApprovedMembersForEnrollment();
    loadBatches();
    loadTeachers();
    loadLeaders();
    loadLessons();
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

  // ==========================================
  // 5. FOLDER SWITCHING
  // ==========================================
  var folderNav = document.querySelector('.ld-folders');
  if (!folderNav) return;

  var folderHome = document.getElementById('leadership-folders');
  var folderToolbar = document.getElementById('leadershipFolderToolbar');
  var activeFolderName = document.getElementById('activeLeadershipFolderName');
  var adminGrid = document.querySelector('.admin-grid');
  var contentIds = ['enroll-student', 'ld-setup', 'class-session-management', 'student-register', 'scheduled-sessions'];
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