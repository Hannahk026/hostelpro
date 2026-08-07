<?php
require '../includes/admin-auth.php';
require '../config/db.php';

$payments = $pdo->query("
    SELECT p.*, s.full_name, s.matric_number
    FROM payments p
    JOIN students s ON p.student_id = s.id
    ORDER BY p.payment_date DESC
")->fetchAll();

$totalCollected = $pdo->query("SELECT SUM(amount) as total FROM payments WHERE status = 'completed'")->fetch()['total'] ?? 0;
$totalTransactions = count($payments);

$pageTitle = 'Payment Management';
require '../includes/admin-header.php';
?>

<div class="p-8 max-w-6xl mx-auto">
    <h1 class="text-2xl font-bold mb-6 dark:text-white">Payment Management</h1>

    <div class="grid grid-cols-2 gap-4 mb-8">
        <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow">
            <p class="text-gray-500 dark:text-gray-400 text-sm">Total Collected</p>
            <p class="text-2xl font-bold dark:text-white">₦<?= number_format($totalCollected, 2) ?></p>
        </div>
        <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow">
            <p class="text-gray-500 dark:text-gray-400 text-sm">Total Transactions</p>
            <p class="text-2xl font-bold dark:text-white"><?= $totalTransactions ?></p>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-gray-200 dark:bg-gray-700">
                <tr>
                    <th class="p-3 dark:text-white">Student</th>
                    <th class="p-3 dark:text-white">Reference</th>
                    <th class="p-3 dark:text-white">Purpose</th>
                    <th class="p-3 dark:text-white">Amount</th>
                    <th class="p-3 dark:text-white">Status</th>
                    <th class="p-3 dark:text-white">Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($payments as $p): ?>
                    <tr class="border-t dark:border-gray-700">
                        <td class="p-3 dark:text-gray-200"><?= htmlspecialchars($p['full_name']) ?> (<?= htmlspecialchars($p['matric_number']) ?>)</td>
                        <td class="p-3 text-xs dark:text-gray-300"><?= htmlspecialchars($p['transaction_ref']) ?></td>
                        <td class="p-3 dark:text-gray-200"><?= htmlspecialchars($p['purpose']) ?></td>
                        <td class="p-3 dark:text-gray-200">₦<?= number_format($p['amount'], 2) ?></td>
                        <td class="p-3">
                            <span class="px-2 py-1 rounded text-xs
                                <?= $p['status'] === 'completed' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' ?>">
                                <?= htmlspecialchars($p['status']) ?>
                            </span>
                        </td>
                        <td class="p-3 dark:text-gray-200"><?= htmlspecialchars($p['payment_date']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($payments)): ?>
                    <tr><td colspan="6" class="p-3 text-center text-gray-500 dark:text-gray-400">No payments yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require '../includes/footer.php'; ?>