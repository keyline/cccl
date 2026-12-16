<x-layouts.admin :title="__('Invite an admin')">
    <form method="POST" action="{{ route('admin.staff.store') }}" class="grid max-w-[560px] gap-6 rounded-card bg-white p-5 shadow-card sm:p-8">
        @csrf
        <p>{{ __('An admin can add, check and hide dancers. We will email a link so this person can set a password.') }}</p>
        <x-field name="name" :label="__('Name')" maxlength="60" autocomplete="off" />
        <x-field name="email" type="email" :label="__('Email')" autocomplete="off" />
        <div class="flex flex-col gap-3 sm:flex-row">
            <x-button>{{ __('Send the invite') }}</x-button>
            <x-button kind="second" :href="route('admin.staff.index')">{{ __('Cancel') }}</x-button>
        </div>
    </form>
</x-layouts.admin>
