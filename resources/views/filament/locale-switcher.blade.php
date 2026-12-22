<div style="display: flex; align-items: center; gap: 0.25rem; padding-inline: 0.75rem;">
    @foreach (['en' => 'EN', 'ar' => 'AR'] as $locale => $label)
        <form action="{{ route('locale.switch', $locale) }}" method="POST">
            @csrf

            <x-filament::button
                type="submit"
                size="xs"
                :color="app()->getLocale() === $locale ? 'primary' : 'gray'"
            >
                {{ $label }}
            </x-filament::button>
        </form>
    @endforeach
</div>
