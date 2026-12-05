<?php
require '../includes/student-auth.php';
require '../includes/csrf.php';
require '../config/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Reject the request before doing any work if the CSRF token is wrong
    csrf_verify();

    $requested_room_id = (int) ($_POST['requested_room_id'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');

    $stmt = $pdo->prepare("SELECT current_room_id FROM students WHERE id = ?");
    $stmt->execute([$_SESSION['student_id']]);
    $current_room_id = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT id FROM rooms WHERE id = ?");
    $stmt->execute([$requested_room_id]);
    $roomExists = $stmt->fetch();

    if (!$current_room_id) {
        $error = "You need to be allocated a room before requesting a change.";
    } elseif (!$roomExists) {
        $error = "Please select a valid room.";
    } elseif ($current_room_id == $requested_room_id) {
        $error = "You're already in this room.";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM room_change_requests WHERE student_id = ? AND status = 'pending'");
        $stmt->execute([$_SESSION['student_id']]);

        if ($stmt->fetch()) {
            $error = "You already have a pending room change request.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO room_change_requests (student_id, current_room_id, requested_room_id, reason) VALUES (?, ?, ?, ?)");
            $stmt->execute([$_SESSION['student_id'], $current_room_id, $requested_room_id, $reason]);
            $success = "Room change request submitted.";
        }
    }
}

