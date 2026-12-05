<?php
require '../includes/admin-auth.php';
require '../includes/csrf.php';
require '../config/db.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Reject the request before doing any work if the CSRF token is wrong
    csrf_verify();

    $id = (int) $_POST['id'];
    $status = $_POST['status'] ?? '';
    $assigned_to = trim($_POST['assigned_to'] ?? '');

    // A dropdown does not limit what an attacker can send, so check on the server
    if (!in_array($status, ['pending', 'in_progress', 'resolved'], true)) {
        $error = "Invalid status.";
    } else {
        $resolved_at = ($status === 'resolved') ? date('Y-m-d H:i:s') : null;

        $stmt = $pdo->prepare("UPDATE complaints SET status = ?, assigned_to = ?, resolved_at = ? WHERE id = ?");
        $stmt->execute([$status, $assigned_to, $resolved_at, $id]);
        $success = "Complaint updated.";
    }
}

$complaints = $pdo->query("
    SELECT c.*, s.full_name, s.matric_number, r.room_number
    FROM complaints c
    JOIN students s ON c.student_id = s.id
    LEFT JOIN rooms r ON c.room_id = r.id
    ORDER BY 
        CASE c.status WHEN 'pending' THEN 1 WHEN 'in_progress' THEN 2 ELSE 3 END,
        c.created_at DESC
")->fetchAll();

$pageTitle = 'Complaint Management';
require '../includes/admin-header.php';
?>

<div class="p-8 max-w-6xl mx-auto">
    <h1 class="text-2xl font-bold mb-6 dark:text-white">Complaint Management</h1>

    <?php if ($success): ?>
        <div class="bg-green-100 text-green-700 p-3 rounded mb-4"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="bg-red-100 text-red-700 p-3 rounded mb-4"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="space-y-4">
        <?php foreach ($complaints as $c): ?>
            <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow">
                <div class="flex justify-between items-start mb-2">
                    <div>
                        <p class="font-semibold dark:text-white"><?= htmlspecialchars($c['full_name']) ?> (<?= htmlspecialchars($c['matric_number']) ?>)</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Room: <?= $c['room_number'] ? htmlspecialchars($c['room_number']) : 'N/A' ?> ·
                            Category: <?= htmlspecialchars($c['category']) ?> ·
                            <?= htmlspecialchars($c['created_at']) ?>
                        </p>
                    </div>
                    <span class="px-2 py-1 rounded text-xs
                        <?= $c['status'] === 'resolved' ? 'bg-green-100 text-green-700' :
                            ($c['status'] === 'in_progress' ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-700') ?>">
                        <?= htmlspecialchars(str_replace('_', ' ', $c['status'])) ?>
                    </span>
                </div>

                <p class="text-gray-700 dark:text-gray-300 mb-4"><?= htmlspecialchars($c['description']) ?></p>

                <form method="POST" class="flex gap-3 items-end">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">

                    <div class="flex-1">
                        <label class="text-xs text-gray-500 dark:text-gray-400">Assign to</label>
                        <input type="text" name="assigned_to" placeholder="Staff name"
                            value="<?= htmlspecialchars($c['assigned_to'] ?? '') ?>"
                            class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded text-sm">
                    </div>

                    <div>
                        <label class="text-xs text-gray-500 dark:text-gray-400">Status</label>
                        <select name="status" class="border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded text-sm">
                            <option value="pending" <?= $c['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="in_progress" <?= $c['status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                            <option value="resolved" <?= $c['status'] === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                        </select>
                    </div>

                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded text-sm hover:bg-blue-700">
                        Update
                    </button>
                </form>
            </div>
        <?php endforeach; ?>
        <?php if (empty($complaints)): ?>
            <p class="text-center text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-800 p-6 rounded-lg shadow">No complaints yet.</p>
        <?php endif; ?>
    </div>
</div>

<?php require '../includes/footer.php'; ?>