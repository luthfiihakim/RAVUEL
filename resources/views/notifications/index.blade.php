<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-bold text-2xl text-gray-900 leading-tight">Notifications</h2>
            @if ($unread > 0)
                <form method="POST" action="{{ route('notifications.readAll') }}">
                    @csrf
                    <button type="submit" class="text-sm text-indigo-600 hover:underline">Mark all as read ({{ $unread }})</button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <x-flash />

            <div class="bg-white shadow-sm ring-1 ring-gray-200 rounded-xl divide-y divide-gray-100">
                @forelse ($notifications as $notification)
                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                        @csrf
                        <button type="submit" class="flex w-full items-start gap-3 px-6 py-4 text-left hover:bg-gray-50">
                            <span class="mt-1.5 inline-block rounded-full" style="height: 0.5rem; width: 0.5rem; background: {{ $notification->read_at ? 'transparent' : '#4f46e5' }}"></span>
                            <span class="flex-1">
                                <span class="block text-sm {{ $notification->read_at ? 'text-gray-700' : 'font-semibold text-gray-900' }}">{{ $notification->data['title'] ?? 'Notification' }}</span>
                                <span class="block text-sm text-gray-500">{{ $notification->data['message'] ?? '' }}</span>
                                <span class="block text-xs text-gray-500">{{ $notification->created_at->diffForHumans() }}</span>
                            </span>
                        </button>
                    </form>
                @empty
                    <div class="px-6 py-10 text-center text-sm text-gray-500">No notifications yet.</div>
                @endforelse
            </div>

            <div class="mt-4">{{ $notifications->links() }}</div>
        </div>
    </div>
</x-app-layout>
