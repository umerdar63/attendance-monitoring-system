<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

$student_count = 0;
$today = date('Y-m-d');
$present_today = 0;
$absent_today = 0;

$res1 = mysqli_query($conn, 'SELECT COUNT(*) AS cnt FROM students');
if ($res1 && $row = mysqli_fetch_assoc($res1)) {
    $student_count = (int) $row['cnt'];
}

$stmt = mysqli_prepare($conn, 'SELECT status, COUNT(*) AS cnt FROM attendance WHERE attendance_date = ? GROUP BY status');
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 's', $today);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $st_status, $st_cnt);
    while (mysqli_stmt_fetch($stmt)) {
        if ($st_status === 'Present') {
            $present_today = (int) $st_cnt;
        } elseif ($st_status === 'Absent') {
            $absent_today = (int) $st_cnt;
        }
    }
    mysqli_stmt_close($stmt);
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <h2>Welcome, <?php echo e($_SESSION['full_name']); ?></h2>
    <p>Manage students, record daily attendance, and review attendance percentages.</p>
</div>

<div class="stats-grid">
    <div class="stat-box">
        <div class="label">Total Students</div>
        <div class="value"><?php echo $student_count; ?></div>
    </div>
    <div class="stat-box">
        <div class="label">Present Today (<?php echo e($today); ?>)</div>
        <div class="value"><?php echo $present_today; ?></div>
    </div>
    <div class="stat-box">
        <div class="label">Absent Today (<?php echo e($today); ?>)</div>
        <div class="value"><?php echo $absent_today; ?></div>
    </div>
</div>

<div class="card">
    <h2>Quick Actions</h2>
    <a href="mark_attendance.php" class="btn">Mark Today's Attendance</a>
    <a href="students.php" class="btn">Manage Students</a>
    <a href="reports.php" class="btn">View Attendance Reports</a>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
