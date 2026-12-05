<?php
require '../includes/student-auth.php';
require '../config/db.php';
require '../config/paystack-config.php';

$error = '';
$success = '';

if (isset($_GET['reference'])) {
    $reference = $_GET['reference'];

    $ch = curl_init("https://api.paystack.co/transaction/verify/" . rawurlencode($reference));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer " . PAYSTACK_SECRET_KEY,
        "Content-Type: application/json"
    ]);
    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response, true);

    if ($result && ($result['status'] ?? false) === true && ($result['data']['status'] ?? '') === 'success') {
        // The payment must have been made with THIS student's login email,
        // otherwise anyone who knew a reference could claim someone else's payment.
        $paidEmail = $result['data']['customer']['email'] ?? '';

        if (strcasecmp($paidEmail, $_SESSION['email']) !== 0) {
            $error = "This payment does not belong to your account.";
        } else {
            $stmt = $pdo->prepare("SELECT id FROM payments WHERE transaction_ref = ?");
            $stmt->execute([$reference]);

            if (!$stmt->fetch()) {
                $amount = $result['data']['amount'] / 100;
                $stmt = $pdo->prepare("INSERT INTO payments (student_id, amount, purpose, transaction_ref, status) VALUES (?, ?, ?, ?, 'completed')");
                $stmt->execute([$_SESSION['student_id'], $amount, 'Hostel Fee', $reference]);
            }
            $success = "Payment successful and verified!";
        }
    } else {
        $error = "Payment verification failed.";
    }
}

$stmt = $pdo->prepare("SELECT * FROM payments WHERE student_id = ? ORDER BY payment_date DESC");
$stmt->execute([$_SESSION['student_id']]);
$payments = $stmt->fetchAll();

$pageTitle = 'Payments';
require '../includes/student-header.php';
?>

<script src="https://js.paystack.co/v1/inline.js"></script>

<div class="p-8 max-w-3xl mx-auto">
    <h1 class="text-2xl font-bold mb-6 dark:text-white">Payments</h1>

    <?php if ($success): ?>
        <div class="bg-green-100 text-green-700 p-3 rounded mb-4"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="bg-red-100 text-red-700 p-3 rounded mb-4"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow mb-8">
        <h2 class="text-lg font-semibold mb-4 dark:text-white">Pay Hostel Fee</h2>
        <input type="number" id="amount" placeholder="Amount (₦)" class="border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded w-full mb-4">
        <button onclick="payWithPaystack()" class="bg-blue-600 text-white p-2 rounded hover:bg-blue-700 w-full">
            Pay Now
        </button>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-gray-200 dark:bg-gray-700">
                <tr>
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
                    <tr><td colspan="5" class="p-3 text-center text-gray-500 dark:text-gray-400">No payments yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    function payWithPaystack() {
        const amount = document.getElementById('amount').value;
        if (!amount || amount <= 0) {
            alert('Please enter a valid amount.');
            return;
        }

        const handler = PaystackPop.setup({
            key: <?= json_encode(PAYSTACK_PUBLIC_KEY, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
            email: <?= json_encode($_SESSION['email'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
            amount: amount * 100,
            currency: 'NGN',
            callback: function(response) {
                window.location.href = 'payments.php?reference=' + encodeURIComponent(response.reference);
            },
            onClose: function() {
                alert('Payment window closed.');
            }
        });
        handler.openIframe();
    }
</script>

<?php require '../includes/footer.php'; ?>