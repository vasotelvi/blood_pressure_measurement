@extends('admin.layout')

@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">Страницы (CMS)</h1>
    <a href="{{ route('pages.create') }}" class="bg-indigo-600 text-white px-4 py-2 rounded shadow hover:bg-indigo-700">Создать страницу</a>
</div>

<div class="bg-white shadow rounded-lg overflow-hidden">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Slug</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Title (RU)</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Действия</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @foreach($pages as $page)
            <tr>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $page->slug }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $page->title_ru }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                    <a href="{{ route('pages.edit', $page) }}" class="text-indigo-600 hover:text-indigo-900 mr-3">Редактировать</a>
                    <form action="{{ route('pages.destroy', $page) }}" method="POST" class="inline-block" onsubmit="return confirm('Удалить?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-red-600 hover:text-red-900">Удалить</button>
                    </form>
                </td>
            </tr>
            @endforeach
            @if($pages->isEmpty())
            <tr>
                <td colspan="3" class="px-6 py-4 text-center text-sm text-gray-500">Нет созданных страниц.</td>
            </tr>
            @endif
        </tbody>
    </table>
</div>
@endsection
