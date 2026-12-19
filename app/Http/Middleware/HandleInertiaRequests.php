<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();

        if ($user) {
            $user->loadMissing('role.permissions');
        }

        return array_merge(parent::share($request), [
            'flash' => [
                'error' => fn () => $request->session()->get('error'),
                'success' => fn () => $request->session()->get('success'),
            ],

            'auth' => [
                'user' => $user,

                'permissions' => $user && $user->role
                    ? $user->role->permissions->pluck('nombre')->toArray()
                    : [],
            ],
        ]);
    }
}