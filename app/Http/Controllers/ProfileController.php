<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->load('employee.department', 'employee.supervisor');

        return view('profile.edit', compact('user'));
    }

    public function photo(Request $request): StreamedResponse
    {
        return $this->profilePhotoResponse($request->user()->foto_profil, 'private, no-store');
    }

    public function employeePhoto(Employee $employee): StreamedResponse
    {
        return $this->profilePhotoResponse($employee->user?->foto_profil, 'private, max-age=300');
    }

    private function profilePhotoResponse(?string $path, string $cacheControl): StreamedResponse
    {
        abort_unless(
            is_string($path)
                && preg_match('/\Aprofile\/[A-Za-z0-9._-]+\.(?:jpe?g|png|webp)\z/i', $path) === 1
                && Storage::disk('public')->exists($path),
            404
        );

        return Storage::disk('public')->response($path, null, [
            'Cache-Control' => $cacheControl,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // Memperbarui informasi profil
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'username' => [
                $user->role === 'super_admin' ? 'required' : 'nullable',
                'string',
                'max:100',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('tbl_pengguna', 'username')->ignore($user->id_pengguna, 'id_pengguna'),
            ],
            'email' => [
                'required',
                'email:rfc',
                'max:150',
                Rule::unique('tbl_pengguna', 'email')->ignore($user->id_pengguna, 'id_pengguna'),
            ],
            'nama_lengkap' => [
                $user->employee ? 'required' : 'nullable',
                'string',
                'max:150',
            ],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:2000'],
            'foto_profil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        // Informasi akun
        $user->username = $validated['username'] ?? null;
        $user->email = $validated['email'];

        $previousPhoto = $user->foto_profil;

        if ($request->hasFile('foto_profil')) {
            $newPhoto = $request->file('foto_profil')->store('profile', 'public');
            if ($newPhoto === false) {
                throw new RuntimeException('Foto profil gagal disimpan.');
            }

            $user->foto_profil = $newPhoto;
        }

        $user->save();

        if ($previousPhoto && $previousPhoto !== $user->foto_profil) {
            Storage::disk('public')->delete($previousPhoto);
        }

        // Informasi pribadi hanya diperbarui jika memiliki data karyawan
        if ($user->employee) {
            $user->employee->update([
                'nama_lengkap' => $validated['nama_lengkap'],
                'no_telepon' => $validated['no_telepon'] ?? null,
                'alamat' => $validated['alamat'] ?? null,
            ]);
        }

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Profil akun berhasil diperbarui.');
    }

    // Mengganti password akun sendiri
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => [
                'required',
                'string',
                'max:72',
                'confirmed',
                Password::min(8)->letters()->numbers(),
            ],
        ], [
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $request->user()->update([
            'password' => $validated['password'],
        ]);

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Password berhasil diperbarui.');
    }
}
