<?php
require '../includes/admin-auth.php';
require '../config/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'allocate') {
    $student_id = (int) $_POST['student_id'];
    $room_id = (int) $_POST['room_id'];

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT capacity, occupied_count FROM rooms WHERE id = ? FOR UPDATE");
        $stmt->execute([$room_id]);
        $room = $stmt->fetch();

        if (!$room || $room['occupied_count'] >= $room['capacity']) {
            throw new Exception("Room is no longer available.");
        }

        $stmt = $pdo->prepare("INSERT INTO allocations (student_id, room_id, allocated_date, status) VALUES (?, ?, CURDATE(), 'active')");
        $stmt->execute([$student_id, $room_id]);

        $stmt = $pdo->prepare("UPDATE students SET current_room_id = ? WHERE id = ?");
        $stmt->execute([$room_id, $student_id]);

        $newCount = $room['occupied_count'] + 1;
        $newStatus = ($newCount >= $room['capacity']) ? 'full' : 'available';
        $stmt = $pdo->prepare("UPDATE rooms SET occupied_count = ?, status = ? WHERE id = ?");
        $stmt->execute([$newCount, $newStatus, $room_id]);

        $pdo->commit();
        $success = "Student allocated successfully.";
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}

if (isset($_GET['vacate'])) {
    $allocation_id = (int) $_GET['vacate'];

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT * FROM allocations WHERE id = ? AND status = 'active'");
        $stmt->execute([$allocation_id]);
        $allocation = $stmt->fetch();

        if (!$allocation) {
            throw new Exception("Allocation not found or already vacated.");
        }

        $stmt = $pdo->prepare("UPDATE allocations SET status = 'vacated', vacated_date = CURDATE() WHERE id = ?");
        $stmt->execute([$allocation_id]);

        $stmt = $pdo->prepare("UPDATE students SET current_room_id = NULL WHERE id = ?");
        $stmt->execute([$allocation['student_id']]);

        $stmt = $pdo->prepare("SELECT capacity, occupied_count FROM rooms WHERE id = ? FOR UPDATE");
        $stmt->execute([$allocation['room_id']]);
        $room = $stmt->fetch();

        $newCount = max(0, $room['occupied_count'] - 1);
        $stmt = $pdo->prepare("UPDATE rooms SET occupied_count = ?, status = 'available' WHERE id = ?");
        $stmt->execute([$newCount, $allocation['room_id']]);

        $pdo->commit();
        $success = "Student vacated successfully.";
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}

$unallocatedStudents = $pdo->query("SELECT id, full_name, matric_number FROM students WHERE current_room_id IS NULL ORDER BY full_name")->fetchAll();
$availableRooms = $pdo->query("SELECT id, room_number, block, capacity, occupied_count FROM rooms WHERE occupied_count < capacity ORDER BY room_number")->fetchAll();

$allocations = $pdo->query("
    SELECT a.id, a.allocated_date, a.vacated_date, a.status,
           s.full_name, s.matric_number,
           r.room_number, r.block
    FROM allocations a
    JOIN students s ON a.student_id = s.id
    JOIN rooms r ON a.room_id = r.id
    ORDER BY a.allocated_date DESC
")->fetchAll();

$pageTitle = 'Hostel Allocation';
require '../includes/admin-header.php';
?>

<div class="p-8 max-w-5xl mx-auto">
    <h1 class="text-2xl font-bold mb-6 dark:text-white">Hostel Allocation</h1>

    <?php if ($success): ?>
        <div class="bg-green-100 text-green-700 p-3 rounded mb-4"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="bg-red-100 text-red-700 p-3 rounded mb-4"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow mb-8">
        <h2 class="text-lg font-semibold mb-4 dark:text-white">Allocate Student to Room</h2>
        <form method="POST" class="grid grid-cols-3 gap-4">
            <input type="hidden" name="action" value="allocate">

            <select name="student_id" required class="border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">
                <option value="">Select Student</option>
                <?php foreach ($unallocatedStudents as $s): ?>
                    <option value="<?= $s['id'] ?>">
                        <?= htmlspecialchars($s['full_name']) ?> (<?= htmlspecialchars($s['matric_number']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="room_id" required class="border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">
                <option value="">Select Room</option>
                <?php foreach ($availableRooms as $r): ?>
                    <option value="<?= $r['id'] ?>">
                        <?= htmlspecialchars($r['room_number']) ?> - Block <?= htmlspecialchars($r['block']) ?>
                        (<?= $r['occupied_count'] ?>/<?= $r['capacity'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="bg-blue-600 text-white p-2 rounded hover:bg-blue-700">Allocate</button>
        </form>
        <?php if (empty($unallocatedStudents)): ?>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">No unallocated students available.</p>
        <?php endif; ?>
        <?php if (empty($availableRooms)): ?>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">No rooms with available space.</p>
        <?php endif; ?>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-gray-200 dark:bg-gray-700">
                <tr>
                    <th class="p-3 dark:text-white">Student</th>
                    <th class="p-3 dark:text-white">Room</th>
                    <th class="p-3 dark:text-white">Allocated</th>
                    <th class="p-3 dark:text-white">Vacated</th>
                    <th class="p-3 dark:text-white">Status</th>
                    <th class="p-3 dark:text-white">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($allocations as $a): ?>
                    <tr class="border-t dark:border-gray-700">
                        <td class="p-3 dark:text-gray-200"><?= htmlspecialchars($a['full_name']) ?> (<?= htmlspecialchars($a['matric_number']) ?>)</td>
                        <td class="p-3 dark:text-gray-200"><?= htmlspecialchars($a['room_number']) ?> - Block <?= htmlspecialchars($a['block']) ?></td>
                        <td class="p-3 dark:text-gray-200"><?= htmlspecialchars($a['allocated_date']) ?></td>
                        <td class="p-3 dark:text-gray-200"><?= $a['vacated_date'] ? htmlspecialchars($a['vacated_date']) : '—' ?></td>
                        <td class="p-3">
                            <span class="px-2 py-1 rounded text-xs
                                <?= $a['status'] === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600' ?>">
                                <?= htmlspecialchars($a['status']) ?>
                            </span>
                        </td>
                        <td class="p-3">
                            <?php if ($a['status'] === 'active'): ?>
                                <a href="?vacate=<?= $a['id'] ?>"
                                   onclick="return confirm('Vacate this student?')"
                                   class="text-red-600 hover:underline">Vacate</a>
                            <?php else: ?>
                                <span class="text-gray-400">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($allocations)): ?>
                    <tr><td colspan="6" class="p-3 text-center text-gray-500 dark:text-gray-400">No allocations yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require '../includes/footer.php'; ?>