@extends('layouts.app')

@section('title', 'Notifikasi')
@section('header-title', 'Notifikasi')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-[#102B22] flex items-center gap-2">
                Notifikasi
                @if ($unreadCount > 0)
                <span class="uncp-badge uncp-">{{ $unreadCount }} belum dibaca</span>
                @endif
            </h2>
            <p class="text-sm text-[#8FA898] mt-1">Pemberitahuan terkait status dan pembaruan reservasi ruangan Anda.</p>
        </div>
        <div class="flex items-center gap-2">
            @if ($unreadCount > 0)
            <form action="{{ route('notifications.markAllAsRead') }}" method="POST">
                @csrf
                <button type="submit" class="uncp-btn-secondary">Tandai Semua Dibaca</button>
            </form>
            @endif
            <a href="{{ route('notifications.index') }}?filter=unread" class="uncp-btn-secondary">
                Belum Dibaca
                @if ($unreadCount > 0)
                <span class="ml-1 bg-red-500/20 text-red-400 text-xs font-bold px-1.5 py-0.5 rounded-full">{{ $unreadCount }}</span>
                @endif
            </a>
        </div>
    </div>

    @if ($notifications->isEmpty())
    <div class="uncp-empty">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
        Tidak ada notifikasi.
    </div>
    @else
    <div class="space-y-2">
        @foreach ($notifications as $n)
        <div class="uncp-card p-4 flex items-start gap-3 {{ !$n->read_at ? 'border-l-2 border-l-blue-500' : '' }}">
            <div class="flex-1 min-w-0">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-sm font-semibold text-[#102B22]">{{ $n->data['title'] ?? 'Pemberitahuan' }}</p>
                    <span class="text-xs text-[#8FA898] shrink-0 whitespace-nowrap">{{ $n->created_at->diffForHumans() }}</span>
                </div>
                <p class="text-sm text-[#8FA898] mt-0.5 line-clamp-2">{{ $n->data['message'] ?? '-' }}</p>
                <div class="flex items-center gap-2 mt-2">
                    @if (!$n->read_at)
                    <form action="{{ route('notifications.markAsRead', $n->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="text-xs text-green-400 hover:text-green-300 transition-colors">Tandai dibaca</button>
                    </form>
                    @endif
                    @if (isset($n->data['link']))
                    <a href="{{ $n->data['link'] }}" class="text-xs text-[#087A43] hover:text-[#066536] transition-colors">Lihat detail &rarr;</a>
                    @endif
                </div>
            </div>
        </div>
        @endforeach
    </div>
    <div class="pt-4">
        {{ $notifications->links() }}
    </div>
    @endif
</div>
@endsection
