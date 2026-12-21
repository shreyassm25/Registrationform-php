/* Registration form: client-side validation with JavaScript and jQuery.
   The PHP script (process.php) repeats every check on the server. */
$(function () {
  var rules = {
    fullname: function (v) { return /^[A-Za-z][A-Za-z .'-]{2,59}$/.test(v) ? '' : 'Enter your full name using letters only (3 to 60 characters).'; },
    usn: function (v) { return /^[1-9][A-Z]{2}\d{2}[A-Z]{2}\d{3}$/.test(v) ? '' : 'Enter a valid USN, for example 4PM24CS144.'; },
    dob: function (v) {
      if (!v) { return 'Select your date of birth.'; }
      var age = ageFrom(v);
      return (age >= 16 && age <= 40) ? '' : 'Age must be between 16 and 40 years.';
    },
    email: function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) ? '' : 'Enter a valid email address.'; },
    phone: function (v) { return /^[6-9]\d{9}$/.test(v) ? '' : 'Enter a 10-digit mobile number starting with 6, 7, 8 or 9.'; },
    address: function (v) { return (v.length >= 10 && v.length <= 200) ? '' : 'Address must be 10 to 200 characters.'; },
    branch: function (v) { return v ? '' : 'Select your branch.'; },
    semester: function (v) { return v ? '' : 'Select your semester.'; }
  };

  function ageFrom(dateStr) {
    var d = new Date(dateStr), t = new Date();
    var age = t.getFullYear() - d.getFullYear();
    var m = t.getMonth() - d.getMonth();
    if (m < 0 || (m === 0 && t.getDate() < d.getDate())) { age--; }
    return age;
  }
  function show($field, msg) {
    var $err = $field.closest('div').find('.err').first();
    if ($field.is('input[type=text],input[type=email],input[type=tel],input[type=date],select,textarea')) {
      $err = $field.nextAll('.err').first();
      $field.toggleClass('bad', !!msg);
    }
    $err.text(msg);
  }
  function checkField(name) {
    var $f = $('[name="' + name + '"]');
    var v = $.trim($f.val());
    var msg = rules[name](v);
    show($f, msg);
    return msg === '';
  }

  // limit the maximum date of birth to today
  $('#dob').attr('max', new Date().toISOString().split('T')[0]);

  // USN in capitals, mobile number digits only
  $('#usn').on('input', function () { this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, ''); });
  $('#phone').on('input', function () { this.value = this.value.replace(/\D/g, ''); });

  // live character counter for the address
  $('#address').on('input', function () { $('#addrCount').text(this.value.length); });

  // show the extra box only when "Other" event is ticked
  $('input[name="events[]"][value="Other"]').on('change', function () {
    $('#otherBox').prop('hidden', !this.checked);
    if (!this.checked) { $('#other_event').val('').removeClass('bad').nextAll('.err').text(''); }
  });

  // validate a field when the user leaves it
  $.each(rules, function (name) {
    $('[name="' + name + '"]').on('blur change', function () { checkField(name); });
  });

  $('#resetBtn').on('click', function () {
    $('.err').text('');
    $('.bad').removeClass('bad');
    $('#otherBox').prop('hidden', true);
    $('#addrCount').text(0);
  });

  $('#regForm').on('submit', function (e) {
    var ok = true, firstBad = null;
    $.each(rules, function (name) {
      if (!checkField(name)) { ok = false; firstBad = firstBad || $('[name="' + name + '"]'); }
    });

    var $gender = $('input[name="gender"]:checked');
    $('#genderGroup').next('.err').text($gender.length ? '' : 'Select your gender.');
    if (!$gender.length) { ok = false; firstBad = firstBad || $('#genderGroup input').first(); }

    var $events = $('input[name="events[]"]:checked');
    $('#eventGroup').next('.err').text($events.length ? '' : 'Choose at least one event.');
    if (!$events.length) { ok = false; firstBad = firstBad || $('#eventGroup input').first(); }

    var otherTicked = $('input[name="events[]"][value="Other"]').is(':checked');
    if (otherTicked && $.trim($('#other_event').val()).length < 3) {
      $('#other_event').addClass('bad').nextAll('.err').first().text('Name the other event (at least 3 characters).');
      ok = false; firstBad = firstBad || $('#other_event');
    }

    var $decl = $('input[name="declare"]');
    $('#declGroup').next('.err').text($decl.is(':checked') ? '' : 'Tick the declaration to continue.');
    if (!$decl.is(':checked')) { ok = false; firstBad = firstBad || $decl; }

    if (!ok) {
      e.preventDefault();
      firstBad.trigger('focus');
    }
  });
});
