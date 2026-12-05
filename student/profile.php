<?php
require '../includes/student-auth.php';
require '../includes/csrf.php';
require '../config/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Reject the request before doing any work if the CSRF token is wrong
    csrf_verify();

    $phone = trim($_POST['phone'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $level = trim($_POST['level'] ?? '');

    if ($phone !== '' && !preg_match('/^[0-9+\s-]{7,30}$/', $phone)) {
        $error = "Please enter a valid phone number (digits, spaces, + or - only).";
    } elseif (strlen($department) > 100 || strlen($level) > 20) {
        $error = "Department or level is too long.";
    } else {
        // The student ID comes from the session, never from the form,
        // so a student can only ever edit their own profile.
        $stmt = $pdo->prepare("UPDATE students SET phone = ?, department = ?, level = ? WHERE id = ?");
        $stmt->execute([
            $phone !== '' ? $phone : null,
            $department !== '' ? $department : null,
            $level !== '' ? $level : null,
            $_SESSION['student_id']
        ]);
        $success = "Profile updated successfully.";
    }
}

$stmt = $pdo->prepare("SELECT s.*, u.email FROM students s JOIN users u ON s.user_id = u.id WHERE s.id = ?");
$stmt->execute([$_SESSION['student_id']]);
$student = $stmt->fetch();

$pageTitle = 'My Profile';
require '../includes/student-header.php';
?>

<div class="p-8 max-w-3xl mx-auto">
    <h1 class="text-2xl font-bold mb-6 dark:text-white">My Profile</h1>

    <?php if ($success): ?>
        <div class="bg-green-100 text-green-700 p-3 rounded mb-4"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="bg-red-100 text-red-700 p-3 rounded mb-4"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow">
        <form method="POST" class="grid grid-cols-2 gap-4">
            <?= csrf_field() ?>

            <div class="col-span-2">
                <label class="block text-sm text-gray-600 dark:text-gray-300 mb-1">Full Name</label>
                <input type="text" value="<?= htmlspecialchars($student['full_name']) ?>" disabled
                    class="w-full border dark:border-gray-600 bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400 p-2 rounded cursor-not-allowed">
            </div>

            <div>
                <label class="block text-sm text-gray-600 dark:text-gray-300 mb-1">Email</label>
                <input type="text" value="<?= htmlspecialchars($student['email']) ?>" disabled
                    class="w-full border dark:border-gray-600 bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400 p-2 rounded cursor-not-allowed">
            </div>

            <div>
                <label class="block text-sm text-gray-600 dark:text-gray-300 mb-1">Matric Number</label>
                <input type="text" value="<?= htmlspecialchars($student['matric_number'] ?? '') ?>" disabled
                    class="w-full border dark:border-gray-600 bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400 p-2 rounded cursor-not-allowed">
            </div>

            <div class="col-span-2">
                <p class="text-xs text-gray-500 dark:text-gray-400">Name, email and matric number can only be changed by the hostel admin.</p>
            </div>

            <div>
                <label class="block text-sm text-gray-600 dark:text-gray-300 mb-1">Phone Number</label>
                <input type="text" name="phone" maxlength="30" placeholder="080..."
                    value="<?= htmlspecialchars($student['phone'] ?? '') ?>"
                    class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">
            </div>

            <div>
                <label class="block text-sm text-gray-600 dark:text-gray-300 mb-1">Level</label>
                <input type="text" name="level" maxlength="20" placeholder="e.g. 200"
                    value="<?= htmlspecialchars($student['level'] ?? '') ?>"
                    class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">
            </div>

            <div class="col-span-2">
                <label class="block text-sm text-gray-600 dark:text-gray-300 mb-1">Department</label>
                <input type="text" name="department" maxlength="100" placeholder="e.g. Computer Science"
                    value="<?= htmlspecialchars($student['department'] ?? '') ?>"
                    class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">
            </div>

            <div class="col-span-2 mt-2">
                <button type="submit" class="w-full bg-blue-600 text-white p-2 rounded hover:bg-blue-700">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<?php require '../includes/footer.php'; ?>