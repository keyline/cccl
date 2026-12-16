<x-layouts.admin :title="__('Add a dancer')">
    <form method="POST" action="{{ route('admin.dancers.store') }}" enctype="multipart/form-data" class="max-w-[560px] rounded-card bg-white p-5 shadow-card sm:p-8">
        @csrf
        @include('admin.dancers.form')
        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
            <x-button>{{ __('Save dancer') }}</x-button>
            <x-button kind="second" :href="route('admin.dancers.index')">{{ __('Cancel') }}</x-button>
        </div>
        <p class="mt-4 text-base text-text-soft">{{ __('This dancer will be on the site as soon as you save.') }}</p>
    </form>
</x-layouts.admin>
