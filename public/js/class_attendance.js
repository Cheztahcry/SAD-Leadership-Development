(function () {
  const card = document.getElementById('classAttendanceCard');
  if (!card) return;

  const classId = Number(card.dataset.classId || 0);
  const batchBadge = document.getElementById('sessionBatchBadge');
  const heading = document.getElementById('sessionHeading');
  const meta = document.getElementById('sessionMeta');
  const presentBadge = document.getElementById('attendancePresentCount');
  const rosterList = document.getElementById('attendanceRosterList');
  const form = document.getElementById('classAttendanceForm');
  const saveBtn = document.getElementById('saveAttendanceBtn');
  const markAllBtn = document.getElementById('markAllPresentBtn');
  const clearAllBtn = document.getElementById('clearAllPresentBtn');

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str == null ? '' : String(str);
    return div.innerHTML;
  }

  function formatDisplayDate(dateStr) {
    if (!dateStr) return '—';
    const clean = String(dateStr).split(/[T ]/)[0];
    const parts = clean.split('-');
    if (parts.length !== 3) return clean;
    const d = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
    return d.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });
  }

  function updatePresentCounter() {
    const checkboxes = rosterList.querySelectorAll('input[name="present_enrollment_ids[]"]');
    const checked = rosterList.querySelectorAll('input[name="present_enrollment_ids[]"]:checked');
    presentBadge.textContent = `${checked.length} / ${checkboxes.length} present`;
  }

  async function loadSessionRoster() {
    try {
      const res = await fetch(`/api.php/class-attendance?class_id=${encodeURIComponent(classId)}`, {
        headers: { Accept: 'application/json' },
        cache: 'no-store'
      });
      const payload = await res.json();

      if (!res.ok || !payload.success) {
        throw new Error(payload.message || 'Unable to load class session.');
      }

      const s = payload.session;
      const roster = payload.roster || [];

      const lessonNum = String(s.lesson_no || '').padStart(2, '0');
      batchBadge.textContent = `${s.batch_name} · LEVEL ${s.ld_level_no}`;
      heading.textContent = `Lesson ${lessonNum}: ${s.lesson_title} — Attendance`;
      meta.textContent = [
        s.teacher_name,
        s.batch_name,
        formatDisplayDate(s.class_date),
        s.delivery_mode,
        s.room_type || '—'
      ].join(' · ');

      if (!roster.length) {
        rosterList.innerHTML = '<p class="empty-note">No students are enrolled in this batch yet.</p>';
        saveBtn.disabled = true;
        updatePresentCounter();
        return;
      }

      rosterList.innerHTML = roster.map(function (st) {
        const fullName = escapeHtml(`${st.first_name || ''} ${st.last_name || ''}`.trim());
        const checked = st.is_present ? ' checked' : '';
        const progress = `<span class="tag new" style="margin-left: 8px;">${Number(st.lessons_completed || 0)} / 10</span>`;
        const statusTag = st.enrollment_status && st.enrollment_status !== 'Active'
          ? ` <span class="tag">${escapeHtml(st.enrollment_status)}</span>`
          : '';

        return (
          `<label style="display: flex; align-items: center; justify-content: space-between;">` +
            `<span>` +
              `<input type="checkbox" name="present_enrollment_ids[]" value="${Number(st.enrollment_id)}"${checked}> ` +
              `<strong>${fullName}</strong>${statusTag}` +
            `</span>` +
            progress +
          `</label>`
        );
      }).join('');

      saveBtn.disabled = false;
      updatePresentCounter();
    } catch (err) {
      heading.textContent = 'Class Session Not Found';
      meta.textContent = err.message;
      rosterList.innerHTML = '<p class="empty-note">Unable to load roster for this session.</p>';
      saveBtn.disabled = true;
    }
  }

  rosterList.addEventListener('change', updatePresentCounter);

  markAllBtn.addEventListener('click', function () {
    rosterList.querySelectorAll('input[name="present_enrollment_ids[]"]').forEach(cb => { cb.checked = true; });
    updatePresentCounter();
  });

  clearAllBtn.addEventListener('click', function () {
    rosterList.querySelectorAll('input[name="present_enrollment_ids[]"]').forEach(cb => { cb.checked = false; });
    updatePresentCounter();
  });

  form.addEventListener('submit', async function (e) {
    e.preventDefault();
    const presentIds = Array.from(
      rosterList.querySelectorAll('input[name="present_enrollment_ids[]"]:checked')
    ).map(cb => Number(cb.value));

    saveBtn.disabled = true;
    saveBtn.textContent = 'Saving...';

    try {
      const res = await fetch('/api.php/class-attendance/save', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({
          class_id: classId,
          present_enrollment_ids: presentIds
        })
      });
      const result = await res.json();

      if (!res.ok || !result.success) {
        throw new Error(result.message || 'Failed to save attendance.');
      }

      if (window.showAppModal) window.showAppModal('Attendance saved', 'Success');
      else alert(result.message || 'Attendance saved.');
      await loadSessionRoster();
    } catch (err) {
      if (window.showAppModal) window.showAppModal(err.message || 'Failed to save attendance.', 'Unable to save attendance');
      else alert(err.message || 'Failed to save attendance.');
    } finally {
      saveBtn.textContent = 'Save Attendance';
      saveBtn.disabled = false;
    }
  });

  loadSessionRoster();
})();