<?php
require '../includes/student-auth.php';
require '../config/db.php';

$stmt = $pdo->prepare("
    SELECT r.* FROM rooms r
    JOIN students s ON s.current_room_id = r.id
    WHERE s.id = ?
");
$stmt->execute([$_SESSION['student_id']]);
$currentRoom = $stmt->fetch();

$stmt = $pdo->prepare("SELECT SUM(amount) FROM payments WHERE student_id = ? AND status = 'completed'");
$stmt->execute([$_SESSION['student_id']]);
$totalPaid = $stmt->fetchColumn() ?? 0;

$stmt = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE student_id = ? AND status != 'resolved'");
$stmt->execute([$_SESSION['student_id']]);
$openComplaints = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM room_change_requests WHERE student_id = ? AND status = 'pending'");
$stmt->execute([$_SESSION['student_id']]);
$pendingRequest = $stmt->fetchColumn();

$pageTitle = 'Dashboard';
require '../includes/student-header.php';
?>

<div class="p-8 max-w-4xl mx-auto">
    <h1 class="text-2xl font-bold mb-2 dark:text-white">Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?></h1>
    <p class="text-gray-500 dark:text-gray-400 mb-6"><?= htmlspecialchars($_SESSION['email']) ?></p>

    <div class="grid grid-cols-2 gap-4 mb-8">
        <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow">
            <p class="text-gray-500 dark:text-gray-400 text-sm">Current Room</p>
            <p class="text-xl font-bold dark:text-white">
                <?= $currentRoom ? htmlspecialchars($currentRoom['room_number'] . ' - Block ' . $currentRoom['block']) : 'Not Allocated' ?>
            </p>
        </div>
        <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow">
            <p class="text-gray-500 dark:text-gray-400 text-sm">Total Paid</p>
            <p class="text-xl font-bold dark:text-white">₦<?= number_format($totalPaid, 2) ?></p>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4">
        <a href="complaints.php" class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow hover:shadow-md transition">
            <p class="text-gray-500 dark:text-gray-400 text-sm">Open Complaints</p>
            <p class="text-xl font-bold text-red-600"><?= $openComplaints ?></p>
        </a>
        <a href="rooms.php" class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow hover:shadow-md transition">
            <p class="text-gray-500 dark:text-gray-400 text-sm">Pending Room Request</p>
            <p class="text-xl font-bold text-yellow-600"><?= $pendingRequest ?></p>
        </a>
    </div>
</div>

<?php require '../includes/footer.php'; ?>