$stmt = $pdo->prepare("
    SELECT r.* FROM rooms r
    JOIN students s ON s.current_room_id = r.id
    WHERE s.id = ?
");
$stmt->execute([$_SESSION['student_id']]);
$currentRoom = $stmt->fetch();

$allRooms = $pdo->query("SELECT * FROM rooms ORDER BY block, room_number")->fetchAll();

$stmt = $pdo->prepare("
    SELECT a.*, r.room_number, r.block
    FROM allocations a
    JOIN rooms r ON a.room_id = r.id
    WHERE a.student_id = ?
    ORDER BY a.allocated_date DESC
");
$stmt->execute([$_SESSION['student_id']]);
$history = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT rcr.*, r.room_number as requested_room_number
    FROM room_change_requests rcr
    JOIN rooms r ON rcr.requested_room_id = r.id
    WHERE rcr.student_id = ?
    ORDER BY rcr.created_at DESC
");
$stmt->execute([$_SESSION['student_id']]);
$myRequests = $stmt->fetchAll();

$pageTitle = 'Rooms';
require '../includes/student-header.php';
?>

<div class="p-8 max-w-4xl mx-auto space-y-8">
    <h1 class="text-2xl font-bold dark:text-white">Rooms</h1>

    <?php if ($success): ?>
        <div class="bg-green-100 text-green-700 p-3 rounded"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="bg-red-100 text-red-700 p-3 rounded"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow">
        <h2 class="text-lg font-semibold mb-2 dark:text-white">Your Current Room</h2>
        <?php if ($currentRoom): ?>
            <p class="dark:text-gray-200">Room <strong><?= htmlspecialchars($currentRoom['room_number']) ?></strong> - Block <?= htmlspecialchars($currentRoom['block']) ?></p>
            <p class="text-sm text-gray-500 dark:text-gray-400">₦<?= number_format($currentRoom['price'], 2) ?> · <?= $currentRoom['occupied_count'] ?>/<?= $currentRoom['capacity'] ?> occupied</p>
        <?php else: ?>
            <p class="text-gray-500 dark:text-gray-400">You have not been allocated a room yet. Contact admin.</p>
        <?php endif; ?>
    </div>

    <?php if ($currentRoom): ?>
    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow">
        <h2 class="text-lg font-semibold mb-4 dark:text-white">Request Room Change</h2>
        <form method="POST" class="space-y-4">
            <?= csrf_field() ?>
            <select name="requested_room_id" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">
                <option value="">Select a room</option>
                <?php foreach ($allRooms as $r): ?>
                    <?php if ($r['id'] != $currentRoom['id'] && $r['occupied_count'] < $r['capacity']): ?>
                        <option value="<?= (int) $r['id'] ?>">
                            <?= htmlspecialchars($r['room_number']) ?> - Block <?= htmlspecialchars($r['block']) ?>
                            (<?= $r['occupied_count'] ?>/<?= $r['capacity'] ?>)
                        </option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
            <textarea name="reason" placeholder="Reason for request" rows="3" class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded"></textarea>
            <button type="submit" class="bg-blue-600 text-white p-2 rounded hover:bg-blue-700 w-full">Submit Request</button>
        </form>
    </div>
    <?php endif; ?>

    <?php if (!empty($myRequests)): ?>
    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow">
        <h2 class="text-lg font-semibold mb-4 dark:text-white">My Change Requests</h2>
        <?php foreach ($myRequests as $r): ?>
            <div class="border-t dark:border-gray-700 py-3 flex justify-between items-center">
                <div>
                    <p class="dark:text-gray-200">Requested: <?= htmlspecialchars($r['requested_room_number']) ?></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400"><?= htmlspecialchars($r['created_at']) ?></p>
                </div>
                <span class="px-2 py-1 rounded text-xs
                    <?= $r['status'] === 'approved' ? 'bg-green-100 text-green-700' :
                        ($r['status'] === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-700') ?>">
                    <?= htmlspecialchars($r['status']) ?>
                </span>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
        <h2 class="text-lg font-semibold p-6 pb-0 dark:text-white">Room Availability</h2>
        <table class="w-full text-left mt-4">
            <thead class="bg-gray-200 dark:bg-gray-700">
                <tr>
                    <th class="p-3 dark:text-white">Room #</th>
                    <th class="p-3 dark:text-white">Block</th>
                    <th class="p-3 dark:text-white">Capacity</th>
                    <th class="p-3 dark:text-white">Price</th>
                    <th class="p-3 dark:text-white">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($allRooms as $r): ?>
                    <tr class="border-t dark:border-gray-700">
                        <td class="p-3 dark:text-gray-200"><?= htmlspecialchars($r['room_number']) ?></td>
                        <td class="p-3 dark:text-gray-200"><?= htmlspecialchars($r['block']) ?></td>
                        <td class="p-3 dark:text-gray-200"><?= $r['occupied_count'] ?>/<?= $r['capacity'] ?></td>
                        <td class="p-3 dark:text-gray-200">₦<?= number_format($r['price'], 2) ?></td>
                        <td class="p-3">
                            <span class="px-2 py-1 rounded text-xs
                                <?= $r['status'] === 'available' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                                <?= htmlspecialchars($r['status']) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
        <h2 class="text-lg font-semibold p-6 pb-0 dark:text-white">Allocation History</h2>
        <table class="w-full text-left mt-4">
            <thead class="bg-gray-200 dark:bg-gray-700">
                <tr>
                    <th class="p-3 dark:text-white">Room</th>
                    <th class="p-3 dark:text-white">Allocated</th>
                    <th class="p-3 dark:text-white">Vacated</th>
                    <th class="p-3 dark:text-white">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($history as $h): ?>
                    <tr class="border-t dark:border-gray-700">
                        <td class="p-3 dark:text-gray-200"><?= htmlspecialchars($h['room_number']) ?> - Block <?= htmlspecialchars($h['block']) ?></td>
                        <td class="p-3 dark:text-gray-200"><?= htmlspecialchars($h['allocated_date']) ?></td>
                        <td class="p-3 dark:text-gray-200"><?= $h['vacated_date'] ? htmlspecialchars($h['vacated_date']) : '—' ?></td>
                        <td class="p-3 dark:text-gray-200"><?= htmlspecialchars($h['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($history)): ?>
                    <tr><td colspan="4" class="p-3 text-center text-gray-500 dark:text-gray-400">No history yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require '../includes/footer.php'; ?>