(function() {
    var studentSearch = document.getElementById('student-search');
    var studentRows = Array.prototype.slice.call(document.querySelectorAll('[data-student-register-row]'));
    var studentSearchEmpty = document.getElementById('student-search-empty');
    if (studentSearch) {
      function filterStudentRows() {
        var query = studentSearch.value.trim().toLocaleLowerCase();
        var visibleCount = 0;
        studentRows.forEach(function(row) {
          var matches = row.dataset.studentSearch.toLocaleLowerCase().includes(query);
          row.hidden = !matches;
          if (matches) visibleCount++;
        });
        if (studentSearchEmpty) studentSearchEmpty.hidden = visibleCount > 0;
      }
      studentSearch.addEventListener('input', filterStudentRows);
      filterStudentRows();
    }

    var sessionSearch = document.getElementById('session-search');
    var sessionRows = Array.prototype.slice.call(document.querySelectorAll('[data-session-search-row]'));
    var sessionSearchEmpty = document.getElementById('session-search-empty');
    var sessionResultCount = document.getElementById('session-result-count');
    if (sessionSearch) {
      function filterSessionRows() {
        var query = sessionSearch.value.trim().toLocaleLowerCase();
        var visibleCount = 0;
        sessionRows.forEach(function(row) {
          var matches = row.dataset.sessionSearch.toLocaleLowerCase().includes(query);
          row.hidden = !matches;
          if (matches) visibleCount++;
        });
        if (sessionSearchEmpty) sessionSearchEmpty.hidden = visibleCount > 0;
        if (sessionResultCount) sessionResultCount.textContent = visibleCount + (visibleCount === 1 ? ' session' : ' sessions');
      }
      sessionSearch.addEventListener('input', filterSessionRows);
      filterSessionRows();
    }

    var enrollForm = document.getElementById('enroll-student-form');
    if (enrollForm) {
      var batchSelect = document.getElementById('batch-id');
      var enrollButton = document.getElementById('enroll-student-submit');
      var memberSearch = document.getElementById('member-list-search');
      var memberList = document.getElementById('enrollment-member-list');
      var selectVisible = document.getElementById('select-visible-members');
      var selectedCount = document.getElementById('selected-member-count');
      var memberRows = Array.prototype.slice.call(memberList.querySelectorAll('.enrollment-member-row'));

      function updateEnrollmentControls() {
        var selected = memberList.querySelectorAll('input[name="member_ids[]"]:checked').length;
        var visibleRows = memberRows.filter(function(row) { return !row.hidden; });
        var checkedVisible = visibleRows.filter(function(row) { return row.querySelector('input').checked; }).length;
        selectedCount.textContent = selected + (selected === 1 ? ' user selected' : ' users selected');
        selectVisible.checked = visibleRows.length > 0 && checkedVisible === visibleRows.length;
        selectVisible.indeterminate = checkedVisible > 0 && checkedVisible < visibleRows.length;
        enrollButton.disabled = selected === 0 || batchSelect.value === '';
      }

      memberSearch.addEventListener('input', function() {
        var query = memberSearch.value.trim().toLocaleLowerCase();
        memberRows.forEach(function(row) { row.hidden = !row.dataset.memberName.toLocaleLowerCase().includes(query); });
        updateEnrollmentControls();
      });
      memberList.addEventListener('change', updateEnrollmentControls);
      batchSelect.addEventListener('change', updateEnrollmentControls);
      selectVisible.addEventListener('change', function() {
        memberRows.forEach(function(row) {
          if (!row.hidden) row.querySelector('input').checked = selectVisible.checked;
        });
        updateEnrollmentControls();
      });
      updateEnrollmentControls();
    }

    var folderNav = document.querySelector('.ld-folders');
    if (!folderNav) return;

    var folderHome = document.getElementById('leadership-folders');
    var folderToolbar = document.getElementById('leadershipFolderToolbar');
    var activeFolderName = document.getElementById('activeLeadershipFolderName');
    var adminGrid = document.querySelector('.admin-grid');
    var contentIds = ['enroll-student', 'class-session-management', 'student-register', 'scheduled-sessions'];
    var contents = contentIds.map(function(id) {
      return document.getElementById(id);
    }).filter(Boolean);
    document.body.classList.add('ld-folder-mode');

    function showFolder(folderId, smooth) {
      if (!folderId || folderId === 'leadership-folders') {
        contents.forEach(function(section) {
          section.hidden = true;
          section.classList.remove('is-open');
        });
        folderNav.querySelectorAll('.ld-folder').forEach(function(item) { item.classList.remove('active'); });
        if (folderHome) folderHome.hidden = false;
        if (folderToolbar) folderToolbar.hidden = true;
        if (adminGrid) adminGrid.hidden = true;
        if (smooth && folderHome) folderHome.scrollIntoView({ behavior: 'smooth', block: 'start' });
        return;
      }

      var target = document.getElementById(folderId);
      var activeLink = Array.prototype.find.call(folderNav.querySelectorAll('.ld-folder'), function(item) {
        return item.hash === '#' + folderId;
      });
      if (!target || !activeLink) {
        showFolder('leadership-folders', smooth);
        return;
      }
      contents.forEach(function(section) {
        section.hidden = true;
        section.classList.remove('is-open');
      });
      folderNav.querySelectorAll('.ld-folder').forEach(function(item) {
        item.classList.remove('active');
      });
      if (folderHome) folderHome.hidden = true;
      if (folderToolbar) folderToolbar.hidden = false;
      if (activeFolderName) activeFolderName.textContent = target.dataset.folderName || activeLink.textContent.trim();
      if (adminGrid) {
        var isAdminTarget = target.closest('.admin-grid') === adminGrid;
        adminGrid.hidden = !isAdminTarget;
        if (isAdminTarget) {
          adminGrid.querySelectorAll('.card').forEach(function(card) {
            card.hidden = card !== target;
          });
        } else {
          adminGrid.querySelectorAll('.card').forEach(function(card) {
            card.hidden = false;
          });
        }
      }
      target.hidden = false;
      target.classList.add('is-open');
      activeLink.classList.add('active');
      if (smooth) target.scrollIntoView({
        behavior: 'smooth',
        block: 'start'
      });
    }

    folderNav.querySelectorAll('.ld-folder').forEach(function(link) {
      link.addEventListener('click', function(event) {
        if (!link.hash || link.pathname !== window.location.pathname) return;
        event.preventDefault();
        history.pushState(null, '', link.hash);
        showFolder(link.hash.slice(1), true);
      });
    });

    var allFoldersLink = folderToolbar.querySelector('a');
    allFoldersLink.addEventListener('click', function(event) {
      event.preventDefault();
      history.pushState(null, '', '#leadership-folders');
      showFolder('leadership-folders', true);
    });
    window.addEventListener('popstate', function() { showFolder(window.location.hash.slice(1), false); });
    showFolder(window.location.hash.slice(1), false);
  })();