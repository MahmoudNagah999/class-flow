<?php

namespace App\Http\Middleware;

use App\Tenancy\SubscriptionAccess;
use Closure;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationBuilder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSubscriptionIsActive
{
    /**
     * Routes a blocked workspace may still reach.
     *
     * @var array<string>
     */
    private const ALLOWED_ROUTES = [
        'filament.app.pages.dashboard',
        'filament.app.pages.subscription',
        'filament.app.auth.logout',
        'locale.switch',
    ];

    public function __construct(private SubscriptionAccess $subscriptionAccess) {}

    /**
     * Restrict workspaces without an active subscription to the home page.
     *
     * Pass `deny` as the middleware parameter to always respond with a 403
     * instead of redirecting to the home page.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $mode = 'redirect'): Response
    {
        if (! $this->subscriptionAccess->isBlocked()) {
            $this->setPanelUiRestricted(false);

            return $next($request);
        }

        $this->setPanelUiRestricted(true);

        if ($request->routeIs(...self::ALLOWED_ROUTES)) {
            return $next($request);
        }

        abort_if($mode === 'deny', 403);

        if (! $this->isPageRequest($request)) {
            abort(403);
        }

        return redirect()->route('filament.app.pages.dashboard');
    }

    /**
     * A page request is a plain GET of an HTML page. Livewire replays the
     * middleware of the page it was rendered on with the original GET request,
     * so the Livewire header is what identifies an update request.
     */
    private function isPageRequest(Request $request): bool
    {
        return $request->isMethod('GET')
            && ! $request->expectsJson()
            && ! $request->isJson()
            && ! $request->hasHeader('X-Livewire');
    }

    /**
     * Hide the navigation and the global search for restricted workspaces.
     *
     * The current panel is shared between the requests of a single process, so
     * the state is set explicitly on every request.
     */
    private function setPanelUiRestricted(bool $isRestricted): void
    {
        $panel = Filament::getCurrentPanel();

        if ($panel === null) {
            return;
        }

        if ($isRestricted) {
            $panel->navigation(fn (): NavigationBuilder => new NavigationBuilder);
            $panel->globalSearch(false);

            return;
        }

        $panel->navigation(true);
        $panel->globalSearch(true);
    }
}
