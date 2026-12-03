<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

$from_date = isset($_GET['from_date']) && $_GET['from_date'] !== '' ? $_GET['from_date'] : date('Y-m-01');
$to_date = isset($_GET['to_date']) && $_GET['to_date'] !== '' ? $_GET['to_date'] : date('Y-m-d');

$sql = "
    SELECT
        s.id,
        s.roll_no,
        s.full_name,
        s.course_batch,
        COUNT(a.id) AS total_sessions,
        SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) AS present_count,
        SUM(CASE WHEN a.status = 'Absent' THEN 1 ELSE 0 END) AS absent_count,
        SUM(CASE WHEN a.status = 'Late' THEN 1 ELSE 0 END) AS late_count
    FROM students s
    LEFT JOIN attendance a
        ON s.id = a.student_id
        AND a.attendance_date BETWEEN ? AND ?
    GROUP BY s.id, s.roll_no, s.full_name, s.course_batch
    ORDER BY s.roll_no ASC
";

$rows = array();
$stmt = mysqli_prepare($conn, $sql);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'ss', $from_date, $to_date);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $r_id, $r_roll, $r_name, $r_batch, $r_tot, $r_pres, $r_abs, $r_late);
    while (mysqli_stmt_fetch($stmt)) {
        $tot = (int) $r_tot;
        $pres = (int) $r_pres;
        $abs = (int) $r_abs;
        $late = (int) $r_late;
        $pct = $tot > 0 ? round((($pres + (0.5 * $late)) / $tot) * 100, 2) : 0.00;
        $rows[] = array(
            'roll_no' => $r_roll,
            'full_name' => $r_name,
            'course_batch' => $r_batch,
            'total' => $tot,
            'present' => $pres,
            'absent' => $abs,
            'late' => $late,
            'pct' => $pct,
        );
    }
    mysqli_stmt_close($stmt);
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <h2>Attendance Reports</h2>
    <form method="get" action="reports.php" class="form-group">
        <label>Filter by Date Range</label>
        From: <input type="date" name="from_date" value="<?php echo e($from_date); ?>">
        To: <input type="date" name="to_date" value="<?php echo e($to_date); ?>">
        <button type="submit" class="btn">Generate Report</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>Roll No</th>
                <th>Student Name</th>
                <th>Course / Batch</th>
                <th>Total Sessions</th>
                <th>Present</th>
                <th>Absent</th>
                <th>Late</th>
                <th>Attendance %</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($rows) > 0): ?>
                <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?php echo e($r['roll_no']); ?></td>
                    <td><?php echo e($r['full_name']); ?></td>
                    <td><?php echo e($r['course_batch']); ?></td>
                    <td><?php echo $r['total']; ?></td>
                    <td><?php echo $r['present']; ?></td>
                    <td><?php echo $r['absent']; ?></td>
                    <td><?php echo $r['late']; ?></td>
                    <td><strong><?php echo number_format($r['pct'], 2); ?>%</strong></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8">No records found for this range.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
