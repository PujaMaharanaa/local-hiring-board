<?php
require_once __DIR__ . '/../config.php';
require_role('employer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    set_flash('danger', 'Invalid delete request.');
    redirect('employer/dashboard.php');
}

$employerId = current_user_id();
$jobId = isset($_POST['job_id']) ? (int)$_POST['job_id'] : 0;

if ($jobId <= 0) {
    set_flash('warning', 'Invalid job selected.');
    redirect('employer/dashboard.php');
}

$del = $conn->prepare("DELETE FROM `jobs` WHERE id = ? AND employer_id = ?");
$del->bind_param('ii', $jobId, $employerId);
$del->execute();
$affected = $del->affected_rows;
$del->close();

if ($affected > 0) {
    set_flash('success', 'Job listing has been deleted.');
} else {
    set_flash('warning', 'Could not delete job listing.');
}

redirect('employer/dashboard.php');
