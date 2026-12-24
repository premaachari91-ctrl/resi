<?php
/* ==========================================================
   submit.php - processes the application form (POST method)
   1. Only accepts POST requests
   2. Reads and validates every field on the server
   3. Generates a unique application number
   4. Shows the confirmation page (or an error page)
   ========================================================== */

date_default_timezone_set("Asia/Kolkata");

// If someone opens submit.php directly in the browser, send them to the form.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.html");
    exit;
}

/* ---------- Helper functions ---------- */

// Escape text before printing it, so HTML/JS typed by a user cannot run (XSS protection).
function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Safely read one text value from $_POST and trim spaces.
function post($key) {
    return (isset($_POST[$key]) && is_string($_POST[$key])) ? trim($_POST[$key]) : "";
}

// Page header and footer shared by the success and error pages.
function pageStart($title) { ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo h($title); ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="topbar">
    <div class="wrap topbar-inner">
      <a class="site-title" href="index.html">Online Registration Portal</a>
    </div>
  </header>
  <main class="wrap main page-main">
<?php }

function pageEnd() { ?>
  </main>
  <footer class="footer">
    <div class="wrap">Online Registration Portal</div>
  </footer>
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="script.js"></script>
</body>
</html>
<?php }

// One label + value box on the confirmation page. $valueHtml must already be escaped.
function infoItem($label, $valueHtml, $full = false) {
    echo '<div class="info-item' . ($full ? ' full' : '') . '"><span>' . h($label) . '</span><strong>' . $valueHtml . '</strong></div>';
}

/* ---------- 1. Read the submitted data ---------- */
$d = array(
    "fullName"       => post("fullName"),
    "dob"            => post("dob"),
    "gender"         => post("gender"),
    "email"          => post("email"),
    "mobile"         => post("mobile"),
    "address"        => post("address"),
    "qualification"  => post("qualification"),
    "college"        => post("college"),
    "university"     => post("university"),
    "branch"         => post("branch"),
    "yearOfStudy"    => post("yearOfStudy"),
    "percentage"     => post("percentage"),
    "courseApplying" => post("courseApplying"),
    "academicYear"   => post("academicYear"),
    "mode"           => post("mode"),
    "skills"         => post("skills"),
    "intro"          => post("intro"),
    "declaration"    => post("declaration")
);

// Areas of interest arrive as an array (checkboxes). Keep only allowed values.
$allowedInterests = array("Web Development", "Artificial Intelligence", "Cyber Security",
                          "Data Science", "Cloud Computing", "Internet of Things", "Mobile Apps");
$interests = array();
if (isset($_POST["interests"]) && is_array($_POST["interests"])) {
    foreach ($_POST["interests"] as $item) {
        if (is_string($item) && in_array($item, $allowedInterests, true)) { $interests[] = $item; }
    }
}

/* ---------- 2. Validate on the server (never trust the browser alone) ---------- */
$errors = array();

if (!preg_match("/^[A-Za-z][A-Za-z .'-]{2,59}$/", $d["fullName"])) {
    $errors[] = "Full name must contain letters only and be at least 3 characters.";
}

$dob = DateTime::createFromFormat("Y-m-d", $d["dob"]);
$today = new DateTime("today");
if (!$dob || $dob->format("Y-m-d") !== $d["dob"] || $dob > $today) {
    $errors[] = "Date of birth is missing or invalid.";
} else {
    $age = $dob->diff($today)->y;
    if ($age < 15 || $age > 60) { $errors[] = "Age must be between 15 and 60 years."; }
}

if (!in_array($d["gender"], array("Male", "Female", "Other"), true)) { $errors[] = "Please select a gender."; }
if (!filter_var($d["email"], FILTER_VALIDATE_EMAIL)) { $errors[] = "Email address is not valid."; }
if (!preg_match("/^[6-9][0-9]{9}$/", $d["mobile"])) { $errors[] = "Mobile number must be 10 digits starting with 6, 7, 8 or 9."; }
if (strlen($d["address"]) < 10) { $errors[] = "Address must be at least 10 characters."; }

$required = array(
    "qualification"  => "Current qualification",
    "college"        => "College / institution name",
    "university"     => "University",
    "branch"         => "Course / branch",
    "yearOfStudy"    => "Year of study",
    "courseApplying" => "Course applying for",
    "academicYear"   => "Academic year"
);
foreach ($required as $key => $label) {
    if ($d[$key] === "") { $errors[] = $label . " is required."; }
}

if (!is_numeric($d["percentage"]) || $d["percentage"] < 0 || $d["percentage"] > 100) {
    $errors[] = "Percentage must be a number between 0 and 100.";
}
if (!in_array($d["mode"], array("Online", "Offline"), true)) { $errors[] = "Please select a mode of study."; }
if (strlen($d["skills"]) > 200) { $errors[] = "Skills must be within 200 characters."; }
if (strlen($d["intro"]) > 500) { $errors[] = "Introduction must be within 500 characters."; }
if ($d["declaration"] !== "yes") { $errors[] = "You must accept the declaration."; }

