<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    /**
     * Autentikasi akun pengguna dan terbitkan token Sanctum.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $user = User::where('email', strtolower(trim($validated['email'])))->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau kata sandi tidak sesuai.',
                'errors' => [
                    'email' => ['Email atau kata sandi tidak sesuai.'],
                ],
            ], 422);
        }

        if ($user->is_active === false) {
            return response()->json([
                'success' => false,
                'code' => 'ACCOUNT_INACTIVE',
                'message' => 'Akun Anda sedang dinonaktifkan oleh Admin Super.',
            ], 403);
        }

        $deviceName = trim((string) ($validated['device_name'] ?? 'android-sap'));
        if ($deviceName === '') {
            $deviceName = 'android-sap';
        }

        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Berhasil masuk ke aplikasi.',
            'token' => $token,
            'user' => $this->formatUser($user),
        ]);
    }

    /**
     * Keluar dan cabut token akses yang sedang digunakan.
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();

        if ($user) {
            $user->update(['push_token' => null]);
        }

        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Berhasil keluar dari sesi.',
        ]);
    }

    /**
     * Ambil profil akun pengguna yang sedang masuk beserta peran & hak akses.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'user' => $this->formatUser($request->user()),
        ]);
    }

    /**
     * Perbarui profil pengguna (nama, email, jabatan tampil, foto, preferensi pop-up).
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'jabatan_tampil' => ['nullable', 'string', 'max:100'],
            'notifikasi_popup' => ['nullable', 'boolean'],
            'foto' => ['nullable', 'image', 'max:5120'],
            'hapus_foto' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama pengguna wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email sudah digunakan akun lain.',
            'foto.image' => 'Foto profil harus berupa file gambar (JPG, PNG, WEBP).',
            'foto.max' => 'Ukuran foto profil maksimal 5 MB.',
            'foto.uploaded' => 'Foto gagal diunggah. Pilih foto dengan ukuran di bawah 2 MB.',
        ]);

        $user->name = trim($validated['name']);
        $newEmail = strtolower(trim($validated['email']));
        if ($user->email !== $newEmail) {
            $user->email = $newEmail;
            $user->email_verified_at = null;
        }
        if (array_key_exists('jabatan_tampil', $validated)) {
            $user->jabatan_tampil = $validated['jabatan_tampil'] ? trim((string) $validated['jabatan_tampil']) : null;
        }
        if ($request->has('notifikasi_popup')) {
            $user->notifikasi_popup = $request->boolean('notifikasi_popup');
        }

        if ($request->boolean('hapus_foto')) {
            if ($user->foto && Storage::disk('public')->exists($user->foto)) {
                Storage::disk('public')->delete($user->foto);
            }
            $user->foto = null;
        } elseif ($request->hasFile('foto') && $request->file('foto')->isValid()) {
            if ($user->foto && Storage::disk('public')->exists($user->foto)) {
                Storage::disk('public')->delete($user->foto);
            }
            Storage::disk('public')->makeDirectory('profil-user');
            $ext = strtolower($request->file('foto')->getClientOriginalExtension()) ?: 'jpg';
            $user->foto = $request->file('foto')->storeAs('profil-user', Str::random(36) . '.' . $ext, 'public');
        }

        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Profil pengguna berhasil diperbarui.',
            'user' => $this->formatUser($user->fresh()),
        ]);
    }

    /**
     * Perbarui kata sandi pengguna.
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diperbarui.',
        ]);
    }

    /**
     * Simpan token Push Notification (Expo / FCM) perangkat.
     */
    public function updatePushToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'push_token' => ['nullable', 'string', 'max:255'],
        ]);

        $token = $validated['push_token'] ? trim($validated['push_token']) : null;
        $user = $request->user();

        if ($token) {
            User::where('id', '!=', $user->id)
                ->where('push_token', $token)
                ->update(['push_token' => null]);
        }

        $user->update(['push_token' => $token]);

        return response()->json([
            'success' => true,
            'message' => 'Token notifikasi perangkat diperbarui.',
        ]);
    }

    /**
     * Daftar sesi login (token perangkat aktif) untuk menu Keamanan.
     */
    public function sessions(Request $request): JsonResponse
    {
        $currentId = $request->user()->currentAccessToken()?->id;
        $tokens = $request->user()->tokens()
            ->orderByDesc('last_used_at')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'is_current' => $t->id === $currentId,
                'last_used_at' => $t->last_used_at?->format('d-m-Y H:i') ?? 'Belum pernah',
                'created_at' => $t->created_at?->format('d-m-Y H:i') ?? '-',
            ])
            ->values();

        return response()->json([
            'success' => true,
            'sessions' => $tokens,
        ]);
    }

    /**
     * Verifikasi kata sandi akun aktif (misalnya untuk aktivasi sidik jari) tanpa membuat sesi/token baru.
     */
    public function verifyPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string'],
        ], [
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        if (! Hash::check($validated['password'], $request->user()->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kata sandi tidak sesuai.',
                'errors' => [
                    'password' => ['Kata sandi tidak sesuai.'],
                ],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi terverifikasi.',
        ]);
    }

    /**
     * Cabut salah satu sesi login perangkat lain.
     */
    public function revokeSession(Request $request, int $tokenId): JsonResponse
    {
        $currentId = $request->user()->currentAccessToken()?->id;
        if ($tokenId === $currentId) {
            return response()->json([
                'success' => false,
                'message' => 'Gunakan tombol Keluar untuk mengakhiri sesi perangkat saat ini.',
            ], 422);
        }

        $deleted = $request->user()->tokens()->where('id', $tokenId)->delete();
        if (! $deleted) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Sesi perangkat berhasil diputuskan.',
        ]);
    }

    /**
     * Cabut semua sesi login pada perangkat lain sekaligus (kecuali sesi aktif saat ini).
     */
    public function revokeOtherSessions(Request $request): JsonResponse
    {
        $currentId = $request->user()->currentAccessToken()?->id;

        $deletedCount = $request->user()->tokens()
            ->when($currentId, fn ($q) => $q->where('id', '!=', $currentId))
            ->delete();

        return response()->json([
            'success' => true,
            'deleted_count' => $deletedCount,
            'message' => $deletedCount > 0
                ? "{$deletedCount} sesi perangkat lain berhasil diputuskan."
                : 'Tidak ada sesi perangkat lain yang aktif.',
        ]);
    }

    /**
     * Simpan atau ubah PIN keamanan aplikasi 6 digit (disimpan ter-hash di database).
     */
    public function setPin(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pin' => ['required', 'string', 'regex:/^\d{6}$/'],
            'pin_confirmation' => ['required', 'string', 'same:pin'],
        ], [
            'pin.required' => 'PIN keamanan wajib diisi.',
            'pin.regex' => 'PIN harus terdiri dari tepat 6 angka.',
            'pin_confirmation.required' => 'Konfirmasi PIN wajib diisi.',
            'pin_confirmation.same' => 'Konfirmasi PIN 6 digit tidak sama.',
        ]);

        $user = $request->user();
        $user->app_pin_hash = Hash::make($validated['pin']);
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'PIN keamanan 6 digit berhasil disimpan.',
            'user' => $this->formatUser($user),
        ]);
    }

    /**
     * Verifikasi PIN keamanan aplikasi 6 digit terhadap hash di database.
     */
    public function verifyPin(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pin' => ['required', 'string', 'regex:/^\d{6}$/'],
        ], [
            'pin.required' => 'PIN keamanan wajib diisi.',
            'pin.regex' => 'PIN harus terdiri dari tepat 6 angka.',
        ]);

        $user = $request->user();
        if (empty($user->app_pin_hash)) {
            return response()->json([
                'success' => false,
                'message' => 'PIN keamanan belum diaktifkan pada akun ini.',
            ], 422);
        }

        if (! Hash::check($validated['pin'], $user->app_pin_hash)) {
            return response()->json([
                'success' => false,
                'message' => 'PIN tidak sesuai. Silakan coba lagi.',
                'errors' => [
                    'pin' => ['PIN tidak sesuai.'],
                ],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'PIN keamanan terverifikasi.',
        ]);
    }

    /**
     * Nonaktifkan dan hapus hash PIN keamanan aplikasi.
     */
    public function deletePin(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->app_pin_hash = null;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Kunci PIN aplikasi telah dimatikan.',
            'user' => $this->formatUser($user),
        ]);
    }

    public static function formatUserData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->resolvedRole(),
            'role_label' => $user->roleLabel(),
            'jabatan_tampil' => $user->jabatan_tampil ?: $user->roleLabel(),
            'foto_url' => $user->foto ? asset('storage/' . $user->foto) : null,
            'is_active' => $user->is_active ?? true,
            'notifikasi_popup' => $user->notifikasi_popup ?? true,
            'has_app_pin' => ! empty($user->app_pin_hash),
            'permissions' => $user->permissions(),
            'updated_at' => $user->updated_at?->format('d-m-Y H:i'),
        ];
    }

    private function formatUser(User $user): array
    {
        return self::formatUserData($user);
    }
}
