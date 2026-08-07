<?php
// includes/admin-header.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - HostelPro' : 'HostelPro Admin' ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = { darkMode: 'class' }
</script>
    <script>
        // Apply saved theme immediately, before page paints, to avoid a flash
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
</head>
<body class="bg-gray-100 dark:bg-gray-900 transition-colors">

<nav class="bg-blue-700 dark:bg-gray-800 px-6 py-4 flex justify-between items-center relative">
    <a href="dashboard.php" class="font-semibold text-white text-lg">HostelPro</a>

    <div class="flex items-center gap-4">
        <button onclick="toggleTheme()" class="text-sm px-3 py-2 rounded-full border border-blue-500 dark:border-gray-600 text-white hover:bg-blue-600 dark:hover:bg-gray-700 transition">
            <span id="themeIcon">🌙</span>
        </button>

        <div class="relative">
            <button id="navMenuButton" onclick="toggleNavMenu()"
                class="flex items-center gap-2 text-white hover:text-blue-100 transition">
                Menu
                <svg id="navChevron" class="w-4 h-4 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
            </button>

            <div id="navMenuPanel"
                class="hidden absolute right-0 mt-3 w-56 bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-xl shadow-lg overflow-hidden z-10">
                <a href="dashboard.php" class="block px-4 py-3 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">Dashboard</a>
                <a href="rooms.php" class="block px-4 py-3 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">Rooms</a>
                <a href="allocations.php" class="block px-4 py-3 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">Allocations</a>
                <a href="room-requests.php" class="block px-4 py-3 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">Room Requests</a>
                <a href="students.php" class="block px-4 py-3 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">Students</a>
                <a href="payments.php" class="block px-4 py-3 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">Payments</a>
                <a href="complaints.php" class="block px-4 py-3 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">Complaints</a>
                <a href="support.php" class="block px-4 py-3 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">Support</a>
                <div class="border-t border-gray-100 dark:border-gray-700"></div>
                <a href="../auth/logout.php" class="block px-4 py-3 text-sm text-red-600 dark:text-red-400 hover:bg-gray-50 dark:hover:bg-gray-700">Logout</a>
            </div>
        </div>
    </div>
</nav>

<script>
    function toggleNavMenu() {
        document.getElementById('navMenuPanel').classList.toggle('hidden');
        document.getElementById('navChevron').classList.toggle('rotate-180');
    }
    document.addEventListener('click', function(event) {
        const btn = document.getElementById('navMenuButton');
        const panel = document.getElementById('navMenuPanel');
        if (btn && panel && !btn.contains(event.target) && !panel.contains(event.target)) {
            panel.classList.add('hidden');
            document.getElementById('navChevron').classList.remove('rotate-180');
        }
    });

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