<?php
// auth/login.php
session_start();
require '../config/db.php';
require '../includes/csrf.php';

$error = '';
$success = isset($_GET['registered']) ? "Registration successful! Please log in." : '';

$role = $_GET['role'] ?? 'student';
$heading = $role === 'admin' ? 'Admin Login to HostelPro' : 'Student Login to HostelPro';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Reject the request before doing any work if the CSRF token is wrong
    csrf_verify();

    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $submittedRole = $_POST['role'] ?? 'student';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // Check the account's actual role matches which login page was used
        if ($user['role'] !== $submittedRole) {
            $error = $submittedRole === 'student'
                ? "This is an admin account. Please use Admin Login instead."
                : "This is a student account. Please use Student Login instead.";
            $role = $submittedRole;
            $heading = $role === 'admin' ? 'Admin Login to HostelPro' : 'Student Login to HostelPro';
        } else {
            // Issue a brand-new session ID now that the user is authenticated,
            // and delete the old one. This prevents session fixation.
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['email'] = $user['email'];

            if ($user['role'] === 'admin') {
                header("Location: ../admin/dashboard.php");
            } else {
                $stmt = $pdo->prepare("SELECT * FROM students WHERE user_id = ?");
                $stmt->execute([$user['id']]);
                $student = $stmt->fetch();
                $_SESSION['student_id'] = $student['id'];
                $_SESSION['full_name'] = $student['full_name'];

                header("Location: ../student/dashboard.php");
            }
            exit;
        }
    } else {
        $error = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($heading) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { darkMode: 'class' }
    </script>
    <script>
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
</head>
<body class="bg-gray-100 dark:bg-gray-900 flex items-center justify-center min-h-screen transition-colors">

    <button onclick="toggleTheme()" class="fixed top-6 right-6 text-sm px-3 py-2 rounded-full border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800 transition">
        <span id="themeIcon">🌙</span>
    </button>

    <div class="bg-white dark:bg-gray-800 p-8 rounded-lg shadow-md w-full max-w-md">
        <h1 class="text-2xl font-bold mb-6 text-center dark:text-white"><?= htmlspecialchars($heading) ?></h1>

        <?php if ($success): ?>
            <div class="bg-green-100 text-green-700 p-3 rounded mb-4"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="bg-red-100 text-red-700 p-3 rounded mb-4"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="role" value="<?= htmlspecialchars($role) ?>">
            <input type="email" name="email" placeholder="Email" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">

            <div class="relative">
                <input type="password" id="password" name="password" placeholder="Password" required
                    class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 pr-10 rounded">
                <button type="button" onclick="togglePassword('password', 'eyeIcon1')"
                    class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 dark:text-gray-400">
                    <svg id="eyeIcon1" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                </button>
            </div>

            <button type="submit" class="w-full bg-blue-600 text-white p-2 rounded hover:bg-blue-700">Login</button>
        </form>

        <p class="text-center mt-4 dark:text-gray-300">Don't have an account? <a href="register.php" class="text-blue-600 dark:text-blue-400 hover:underline">Register</a></p>
    </div>

    <script>
        function togglePassword(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (input.type === 'password') {
                input.type = 'text';
                icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L3 3m6.878 6.878L21 21" />';
            } else {
                input.type = 'password';
                icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />';
            }
        }

        function toggleTheme() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            updateThemeIcon();
        }
        function updateThemeIcon() {
            const icon = document.getElementById('themeIcon');
            if (icon) icon.textContent = document.documentElement.classList.contains('dark') ? '☀️' : '🌙';
        }
        updateThemeIcon();
    </script>
</body>
</html>