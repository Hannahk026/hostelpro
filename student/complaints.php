<?php
require '../includes/student-auth.php';
require '../includes/csrf.php';
require '../config/db.php';

$error = '';
$success = '';

$allowedCategories = ['Plumbing', 'Electrical', 'Noise', 'Furniture', 'Cleanliness', 'Other'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Reject the request before doing any work if the CSRF token is wrong
    csrf_verify();

    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (empty($category) || empty($description)) {
        $error = "Please fill in all fields.";
    } elseif (!in_array($category, $allowedCategories, true)) {
        // A dropdown does not limit what an attacker can send, so check on the server
        $error = "Invalid category.";
    } else {
        $stmt = $pdo->prepare("SELECT current_room_id FROM students WHERE id = ?");
        $stmt->execute([$_SESSION['student_id']]);
        $room_id = $stmt->fetchColumn();

        $stmt = $pdo->prepare("INSERT INTO complaints (student_id, room_id, category, description) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_SESSION['student_id'], $room_id ?: null, $category, $description]);
        $success = "Complaint submitted successfully.";
    }
}

$stmt = $pdo->prepare("SELECT * FROM complaints WHERE student_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['student_id']]);
$complaints = $stmt->fetchAll();

$pageTitle = 'Complaints';
require '../includes/student-header.php';
?>

<div class="p-8 max-w-3xl mx-auto">
    <h1 class="text-2xl font-bold mb-6 dark:text-white">Complaints</h1>

    <?php if ($success): ?>
        <div class="bg-green-100 text-green-700 p-3 rounded mb-4"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="bg-red-100 text-red-700 p-3 rounded mb-4"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow mb-8">
        <h2 class="text-lg font-semibold mb-4 dark:text-white">Submit a Complaint</h2>
        <form method="POST" class="space-y-4">
            <?= csrf_field() ?>
            <select name="category" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">
                <option value="">Select Category</option>
                <?php foreach ($allowedCategories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                <?php endforeach; ?>
            </select>
            <textarea name="description" placeholder="Describe the issue..." required rows="4" class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded"></textarea>
            <button type="submit" class="bg-blue-600 text-white p-2 rounded hover:bg-blue-700 w-full">Submit Complaint</button>
        </form>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-gray-200 dark:bg-gray-700">
                <tr>
                    <th class="p-3 dark:text-white">Category</th>
                    <th class="p-3 dark:text-white">Description</th>
                    <th class="p-3 dark:text-white">Status</th>
                    <th class="p-3 dark:text-white">Submitted</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($complaints as $c): ?>
                    <tr class="border-t dark:border-gray-700">
                        <td class="p-3 dark:text-gray-200"><?= htmlspecialchars($c['category']) ?></td>
                        <td class="p-3 dark:text-gray-200"><?= htmlspecialchars($c['description']) ?></td>
                        <td class="p-3">
                            <span class="px-2 py-1 rounded text-xs
                                <?= $c['status'] === 'resolved' ? 'bg-green-100 text-green-700' :
                                    ($c['status'] === 'in_progress' ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-700') ?>">
                                <?= htmlspecialchars(str_replace('_', ' ', $c['status'])) ?>
                            </span>
                        </td>
                        <td class="p-3 text-sm dark:text-gray-300"><?= htmlspecialchars($c['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($complaints)): ?>
                    <tr><td colspan="4" class="p-3 text-center text-gray-500 dark:text-gray-400">No complaints submitted yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require '../includes/footer.php'; ?>