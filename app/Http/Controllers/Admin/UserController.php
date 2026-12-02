<?php

namespace App\Http\Controllers\Admin;

use App\Support\Audit;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Kelola Pengguna: akun mahasiswa, dosen, dan admin dibuat admin, bukan registrasi mandiri. */
class UserController extends Controller
{
    private const ROLES = [User::ROLE_MAHASISWA, User::ROLE_DOSEN, User::ROLE_ADMIN];

    public function index(Request $request): View
    {
        $role = $request->query('role');
        $users = User::query()
            ->when(in_array($role, self::ROLES, true), fn ($q) => $q->where('role', $role))
            ->orderBy('role')->orderBy('name')->paginate(20)->withQueryString();

        return view('admin.users.index', ['users' => $users, 'role' => $role, 'roles' => self::ROLES]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User(['role' => User::ROLE_MAHASISWA]), 'roles' => self::ROLES]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $created = User::create($data);
        Audit::log('user.created', "Akun {$created->email} ({$created->role}) dibuat.", $created);

        return redirect()->route('admin.users.index')->with('status', 'Akun berhasil dibuat.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['user' => $user, 'roles' => self::ROLES]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        // Admin tidak boleh menurunkan perannya sendiri agar sistem tidak kehilangan admin.
        if ($user->is($request->user())) {
            $data['role'] = $user->role;
        }
        $before = $user->role;
        $user->update($data);
        Audit::log('user.updated', "Akun {$user->email} diperbarui" . ($before !== $user->role ? " (peran {$before} menjadi {$user->role})" : '') . (isset($data['password']) ? ' (kata sandi direset admin)' : '') . '.', $user);

        return redirect()->route('admin.users.index')->with('status', 'Akun diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'Akun yang sedang dipakai tidak bisa dihapus.']);
        }
        if ($user->bookings()->exists()) {
            return back()->withErrors(['user' => 'Akun ini punya riwayat pemesanan dan tidak bisa dihapus.']);
        }
        Audit::log('user.deleted', "Akun {$user->email} ({$user->role}) dihapus.", $user);
        $user->delete();

        return redirect()->route('admin.users.index')->with('status', 'Akun dihapus.');
    }

    private function validated(Request $request, ?User $user): array
    {
        $request->merge(['name' => trim((string) preg_replace('/\s+/u', ' ', (string) $request->input('name'))), 'email' => mb_strtolower(trim((string) $request->input('email')))]);

        return $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::in(self::ROLES)],
            'nim_nidn' => [$request->input('role') === User::ROLE_ADMIN ? 'nullable' : 'required', 'string', 'max:30', 'regex:/^[0-9A-Za-z.\-]+$/', Rule::unique('users', 'nim_nidn')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'max:255', Password::min(8)->letters()->numbers()],
        ]);
    }
}
