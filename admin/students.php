<?php
require '../includes/admin-auth.php';
require '../includes/csrf.php';
require '../config/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Reject the request before doing any work if the CSRF token is wrong
    csrf_verify();

    $action = $_POST['action'] ?? '';

    if ($action === 'edit') {
        $id = (int) $_POST['id'];
        $full_name = trim($_POST['full_name']);
        $phone = trim($_POST['phone']);
        $matric_number = trim($_POST['matric_number']);
        $department = trim($_POST['department']);
        $level = trim($_POST['level']);
        $status = $_POST['status'];

        $stmt = $pdo->prepare("UPDATE students SET full_name = ?, phone = ?, matric_number = ?, department = ?, level = ?, status = ? WHERE id = ?");
        $stmt->execute([$full_name, $phone, $matric_number, $department, $level, $status, $id]);
        $success = "Student updated successfully.";
    }

    if ($action === 'delete') {
        $id = (int) $_POST['id'];

        $stmt = $pdo->prepare("SELECT current_room_id FROM students WHERE id = ?");
        $stmt->execute([$id]);
        $student = $stmt->fetch();

        if ($student && $student['current_room_id']) {
            $error = "Cannot delete student with an active room allocation. Vacate them first.";
        } else {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("SELECT user_id FROM students WHERE id = ?");
                $stmt->execute([$id]);
                $row = $stmt->fetch();

                if (!$row) {
                    throw new Exception("Student not found.");
                }

                $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
                $stmt->execute([$id]);

                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$row['user_id']]);

                $pdo->commit();
                $success = "Student deleted successfully.";
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = "Failed to delete student.";
            }
        }
    }
}

$students = $pdo->query("
    SELECT s.*, u.email, r.room_number, r.block
    FROM students s
    JOIN users u ON s.user_id = u.id
    LEFT JOIN rooms r ON s.current_room_id = r.id
    ORDER BY s.full_name
")->fetchAll();

$editingStudent = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT s.*, u.email FROM students s JOIN users u ON s.user_id = u.id WHERE s.id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $editingStudent = $stmt->fetch();
}

$pageTitle = 'Student Management';
require '../includes/admin-header.php';
?>

<div class="p-8 max-w-6xl mx-auto">
    <h1 class="text-2xl font-bold mb-6 dark:text-white">Student Management</h1>

    <?php if ($success): ?>
        <div class="bg-green-100 text-green-700 p-3 rounded mb-4"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="bg-red-100 text-red-700 p-3 rounded mb-4"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($editingStudent): ?>
    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow mb-8">
        <h2 class="text-lg font-semibold mb-4 dark:text-white">Edit Student</h2>
        <form method="POST" class="grid grid-cols-2 gap-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?= (int) $editingStudent['id'] ?>">

            <input type="text" name="full_name" placeholder="Full Name"
                value="<?= htmlspecialchars($editingStudent['full_name']) ?>" required class="border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">

            <input type="text" name="phone" placeholder="Phone"
                value="<?= htmlspecialchars($editingStudent['phone']) ?>" class="border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">

            <input type="text" name="matric_number" placeholder="Matric Number"
                value="<?= htmlspecialchars($editingStudent['matric_number']) ?>" required class="border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">

            <input type="text" name="department" placeholder="Department"
                value="<?= htmlspecialchars($editingStudent['department']) ?>" class="border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">

            <input type="text" name="level" placeholder="Level"
                value="<?= htmlspecialchars($editingStudent['level']) ?>" class="border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">

            <select name="status" class="border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">
                <option value="active" <?= $editingStudent['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $editingStudent['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>

            <button type="submit" class="col-span-2 bg-blue-600 text-white p-2 rounded hover:bg-blue-700">Update Student</button>
        </form>
        <a href="students.php" class="text-sm text-gray-500 dark:text-gray-400 hover:underline">Cancel edit</a>
    </div>
    <?php endif; ?>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-gray-200 dark:bg-gray-700">
                <tr>
                    <th class="p-3 dark:text-white">Name</th>
                    <th class="p-3 dark:text-white">Email</th>
                    <th class="p-3 dark:text-white">Matric No.</th>
                    <th class="p-3 dark:text-white">Department</th>
                    <th class="p-3 dark:text-white">Room</th>
                    <th class="p-3 dark:text-white">Status</th>
                    <th class="p-3 dark:text-white">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $s): ?>
                    <tr class="border-t dark:border-gray-700">
                        <td class="p-3 dark:text-gray-200"><?= htmlspecialchars($s['full_name']) ?></td>
                        <td class="p-3 dark:text-gray-200"><?= htmlspecialchars($s['email']) ?></td>
                        <td class="p-3 dark:text-gray-200"><?= htmlspecialchars($s['matric_number']) ?></td>
                        <td class="p-3 dark:text-gray-200"><?= htmlspecialchars($s['department']) ?></td>
                        <td class="p-3 dark:text-gray-200">
                            <?= $s['room_number'] ? htmlspecialchars($s['room_number'] . ' - Block ' . $s['block']) : '—' ?>
                        </td>
                        <td class="p-3">
                            <span class="px-2 py-1 rounded text-xs
                                <?= $s['status'] === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600' ?>">
                                <?= htmlspecialchars($s['status']) ?>
                            </span>
                        </td>
                        <td class="p-3">
                            <div class="flex items-center gap-3">
                                <a href="?edit=<?= (int) $s['id'] ?>" class="text-blue-600 hover:underline">Edit</a>
                                <form method="POST" class="inline" onsubmit="return confirm('Delete this student? This cannot be undone.')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                    <button type="submit" class="text-red-600 hover:underline">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($students)): ?>
                    <tr><td colspan="7" class="p-3 text-center text-gray-500 dark:text-gray-400">No students yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require '../includes/footer.php'; ?>