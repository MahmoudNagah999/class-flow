<div>
    <x-filament::callout
        :color="$color"
        :icon="$icon"
        :heading="$heading"
        :description="$description"
    />

    <div style="margin-top: 0.75rem;">
        <x-filament::button tag="a" :href="$url">
            {{ __('billing.view_plans') }}
        </x-filament::button>
    </div>
</div>
