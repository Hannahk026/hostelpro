<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>HostelPro - Hostel Management System</title>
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
<body class="bg-white dark:bg-gray-900 min-h-screen flex items-center justify-center transition-colors">

    <button onclick="toggleTheme()" class="fixed top-6 right-6 text-sm px-3 py-2 rounded-full border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800 transition">
        <span id="themeIcon">🌙</span>
    </button>

    <div class="text-center px-6">
        <h1 class="text-5xl font-bold text-gray-900 dark:text-white mb-3">HostelPro</h1>
        <p class="text-gray-500 dark:text-gray-400 mb-10 text-lg">Simple, secure hostel management.</p>

        <div class="flex items-center justify-center gap-3">
            <a href="auth/login.php?role=student"
                class="bg-gray-900 dark:bg-blue-600 text-white px-6 py-3 rounded-full font-medium hover:bg-gray-800 dark:hover:bg-blue-700 transition">
                Student Login
            </a>

            <a href="auth/login.php?role=admin"
                class="border border-gray-300 dark:border-gray-600 text-gray-900 dark:text-white px-6 py-3 rounded-full font-medium hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                Admin Login
            </a>

            <div class="relative inline-block text-left">
                <button id="menuButton" onclick="toggleMenu()"
                    class="text-gray-500 dark:text-gray-400 px-4 py-3 rounded-full font-medium hover:text-gray-900 dark:hover:text-white transition flex items-center gap-1">
                    Get Started
                    <svg id="chevron" class="w-4 h-4 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>

                <div id="menuPanel"
                    class="hidden absolute left-1/2 -translate-x-1/2 mt-3 w-64 bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-xl shadow-lg overflow-hidden text-left">
                    <a href="auth/register.php"
                        class="block px-5 py-4 hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                        <p class="font-medium text-gray-900 dark:text-white">Student Registration</p>
                        <p class="text-sm text-gray-400 dark:text-gray-400">Create a new account</p>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleMenu() {
            const panel = document.getElementById('menuPanel');
            const chevron = document.getElementById('chevron');
            panel.classList.toggle('hidden');
            chevron.classList.toggle('rotate-180');
        }

        document.addEventListener('click', function(event) {
            const menuButton = document.getElementById('menuButton');
            const menuPanel = document.getElementById('menuPanel');
            if (!menuButton.contains(event.target) && !menuPanel.contains(event.target)) {
                menuPanel.classList.add('hidden');
                document.getElementById('chevron').classList.remove('rotate-180');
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
</body>
</html>