/* ---------- 3a. Errors found: show the error page ---------- */
if (count($errors) > 0) {
    http_response_code(422);
    pageStart("Submission Error"); ?>
    <div class="confirm-banner is-error">
      <div class="confirm-title">
        <div class="tick" style="background:#fdecef;color:#c93a4b;">!</div>
        <div>
          <h1>We could not submit your registration</h1>
          <p>Please go back and fix the following:</p>
        </div>
      </div>
      <ul class="error-list">
        <?php foreach ($errors as $error) { echo "<li>" . h($error) . "</li>"; } ?>
      </ul>
      <div class="actions">
        <a class="btn btn-primary" href="index.html?edit=1">Go Back and Edit Details</a>
      </div>
    </div>
<?php
    pageEnd();
    exit;
}

/* ---------- 3b. All valid: generate the number and show the confirmation ---------- */
$submittedOn = date("d M Y, h:i A");
$dobText = $dob->format("d M Y");
$interestText = count($interests) ? implode(", ", $interests) : "Not specified";
$skillsText = $d["skills"] !== "" ? $d["skills"] : "Not specified";
$introText = $d["intro"] !== "" ? $d["intro"] : "Not provided";

// Table rows for the A4 sheet. Values must already be escaped.
function sheetFull($label, $valueHtml) {
    echo '<tr><th>' . h($label) . '</th><td colspan="3">' . $valueHtml . '</td></tr>';
}
// Two fields side by side on one row (saves space so the form fits on one A4 page).
function sheetPair($l1, $v1, $l2, $v2) {
    echo '<tr><th>' . h($l1) . '</th><td>' . $v1 . '</td><th>' . h($l2) . '</th><td>' . $v2 . '</td></tr>';
}

pageStart("Application Confirmation"); ?>

    <!-- Screen-only: success message and buttons (hidden when printing) -->
    <div class="confirm-banner no-print">
      <div class="confirm-title">
        <div class="tick">&#10003;</div>
        <div>
          <h1>Registration submitted successfully</h1>
          <p>Thank you, <?php echo h($d["fullName"]); ?>. Your details are shown below on an A4 sheet. Use Print Application to print it or save it as a PDF.</p>
        </div>
      </div>
    </div>

    <div class="actions no-print sheet-actions">
      <button type="button" class="btn btn-primary" id="printBtn">Print Application (A4)</button>
      <a class="btn btn-navy" href="index.html?edit=1">Edit Details</a>
      <a class="btn btn-ghost" href="index.html" id="newBtn">New Application</a>
    </div>

    <!-- The A4 sheet: this is what appears on screen AND what gets printed -->
    <article class="a4" id="a4sheet">
      <header class="a4-head">
        <h1>Online Registration Portal</h1>
        <p>Registration Form</p>
      </header>
      <div class="a4-meta">
        <span>Submitted on: <strong><?php echo h($submittedOn); ?></strong></span>
        <span>Status: <strong>Received</strong></span>
      </div>

      <h2>1. Personal Information</h2>
      <table class="a4-table">
        <?php
        sheetPair("Full Name", h($d["fullName"]), "Date of Birth", h($dobText));
        sheetPair("Gender", h($d["gender"]), "Mobile Number", h($d["mobile"]));
        sheetFull("Email Address", h($d["email"]));
        sheetFull("Address", nl2br(h($d["address"])));
        ?>
      </table>

      <h2>2. Educational Information</h2>
      <table class="a4-table">
        <?php
        sheetPair("Current Qualification", h($d["qualification"]), "Year of Study", h($d["yearOfStudy"]));
        sheetPair("College / Institution", h($d["college"]), "University", h($d["university"]));
        sheetPair("Course / Branch", h($d["branch"]), "Previous Percentage", h($d["percentage"]) . "%");
        ?>
      </table>

      <h2>3. Application Details</h2>
      <table class="a4-table">
        <?php
        sheetFull("Course Applying For", h($d["courseApplying"]));
        sheetPair("Academic Year", h($d["academicYear"]), "Mode of Study", h($d["mode"]));
        ?>
      </table>

      <h2>4. Additional Information</h2>
      <table class="a4-table">
        <?php
        sheetFull("Skills", h($skillsText));
        sheetFull("Areas of Interest", h($interestText));
        sheetFull("Brief Introduction", nl2br(h($introText)));
        ?>
      </table>

      <h2>5. Declaration</h2>
      <p class="a4-decl">&#10003; I declare that the information provided above is true and correct to the best of my knowledge.</p>

      <div class="a4-sign">
        <div><span></span>Applicant's Signature</div>
        <div><span></span>Date</div>
      </div>
      <p class="a4-foot">This is a computer-generated copy of the submitted registration form.</p>
    </article>

<?php pageEnd(); ?>
