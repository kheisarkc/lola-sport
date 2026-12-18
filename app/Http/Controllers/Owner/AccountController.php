<?php

namespace App\Http\Controllers\Owner;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\User;
use App\Services\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pemilik mengelola akun penjaga: tambah, ubah data, reset kata sandi, nonaktifkan.
 * Akun tidak pernah dihapus supaya nama penjaga tetap ada di riwayat pesanan dan laporan.
 * Akun pemilik tidak dikelola di sini (lihat perintah `lola:pemilik`).
 */
class AccountController extends Controller
{
    public function __construct(private AuditLog $audit) {}

    public function index(): View
    {
        return view('owner.accounts', [
            'staff' => User::query()->where('role', UserRole::Staff)->orderByDesc('active')->orderBy('name')->get(),
            'history' => AuditEvent::query()->with('actor')
                ->whereNull('booking_id')->where('action', 'like', 'account_%')
                ->latest('id')->limit(8)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $password = User::temporaryPassword();

        $user = User::query()->create([
            ...$data,
            'password' => $password,
            'role' => UserRole::Staff,
            'active' => true,
            'must_change_password' => true,
        ]);
        $this->log($request, 'account_created', $user);

        return redirect()->route('owner.accounts.index')
            ->with('temporary_password', ['name' => $user->name, 'email' => $user->email, 'password' => $password]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->ensureStaff($user);
        $user->update($this->validated($request, $user));
        $this->log($request, 'account_updated', $user);

        return redirect()->route('owner.accounts.index')->with('success', 'Data akun '.$user->name.' disimpan.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $this->ensureStaff($user);
        $password = User::temporaryPassword();
        $user->update(['password' => $password, 'must_change_password' => true]);
        $this->log($request, 'account_password_reset', $user);

        return redirect()->route('owner.accounts.index')
            ->with('temporary_password', ['name' => $user->name, 'email' => $user->email, 'password' => $password]);
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        $this->ensureStaff($user);
        $user->update(['active' => ! $user->active]);
        $this->log($request, $user->active ? 'account_activated' : 'account_deactivated', $user);

        return redirect()->route('owner.accounts.index')->with('success', $user->active
            ? 'Akun '.$user->name.' aktif lagi dan bisa masuk.'
            : 'Akun '.$user->name.' dinonaktifkan. Namanya tetap ada di riwayat dan laporan.');
    }

    /**
     * @return array{name: string, email: string}
     */
    private function validated(Request $request, ?User $user = null): array
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        /** @var array{name: string, email: string} */
        return $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user?->id)],
        ], [
            'email.unique' => 'Email ini sudah dipakai akun lain.',
        ], ['name' => 'nama', 'email' => 'email']);
    }

    /** Hanya akun penjaga yang boleh diubah dari halaman ini. */
    private function ensureStaff(User $user): void
    {
        abort_unless($user->isStaff(), 404);
    }

    private function log(Request $request, string $action, User $user): void
    {
        /** @var User $owner */
        $owner = $request->user();
        $this->audit->record(null, $owner, $action, ['user_id' => $user->id, 'name' => $user->name]);
    }
}
