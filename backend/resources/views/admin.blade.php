@extends('admin.layout')

@section('content')
    <div class="bg-white p-6 rounded shadow-md border mb-4">
        <h2 class="text-xl font-bold mb-4 border-b pb-2">Управление пользователями</h2>
        
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-blue-50 p-4 rounded shadow-sm border border-blue-100">
                <div class="text-sm text-blue-600 font-bold mb-1">Пользователи</div>
                <div class="text-2xl font-black">{{ $stats['total_users'] }}</div>
                <div class="text-xs text-gray-500 mt-1">Сегодня: +{{ $stats['regs_today'] }} | Неделя: +{{ $stats['regs_week'] }}</div>
            </div>
            <div class="bg-green-50 p-4 rounded shadow-sm border border-green-100">
                <div class="text-sm text-green-600 font-bold mb-1">Данные</div>
                <div class="text-2xl font-black">{{ $stats['db_size_mb'] }} <span class="text-sm font-normal">MB</span></div>
                <div class="text-xs text-gray-500 mt-1">Записей: {{ $stats['total_records'] }} (+{{ $stats['records_today'] }} сегодня)</div>
            </div>
            <div class="bg-red-50 p-4 rounded shadow-sm border border-red-100">
                <div class="text-sm text-red-600 font-bold mb-1">Безопасность</div>
                <div class="text-sm text-gray-700 mt-1">Забанено сейчас: <b>{{ $stats['banned_users'] }}</b></div>
            </div>
        </div>

        @if(session('success'))
            <div class="bg-green-100 text-green-700 p-3 rounded mb-4">{{ session('success') }}</div>
        @endif

        <div class="bg-gray-50 p-4 rounded border mb-4">
            <form action="/admin" method="GET" class="flex flex-wrap gap-4 items-end">
                <div>
                    <label class="block text-xs text-gray-600 mb-1">Поиск (Cloud ID)</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Поиск..." class="border p-2 rounded text-sm w-48">
                </div>
                <div>
                    <label class="block text-xs text-gray-600 mb-1">Роль</label>
                    <select name="role" class="border p-2 rounded text-sm w-32">
                        <option value="">Все</option>
                        @foreach($roles as $r)
                            <option value="{{ $r->slug }}" {{ ($filters['role'] ?? '') == $r->slug ? 'selected' : '' }}>{{ $r->name }}</option>
                        @endforeach
                        <option value="banned" {{ ($filters['role'] ?? '') == 'banned' ? 'selected' : '' }}>Banned</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-gray-600 mb-1">Сортировка</label>
                    <select name="sort" class="border p-2 rounded text-sm w-48">
                        <option value="records_desc" {{ ($filters['sort'] ?? '') == 'records_desc' ? 'selected' : '' }}>Записей (Больше -> Меньше)</option>
                        <option value="records_asc" {{ ($filters['sort'] ?? '') == 'records_asc' ? 'selected' : '' }}>Записей (Меньше -> Больше)</option>
                        <option value="date_desc" {{ ($filters['sort'] ?? '') == 'date_desc' ? 'selected' : '' }}>Регистрация (Новые)</option>
                        <option value="date_asc" {{ ($filters['sort'] ?? '') == 'date_asc' ? 'selected' : '' }}>Регистрация (Старые)</option>
                        <option value="active_desc" {{ ($filters['sort'] ?? '') == 'active_desc' ? 'selected' : '' }}>Активность (Недавние)</option>
                    </select>
                </div>
                <div>
                    <button type="submit" class="bg-indigo-500 text-white px-4 py-2 rounded text-sm font-bold hover:bg-indigo-600">Применить</button>
                    <a href="/admin" class="ml-2 text-sm text-gray-500 hover:underline">Сбросить</a>
                </div>
            </form>
        </div>

        <div class="bg-gray-100 p-3 mb-4 rounded flex items-center gap-3">
            <span class="text-sm font-bold">Массовые действия:</span>
            <select id="bulkRoleSelect" class="border p-1 text-sm rounded w-32">
                <option value="">Выбрать роль...</option>
                @foreach($roles as $r)
                    <option value="{{ $r->slug }}">{{ $r->name }}</option>
                @endforeach
                <option value="banned">Banned</option>
            </select>
            <button onclick="submitBulkAction()" class="bg-indigo-600 text-white px-3 py-1 rounded text-sm font-bold hover:bg-indigo-700">Применить к выбранным</button>
        </div>

        <form id="bulkForm" action="/admin/accounts/bulk" method="POST" class="hidden">
            @csrf
            <input type="hidden" name="bulk_role" id="bulkRoleInput">
        </form>

        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gray-200">
                    <th class="p-3 border w-10 text-center"><input type="checkbox" onclick="toggleAll(this)"></th>
                    <th class="p-3 border">Cloud ID</th>
                    <th class="p-3 border">Роль</th>
                    <th class="p-3 border">Записей</th>
                    <th class="p-3 border">Активность</th>
                    <th class="p-3 border">Квоты и Управление</th>
                </tr>
            </thead>
            <tbody>
                @foreach($accounts as $account)
                <tr class="border-b">
                    <td class="p-3 border text-center"><input type="checkbox" class="row-checkbox" value="{{ $account->id }}"></td>
                    <td class="p-3 border text-[10px] font-mono break-all max-w-[200px]">{{ $account->cloud_id }}</td>
                    <td class="p-3 border">
                        <span class="px-2 py-1 rounded text-xs font-bold bg-gray-200 text-gray-800">
                            {{ strtoupper($account->role) }}
                        </span>
                        @if($account->banned_until && $account->banned_until > now())
                            <span class="px-2 py-1 rounded text-xs font-bold bg-red-200 text-red-800 block mt-1">
                                BANNED
                            </span>
                        @endif
                    </td>
                    <td class="p-3 border font-bold">{{ $account->records_count }}</td>
                    <td class="p-3 border text-xs">
                        <div class="text-gray-500" title="Регистрация">Reg: {{ $account->created_at->format('Y-m-d H:i') }}</div>
                        <div class="text-blue-600 font-semibold mt-1" title="Последняя активность">Act: {{ $account->updated_at->diffForHumans() }}</div>
                    </td>
                    <td class="p-3 border text-xs text-gray-500">
                        <form action="/admin/accounts/{{ $account->id }}" method="POST" class="flex flex-wrap gap-2 items-center">
                            @csrf
                            <select name="role" class="border p-1 text-sm rounded">
                                @foreach($roles as $r)
                                    <option value="{{ $r->slug }}" {{ $account->role == $r->slug ? 'selected' : '' }}>{{ $r->name }}</option>
                                @endforeach
                                <option value="banned" {{ $account->role == 'banned' ? 'selected' : '' }}>Banned (навсегда)</option>
                            </select>
                            <input type="number" name="max_daily_syncs" value="{{ $account->max_daily_syncs }}" placeholder="Дн. Лимит" class="border p-1 w-20 text-sm rounded">
                            <input type="number" name="max_total_records" value="{{ $account->max_total_records }}" placeholder="Всего" class="border p-1 w-20 text-sm rounded">
                            <input type="number" name="max_daily_messages" value="{{ $account->max_daily_messages }}" placeholder="Msg Лимит" class="border p-1 w-20 text-sm rounded" title="Лимит сообщений в день">
                            <input type="datetime-local" name="banned_until" value="{{ $account->banned_until ? $account->banned_until->format('Y-m-d\TH:i') : '' }}" class="border p-1 text-sm rounded w-32" title="Banned Until">
                            <input type="text" name="ban_reason" value="{{ $account->ban_reason }}" placeholder="Причина бана" class="border p-1 text-sm rounded w-24">
                            <button type="submit" class="bg-blue-500 text-white px-3 py-1 rounded text-sm hover:bg-blue-600">Save</button>
                        </form>
                        <div class="mt-2 text-right">
                            <a href="/admin/support/{{ $account->id }}" class="text-blue-500 text-xs hover:underline">📩 Chat</a>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        
        <div class="mt-4">
            {{ $accounts->links() }}
        </div>

    </div>

    <script>
        function submitBulkAction() {
            const checkboxes = document.querySelectorAll('.row-checkbox:checked');
            const bulkForm = document.getElementById('bulkForm');
            const roleSelect = document.getElementById('bulkRoleSelect').value;
            
            if (!roleSelect) return alert('Пожалуйста, выберите роль из выпадающего списка');
            if (checkboxes.length === 0) return alert('Выберите хотя бы одного пользователя (галочки слева)');

            if (!confirm(`Применить роль "${roleSelect}" для ${checkboxes.length} пользователей?`)) return;

            document.getElementById('bulkRoleInput').value = roleSelect;
            
            checkboxes.forEach(cb => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'account_ids[]';
                input.value = cb.value;
                bulkForm.appendChild(input);
            });
            
            bulkForm.submit();
        }
        function toggleAll(source) {
            const checkboxes = document.querySelectorAll('.row-checkbox');
            checkboxes.forEach(cb => cb.checked = source.checked);
        }
    </script>
@endsection
