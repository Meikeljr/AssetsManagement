<?php

namespace App\Http\Middleware;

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
        $abilities = [
            'manage_master', 'view_master', 'manage_accounts', 'manage_item_groups',
            'manage_items', 'add_mutation', 'manage_mutations', 'export', 'export_reports',
            'view_schedules', 'manage_schedules', 'fill_maintenance',
            'manage_maintenance', 'view_realization',
        ];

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
