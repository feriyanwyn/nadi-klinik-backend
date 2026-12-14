<?php

namespace App\Http\Controllers;

use App\Models\ClinicSetting;
use App\Models\Promo;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $clinic = ClinicSetting::current();
        $roles = Role::orderBy('id')->get();
        $users = User::with('role')->orderBy('role_id')->orderBy('name')->get();
        $promos = Promo::latest()->get();

        return view('settings.index', compact('user', 'clinic', 'roles', 'users', 'promos'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:25'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        $data = [
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? $user->phone,
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return back()->with('success', 'Profil akun berhasil diperbarui.');
    }

    public function updateClinic(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
            'receipt_footer' => ['nullable', 'string', 'max:500'],
        ]);

        ClinicSetting::current()->update($validated);

        return back()->with('success', 'Informasi data klinik berhasil disimpan.');
    }

    public function storeUser(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:25'],
            'role_id' => ['required', 'exists:roles,id'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role_id' => $validated['role_id'],
            'password' => Hash::make($validated['password']),
            'is_active' => true,
        ]);

        return back()->with('success', 'User petugas baru berhasil ditambahkan.');
    }

    public function toggleUser(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403);

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun yang sedang dipakai.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', 'Status aktif user berhasil diubah.');
    }

    public function storePromo(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasRole(['admin', 'resepsionis']), 403);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:promos,code'],
            'name' => ['required', 'string', 'max:255'],
            'discount_type' => ['required', 'in:percent,fixed'],
            'discount_value' => ['required', 'numeric', 'min:1'],
            'applicable_to' => ['required', 'in:all,umum,kecantikan'],
        ]);

        Promo::create([
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'applicable_to' => $validated['applicable_to'],
            'is_active' => true,
            'valid_from' => today(),
            'valid_until' => today()->addMonths(6),
        ]);

        return back()->with('success', 'Promo baru berhasil ditambahkan.');
    }

    public function togglePromo(Request $request, Promo $promo): RedirectResponse
    {
        abort_unless($request->user()->hasRole(['admin', 'resepsionis']), 403);

        $promo->update(['is_active' => ! $promo->is_active]);

        return back()->with('success', 'Status promo berhasil diperbarui.');
    }
}
