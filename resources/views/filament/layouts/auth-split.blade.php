@props([
    'livewire' => null,
])

@php
    $livewire ??= null;

    $isRegisterPage = $livewire instanceof \Filament\Auth\Pages\Register;

    $featureIcons = [
        'students_and_groups' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" /></svg>',
        'schedules_and_sessions' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>',
        'attendance_and_grades' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>',
        'fees_and_payments' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" /></svg>',
        'learning_materials' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>',
    ];
@endphp

<x-filament-panels::layout.base :livewire="$livewire">
    <style>
        .cf-auth {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            min-height: 100dvh;
            background-color: #F3F8F7;
            color: #111827;
        }

        @media (min-width: 64rem) {
            .cf-auth {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        .cf-auth-form {
            display: flex;
            flex-direction: column;
            min-width: 0;
            padding-block: 1.5rem;
            padding-inline: 1.25rem;
            background-color: #F3F8F7;
        }

        @media (min-width: 64rem) {
            .cf-auth-form {
                padding-block: 2.5rem;
                padding-inline: 3rem;
            }
        }

        .cf-auth-locale {
            display: flex;
            justify-content: flex-end;
        }

        .cf-auth-form-inner {
            display: flex;
            flex: 1;
            align-items: center;
            justify-content: center;
            width: 100%;
        }

        .cf-auth-card {
            width: 100%;
            max-width: 30rem;
            padding: 2rem 1.5rem;
            border-radius: 1rem;
            background-color: #ffffff;
            box-shadow: 0 10px 30px rgba(15, 118, 110, 0.08), 0 1px 3px rgba(15, 23, 42, 0.08);
        }

        @media (min-width: 40rem) {
            .cf-auth-card {
                padding: 2.5rem 2rem;
            }
        }

        html.dark .cf-auth,
        html.dark .cf-auth-form {
            background-color: #020617;
            color: #f1f5f9;
        }

        html.dark .cf-auth-card {
            background-color: #0f172a;
            box-shadow: none;
        }

        .cf-auth-form-inner .fi-simple-layout {
            min-height: 0;
            width: 100%;
            align-items: center;
        }

        .cf-auth-form-inner .fi-simple-main-ctn {
            flex-grow: 0;
        }

        .cf-auth-form-inner .fi-simple-main {
            width: 100%;
            max-width: 26rem;
            margin-block: 0;
            margin-inline: auto;
            padding: 0;
            border-radius: 0;
            background-color: transparent;
            box-shadow: none;
        }

        .cf-auth-intro {
            display: flex;
            align-items: center;
            min-width: 0;
            padding-block: 2.5rem;
            padding-inline: 1.5rem;
            background-color: var(--primary-700, #b45309);
            background-image: linear-gradient(160deg, var(--primary-500, #f59e0b), var(--primary-800, #92400e));
            color: #ffffff;
        }

        @media (min-width: 64rem) {
            .cf-auth-intro {
                padding-block: 4rem;
                padding-inline: 4rem;
            }
        }

        .cf-auth-intro-inner {
            width: 100%;
            max-width: 32rem;
            margin-inline: auto;
        }

        .cf-auth-brand {
            display: block;
            width: auto;
            height: 2.75rem;
            margin-block: 0 1.5rem;
        }

        .cf-auth-intro-title {
            margin-block: 0.75rem 0;
            margin-inline: 0;
            font-size: 1.75rem;
            line-height: 1.25;
            font-weight: 700;
        }

        @media (min-width: 64rem) {
            .cf-auth-intro-title {
                font-size: 2.25rem;
            }
        }

        .cf-auth-intro-lead {
            margin-block: 0.75rem 0;
            margin-inline: 0;
            font-size: 1rem;
            line-height: 1.6;
            opacity: 0.92;
        }

        .cf-auth-features {
            display: grid;
            gap: 1.25rem;
            margin-block: 2rem 0;
            margin-inline: 0;
            padding: 0;
            list-style: none;
        }

        .cf-auth-feature {
            display: flex;
            align-items: flex-start;
            gap: 0.875rem;
        }

        .cf-auth-feature-icon {
            display: inline-flex;
            flex-shrink: 0;
            align-items: center;
            justify-content: center;
            width: 2.25rem;
            height: 2.25rem;
            border-radius: 0.625rem;
            background-color: rgba(255, 255, 255, 0.16);
        }

        .cf-auth-feature-icon svg {
            width: 1.25rem;
            height: 1.25rem;
        }

        .cf-auth-feature-body {
            display: flex;
            flex-direction: column;
            gap: 0.125rem;
            min-width: 0;
        }

        .cf-auth-feature-title {
            font-size: 0.9375rem;
            font-weight: 600;
        }

        .cf-auth-feature-description {
            font-size: 0.875rem;
            line-height: 1.55;
            opacity: 0.85;
        }

        .cf-auth-trial {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-block: 2rem 0;
            padding-block: 0.625rem;
            padding-inline: 1rem;
            border-radius: 999px;
            background-color: rgba(255, 255, 255, 0.18);
            font-size: 0.9375rem;
            font-weight: 600;
        }
    </style>

    <div class="cf-auth">
        <div class="cf-auth-form">
            <div class="cf-auth-locale">
                @include('filament.locale-switcher')
            </div>

            <div class="cf-auth-form-inner">
                <div class="cf-auth-card">
                    {{ $slot }}
                </div>
            </div>
        </div>

        <aside class="cf-auth-intro">
            <div class="cf-auth-intro-inner">
                <img
                    class="cf-auth-brand"
                    src="{{ asset('images/classflow-logo/svg/logo-dark.svg') }}"
                    alt="{{ __('auth_intro.brand') }}"
                >
                <h2 class="cf-auth-intro-title">{{ __('auth_intro.title') }}</h2>
                <p class="cf-auth-intro-lead">{{ __('auth_intro.lead') }}</p>

                <ul class="cf-auth-features">
                    @foreach (__('auth_intro.features') as $key => $feature)
                        <li class="cf-auth-feature">
                            <span class="cf-auth-feature-icon" aria-hidden="true">
                                {!! $featureIcons[$key] ?? '' !!}
                            </span>
                            <span class="cf-auth-feature-body">
                                <span class="cf-auth-feature-title">{{ $feature['title'] }}</span>
                                <span class="cf-auth-feature-description">{{ $feature['description'] }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>

                @if ($isRegisterPage)
                    <p class="cf-auth-trial">{{ __('auth_intro.trial') }}</p>
                @endif
            </div>
        </aside>
    </div>
</x-filament-panels::layout.base>
