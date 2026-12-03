<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pengurus;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserManagementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);
        $query = User::query()->orderByRaw("CASE WHEN role = 'admin_super' THEN 0 ELSE 1 END")->orderBy('name');

        if ($q = trim((string) $request->input('q', ''))) {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('jabatan_tampil', 'like', "%{$q}%");
            });
        }

        if ($role = $request->input('role')) {
            $query->where('role', $role);
        }

        if ($request->has('is_active') && $request->input('is_active') !== '') {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $paginator = $query->paginate($perPage);

        $penguruses = Pengurus::query()
            ->orderByDesc('is_aktif')
            ->orderBy('nama')
            ->get(['id', 'nama', 'jabatan', 'divisi', 'is_aktif']);

        $pengurusOptions = $penguruses->map(fn (Pengurus $p) => [
            'id' => $p->id,
            'nama' => $p->nama,
            'jabatan' => $p->jabatan,
            'divisi' => $p->divisi,
            'is_aktif' => (bool) $p->is_aktif,
        ])->values();

        $jabatanOptions = $penguruses
            ->pluck('jabatan')
            ->map(fn ($j) => trim((string) $j))
            ->filter()
            ->unique()
            ->values();

        return response()->json([
            'success' => true,
            'users' => collect($paginator->items())->map(
                fn (User $u) => AuthController::formatUserData($u)
            )->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'statistik' => [
                'total' => User::count(),
                'aktif' => User::where('is_active', true)->count(),
                'nonaktif' => User::where('is_active', false)->count(),
            ],
            'roles_options' => collect(User::ROLES)->map(fn ($label, $key) => [
                'key' => $key,
                'label' => $label,
            ])->values(),
            'pengurus_options' => $pengurusOptions,
            'jabatan_options' => $jabatanOptions,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'jabatan_tampil' => ['nullable', 'string', 'max:100'],
            'password' => ['required', 'string', Password::defaults()],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama pengguna wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Email sudah terdaftar di sistem.',
            'role.required' => 'Peran pengguna wajib dipilih.',
            'password.required' => 'Kata sandi awal wajib diisi.',
        ]);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'role' => $validated['role'],
            'jabatan_tampil' => $validated['jabatan_tampil'] ? trim((string) $validated['jabatan_tampil']) : null,
            'password' => Hash::make($validated['password']),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            'notifikasi_popup' => true,
            'email_verified_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => "Akun {$user->name} ({$user->roleLabel()}) berhasil dibuat.",
            'user' => AuthController::formatUserData($user),
        ], 201);
    }

    public function show(User $managedUser): JsonResponse
    {
        return response()->json([
            'success' => true,
            'user' => AuthController::formatUserData($managedUser),
        ]);
    }

    public function update(Request $request, User $managedUser): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($managedUser->id)],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'jabatan_tampil' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama pengguna wajib diisi.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'role.required' => 'Peran pengguna wajib dipilih.',
        ]);

        if ($managedUser->id === $request->user()->id) {
            if ($validated['role'] !== User::ROLE_ADMIN_SUPER) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak dapat menurunkan peran Admin Super milik sendiri.',
                ], 422);
            }
            if ($request->has('is_active') && ! $request->boolean('is_active')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
                ], 422);
            }
        }

        $isActive = $request->has('is_active') ? $request->boolean('is_active') : $managedUser->is_active;

        $managedUser->update([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'role' => $validated['role'],
            'jabatan_tampil' => array_key_exists('jabatan_tampil', $validated)
                ? ($validated['jabatan_tampil'] ? trim((string) $validated['jabatan_tampil']) : null)
                : $managedUser->jabatan_tampil,
            'is_active' => $isActive,
        ]);

        if (! $isActive) {
            $managedUser->tokens()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => "Data akun {$managedUser->name} berhasil diperbarui.",
            'user' => AuthController::formatUserData($managedUser->fresh()),
        ]);
    }

    public function resetPassword(Request $request, User $managedUser): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $managedUser->update([
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json([
            'success' => true,
            'message' => "Kata sandi untuk {$managedUser->name} berhasil direset.",
        ]);
    }

    public function toggleActive(Request $request, User $managedUser): JsonResponse
    {
        if ($managedUser->id === $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Akun sendiri yang sedang masuk tidak dapat dinonaktifkan.',
            ], 422);
        }

        $nextState = ! $managedUser->is_active;
        $managedUser->update(['is_active' => $nextState]);

        if (! $nextState) {
            $managedUser->tokens()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => $nextState
                ? "Akun {$managedUser->name} berhasil diaktifkan kembali."
                : "Akun {$managedUser->name} berhasil dinonaktifkan.",
            'user' => AuthController::formatUserData($managedUser->fresh()),
        ]);
    }

    public function destroy(Request $request, User $managedUser): JsonResponse
    {
        if ($managedUser->id === $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat menghapus akun sendiri yang sedang digunakan.',
            ], 422);
        }

        $nama = $managedUser->name;
        if ($managedUser->foto && Storage::disk('public')->exists($managedUser->foto)) {
            Storage::disk('public')->delete($managedUser->foto);
        }

        $managedUser->tokens()->delete();
        $managedUser->delete();

        return response()->json([
            'success' => true,
            'message' => "Akun {$nama} berhasil dihapus.",
        ]);
    }
}
