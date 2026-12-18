<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $isPlatformAdmin = $user->isPlatformAdmin();

        $memberships = $user->schoolMemberships()
            ->where('is_active', true)
            ->whereHas('school', fn ($query) => $query->where('status', 'active'))
            ->with(['school', 'branch'])
            ->get();

        return view('dashboard', [
            'user' => $user,
            'isPlatformAdmin' => $isPlatformAdmin,
            'memberships' => $memberships,
        ]);
    }
}
