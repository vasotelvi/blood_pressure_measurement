@extends('admin.layout')

@section('content')
<div class="bg-white p-6 rounded shadow-md border mb-4">
    <h3 class="font-bold mb-4 text-xl border-b pb-2">Управление ролями (Тарифы)</h3>
    <table class="w-full text-left border-collapse mb-6 text-sm">
        <thead>
            <tr class="bg-gray-200">
                <th class="p-3 border">Slug</th>
                <th class="p-3 border">Название</th>
                <th class="p-3 border">Лимит в день</th>
                <th class="p-3 border">Всего записей</th>
                <th class="p-3 border text-center">Пользователей</th>
                <th class="p-3 border text-center">Активен на фронте</th>
                <th class="p-3 border text-center">Действия</th>
            </tr>
        </thead>
        <tbody>
            @foreach($roles as $r)
            <tr class="border-b hover:bg-gray-50">
                <td class="p-3 border font-mono">
                    {{ $r->slug }}
                    <form id="edit-role-{{ $r->id }}" action="/admin/roles/{{ $r->id }}" method="POST" class="hidden">
                        @csrf
                    </form>
                </td>
                <td class="p-3 border">
                    <input form="edit-role-{{ $r->id }}" type="text" name="name" value="{{ $r->name }}" class="border p-1 text-sm rounded w-full" required>
                </td>
                <td class="p-3 border">
                    <input form="edit-role-{{ $r->id }}" type="number" name="max_daily_syncs" value="{{ $r->max_daily_syncs }}" class="border p-1 text-sm rounded w-24 text-center font-bold text-blue-600" required>
                </td>
                <td class="p-3 border">
                    <input form="edit-role-{{ $r->id }}" type="number" name="max_total_records" value="{{ $r->max_total_records }}" class="border p-1 text-sm rounded w-28 text-center font-bold text-blue-600" required>
                </td>
                <td class="p-3 border text-center font-bold text-gray-700">
                    {{ $r->accounts_count ?? 0 }}
                </td>
                <td class="p-3 border text-center">
                    <input form="edit-role-{{ $r->id }}" type="checkbox" name="active" value="1" {{ $r->active ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                </td>
                <td class="p-3 border text-center">
                    <div class="flex items-center justify-center gap-2">
                        <button form="edit-role-{{ $r->id }}" type="submit" class="bg-blue-500 text-white px-3 py-1 rounded text-xs font-bold hover:bg-blue-600 transition-colors">Сохранить</button>
                        @if(!in_array($r->slug, ['free', 'premium']))
                            <form action="/admin/roles/{{ $r->id }}/delete" method="POST" onsubmit="return confirm('Вы уверены? Это может сломать пользователей с этой ролью.');" class="inline">
                                @csrf
                                <button type="submit" class="bg-red-500 text-white px-3 py-1 rounded text-xs font-bold hover:bg-red-600 transition-colors">Удалить</button>
                            </form>
                        @else
                            <span class="text-gray-400 text-xs bg-gray-100 px-2 py-1 rounded font-bold">Базовая</span>
                        @endif
                    </div>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    
    <div class="bg-gray-50 p-4 border rounded">
        <h4 class="font-bold mb-3">Добавить новый тариф</h4>
        <form action="/admin/roles" method="POST" class="flex flex-wrap gap-4 items-end">
            @csrf
            <div>
                <label class="block text-xs text-gray-600 mb-1">Slug (внутренний код)</label>
                <input type="text" name="slug" placeholder="напр. pro" class="border p-2 w-32 text-sm rounded" required>
            </div>
            <div>
                <label class="block text-xs text-gray-600 mb-1">Название</label>
                <input type="text" name="name" placeholder="напр. PRO" class="border p-2 w-48 text-sm rounded" required>
            </div>
            <div>
                <label class="block text-xs text-gray-600 mb-1">Лимит синхронизаций в день</label>
                <input type="number" name="max_daily_syncs" placeholder="100" class="border p-2 w-48 text-sm rounded" required>
            </div>
            <div>
                <label class="block text-xs text-gray-600 mb-1">Макс. всего записей</label>
                <input type="number" name="max_total_records" placeholder="50000" class="border p-2 w-48 text-sm rounded" required>
            </div>
            <div class="flex items-center pb-2">
                <label class="inline-flex items-center cursor-pointer text-sm">
                    <input type="checkbox" name="active" value="1" checked class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 mr-2">
                    Активен на фронтенде
                </label>
            </div>
            <div>
                <button type="submit" class="bg-green-500 text-white px-6 py-2 rounded text-sm font-bold hover:bg-green-600 transition-colors">+ Создать тариф</button>
            </div>
        </form>
    </div>
</div>
@endsection
