<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class AdminManageController extends Controller
{
    public function index()
    {
        return Inertia::render('Backend/AdminManage/Index', [
            'admins' => Admin::orderBy('id')->paginate(10),
            'roles' => collect(Admin::ROLES)
                ->map(fn ($label, $value) => ['value' => $value, 'label' => $label])
                ->values(),
            'currentAdminId' => auth('admin')->id(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:70|unique:admins,username',
            'email' => 'required|email|max:255|unique:admins,email',
            'mobile' => 'nullable|string|max:20',
            'password' => 'required|string|min:8|confirmed',
            'role' => ['required', Rule::in(array_keys(Admin::ROLES))],
        ]);

        Admin::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'mobile' => $validated['mobile'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
        ]);

        return back()->with(['flashMsg' => ['msg' => 'Admin account created successfully.', 'type' => 'success']]);
    }

    public function updateRole(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|exists:admins,id',
            'role' => ['required', Rule::in(array_keys(Admin::ROLES))],
        ]);

        $admin = Admin::findOrFail($validated['id']);

        if ($admin->id === auth('admin')->id()) {
            return back()->withErrors(['role' => 'You cannot change your own role.']);
        }

        if ($this->isLastAdmin($admin) && $validated['role'] !== Admin::ROLE_ADMIN) {
            return back()->withErrors(['role' => 'At least one full admin account must remain.']);
        }

        $admin->update(['role' => $validated['role']]);

        return back()->with(['flashMsg' => ['msg' => 'Role updated successfully.', 'type' => 'success']]);
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|exists:admins,id',
            'password' => 'required|string|min:8|confirmed',
        ]);

        Admin::findOrFail($validated['id'])->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with(['flashMsg' => ['msg' => 'Password updated successfully.', 'type' => 'success']]);
    }

    public function destroy(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|exists:admins,id',
        ]);

        $admin = Admin::findOrFail($validated['id']);

        if ($admin->id === auth('admin')->id()) {
            return back()->withErrors(['admin' => 'You cannot delete your own account.']);
        }

        if ($this->isLastAdmin($admin)) {
            return back()->withErrors(['admin' => 'At least one full admin account must remain.']);
        }

        $admin->delete();

        return back()->with(['flashMsg' => ['msg' => 'Admin account deleted.', 'type' => 'success']]);
    }

    private function isLastAdmin(Admin $admin): bool
    {
        return $admin->isAdmin()
            && Admin::where('role', Admin::ROLE_ADMIN)->count() <= 1;
    }
}
