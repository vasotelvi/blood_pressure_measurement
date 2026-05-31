@extends('admin.layout')

@section('content')
<div class="bg-white p-6 rounded shadow-md border mb-4">
    <h3 class="font-bold mb-4 text-xl border-b pb-2 flex justify-between items-center">
        <span>Активные обращения (Открытые вопросы)</span>
        <span class="bg-indigo-100 text-indigo-800 text-sm py-1 px-3 rounded-full">{{ $accounts->count() }} диалогов</span>
    </h3>

    @if($accounts->count() === 0)
        <div class="p-8 text-center text-gray-500">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900">Нет активных обращений</h3>
            <p class="mt-1 text-sm text-gray-500">Все вопросы закрыты. Новые сообщения появятся здесь.</p>
        </div>
    @else
        <table class="w-full text-left border-collapse mb-6 text-sm">
            <thead>
                <tr class="bg-gray-200">
                    <th class="p-3 border">Cloud ID</th>
                    <th class="p-3 border">Последнее сообщение</th>
                    <th class="p-3 border text-center">Непрочитанных</th>
                    <th class="p-3 border">Последняя активность</th>
                    <th class="p-3 border text-center">Действия</th>
                </tr>
            </thead>
            <tbody>
                @foreach($accounts as $acc)
                @php
                    $lastMessage = $acc->supportMessages->first();
                @endphp
                <tr class="border-b hover:bg-gray-50 {{ $acc->unread_count > 0 ? 'bg-blue-50' : '' }}">
                    <td class="p-3 border font-mono text-xs">{{ $acc->cloud_id }}</td>
                    <td class="p-3 border max-w-xs truncate" title="{{ $lastMessage ? $lastMessage->message : 'Нет сообщений' }}">
                        @if($lastMessage)
                            <span class="{{ $lastMessage->sender_role === 'user' ? 'text-blue-700 font-medium' : 'text-gray-500' }}">
                                {{ $lastMessage->sender_role === 'user' ? 'Пользователь' : 'Админ' }}:
                            </span>
                            {{ Str::limit($lastMessage->message, 50) }}
                        @else
                            <span class="text-gray-400">Нет сообщений</span>
                        @endif
                    </td>
                    <td class="p-3 border text-center">
                        @if($acc->unread_count > 0)
                            <span class="bg-red-500 text-white rounded-full px-2 py-1 text-xs font-bold">{{ $acc->unread_count }}</span>
                        @else
                            <span class="text-gray-400">-</span>
                        @endif
                    </td>
                    <td class="p-3 border text-xs text-gray-500">
                        {{ $lastMessage ? $lastMessage->created_at->diffForHumans() : $acc->updated_at->diffForHumans() }}
                    </td>
                    <td class="p-3 border text-center">
                        <div class="flex items-center justify-center gap-2">
                            <a href="/admin/support/{{ $acc->id }}" class="bg-blue-500 text-white px-3 py-1 rounded text-xs font-bold hover:bg-blue-600">Открыть</a>
                            <form action="/admin/support/{{ $acc->id }}/close" method="POST" onsubmit="return confirm('Закрыть этот вопрос?');">
                                @csrf
                                <button type="submit" class="bg-green-500 text-white px-3 py-1 rounded text-xs font-bold hover:bg-green-600">Закрыть вопрос</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
