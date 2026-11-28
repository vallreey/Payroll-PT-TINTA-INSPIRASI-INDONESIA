<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        return view('settings.index');
    }

    public function security(Request $request): View
    {
        $user = $request->user();

        return view('settings.security', compact('user'));
    }
}
