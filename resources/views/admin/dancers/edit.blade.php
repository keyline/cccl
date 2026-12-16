<x-layouts.admin :title="__('Change :name', ['name' => $dancer->display_name])">
    <form method="POST" action="{{ route('admin.dancers.update', $dancer) }}" enctype="multipart/form-data" class="max-w-[560px] rounded-card bg-white p-5 shadow-card sm:p-8">
        @csrf
        @method('PUT')
        @include('admin.dancers.form')
        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
            <x-button>{{ __('Save changes') }}</x-button>
            <x-button kind="second" :href="route('admin.dancers.show', $dancer)">{{ __('Cancel') }}</x-button>
        </div>
    </form>
</x-layouts.admin>
