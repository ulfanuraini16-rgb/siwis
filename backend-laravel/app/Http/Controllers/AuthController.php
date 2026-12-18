<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\User;
use App\Services\MahasiswaIdentityValidator;
use App\Services\PasswordPolicy;
use App\Services\SiwisHelper;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $identitas = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');

        if (!$identitas || !$password) {
            return response()->json(['message' => 'Email/NIM dan password wajib diisi.'], 400);
        }
        if (mb_strlen($password) < 6) {
            return response()->json(['message' => 'Password minimal 6 karakter.'], 400);
        }

        $user = User::query()
            ->select('users.*')
            ->leftJoin('mahasiswa as m', 'm.user_id', '=', 'users.id')
            ->where(function ($query) use ($identitas) {
                $query->where('users.email', $identitas)
                    ->orWhere('m.nim', $identitas);
            })
            ->where('users.role', 'mahasiswa')
            ->first();

        if (!$user || !Hash::check($password, $user->password)) {
            return response()->json(['message' => 'Akun tidak ditemukan'], 404);
        }

        return $this->createLoginResponse($user);
    }

    public function adminLogin(Request $request): JsonResponse
    {
        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');

        if (!$email || !$password) {
            return response()->json(['message' => 'Email dan password wajib diisi.'], 400);
        }
        if (mb_strlen($password) < 6) {
            return response()->json(['message' => 'Password minimal 6 karakter.'], 400);
        }

        $user = User::where('email', $email)
            ->where('role', 'admin')
            ->first();

        if (!$user || !Hash::check($password, $user->password)) {
            return response()->json(['message' => 'Akun tidak ditemukan'], 404);
        }

        return $this->createLoginResponse($user);
    }

    private function createLoginResponse(User $user): JsonResponse
    {
        $token = $user->createToken('siwis_token')->plainTextToken;

        SiwisHelper::logActivity($user->id, "{$user->nama} ({$user->role}) login");

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'email' => $user->email,
                'role' => $user->role,
                'nama' => $user->nama,
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        return response()->json([
            'user' => [
                'id' => $user->id,
                'email' => $user->email,
                'role' => $user->role,
                'nama' => $user->nama,
            ],
            'kampus' => env('NAMA_KAMPUS', 'Universitas Islam Negeri Imam Bonjol Padang '),
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $user = $request->user();
        $passwordLama = (string) $request->input('password_lama', '');
        $passwordBaru = (string) $request->input('password_baru', '');

        $passwordError = PasswordPolicy::error($passwordBaru, 6, 'Password baru');
        if ($passwordError) {
            return response()->json(['message' => $passwordError], 400);
        }

        if (!Hash::check($passwordLama, $user->password)) {
            return response()->json(['message' => 'Password lama tidak sesuai.'], 400);
        }

        $user->password = Hash::make($passwordBaru);
        $user->save();

        SiwisHelper::logActivity($user->id, "{$user->nama} mengganti password");

        return response()->json(['message' => 'Password berhasil diubah.']);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $nama = trim((string) $request->input('nama', ''));
        $email = trim((string) $request->input('email', ''));

        if (!$nama || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['message' => 'Nama dan email yang valid wajib diisi.'], 400);
        }

        $mahasiswa = $user->role === 'mahasiswa'
            ? Mahasiswa::where('user_id', $user->id)->first()
            : null;
        if ($user->role === 'mahasiswa') {
            $nama = mb_strtoupper($nama, 'UTF-8');
        }
        $identityError = MahasiswaIdentityValidator::emailMessage($email, $mahasiswa?->id, $user->id);
        if ($identityError) {
            return response()->json(['message' => $identityError], 400);
        }

        try {
            DB::transaction(function () use ($user, $mahasiswa, $nama, $email) {
                $user->nama = $nama;
                $user->email = $email;
                $user->save();

                if ($mahasiswa) {
                    $mahasiswa->update(['nama' => $nama, 'email' => $email]);
                }
            });
        } catch (UniqueConstraintViolationException $e) {
            $identityError = MahasiswaIdentityValidator::emailMessage($email, $mahasiswa?->id, $user->id);
            if ($identityError) {
                return response()->json(['message' => $identityError], 400);
            }

            throw $e;
        }

        return response()->json(['message' => 'Profil berhasil diperbarui.']);
    }
}
