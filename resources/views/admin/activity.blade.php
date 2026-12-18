<x-layouts.admin :title="__('Activity')">
    <div class="admin-detail">
    @if ($logs->isEmpty())
        <x-empty-list :title="__('Nothing yet')">{{ __('You will see here who did what, and when.') }}</x-empty-list>
    @else
        <p class="mb-4 text-text-soft">{{ __('Newest first. Times are Miami time.') }}</p>
        <ul class="divide-y divide-line overflow-hidden rounded-[8px] border border-line bg-white">
            @foreach ($logs as $log)
                <li class="px-5 py-4">
                    <p><strong>{{ $log->user?->name ?? __('The website') }}</strong> {{ $log->sentence() }}</p>
                    <p class="text-base text-text-soft"><x-when :time="$log->created_at" /></p>
                </li>
            @endforeach
        </ul>
        {{ $logs->links() }}
    @endif
    </div>
</x-layouts.admin>
