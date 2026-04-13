<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class SetAdminLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('admin_locale');

        if (! in_array($locale, ['cs', 'en'], true)) {
            $locale = config('app.locale', 'en');
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);
        $this->syncLocalizedOrderStatuses();

        return $next($request);
    }

    protected function syncLocalizedOrderStatuses(): void
    {
        $statuses = config('lunar.orders.statuses', []);

        foreach (array_keys($statuses) as $status) {
            $translation = __("shopdock.orders.statuses.{$status}");

            if ($translation !== "shopdock.orders.statuses.{$status}") {
                config()->set("lunar.orders.statuses.{$status}.label", $translation);
            }
        }
    }
}
