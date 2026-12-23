<?php
// includes/admin-header.php

// Menu links: label => file. Add or remove items here and the menu updates everywhere.
$navLinks = [
    'Dashboard'     => 'dashboard.php',
    'Rooms'         => 'rooms.php',
    'Allocations'   => 'allocations.php',
    'Room Requests' => 'room-requests.php',
    'Students'      => 'students.php',
    'Payments'      => 'payments.php',
    'Complaints'    => 'complaints.php',
];
$currentPage = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - HostelPro' : 'HostelPro Admin' ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { darkMode: 'class' }
    </script>
    <script>
        // Apply saved theme immediately, before the page paints, to avoid a flash
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
</head>
<body class="bg-gray-100 dark:bg-gray-900 transition-colors">

<nav class="bg-blue-700 dark:bg-gray-800 px-4 sm:px-6 py-4 flex justify-between items-center">
    <div class="flex items-center gap-3">
        <button id="menuOpenButton" type="button" onclick="openSideMenu()"
            aria-label="Open menu" aria-controls="sideMenu" aria-expanded="false"
            class="p-2 -ml-2 rounded-lg text-white hover:bg-blue-600 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-white/60 transition">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
        <a href="dashboard.php" class="font-semibold text-white text-lg">HostelPro</a>
    </div>

    <div class="flex items-center gap-2 sm:gap-3">
        <button onclick="toggleTheme()" type="button" aria-label="Toggle dark mode"
            class="text-sm px-3 py-2 rounded-full border border-blue-500 dark:border-gray-600 text-white hover:bg-blue-600 dark:hover:bg-gray-700 transition">
            <span id="themeIcon">🌙</span>
        </button>

        <a href="support.php" aria-label="Help and support"
            <?= $currentPage === 'support.php' ? 'aria-current="page"' : '' ?>
            class="flex items-center gap-1.5 text-sm px-3 py-2 rounded-full text-white hover:bg-blue-600 dark:hover:bg-gray-700 transition <?= $currentPage === 'support.php' ? 'bg-blue-600 dark:bg-gray-700' : '' ?>">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span class="hidden sm:inline">Support</span>
        </a>

        <a href="../auth/logout.php" aria-label="Logout"
            class="flex items-center gap-1.5 text-sm px-3 py-2 rounded-full bg-white/10 text-white hover:bg-red-500 transition">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
            </svg>
            <span class="hidden sm:inline">Logout</span>
        </a>
    </div>
</nav>

<!-- Dark overlay behind the menu. Clicking it closes the menu. -->
<div id="sideMenuOverlay" onclick="closeSideMenu()"
    class="hidden fixed inset-0 bg-black/50 z-40"></div>

<!-- Slide-in menu from the left -->
<aside id="sideMenu" aria-label="Main menu" aria-hidden="true"
    class="fixed top-0 left-0 h-full w-64 max-w-[80%] bg-white dark:bg-gray-800 shadow-xl z-50 flex flex-col -translate-x-full transition-transform duration-200 ease-out invisible">
    <div class="flex items-center justify-between px-4 py-4 bg-blue-700 dark:bg-gray-900">
        <span class="font-semibold text-white text-lg">HostelPro</span>
        <button id="menuCloseButton" type="button" onclick="closeSideMenu()" aria-label="Close menu"
            class="p-2 -mr-2 rounded-lg text-white hover:bg-blue-600 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-white/60 transition">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 6l12 12M18 6L6 18" />
            </svg>
        </button>
    </div>

    <div class="flex-1 overflow-y-auto py-2">
        <?php foreach ($navLinks as $label => $file): ?>
            <?php $isActive = ($currentPage === $file); ?>
            <a href="<?= htmlspecialchars($file) ?>"
               <?= $isActive ? 'aria-current="page"' : '' ?>
               class="block px-5 py-3 text-sm border-l-4 <?= $isActive
                    ? 'border-blue-700 bg-blue-50 text-blue-700 font-medium dark:bg-gray-700 dark:text-blue-300 dark:border-blue-400'
                    : 'border-transparent text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700' ?>">
                <?= htmlspecialchars($label) ?>
            </a>
        <?php endforeach; ?>
    </div>

</aside>

<script>
    const sideMenu = document.getElementById('sideMenu');
    const sideOverlay = document.getElementById('sideMenuOverlay');
    const openBtn = document.getElementById('menuOpenButton');

    function openSideMenu() {
        sideMenu.classList.remove('invisible', '-translate-x-full');
        sideMenu.setAttribute('aria-hidden', 'false');
        sideOverlay.classList.remove('hidden');
        openBtn.setAttribute('aria-expanded', 'true');
        document.body.classList.add('overflow-hidden'); // stop the page scrolling behind the menu
        document.getElementById('menuCloseButton').focus();
    }

    function closeSideMenu() {
        sideMenu.classList.add('-translate-x-full');
        sideMenu.setAttribute('aria-hidden', 'true');
        sideOverlay.classList.add('hidden');
        openBtn.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('overflow-hidden');
        // Hide fully after the slide-out finishes so keyboard users cannot tab into it
        setTimeout(function () {
            if (sideMenu.classList.contains('-translate-x-full')) sideMenu.classList.add('invisible');
        }, 200);
        openBtn.focus();
    }

    // Escape key closes the menu
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !sideMenu.classList.contains('-translate-x-full')) {
            closeSideMenu();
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