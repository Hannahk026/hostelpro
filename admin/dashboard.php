<?php
require '../includes/admin-auth.php';
require '../config/db.php';

$totalStudents = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$totalRooms = $pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
$availableRooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'available'")->fetchColumn();
$fullRooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'full'")->fetchColumn();
$pendingComplaints = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'pending'")->fetchColumn();
$pendingRequests = $pdo->query("SELECT COUNT(*) FROM room_change_requests WHERE status = 'pending'")->fetchColumn();
$openSupport = $pdo->query("SELECT COUNT(*) FROM support_requests WHERE status = 'open'")->fetchColumn();
$totalCollected = $pdo->query("SELECT SUM(amount) FROM payments WHERE status = 'completed'")->fetchColumn() ?? 0;

$recentComplaints = $pdo->query("
    SELECT c.*, s.full_name FROM complaints c
    JOIN students s ON c.student_id = s.id
    ORDER BY c.created_at DESC LIMIT 5
")->fetchAll();

$pageTitle = 'Dashboard';
require '../includes/admin-header.php';
?>

<div class="p-8 max-w-6xl mx-auto">
    <h1 class="text-2xl font-bold mb-2">Dashboard Overview</h1>
    <p class="text-gray-500 mb-6">Welcome back, <?= htmlspecialchars($_SESSION['email']) ?></p>

    <div class="grid grid-cols-4 gap-4 mb-8">
        <div class="bg-white p-6 rounded-lg shadow">
            <p class="text-gray-500 text-sm">Total Students</p>
            <p class="text-2xl font-bold"><?= $totalStudents ?></p>
        </div>
        <div class="bg-white p-6 rounded-lg shadow">
            <p class="text-gray-500 text-sm">Rooms Available</p>
            <p class="text-2xl font-bold"><?= $availableRooms ?> / <?= $totalRooms ?></p>
        </div>
        <div class="bg-white p-6 rounded-lg shadow">
            <p class="text-gray-500 text-sm">Total Collected</p>
            <p class="text-2xl font-bold">₦<?= number_format($totalCollected, 0) ?></p>
        </div>
        <div class="bg-white p-6 rounded-lg shadow">
            <p class="text-gray-500 text-sm">Full Rooms</p>
            <p class="text-2xl font-bold"><?= $fullRooms ?></p>
        </div>
    </div>

    <div class="grid grid-cols-3 gap-4 mb-8">
        <a href="complaints.php" class="bg-white p-6 rounded-lg shadow hover:shadow-md transition">
            <p class="text-gray-500 text-sm">Pending Complaints</p>
            <p class="text-2xl font-bold text-red-600"><?= $pendingComplaints ?></p>
        </a>
        <a href="room-requests.php" class="bg-white p-6 rounded-lg shadow hover:shadow-md transition">
            <p class="text-gray-500 text-sm">Pending Room Requests</p>
            <p class="text-2xl font-bold text-yellow-600"><?= $pendingRequests ?></p>
        </a>
        <a href="support.php" class="bg-white p-6 rounded-lg shadow hover:shadow-md transition">
            <p class="text-gray-500 text-sm">Open Support Messages</p>
            <p class="text-2xl font-bold text-blue-600"><?= $openSupport ?></p>
        </a>
    </div>

    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold mb-4">Recent Complaints</h2>
        <?php foreach ($recentComplaints as $c): ?>
            <div class="border-t py-3 flex justify-between">
                <div>
                    <p class="font-medium"><?= htmlspecialchars($c['full_name']) ?></p>
                    <p class="text-sm text-gray-500"><?= htmlspecialchars($c['category']) ?></p>
                </div>
                <span class="text-xs px-2 py-1 rounded
                    <?= $c['status'] === 'resolved' ? 'bg-green-100 text-green-700' :
                        ($c['status'] === 'in_progress' ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-700') ?>">
                    <?= htmlspecialchars(str_replace('_', ' ', $c['status'])) ?>
                </span>
            </div>
        <?php endforeach; ?>
        <?php if (empty($recentComplaints)): ?>
            <p class="text-gray-500 text-sm">No complaints yet.</p>
        <?php endif; ?>
    </div>
</div>

<?php require '../includes/footer.php'; ?>