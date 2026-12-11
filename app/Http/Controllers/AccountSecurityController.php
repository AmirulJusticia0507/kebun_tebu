<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountSecurityController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        return Inertia::render('Account/Security', [
            'user' => $user,
            'passkeys' => $user->passkeys()
                ->latest()
                ->get(['id', 'name', 'last_used_at', 'created_at']),
        ]);
    }
}
