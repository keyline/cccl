<x-layouts.admin :title="__('Admins')">
    <div class="admin-detail">
    <x-button :href="route('admin.staff.create')" class="mb-6"><x-icon name="plus" />{{ __('Invite an admin') }}</x-button>

    <ul class="divide-y divide-line overflow-hidden rounded-[8px] border border-line bg-white">
        @foreach ($staff as $person)
            <li class="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <p class="text-[1.25rem] font-bold">{{ $person->name }}@if ($person->is(auth()->user())) ({{ __('you') }})@endif</p>
                    <p class="break-all text-text-soft">{{ $person->email }}</p>
                    <p class="text-base text-text-soft">{{ __($person->role->label()) }}</p>
                    @if (! $person->is_active)
                        <x-status-label class="mt-2">{{ __('Off') }}</x-status-label>
                    @elseif ($person->hasNotStarted())
                        <x-status-label tone="wait" class="mt-2">{{ __('No password yet') }}</x-status-label>
                    @else
                        <x-status-label tone="good" class="mt-2">{{ __('On') }}</x-status-label>
                    @endif
                </div>

                @unless ($person->is(auth()->user()))
                <div class="grid shrink-0 gap-3 sm:w-56">
                    @if (! $person->is_active)
                        <form method="POST" action="{{ route('admin.staff.on', $person) }}">
                            @csrf
                            <x-button kind="second" class="sm:w-full">{{ __('Turn on') }}</x-button>
                        </form>
                    @else
                        @if ($person->hasNotStarted())
                            <form method="POST" action="{{ route('admin.staff.link', $person) }}">
                                @csrf
                                <x-button kind="second" class="px-3! sm:w-full"><x-icon name="mail" />{{ __('Send a new link') }}</x-button>
                            </form>
                        @endif
                            <x-confirm-box :action="route('admin.staff.off', $person)" :question="__('Turn off :name?', ['name' => $person->name])" :detail="__('This person will not be able to log in. You can turn the login on again later.')" :yes="__('Yes, turn off')" :open="__('Turn off')" class="sm:w-full" />
                    @endif
                </div>
                @endunless
            </li>
        @endforeach
    </ul>
    </div>
</x-layouts.admin>
