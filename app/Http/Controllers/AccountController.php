<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Akun saya: pegawai dan pemilik mengubah nama dan kata sandinya sendiri.
 * Email penjaga hanya diubah pemilik (email dipakai untuk login), email pemilik boleh diubah sendiri.
 */
class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.edit', ['user' => $this->user($request)]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        $rules = ['name' => ['required', 'string', 'max:80']];
        if ($user->isOwner()) {
            $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
            $rules['email'] = ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user->id)];
        }
        $user->update($request->validate($rules, ['email.unique' => 'Email ini sudah dipakai akun lain.'], ['name' => 'nama']));

        return redirect()->route('account.edit')->with('success', 'Data akun disimpan.');
    }

    public function updatePassword(Request $request, AuditLog $audit): RedirectResponse
    {
        $user = $this->user($request);
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)],
        ], [
            'current_password.current_password' => 'Kata sandi lama salah.',
            'password.different' => 'Kata sandi baru harus berbeda dari yang lama.',
            'password.confirmed' => 'Ulangi kata sandi baru dengan sama persis.',
        ], ['current_password' => 'kata sandi lama', 'password' => 'kata sandi baru']);

        $wasTemporary = $user->must_change_password;
        $user->update(['password' => $data['password'], 'must_change_password' => false]);
        $audit->record(null, $user, 'account_password_changed', ['user_id' => $user->id, 'name' => $user->name]);
        $request->session()->regenerate();

        return $wasTemporary
            ? redirect()->to($user->homeUrl())->with('success', 'Kata sandi baru tersimpan. Selamat bekerja.')
            : redirect()->route('account.edit')->with('success', 'Kata sandi diganti.');
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
