<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class Login extends BaseLogin
{
    protected static string $layout = 'filament.layouts.auth-split';

    public function getHeading(): string | Htmlable | null
    {
        // Keep the heading only for the two-factor challenge step.
        return filled($this->userUndertakingMultiFactorAuthentication)
            ? parent::getHeading()
            : null;
    }

    public function getSubheading(): string | Htmlable | null
    {
        return filled($this->userUndertakingMultiFactorAuthentication)
            ? parent::getSubheading()
            : null;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            RenderHook::make(PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE),
            $this->getFormContentComponent(),
            $this->getMultiFactorChallengeFormContentComponent(),
            Html::make(fn (): Htmlable => new HtmlString(
                '<p style="text-align: center; font-size: 0.875rem;">'
                . e(__('filament-panels::auth/pages/login.actions.register.before'))
                . ' '
                . $this->registerAction->toHtml()
                . '</p>'
            ))->visible(fn (): bool => filament()->hasRegistration()
                && blank($this->userUndertakingMultiFactorAuthentication)),
            RenderHook::make(PanelsRenderHook::AUTH_LOGIN_FORM_AFTER),
        ]);
    }
}
