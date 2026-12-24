<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $account = $request->user();
        $abilities = array_values(array_unique(array_merge(
            ...array_map(fn (Role $role) => $role->abilities(), Role::cases()),
        )));

        return [
            ...parent::share($request),
            'appName' => 'IT Assets Management',
            'auth' => [
                'account' => $account === null ? null : [
                    'id' => $account->id,
                    'username' => $account->username,
                    'email' => $account->email,
                    'role' => $account->role->value,
                    'role_label' => $account->role->label(),
                    'can' => collect($abilities)
                        ->mapWithKeys(fn (string $ability) => [$ability => $account->allows($ability)])
                        ->all(),
                ],
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
