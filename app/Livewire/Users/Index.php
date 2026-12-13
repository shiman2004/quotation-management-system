<?php

namespace App\Livewire\Users;

use App\Enums\UserRole;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Users')]
class Index extends Component
{
    public bool $showCreateModal = false;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $this->authorize('manage-users');
    }

    public function openCreateModal(): void
    {
        $this->authorize('manage-users');

        $this->resetErrorBag();
        $this->name = '';
        $this->email = '';
        $this->password = '';
        $this->password_confirmation = '';
        $this->showCreateModal = true;
    }

    public function createStaff(): void
    {
        $this->authorize('manage-users');

        $this->email = strtolower(trim($this->email));

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
        ]);

        $user = new User;
        $user->forceFill([
            'name' => trim($validated['name']),
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => UserRole::Staff,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $user->save();

        $this->showCreateModal = false;
        $this->name = '';
        $this->email = '';
        $this->password = '';
        $this->password_confirmation = '';

        Flux::toast(variant: 'success', text: __('Staff user :name created.', ['name' => $user->name]));
    }

    public function toggleActive(int $userId): void
    {
        $this->authorize('manage-users');

        $user = User::query()->findOrFail($userId);

        if ($user->id === Auth::id() || $user->isAdmin()) {
            abort(403, 'Administrator accounts cannot be deactivated here.');
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        if (! $user->is_active && config('session.driver') === 'database') {
            $connection = config('session.connection');
            $table = config('session.table', 'sessions');

            DB::connection(is_string($connection) ? $connection : null)
                ->table(is_string($table) ? $table : 'sessions')
                ->where('user_id', $user->id)
                ->delete();
        }

        Flux::toast(
            variant: 'success',
            text: $user->is_active
                ? __('User :name activated.', ['name' => $user->name])
                : __('User :name deactivated.', ['name' => $user->name]),
        );
    }

    public function render(): View
    {
        $this->authorize('manage-users');

        $users = User::query()
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        return view('livewire.users.index', [
            'users' => $users,
        ]);
    }
}
