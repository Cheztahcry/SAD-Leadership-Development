$(function () {
  const $form = $('#memberRegisterForm');
  const $formCard = $('#registerFormCard');
  const $alert = $('#registerAlert');
  const $leaderSelect = $('#network-leader');
  const $submitBtn = $('#registerSubmitBtn');
  const $phone = $('#phone');
  const $modal = $('#registrationSuccessBackdrop');
  const $modalMsg = $('#registrationSuccessMessage');

  function showAlert(type, message) {
    $alert
      .removeClass('ok err')
      .addClass(type === 'ok' ? 'ok' : 'err')
      .text(message)
      .prop('hidden', false);
  }

  // Enforce 11-digit numeric phone format from original frontend
  $phone.on('input', function () {
    this.value = this.value.replace(/\D/g, '').slice(0, 11);
  });

  // Load Network Leaders from PostgreSQL API
  $.getJSON('/api.php/network-leaders')
    .done(function (res) {
      const leaders = res.records || res.data || res || [];
      if (Array.isArray(leaders) && leaders.length > 0) {
        leaders.forEach(function (l) {
          const id = l.leader_id || l.id;
          const name = l.full_name || [l.first_name, l.last_name].filter(Boolean).join(' ');
          if (id && name) {
            $leaderSelect.append($('<option>').val(id).text(name));
          }
        });
      }
    });

  // Reset modal and show form again
  $('#registerAnother').on('click', function () {
    $modal.prop('hidden', true);
    $formCard.prop('hidden', false);
    $form[0].reset();
    $formCard[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
    $('#surname').trigger('focus');
  });

  $form.on('submit', function (e) {
    e.preventDefault();
    $alert.prop('hidden', true);

    const payload = {
      surname: $.trim($('#surname').val()),
      first_name: $.trim($('#firstname').val()),
      middle_name: $.trim($('#middle-name').val()),
      registered_at: $('#registered_at').val(),
      gender: $('input[name="gender"]:checked').val() || '',
      birthday: $('#birthday').val(),
      cell_leader: $('#cell-leader').val(),
      leader_id: $leaderSelect.val() || null,
      community: $('#community').val(),
      phone: $.trim($phone.val()),
      messenger: $.trim($('#messenger').val()),
      email: $.trim($('#email').val())
    };

    $submitBtn.prop('disabled', true).text('Submitting...');

    $.ajax({
      url: '/api.php/members/create',
      method: 'POST',
      contentType: 'application/json',
      dataType: 'json',
      data: JSON.stringify(payload)
    })
      .done(function (res) {
        if (res.success) {
          const msg = `Thank you, ${payload.first_name} ${payload.surname}. Your registration is waiting for administrator approval.`;
          if ($modal.length) {
            $modalMsg.text(msg);
            $formCard.prop('hidden', true);
            $modal.prop('hidden', false);
          } else {
            showAlert('ok', msg);
            $form[0].reset();
          }
        } else {
          showAlert('err', res.message || 'Registration failed.');
        }
      })
      .fail(function (xhr) {
        const msg = xhr.responseJSON && xhr.responseJSON.message
          ? xhr.responseJSON.message
          : 'Unable to submit registration right now.';
        showAlert('err', msg);
      })
      .always(function () {
        $submitBtn.prop('disabled', false).text('Register');
      });
  });
});