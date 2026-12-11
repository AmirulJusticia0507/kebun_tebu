<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ConfirmPasswordController extends Controller
{
    public function create(): RedirectResponse
    {
        return redirect()->route('keycloak.step-up');
    }

    public function store(Request $request): RedirectResponse
    {
        return redirect()->route('keycloak.step-up');
    }
}
