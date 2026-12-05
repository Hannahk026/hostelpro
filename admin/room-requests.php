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
    $request_id = (int) ($_POST['request_id'] ?? 0);

    if ($action === 'approve') {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT * FROM room_change_requests WHERE id = ? AND status = 'pending'");
            $stmt->execute([$request_id]);
            $request = $stmt->fetch();

            if (!$request) {
                throw new Exception("Request not found or already handled.");
            }

            $stmt = $pdo->prepare("SELECT capacity, occupied_count FROM rooms WHERE id = ? FOR UPDATE");
            $stmt->execute([$request['requested_room_id']]);
            $newRoom = $stmt->fetch();

            if ($newRoom['occupied_count'] >= $newRoom['capacity']) {
                throw new Exception("Requested room is now full.");
            }

            $stmt = $pdo->prepare("UPDATE allocations SET status = 'vacated', vacated_date = CURDATE() WHERE student_id = ? AND room_id = ? AND status = 'active'");
            $stmt->execute([$request['student_id'], $request['current_room_id']]);

            $stmt = $pdo->prepare("SELECT occupied_count FROM rooms WHERE id = ?");
            $stmt->execute([$request['current_room_id']]);
            $oldCount = max(0, $stmt->fetchColumn() - 1);
            $stmt = $pdo->prepare("UPDATE rooms SET occupied_count = ?, status = 'available' WHERE id = ?");
            $stmt->execute([$oldCount, $request['current_room_id']]);

            $stmt = $pdo->prepare("INSERT INTO allocations (student_id, room_id, allocated_date, status) VALUES (?, ?, CURDATE(), 'active')");
            $stmt->execute([$request['student_id'], $request['requested_room_id']]);

            $stmt = $pdo->prepare("UPDATE students SET current_room_id = ? WHERE id = ?");
            $stmt->execute([$request['requested_room_id'], $request['student_id']]);

            $newCount = $newRoom['occupied_count'] + 1;
            $newStatus = ($newCount >= $newRoom['capacity']) ? 'full' : 'available';
            $stmt = $pdo->prepare("UPDATE rooms SET occupied_count = ?, status = ? WHERE id = ?");
            $stmt->execute([$newCount, $newStatus, $request['requested_room_id']]);

            $stmt = $pdo->prepare("UPDATE room_change_requests SET status = 'approved', resolved_at = NOW() WHERE id = ?");
            $stmt->execute([$request_id]);

            $pdo->commit();
            $success = "Room change approved and processed.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    } elseif ($action === 'reject') {
        $stmt = $pdo->prepare("UPDATE room_change_requests SET status = 'rejected', resolved_at = NOW() WHERE id = ? AND status = 'pending'");
        $stmt->execute([$request_id]);
        $success = "Request rejected.";
    }
}

$requests = $pdo->query("
    SELECT rcr.*, s.full_name, s.matric_number,
           cr.room_number as current_room_number,
           nr.room_number as requested_room_number
    FROM room_change_requests rcr
    JOIN students s ON rcr.student_id = s.id
    LEFT JOIN rooms cr ON rcr.current_room_id = cr.id
    JOIN rooms nr ON rcr.requested_room_id = nr.id
    ORDER BY rcr.status = 'pending' DESC, rcr.created_at DESC
")->fetchAll();

$pageTitle = 'Room Change Requests';
require '../includes/admin-header.php';
?>

<div class="p-8 max-w-4xl mx-auto">
    <h1 class="text-2xl font-bold mb-6 dark:text-white">Room Change Requests</h1>

    <?php if ($success): ?>
        <div class="bg-green-100 text-green-700 p-3 rounded mb-4"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="bg-red-100 text-red-700 p-3 rounded mb-4"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="space-y-4">
        <?php foreach ($requests as $r): ?>
            <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow flex justify-between items-center">
                <div>
                    <p class="font-semibold dark:text-white"><?= htmlspecialchars($r['full_name']) ?> (<?= htmlspecialchars($r['matric_number']) ?>)</p>
                    <p class="text-sm text-gray-600 dark:text-gray-300">
                        <?= htmlspecialchars($r['current_room_number'] ?? 'N/A') ?> → <?= htmlspecialchars($r['requested_room_number']) ?>
                    </p>
                    <?php if ($r['reason']): ?>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">"<?= htmlspecialchars($r['reason']) ?>"</p>
                    <?php endif; ?>
                </div>
                <div class="text-right">
                    <span class="px-2 py-1 rounded text-xs
                        <?= $r['status'] === 'approved' ? 'bg-green-100 text-green-700' :
                            ($r['status'] === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-700') ?>">
                        <?= htmlspecialchars($r['status']) ?>
                    </span>
                    <?php if ($r['status'] === 'pending'): ?>
                        <div class="mt-2 flex justify-end gap-3">
                            <form method="POST" class="inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="approve">
                                <input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>">
                                <button type="submit" class="text-green-600 hover:underline text-sm">Approve</button>
                            </form>
                            <form method="POST" class="inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="reject">
                                <input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>">
                                <button type="submit" class="text-red-600 hover:underline text-sm">Reject</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (empty($requests)): ?>
            <p class="text-center text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-800 p-6 rounded-lg shadow">No requests yet.</p>
        <?php endif; ?>
    </div>
</div>

<?php require '../includes/footer.php'; ?>