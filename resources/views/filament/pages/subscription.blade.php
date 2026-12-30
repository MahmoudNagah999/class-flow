<x-filament-panels::page>
    @if ($isSuspended)
        <x-filament::callout color="danger" :heading="__('billing.suspended')" />
    @endif

    @if ($latest?->status === \App\Enums\SubscriptionRequestStatus::Pending)
        <x-filament::callout
            color="warning"
            :heading="__('billing.pending_heading', ['plan' => $latest->plan->display_name])"
            :description="__('billing.pending_description')"
        />
    @elseif ($latest?->status === \App\Enums\SubscriptionRequestStatus::Rejected)
        <x-filament::callout
            color="danger"
            :heading="__('billing.rejected_heading')"
            :description="$latest->rejection_reason"
        />
    @endif

    <div style="display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr));">
        @forelse ($plans as $plan)
            <x-filament::section wire:key="plan-{{ $plan->getKey() }}">
                <div style="display: flex; flex-direction: column; align-items: center; gap: 0.75rem; text-align: center;">
                    <h3 style="font-size: 1.125rem; font-weight: 700;">{{ $plan->display_name }}</h3>
                    <p style="font-size: 1.75rem; font-weight: 800;">{{ \App\Support\Currency::format($plan->price, decimals: 0) }}</p>
                    <p>{{ __('billing.days', ['count' => $plan->duration_days]) }}</p>

                    @if (filled($plan->display_description))
                        <p style="opacity: 0.8; white-space: pre-line;">{{ $plan->display_description }}</p>
                    @endif

                    <ul style="display: flex; flex-direction: column; gap: 0.25rem; font-size: 0.875rem;">
                        @foreach (__('billing.features') as $feature)
                            <li>✓ {{ $feature }}</li>
                        @endforeach
                    </ul>

                    @if ($canSubscribe)
                        {{ ($this->subscribeAction)(['plan' => $plan->getKey()]) }}
                    @endif
                </div>
            </x-filament::section>
        @empty
            <p>{{ __('billing.no_plans') }}</p>
        @endforelse
    </div>

    @if (filled($instructions))
        <x-filament::section :heading="__('billing.how_to_pay')">
            <p style="white-space: pre-line;">{{ $instructions }}</p>
        </x-filament::section>
    @endif
</x-filament-panels::page>
