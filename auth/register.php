<?php
// auth/register.php
session_start();
require '../config/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $matric_number = trim($_POST['matric_number']);
    $department = trim($_POST['department']);
    $level = trim($_POST['level']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $error = "Email already registered.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("INSERT INTO users (role, email, password) VALUES ('student', ?, ?)");
                $stmt->execute([$email, $hashed_password]);
                $user_id = $pdo->lastInsertId();

                $stmt = $pdo->prepare("INSERT INTO students (user_id, full_name, phone, matric_number, department, level) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$user_id, $full_name, $phone, $matric_number, $department, $level]);

                $pdo->commit();

                header("Location: login.php?registered=1");
                exit;
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - HostelPro</title>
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
<body class="bg-gray-100 dark:bg-gray-900 flex items-center justify-center min-h-screen py-10 transition-colors">

    <button onclick="toggleTheme()" class="fixed top-6 right-6 text-sm px-3 py-2 rounded-full border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800 transition">
        <span id="themeIcon">🌙</span>
    </button>

    <div class="bg-white dark:bg-gray-800 p-10 rounded-lg shadow-md w-full max-w-2xl">
        <h1 class="text-2xl font-bold mb-2 text-center dark:text-white">Student Registration</h1>
        <p class="text-gray-500 dark:text-gray-400 text-center mb-8">Create your HostelPro account</p>

        <?php if ($error): ?>
            <div class="bg-red-100 text-red-700 p-3 rounded mb-6"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="grid grid-cols-2 gap-4">
            <div class="col-span-2">
                <label class="block text-sm text-gray-600 dark:text-gray-300 mb-1">Full Name</label>
                <input type="text" name="full_name" placeholder="e.g. John Doe" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">
            </div>

            <div>
                <label class="block text-sm text-gray-600 dark:text-gray-300 mb-1">Email</label>
                <input type="email" name="email" placeholder="you@example.com" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">
            </div>

            <div>
                <label class="block text-sm text-gray-600 dark:text-gray-300 mb-1">Phone Number</label>
                <input type="text" name="phone" placeholder="080..." class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">
            </div>

            <div>
                <label class="block text-sm text-gray-600 dark:text-gray-300 mb-1">Matric Number</label>
                <input type="text" name="matric_number" placeholder="e.g. CSC/2021/001" required class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">
            </div>

            <div>
                <label class="block text-sm text-gray-600 dark:text-gray-300 mb-1">Department</label>
                <input type="text" name="department" placeholder="e.g. Computer Science" class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">
            </div>

            <div>
                <label class="block text-sm text-gray-600 dark:text-gray-300 mb-1">Level</label>
                <input type="text" name="level" placeholder="e.g. 200" class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 rounded">
            </div>

            <div></div>

            <div>
                <label class="block text-sm text-gray-600 dark:text-gray-300 mb-1">Password</label>
                <div class="relative">
                    <input type="password" id="password" name="password" placeholder="••••••••" required
                        class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 pr-10 rounded">
                    <button type="button" onclick="togglePassword('password', 'eyeIcon1')"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 dark:text-gray-400">
                        <svg id="eyeIcon1" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                    </button>
                </div>
            </div>

            <div>
                <label class="block text-sm text-gray-600 dark:text-gray-300 mb-1">Confirm Password</label>
                <div class="relative">
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="••••••••" required
                        class="w-full border dark:border-gray-600 dark:bg-gray-700 dark:text-white p-2 pr-10 rounded">
                    <button type="button" onclick="togglePassword('confirm_password', 'eyeIcon2')"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 dark:text-gray-400">
                        <svg id="eyeIcon2" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="col-span-2 mt-2">
                <button type="submit" class="w-full bg-blue-600 text-white p-3 rounded hover:bg-blue-700 font-medium">
                    Register
                </button>
            </div>
        </form>

        <p class="text-center mt-6 text-sm dark:text-gray-300">Already have an account? <a href="login.php" class="text-blue-600 dark:text-blue-400 hover:underline">Login</a></p>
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