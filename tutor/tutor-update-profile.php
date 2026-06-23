<?php
// This file was an empty leftover — nothing in the app links to it. The real
// "edit profile" form lives at tutor-edit-profile.php and posts to
// processes/tutor-update-profile-processes.php. Kept as a safe redirect here
// in case any old bookmark or external link still points at this filename.
session_start();
header('Location: tutor-edit-profile.php');
exit();
