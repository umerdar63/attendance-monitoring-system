<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student'])) {
    $roll_no = trim($_POST['roll_no']);
    $full_name = trim($_POST['full_name']);
    $course_batch = trim($_POST['course_batch']);

    if ($roll_no === '' || $full_name === '' || $course_batch === '') {
        $error = 'All student fields are required.';
    } else {
        $stmt = mysqli_prepare($conn, 'INSERT INTO students (roll_no, full_name, course_batch) VALUES (?, ?, ?)');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'sss', $roll_no, $full_name, $course_batch);
            if (mysqli_stmt_execute($stmt)) {
                $message = 'Student added successfully.';
            } else {
                $error = 'Could not add student (Roll No may already exist).';
            }
            mysqli_stmt_close($stmt);
        }
    }
}

$students_res = mysqli_query($conn, 'SELECT id, roll_no, full_name, course_batch, created_at FROM students ORDER BY roll_no ASC');

require_once __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <h2>Add New Student</h2>
    <?php if ($message !== ''): ?>
        <div class="alert alert-success"><?php echo e($message); ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?php echo e($error); ?></div>
    <?php endif; ?>
    <form method="post" action="students.php">
        <div class="form-group">
            <label for="roll_no">Roll Number</label>
            <input type="text" id="roll_no" name="roll_no" placeholder="e.g. CS-2020-005" required>
        </div>
        <div class="form-group">
            <label for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name" placeholder="Student Full Name" required>
        </div>
        <div class="form-group">
            <label for="course_batch">Course / Batch</label>
            <input type="text" id="course_batch" name="course_batch" placeholder="e.g. BCA 2020" required>
        </div>
        <button type="submit" name="add_student" class="btn">Add Student</button>
    </form>
</div>

<div class="card">
    <h2>Student Directory</h2>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Roll No</th>
                <th>Full Name</th>
                <th>Course / Batch</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $i = 1;
            if ($students_res && mysqli_num_rows($students_res) > 0):
                while ($row = mysqli_fetch_assoc($students_res)):
            ?>
            <tr>
                <td><?php echo $i++; ?></td>
                <td><?php echo e($row['roll_no']); ?></td>
                <td><?php echo e($row['full_name']); ?></td>
                <td><?php echo e($row['course_batch']); ?></td>
            </tr>
            <?php
                endwhile;
            else:
            ?>
            <tr>
                <td colspan="4">No students found.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
