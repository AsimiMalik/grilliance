<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'tutor') {
    header("Location: ../auth/login.php"); exit();
}

require_once "../classes/Database.php";

$db   = new Database();
$conn = $db->connect();

$user_id = $_SESSION['user_id'];

// Auto-add qualification_file column if missing
try {
    $cfg = include __DIR__ . '/../config/db-connect.php';
    $cs  = $conn->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME='tutor_profile' AND COLUMN_NAME='qualification_file' LIMIT 1");
    $cs->execute([$cfg['dbname']]);
    if (!$cs->fetch()) {
        $conn->exec("ALTER TABLE tutor_profile ADD COLUMN qualification_file VARCHAR(255) NULL AFTER qualification");
    }
} catch (Exception $e) {}

if (!isset($_POST['update'])) {
    header("Location: ../tutor/tutor-edit-profile.php"); exit();
}

/*──────────────────────────────────────────────────
  ALLOWED FILE TYPES
──────────────────────────────────────────────────*/
$allowedImg  = ['jpg','jpeg','png','gif','webp'];
$allowedDocs = ['pdf','doc','docx','jpg','jpeg','png'];

/*──────────────────────────────────────────────────
  HANDLE PROFILE PICTURE UPLOAD
──────────────────────────────────────────────────*/
$profile_pic_name = null;
$profile_pic_error = false;

