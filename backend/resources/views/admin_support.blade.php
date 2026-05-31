@extends('admin.layout')

@section('content')
    <div class="max-w-4xl mx-auto bg-white p-6 rounded shadow border">
        <div class="flex justify-between items-center mb-4">
            <h1 class="text-2xl font-bold">Chat with: <span class="text-sm font-mono font-normal">{{ $account->cloud_id }}</span></h1>
            <div class="flex gap-2">
                <form action="/admin/support/{{ $account->id }}/close" method="POST" onsubmit="return confirm('Закрыть вопрос?');">
                    @csrf
                    <button type="submit" class="text-green-600 hover:underline text-sm font-bold mr-4">✔ Закрыть вопрос</button>
                </form>
                <a href="/admin/support" class="text-blue-500 hover:underline text-sm">&larr; Входящие</a>
            </div>
        </div>
        
        @if(session('success'))
            <div class="bg-green-100 text-green-700 p-3 rounded mb-4">{{ session('success') }}</div>
        @endif

        <div class="border rounded p-4 h-96 overflow-y-auto mb-4 bg-gray-50 flex flex-col gap-3">
            @forelse($messages as $msg)
                <div class="p-3 rounded max-w-[80%] {{ $msg->sender_role == 'admin' ? 'bg-blue-100 self-end text-right' : 'bg-white border self-start' }}">
                    <div class="text-xs text-gray-500 mb-1">{{ strtoupper($msg->sender_role) }} - {{ $msg->created_at->format('d.m.Y H:i') }}</div>
                    <div class="text-sm">{{ $msg->message }}</div>
                </div>
            @empty
                <div class="text-center text-gray-400 mt-10">No messages yet.</div>
            @endforelse
        </div>

        <form action="/admin/support/{{ $account->id }}" method="POST" class="flex gap-2">
            @csrf
            <input type="text" name="message" placeholder="Type your reply here..." class="border p-2 flex-grow rounded" required>
            <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">Send</button>
        </form>
    </div>
@endsection
