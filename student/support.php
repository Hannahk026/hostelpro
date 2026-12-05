<?php
require '../includes/student-auth.php';
require '../includes/csrf.php';
require '../config/db.php';
require '../config/support-config.php';

$whatsappNumber = WHATSAPP_NUMBER;

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Reject the request before doing any work if the CSRF token is wrong
    csrf_verify();

    $message = trim($_POST['message'] ?? '');

    if ($message === '') {
        $error = "Please type a message.";
    } elseif (mb_strlen($message) > 1000) {
        $error = "Your message is too long (maximum 1000 characters).";
    } else {
        $stmt = $pdo->prepare("INSERT INTO support_requests (student_id, message, channel) VALUES (?, ?, 'in_app')");
        $stmt->execute([$_SESSION['student_id'], $message]);
        $success = "Support request submitted. Our team will get back to you.";
    }
}

$stmt = $pdo->prepare("SELECT * FROM support_requests WHERE student_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['student_id']]);
$requests = $stmt->fetchAll();

$pageTitle = 'Support';
require '../includes/student-header.php';
?>

<div class="p-8 max-w-2xl mx-auto space-y-8">
    <h1 class="text-2xl font-bold dark:text-white">Support Center</h1>

    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow">
        <h2 class="text-lg font-semibold mb-2 dark:text-white">Chat with us on WhatsApp</h2>
        <p class="text-gray-500 dark:text-gray-400 text-sm mb-4">Get instant help from our support team.</p>
        <a href="https://wa.me/<?= htmlspecialchars($whatsappNumber) ?>?text=Hi%2C%20I%20need%20help%20with%20HostelPro"
           target="_blank"
           rel="noopener noreferrer"
           class="inline-block bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
            Open WhatsApp Chat
        </a>
    </div>

    <?php if ($success): ?>
        <div class="bg-green-100 text-green-700 p-3 rounded"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="bg-red-100 text-red-700 p-3 rounded"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow">
        <h2 class="text-lg font-semibold mb-4 dark:text-white">Send a Support Message</h2>
        <form method="POST" class="space-y-4">
            <?= csrf_field() ?>
            <textarea name="message" placeholder="How can we help?" required rows="4" maxlength="1000" class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded"></textarea>
            <button type="submit" class="bg-blue-600 text-white p-2 rounded hover:bg-blue-700 w-full">Send</button>
        </form>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
        <h2 class="text-lg font-semibold p-6 pb-0 dark:text-white">Your Support History</h2>
        <table class="w-full text-left mt-4">
            <thead class="bg-gray-200 dark:bg-gray-700">
                <tr>
                    <th class="p-3 dark:text-white">Message</th>
                    <th class="p-3 dark:text-white">Status</th>
                    <th class="p-3 dark:text-white">Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $r): ?>
                    <tr class="border-t dark:border-gray-700">
                        <td class="p-3 dark:text-gray-200"><?= htmlspecialchars($r['message']) ?></td>
                        <td class="p-3">
                            <span class="px-2 py-1 rounded text-xs <?= $r['status'] === 'open' ? 'bg-yellow-100 text-yellow-700' : 'bg-gray-200 text-gray-600' ?>">
                                <?= htmlspecialchars($r['status']) ?>
                            </span>
                        </td>
                        <td class="p-3 text-sm dark:text-gray-300"><?= htmlspecialchars($r['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($requests)): ?>
                    <tr><td colspan="3" class="p-3 text-center text-gray-500 dark:text-gray-400">No support messages yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require '../includes/footer.php'; ?>