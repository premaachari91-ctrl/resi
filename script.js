/* ==========================================================
   script.js - validation and interactions (jQuery)
   Used on index.html (form) and submit.php (confirmation).
   ========================================================== */

$(document).ready(function () {

  var $form = $("#applicationForm");

  /* ---------- Confirmation page buttons (submit.php) ---------- */
  $("#printBtn").on("click", function () {
    window.print();                       // opens the browser print dialog
  });
  $("#newBtn").on("click", function () {
    sessionStorage.removeItem("appData"); // start fresh next time
  });

  // If this page has no form, we are on the confirmation page: stop here.
  if ($form.length === 0) { return; }

  /* ---------- Validation rules ----------
     Each rule returns true if the value is fine,
     otherwise it returns the error message to display. */
  var selectRule = function (v) { return v !== "" || "Please choose an option."; };
  var textRule   = function (v) { return v.length >= 2 || "This field is required."; };

  var rules = {
    fullName: function (v) {
      return /^[A-Za-z][A-Za-z .'-]{2,59}$/.test(v) ||
        "Enter your full name (letters only, at least 3 characters).";
    },
    dob: function (v) {
      if (v === "") { return "Select your date of birth."; }
      var born = new Date(v), today = new Date();
      var age = today.getFullYear() - born.getFullYear();
      var m = today.getMonth() - born.getMonth();
      if (m < 0 || (m === 0 && today.getDate() < born.getDate())) { age--; }
      return (age >= 15 && age <= 60) || "Age must be between 15 and 60 years.";
    },
    email: function (v) {
      return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) ||
        "Enter a valid email address, for example name@example.com.";
    },
    mobile: function (v) {
      return /^[6-9]\d{9}$/.test(v) ||
        "Enter a 10-digit mobile number starting with 6, 7, 8 or 9.";
    },
    address:        function (v) { return v.length >= 10 || "Address must be at least 10 characters."; },
    qualification:  selectRule,
    college:        textRule,
    university:     textRule,
    branch:         textRule,
    yearOfStudy:    selectRule,
    percentage: function (v) {
      return (v !== "" && !isNaN(v) && Number(v) >= 0 && Number(v) <= 100) ||
        "Enter a percentage between 0 and 100.";
    },
    courseApplying: selectRule,
    academicYear:   selectRule
  };

  /* ---------- Helpers to show / clear errors ---------- */
  function setError($field, message) {
    $field.removeClass("valid").addClass("invalid").find(".error").text(message);
  }
  function setValid($field) {
    $field.removeClass("invalid").addClass("valid").find(".error").text("");
  }

  // Validate one text/select/textarea input. Returns true or false.
  function validateInput($input) {
    var result = rules[$input.attr("id")](String($input.val()).trim());
    var $field = $input.closest(".field");
    if (result === true) { setValid($field); return true; }
    setError($field, result);
    return false;
  }

  // Validate a radio group (gender, mode).
  function validateRadio(name, $field) {
    if ($("input[name='" + name + "']:checked").length > 0) { setValid($field); return true; }
    setError($field, "Please select one option.");
    return false;
  }

  // Validate the declaration checkbox.
  function validateDeclaration() {
    var $field = $("#declField");
    if ($("#declaration").is(":checked")) { setValid($field); return true; }
    setError($field, "You must confirm the declaration before submitting.");
    return false;
  }

  /* ---------- Alert box ---------- */
  function showAlert(type, message) {
    $("#formAlert")
      .removeClass("alert-error alert-success")
      .addClass("alert-" + type)
      .text(message)
      .prop("hidden", false);
  }

  /* ---------- Progress bar ---------- */
  function updateProgress() {
    var total = $(".v").length + 3;   // all required inputs + gender + mode + declaration
    var done = 0;
    $(".v").each(function () { if (String($(this).val()).trim() !== "") { done++; } });
    if ($("input[name='gender']:checked").length) { done++; }
    if ($("input[name='mode']:checked").length) { done++; }
    if ($("#declaration").is(":checked")) { done++; }
    var percent = Math.round((done / total) * 100);
    $("#progressBar").css("width", percent + "%");
    $("#progressText").text(percent + "%");
    updateSteps();
  }

  /* ---------- Step indicator ---------- */
  var sections = ["sec-personal", "sec-education", "sec-application", "sec-additional", "sec-declaration"];

  // A step is "done" when its required fields are filled (step 4 is optional: done once something is filled).
  function sectionDone($s) {
    var ok = true, names = {};
    $s.find(".v").each(function () { if (String($(this).val()).trim() === "") { ok = false; } });
    $s.find("input[type='radio']").each(function () { names[this.name] = true; });
    $.each(names, function (name) { if (!$("input[name='" + name + "']:checked").length) { ok = false; } });
    if ($s.is("#sec-additional")) {
      ok = $s.find("input[type='text'], textarea").filter(function () { return String($(this).val()).trim() !== ""; }).length > 0 ||
           $s.find("input[type='checkbox']:checked").length > 0;
    }
    if ($s.is("#sec-declaration")) { ok = $("#declaration").is(":checked"); }
    return ok;
  }
  function updateSteps() {
    $.each(sections, function (i, id) { $(".step").eq(i).toggleClass("done", sectionDone($("#" + id))); });
  }
  // The highlighted step follows the section the user is currently reading.
  function updateActiveStep() {
    var active = 0, line = $(window).scrollTop() + $(window).height() * 0.35;
    $.each(sections, function (i, id) { if ($("#" + id).offset().top <= line) { active = i; } });
    if ($(window).scrollTop() + $(window).height() >= $(document).height() - 4) { active = sections.length - 1; }
    $(".step").removeClass("active").eq(active).addClass("active");
  }
  $(window).on("scroll resize", updateActiveStep);

  /* ---------- Live interactions ---------- */

  // Date of birth cannot be in the future.
  $("#dob").attr("max", new Date().toISOString().split("T")[0]);

  // Mobile field accepts digits only.
  $("#mobile").on("input", function () {
    $(this).val($(this).val().replace(/\D/g, "").slice(0, 10));
  });

  // Character counter for the introduction.
  $("#intro").on("input", function () { $("#introCount").text($(this).val().length); });

  // Validate each field when the user leaves it.
  $(".v").on("blur change", function () { validateInput($(this)); });
  // Clear the error message as soon as the user starts correcting it.
  $(".v").on("input", function () {
    if ($(this).closest(".field").hasClass("invalid")) { validateInput($(this)); }
  });

  $("input[name='gender']").on("change", function () { validateRadio("gender", $("#genderField")); });
  $("input[name='mode']").on("change", function () { validateRadio("mode", $("#modeField")); });
  $("#declaration").on("change", validateDeclaration);

  $form.on("input change", updateProgress);

  /* ---------- Submit handler ---------- */
  $form.on("submit", function (e) {
    var firstBad = null;

    $(".v").each(function () {
      if (!validateInput($(this)) && firstBad === null) { firstBad = $(this); }
    });
    if (!validateRadio("gender", $("#genderField")) && firstBad === null) { firstBad = $("#genderField"); }
    if (!validateRadio("mode", $("#modeField")) && firstBad === null) { firstBad = $("#modeField"); }
    if (!validateDeclaration() && firstBad === null) { firstBad = $("#declField"); }

    if (firstBad !== null) {
      e.preventDefault();                 // STOP the submission
      showAlert("error", "Please correct the highlighted fields before submitting.");
      $("html, body").animate({ scrollTop: firstBad.closest(".field").offset().top - 120 }, 400);
      return;
    }

    // All good: remember the data (for the Edit Details option), then let the
    // browser POST the form to submit.php.
    sessionStorage.setItem("appData", JSON.stringify($form.serializeArray()));
    showAlert("success", "Everything looks good. Submitting your registration...");
    $("#submitBtn").prop("disabled", true).text("Submitting...");
  });

  /* ---------- Clear form ---------- */
  $("#resetBtn").on("click", function () {
    sessionStorage.removeItem("appData");
    $(".field").removeClass("valid invalid");
    $(".error").text("");
    $("#formAlert").prop("hidden", true);
    setTimeout(function () { $("#introCount").text("0"); updateProgress(); }, 0);
  });

  /* ---------- Edit Details: refill the form from saved data ---------- */
  function restoreForm() {
    var saved = sessionStorage.getItem("appData");
    if (!saved) { return; }
    $.each(JSON.parse(saved), function (i, item) {
      var $el = $form.find("[name='" + item.name + "']");
      if ($el.is(":radio, :checkbox")) {
        $el.filter("[value='" + item.value + "']").prop("checked", true);
      } else {
        $el.val(item.value);
      }
    });
    $("#introCount").text($("#intro").val().length);
    showAlert("success", "Your previous details have been restored. Make your changes and submit again.");
  }

  if (window.location.search.indexOf("edit=1") !== -1) { restoreForm(); }
  updateProgress();
  updateActiveStep();
});
