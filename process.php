<?php
// Server-side processing for the Tech Fest registration form.
// Re-validates every field (never trust browser-side checks) and shows the result.

function clean($value) {
    return htmlspecialchars(trim((string)$value), ENT_QUOTES, 'UTF-8');
}
function age_from($dob) {
    $d = DateTime::createFromFormat('Y-m-d', $dob);
    if (!$d || $d->format('Y-m-d') !== $dob) { return -1; }
    return (int)$d->diff(new DateTime('today'))->y;
}

$errors = [];
$isPost = ($_SERVER['REQUEST_METHOD'] === 'POST');

$fullname = trim($_POST['fullname'] ?? '');
$usn      = strtoupper(trim($_POST['usn'] ?? ''));
$dob      = trim($_POST['dob'] ?? '');
$gender   = $_POST['gender'] ?? '';
$email    = trim($_POST['email'] ?? '');
$phone    = trim($_POST['phone'] ?? '');
$address  = trim($_POST['address'] ?? '');
$branch   = trim($_POST['branch'] ?? '');
$semester = trim($_POST['semester'] ?? '');
$events   = isset($_POST['events']) && is_array($_POST['events']) ? $_POST['events'] : [];
$other    = trim($_POST['other_event'] ?? '');
$declare  = $_POST['declare'] ?? '';

$allowedEvents   = ['Web Design Contest', 'Coding Challenge', 'Technical Quiz', 'Paper Presentation', 'Other'];
$allowedBranches = ['Computer Science and Engineering', 'Information Science and Engineering',
                    'Electronics and Communication Engineering', 'Mechanical Engineering', 'Civil Engineering'];

if ($isPost) {
    if (!preg_match("/^[A-Za-z][A-Za-z .'-]{2,59}$/", $fullname)) { $errors[] = 'Full name must be 3 to 60 letters.'; }
    if (!preg_match('/^[1-9][A-Z]{2}\d{2}[A-Z]{2}\d{3}$/', $usn)) { $errors[] = 'USN is not in a valid format.'; }
    $age = age_from($dob);
    if ($age < 16 || $age > 40) { $errors[] = 'Date of birth must give an age between 16 and 40.'; }
    if (!in_array($gender, ['Male', 'Female', 'Other'], true)) { $errors[] = 'Select a gender.'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Email address is not valid.'; }
    if (!preg_match('/^[6-9]\d{9}$/', $phone)) { $errors[] = 'Mobile number must be 10 digits starting with 6 to 9.'; }
    $len = mb_strlen($address);
    if ($len < 10 || $len > 200) { $errors[] = 'Address must be 10 to 200 characters.'; }
    if (!in_array($branch, $allowedBranches, true)) { $errors[] = 'Select a valid branch.'; }
    if (!in_array($semester, ['1','2','3','4','5','6','7','8'], true)) { $errors[] = 'Select a valid semester.'; }
    $events = array_values(array_filter($events, function ($e) use ($allowedEvents) { return in_array($e, $allowedEvents, true); }));
    if (count($events) === 0) { $errors[] = 'Choose at least one event.'; }
    if (in_array('Other', $events, true) && mb_strlen($other) < 3) { $errors[] = 'Name the other event.'; }
    if ($declare !== 'yes') { $errors[] = 'The declaration must be ticked.'; }
}

$refId = 'TF' . date('ymd') . '-' . strtoupper(substr(md5($usn . microtime()), 0, 5));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo (!$isPost || $errors) ? 'Check your details' : 'Registration received'; ?> | Tech Fest</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Newsreader:wght@500;600&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="top"><div class="wrap">
  <h1>Tech Fest Registration</h1>
  <p>PES Institute of Technology and Management, Shivamogga. Department of Computer Science and Engineering</p>
</div></header>
<main><div class="wrap"><div class="result">
<?php if (!$isPost): ?>
  <h2>No form data received</h2>
  <p>Fill in the registration form first.</p>
  <div class="actions"><a class="btn" href="index.html">Open the form</a></div>

<?php elseif ($errors): ?>
  <h2>Please correct these details</h2>
  <div class="errlist"><ul>
    <?php foreach ($errors as $e): ?><li><?php echo clean($e); ?></li><?php endforeach; ?>
  </ul></div>
  <div class="actions"><a class="btn" href="javascript:history.back()">Go back and fix</a></div>

<?php else: ?>
  <h2>Registration received</h2>
  <p>Reference ID: <span class="badge"><?php echo clean($refId); ?></span></p>
  <table class="summary">
    <tr><th>Full name</th><td><?php echo clean($fullname); ?></td></tr>
    <tr><th>USN</th><td><?php echo clean($usn); ?></td></tr>
    <tr><th>Date of birth</th><td><?php echo clean(date('d M Y', strtotime($dob))); ?> (age <?php echo (int)$age; ?>)</td></tr>
    <tr><th>Gender</th><td><?php echo clean($gender); ?></td></tr>
    <tr><th>Email</th><td><?php echo clean($email); ?></td></tr>
    <tr><th>Mobile</th><td><?php echo clean($phone); ?></td></tr>
    <tr><th>Address</th><td><?php echo nl2br(clean($address)); ?></td></tr>
    <tr><th>Branch</th><td><?php echo clean($branch); ?></td></tr>
    <tr><th>Semester</th><td><?php echo clean($semester); ?></td></tr>
    <tr><th>Events</th><td><?php
        $names = array_map(function ($e) use ($other) {
            return ($e === 'Other') ? 'Other: ' . $other : $e;
        }, $events);
        echo clean(implode(', ', $names)); ?></td></tr>
    <tr><th>Submitted on</th><td><?php echo clean(date('d M Y, h:i A')); ?></td></tr>
  </table>
  <div class="actions">
    <a class="btn" href="index.html">Register another student</a>
    <a class="btn ghost" href="javascript:window.print()">Print this page</a>
  </div>
<?php endif; ?>
</div></div></main>
</body>
</html>
