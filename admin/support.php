<?php
require '../includes/admin-auth.php';
require '../includes/csrf.php';
require '../config/db.php';

$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Reject the request before doing any work if the CSRF token is wrong
    csrf_verify();

    if (($_POST['action'] ?? '') === 'close') {
        $id = (int) ($_POST['request_id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE support_requests SET status = 'closed' WHERE id = ?");
        $stmt->execute([$id]);
        $success = "Marked as closed.";
    }
}

$requests = $pdo->query("
    SELECT sr.*, s.full_name, s.matric_number
    FROM support_requests sr
    JOIN students s ON sr.student_id = s.id
    ORDER BY sr.status = 'open' DESC, sr.created_at DESC
")->fetchAll();

$pageTitle = 'Support Center';
require '../includes/admin-header.php';
?>

<div class="p-8 max-w-4xl mx-auto">
    <h1 class="text-2xl font-bold mb-6 dark:text-white">WhatsApp Support Center</h1>

    <?php if ($success): ?>
        <div class="bg-green-100 text-green-700 p-3 rounded mb-4"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <div class="space-y-4">
        <?php foreach ($requests as $r): ?>
            <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow flex justify-between items-center">
                <div>
                    <p class="font-semibold dark:text-white"><?= htmlspecialchars($r['full_name']) ?> (<?= htmlspecialchars($r['matric_number']) ?>)</p>
                    <p class="text-gray-700 dark:text-gray-300 mt-1"><?= htmlspecialchars($r['message']) ?></p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1"><?= htmlspecialchars($r['created_at']) ?> · <?= htmlspecialchars($r['channel']) ?></p>
                </div>
                <div class="text-right">
                    <span class="px-2 py-1 rounded text-xs <?= $r['status'] === 'open' ? 'bg-yellow-100 text-yellow-700' : 'bg-gray-200 text-gray-600' ?>">
                        <?= htmlspecialchars($r['status']) ?>
                    </span>
                    <?php if ($r['status'] === 'open'): ?>
                        <div class="mt-2">
                            <form method="POST" class="inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="close">
                                <input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>">
                                <button type="submit" class="text-blue-600 hover:underline text-sm">Mark Closed</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (empty($requests)): ?>
            <p class="text-center text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-800 p-6 rounded-lg shadow">No support messages yet.</p>
        <?php endif; ?>
    </div>
</div>

<?php require '../includes/footer.php'; ?>