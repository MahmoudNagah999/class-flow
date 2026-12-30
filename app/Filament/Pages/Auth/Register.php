<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class Register extends BaseRegister
{
    protected static string $layout = 'filament.layouts.auth-split';

    public function getHeading(): string | Htmlable | null
    {
        return null;
    }

    public function getSubheading(): string | Htmlable | null
    {
        return null;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            RenderHook::make(PanelsRenderHook::AUTH_REGISTER_FORM_BEFORE),
            $this->getFormContentComponent(),
            Html::make(fn (): Htmlable => new HtmlString(
                '<p style="text-align: center; font-size: 0.875rem;">'
                . e(__('filament-panels::auth/pages/register.actions.login.before'))
                . ' '
                . $this->loginAction->toHtml()
                . '</p>'
            ))->visible(fn (): bool => filament()->hasLogin()),
            RenderHook::make(PanelsRenderHook::AUTH_REGISTER_FORM_AFTER),
        ]);
    }
}
