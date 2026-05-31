<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BP Tracker - Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-sans">
    <nav class="bg-indigo-600 text-white p-4 shadow-md mb-6">
        <div class="max-w-7xl mx-auto flex gap-6 items-center">
            <div class="font-bold text-lg mr-4">BP Admin</div>
            <a href="/admin" class="hover:text-indigo-200 {{ request()->is('admin') ? 'font-bold underline' : '' }}">Пользователи</a>
            <a href="/admin/roles" class="hover:text-indigo-200 {{ request()->is('admin/roles') ? 'font-bold underline' : '' }}">Тарифы</a>
            <a href="/admin/pages" class="hover:text-indigo-200 {{ request()->is('admin/pages*') ? 'font-bold underline' : '' }}">Страницы (CMS)</a>
            <a href="/admin/support" class="hover:text-indigo-200 {{ request()->is('admin/support*') && !request()->is('admin/support/*') ? 'font-bold underline' : '' }}">Поддержка (Входящие)</a>
        </div>
    </nav>
    <div class="max-w-7xl mx-auto px-4 pb-12">
        @if(session('success'))
            <div class="bg-green-100 text-green-700 p-3 rounded mb-4">{{ session('success') }}</div>
        @endif
        
        @yield('content')
    </div>
</body>
</html>
