<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Auth\LogoutUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AuthenticatedSessionController extends Controller
{
    public function __invoke(Request $request, LogoutUser $logoutUser): RedirectResponse
    {
        $logoutUser($request);

        return redirect()->route('login');
    }
}