if (!empty($_FILES['profile_pic']['name'])) {
    $pFile = $_FILES['profile_pic'];

    if ($pFile['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['error'] = 'Profile picture upload error.';
        header('Location: ../tutor/tutor-edit-profile.php'); exit();
    }

    $pExt = strtolower(pathinfo($pFile['name'], PATHINFO_EXTENSION));
    if (!in_array($pExt, $allowedImg)) {
        $_SESSION['error'] = 'Profile picture must be JPG, PNG, GIF, or WEBP.';
        header('Location: ../tutor/tutor-edit-profile.php'); exit();
    }

    $pName    = $user_id . '_' . time() . '_' . basename($pFile['name']);
    $pDir     = __DIR__ . '/../uploads/';
    if (!is_dir($pDir)) mkdir($pDir, 0755, true);

    if (!move_uploaded_file($pFile['tmp_name'], $pDir . $pName)) {
        $_SESSION['error'] = 'Could not save profile picture.';
        header('Location: ../tutor/tutor-edit-profile.php'); exit();
    }
    $profile_pic_name = $pName;
}

/*──────────────────────────────────────────────────
  HANDLE QUALIFICATION FILE UPLOAD
──────────────────────────────────────────────────*/
$qualification_file_name = null;

if (!empty($_FILES['qualification_file']['name'])) {
    $qFile = $_FILES['qualification_file'];

    if ($qFile['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['error'] = 'Qualification upload error.';
        header('Location: ../tutor/tutor-edit-profile.php'); exit();
    }

    $qExt = strtolower(pathinfo($qFile['name'], PATHINFO_EXTENSION));
    if (!in_array($qExt, $allowedDocs)) {
        $_SESSION['error'] = 'Qualification must be PDF, DOC, DOCX, JPG or PNG.';
        header('Location: ../tutor/tutor-edit-profile.php'); exit();
    }

    $qName = $user_id . '_' . time() . '_qual_' . basename($qFile['name']);
    $qDir  = __DIR__ . '/../uploads/qualifications/';
    if (!is_dir($qDir)) mkdir($qDir, 0755, true);

    if (!move_uploaded_file($qFile['tmp_name'], $qDir . $qName)) {
        $_SESSION['error'] = 'Could not save qualification file.';
        header('Location: ../tutor/tutor-edit-profile.php'); exit();
    }
    $qualification_file_name = $qName;
}

/*──────────────────────────────────────────────────
  RULE: if tutor uploads a qualification file that
  is an image, use it as the profile picture too
  IF they haven't explicitly uploaded a separate one.
──────────────────────────────────────────────────*/
if ($qualification_file_name && !$profile_pic_name) {
    $qExt2 = strtolower(pathinfo($qualification_file_name, PATHINFO_EXTENSION));
    if (in_array($qExt2, $allowedImg)) {
        // copy the qual image into uploads/ as the profile pic as well
        $src      = __DIR__ . '/../uploads/qualifications/' . $qualification_file_name;
        $picAlias = $user_id . '_' . time() . '_profilecopy_' . basename($qualification_file_name);
        $dst      = __DIR__ . '/../uploads/' . $picAlias;
        if (copy($src, $dst)) {
            $profile_pic_name = $picAlias;
        }
    }
}

/*──────────────────────────────────────────────────
  RULE: if tutor uploads ONLY a profile picture
  but has NO qualification file on record yet,
  block and require them to also upload one.
──────────────────────────────────────────────────*/
if ($profile_pic_name && !$qualification_file_name) {
    // Check if they already have a qualification on file
    $qchk = $conn->prepare("SELECT qualification_file FROM tutor_profile WHERE user_id = ? LIMIT 1");
    $qchk->execute([$user_id]);
    $existingQual = $qchk->fetchColumn();

    if (empty($existingQual)) {
        // No qual on record — delete the uploaded pic and block
        @unlink(__DIR__ . '/../uploads/' . $profile_pic_name);
        $_SESSION['error'] = 'Please also upload your qualification document before saving. A profile picture without a qualification cannot be accepted.';
        header('Location: ../tutor/tutor-edit-profile.php'); exit();
    }
}

/*──────────────────────────────────────────────────
  TEXT FIELDS
──────────────────────────────────────────────────*/
$bio           = trim($_POST['bio']           ?? '');
$experience    = trim($_POST['experience']    ?? '');
$location      = trim($_POST['location']      ?? '');
$hourly_rate   = (float)($_POST['hourly_rate'] ?? 0);
$qualification = trim($_POST['qualification'] ?? '');
$subjects_input = array_filter(array_map('intval', (array)($_POST['subjects'] ?? [])));

/*──────────────────────────────────────────────────
  UPSERT tutor_profile
──────────────────────────────────────────────────*/
$exists_stmt = $conn->prepare("SELECT id FROM tutor_profile WHERE user_id = ? LIMIT 1");
$exists_stmt->execute([$user_id]);
$exists = $exists_stmt->fetch();

if ($exists) {
    // Build dynamic update so we only overwrite pic/qual if new ones were uploaded
    $sets = ['bio=?', 'qualification=?', 'experience=?', 'location=?', 'hourly_rate=?'];
    $vals = [$bio, $qualification, $experience, $location, $hourly_rate];

    if ($profile_pic_name) { $sets[] = 'profile_pic=?'; $vals[] = $profile_pic_name; }
    if ($qualification_file_name) { $sets[] = 'qualification_file=?'; $vals[] = $qualification_file_name; }

    $vals[] = $user_id;
    $conn->prepare("UPDATE tutor_profile SET " . implode(', ', $sets) . " WHERE user_id=?")->execute($vals);

} else {
    $conn->prepare("INSERT INTO tutor_profile (user_id, bio, qualification, experience, location, hourly_rate, profile_pic, qualification_file) VALUES (?,?,?,?,?,?,?,?)")
         ->execute([$user_id, $bio, $qualification, $experience, $location, $hourly_rate, $profile_pic_name, $qualification_file_name]);
}

/*──────────────────────────────────────────────────
  SUBJECTS
──────────────────────────────────────────────────*/
try {
    if (file_exists(__DIR__ . '/../classes/TutorSubject.php')) {
        require_once __DIR__ . '/../classes/TutorSubject.php';
        (new TutorSubject($conn))->assignSubjects($user_id, $subjects_input);
    } else {
        $conn->beginTransaction();
        $conn->prepare("DELETE FROM tutor_subjects WHERE tutor_id=?")->execute([$user_id]);
        if (!empty($subjects_input)) {
            $ins = $conn->prepare("INSERT INTO tutor_subjects (tutor_id, subject_id) VALUES (?,?)");
            foreach ($subjects_input as $sid) { $ins->execute([$user_id, $sid]); }
        }
        $conn->commit();
    }
} catch (PDOException $e) {}

/*──────────────────────────────────────────────────
  REFRESH SESSION
──────────────────────────────────────────────────*/
if ($profile_pic_name) {
    $_SESSION['profile_pic'] = $profile_pic_name;
} else {
    $r = $conn->prepare("SELECT profile_pic FROM tutor_profile WHERE user_id=?");
    $r->execute([$user_id]);
    $_SESSION['profile_pic'] = $r->fetchColumn() ?? '';
}

$_SESSION['success'] = 'Profile updated successfully.';
header("Location: /brilliance/tutor/tutor-profile.php"); exit();
