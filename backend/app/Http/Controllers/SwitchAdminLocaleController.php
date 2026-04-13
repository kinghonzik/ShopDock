<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SwitchAdminLocaleController extends Controller
{
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        abort_unless(in_array($locale, ['cs', 'en'], true), 404);

        $request->session()->put('admin_locale', $locale);

        return redirect()->to($request->headers->get('referer') ?: url('/lunar'));
    }
}
