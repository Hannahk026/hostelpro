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

    if ($action === 'add') {
        $room_number = trim($_POST['room_number']);
        $block = trim($_POST['block']);
        $capacity = (int) $_POST['capacity'];
        $price = (float) $_POST['price'];

        $stmt = $pdo->prepare("SELECT id FROM rooms WHERE room_number = ?");
        $stmt->execute([$room_number]);

        if ($stmt->fetch()) {
            $error = "Room number already exists.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO rooms (room_number, block, capacity, price) VALUES (?, ?, ?, ?)");
            $stmt->execute([$room_number, $block, $capacity, $price]);
            $success = "Room added successfully.";
        }
    }

    if ($action === 'edit') {
        $id = (int) $_POST['id'];
        $room_number = trim($_POST['room_number']);
        $block = trim($_POST['block']);
        $capacity = (int) $_POST['capacity'];
        $price = (float) $_POST['price'];

        $stmt = $pdo->prepare("UPDATE rooms SET room_number = ?, block = ?, capacity = ?, price = ? WHERE id = ?");
        $stmt->execute([$room_number, $block, $capacity, $price, $id]);
        $success = "Room updated successfully.";
    }

    if ($action === 'delete') {
        $id = (int) $_POST['id'];

        $stmt = $pdo->prepare("SELECT id FROM allocations WHERE room_id = ? AND status = 'active'");
        $stmt->execute([$id]);

        if ($stmt->fetch()) {
            $error = "Cannot delete room with active allocations. Vacate students first.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM rooms WHERE id = ?");
            $stmt->execute([$id]);
            $success = "Room deleted.";
        }
    }
}

$stmt = $pdo->query("SELECT * FROM rooms ORDER BY block, room_number");
$rooms = $stmt->fetchAll();

$editingRoom = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $editingRoom = $stmt->fetch();
}

$pageTitle = 'Room Management';
require '../includes/admin-header.php';
?>

<div class="p-8 max-w-5xl mx-auto">
    <h1 class="text-2xl font-bold mb-6 dark:text-white">Room Management</h1>

    <?php if ($success): ?>
        <div class="bg-green-100 text-green-700 p-3 rounded mb-4"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="bg-red-100 text-red-700 p-3 rounded mb-4"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow mb-8">
        <h2 class="text-lg font-semibold mb-4 dark:text-white">
            <?= $editingRoom ? 'Edit Room' : 'Add New Room' ?>
        </h2>
        <form method="POST" class="grid grid-cols-2 gap-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $editingRoom ? 'edit' : 'add' ?>">
            <?php if ($editingRoom): ?>
                <input type="hidden" name="id" value="<?= (int) $editingRoom['id'] ?>">
            <?php endif; ?>

            <input type="text" name="room_number" placeholder="Room Number"
                value="<?= $editingRoom ? htmlspecialchars($editingRoom['room_number']) : '' ?>"
                required class="border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">

            <input type="text" name="block" placeholder="Block"
                value="<?= $editingRoom ? htmlspecialchars($editingRoom['block']) : '' ?>"
                class="border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">

            <input type="number" name="capacity" placeholder="Capacity"
                value="<?= $editingRoom ? $editingRoom['capacity'] : '' ?>"
                required class="border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">

            <input type="number" step="0.01" name="price" placeholder="Price"
                value="<?= $editingRoom ? $editingRoom['price'] : '' ?>"
                required class="border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">

            <button type="submit" class="col-span-2 bg-blue-600 text-white p-2 rounded hover:bg-blue-700">
                <?= $editingRoom ? 'Update Room' : 'Add Room' ?>
            </button>
        </form>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-gray-200 dark:bg-gray-700">
                <tr>
                    <th class="p-3 dark:text-white">Room #</th>
                    <th class="p-3 dark:text-white">Block</th>
                    <th class="p-3 dark:text-white">Capacity</th>
                    <th class="p-3 dark:text-white">Occupied</th>
                    <th class="p-3 dark:text-white">Price</th>
                    <th class="p-3 dark:text-white">Status</th>
                    <th class="p-3 dark:text-white">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rooms as $room): ?>
                    <tr class="border-t dark:border-gray-700">
                        <td class="p-3 dark:text-gray-200"><?= htmlspecialchars($room['room_number']) ?></td>
                        <td class="p-3 dark:text-gray-200"><?= htmlspecialchars($room['block']) ?></td>
                        <td class="p-3 dark:text-gray-200"><?= $room['capacity'] ?></td>
                        <td class="p-3 dark:text-gray-200"><?= $room['occupied_count'] ?></td>
                        <td class="p-3 dark:text-gray-200">₦<?= number_format($room['price'], 2) ?></td>
                        <td class="p-3">
                            <span class="px-2 py-1 rounded text-xs
                                <?= $room['status'] === 'available' ? 'bg-green-100 text-green-700' :
                                    ($room['status'] === 'full' ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-700') ?>">
                                <?= htmlspecialchars($room['status']) ?>
                            </span>
                        </td>
                        <td class="p-3">
                            <div class="flex items-center gap-3">
                                <a href="?edit=<?= (int) $room['id'] ?>" class="text-blue-600 hover:underline">Edit</a>
                                <form method="POST" class="inline" onsubmit="return confirm('Delete this room?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $room['id'] ?>">
                                    <button type="submit" class="text-red-600 hover:underline">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($rooms)): ?>
                    <tr><td colspan="7" class="p-3 text-center text-gray-500 dark:text-gray-400">No rooms yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require '../includes/footer.php'; ?>