<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

$message = '';
$selected_date = isset($_REQUEST['attendance_date']) && $_REQUEST['attendance_date'] !== ''
    ? $_REQUEST['attendance_date']
    : date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    $date = $_POST['attendance_date'];
    $statuses = isset($_POST['status']) && is_array($_POST['status']) ? $_POST['status'] : array();
    $user_id = (int) $_SESSION['user_id'];

    $stmt = mysqli_prepare(
        $conn,
        'INSERT INTO attendance (student_id, attendance_date, status, marked_by)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE status = VALUES(status), marked_by = VALUES(marked_by)'
    );

    if ($stmt) {
        foreach ($statuses as $student_id => $status) {
            $sid = (int) $student_id;
            $clean_status = in_array($status, array('Present', 'Absent', 'Late'), true) ? $status : 'Absent';
            mysqli_stmt_bind_param($stmt, 'issi', $sid, $date, $clean_status, $user_id);
            mysqli_stmt_execute($stmt);
        }
        mysqli_stmt_close($stmt);
        $selected_date = $date;
        $message = 'Attendance saved for ' . e($date) . '.';
    }
}

$existing_map = array();
$stmt_ex = mysqli_prepare($conn, 'SELECT student_id, status FROM attendance WHERE attendance_date = ?');
if ($stmt_ex) {
    mysqli_stmt_bind_param($stmt_ex, 's', $selected_date);
    mysqli_stmt_execute($stmt_ex);
    mysqli_stmt_bind_result($stmt_ex, $ex_sid, $ex_status);
    while (mysqli_stmt_fetch($stmt_ex)) {
        $existing_map[(int) $ex_sid] = $ex_status;
    }
    mysqli_stmt_close($stmt_ex);
}

$students_res = mysqli_query($conn, 'SELECT id, roll_no, full_name, course_batch FROM students ORDER BY roll_no ASC');

require_once __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <h2>Mark Attendance</h2>
    <?php if ($message !== ''): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
    <?php endif; ?>

    <form method="get" action="mark_attendance.php" class="form-group">
        <label for="pick_date">Select Date</label>
        <input type="date" id="pick_date" name="attendance_date" value="<?php echo e($selected_date); ?>">
        <button type="submit" class="btn">Load Date</button>
    </form>

    <form method="post" action="mark_attendance.php">
        <input type="hidden" name="attendance_date" value="<?php echo e($selected_date); ?>">
        <table>
            <thead>
                <tr>
                    <th>Roll No</th>
                    <th>Student Name</th>
                    <th>Course / Batch</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($students_res && mysqli_num_rows($students_res) > 0): ?>
                    <?php while ($stu = mysqli_fetch_assoc($students_res)):
                        $sid = (int) $stu['id'];
                        $current_status = isset($existing_map[$sid]) ? $existing_map[$sid] : 'Present';
                    ?>
                    <tr>
                        <td><?php echo e($stu['roll_no']); ?></td>
                        <td><?php echo e($stu['full_name']); ?></td>
                        <td><?php echo e($stu['course_batch']); ?></td>
                        <td>
                            <label><input type="radio" name="status[<?php echo $sid; ?>]" value="Present" <?php echo $current_status === 'Present' ? 'checked' : ''; ?>> Present</label>
                            &nbsp;&nbsp;
                            <label><input type="radio" name="status[<?php echo $sid; ?>]" value="Absent" <?php echo $current_status === 'Absent' ? 'checked' : ''; ?>> Absent</label>
                            &nbsp;&nbsp;
                            <label><input type="radio" name="status[<?php echo $sid; ?>]" value="Late" <?php echo $current_status === 'Late' ? 'checked' : ''; ?>> Late</label>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4">No students available. Please add students first.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
        <br>
        <button type="submit" name="save_attendance" class="btn">Save Attendance</button>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
