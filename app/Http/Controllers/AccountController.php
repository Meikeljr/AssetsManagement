<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Account;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $role = $request->string('role')->toString();
        $status = $request->string('status')->toString();
        $sort = $request->string('sort')->toString() ?: 'username';
        $direction = $request->string('direction')->toString() === 'desc' ? 'desc' : 'asc';
        if (! in_array($sort, ['username', 'email', 'role', 'is_active'], true)) {
            $sort = 'username';
        }

        $query = Account::query()
            ->when($search !== '', function (Builder $q) use ($search) {
                $q->where(function (Builder $inner) use ($search) {
                    $inner->where('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($role !== '', fn (Builder $q) => $q->where('role', $role))
            ->when($status === 'active', fn (Builder $q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn (Builder $q) => $q->where('is_active', false))
            ->orderBy($sort, $direction);

        $perPage = $this->perPage($request);
        $paginator = $query->paginate($perPage)->withQueryString();
        $paginator->through(fn (Account $account) => [
            'id' => $account->id,
            'username' => $account->username,
            'email' => $account->email,
            'role' => $account->role->value,
            'role_label' => $account->role->label(),
            'is_active' => $account->is_active,
            'created_at' => $account->created_at?->toDateTimeString(),
        ]);

        return Inertia::render('accounts/index', [
            'accounts' => $paginator,
            'filters' => [
                'search' => $search,
                'role' => $role,
                'status' => $status,
                'sort' => $sort,
                'direction' => $direction,
                'per_page' => $perPage,
            ],
            'roles' => collect(Role::cases())->map(fn (Role $r) => ['value' => $r->value, 'label' => $r->label()]),
            'currentAccountId' => $request->user()->id,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('accounts', 'username')],
            'email' => ['required', 'email', 'max:255', Rule::unique('accounts', 'email')],
            'role' => ['required', Rule::enum(Role::class)],
            'is_active' => ['sometimes', 'boolean'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        Account::query()->create([
            ...$data,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Akun login berhasil ditambahkan.');
    }

    public function update(Request $request, Account $account): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('accounts', 'username')->ignore($account->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('accounts', 'email')->ignore($account->id)],
            'role' => ['required', Rule::enum(Role::class)],
            'is_active' => ['sometimes', 'boolean'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        $isActive = $request->boolean('is_active', true);
        if ($account->id === $request->user()->id && (! $isActive || $data['role'] !== $account->role->value)) {
            throw ValidationException::withMessages([
                'role' => 'Anda tidak dapat menonaktifkan atau mengubah peran akun sendiri.',
            ]);
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }
        $data['is_active'] = $isActive;
        $account->update($data);

        return back()->with('success', 'Akun login berhasil diperbarui.');
    }

    public function toggle(Request $request, Account $account): RedirectResponse
    {
        if ($account->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $account->update(['is_active' => ! $account->is_active]);

        return back()->with('success', 'Status akun berhasil diubah.');
    }

    public function destroy(Request $request, Account $account): RedirectResponse
    {
        if ($account->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        $account->delete();

        return back()->with('success', 'Akun login berhasil dihapus.');
    }

    private function perPage(Request $request): int
    {
        $perPage = (int) $request->input('per_page', 10);

        return in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;
    }
}
