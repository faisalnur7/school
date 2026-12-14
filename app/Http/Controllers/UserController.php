<?php

namespace App\Http\Controllers;

use App\Rules\MaxImageSize;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->query();
        $search = is_string($query['search'] ?? null) ? trim($query['search']) : '';
        $status = in_array($query['status'] ?? null, ['active', 'inactive'], true) ? $query['status'] : 'all';
        $role = $query['role'] ?? null;
        $selectedRole = $role === 'none' || (is_string($role) && ctype_digit($role)) ? $role : 'all';

        $roles = Role::query()
            // Most roles have no system_key, and SQL's != alone would drop those.
            ->when(!auth()->user()?->isPlatformAdmin(), fn ($query) => $query->where(fn ($q) => $q->whereNull('system_key')->orWhere('system_key', '!=', 'platform_admin')))
            ->orderBy('name')
            ->get();

        $filtered = User::withoutPlatformAdmins()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when($selectedRole === 'none', fn ($q) => $q->whereNull('role_id'))
            ->when(ctype_digit($selectedRole), fn ($q) => $q->where('role_id', (int) $selectedRole));

        $counts = (clone $filtered)->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active')
            ->selectRaw('SUM(CASE WHEN is_super_admin = 1 THEN 1 ELSE 0 END) as super_admins')
            ->first();
        $tabCounts = [
            'all' => (int) $counts->total,
            'active' => (int) $counts->active,
            'inactive' => (int) $counts->total - (int) $counts->active,
        ];
        $superAdmins = (int) $counts->super_admins;

        $withoutRole = User::withoutPlatformAdmins()->whereNull('role_id')->count();

        $users = $filtered->with(['role', 'employee:id,user_id,employee_type'])
            ->when($status !== 'all', fn ($q) => $q->where('is_active', $status === 'active'))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        $hasFilters = $search !== '' || $selectedRole !== 'all';

        return view('pages.users.index', compact(
            'users', 'roles', 'selectedRole', 'status', 'search', 'tabCounts', 'superAdmins', 'withoutRole', 'hasFilters'
        ));
    }

    public function create()
    {
        $roles = Role::assignableToInstituteUsers()->get();
        return view('pages.users.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|string|min:6|confirmed',
            'role_id' => ['nullable', Rule::exists('roles', 'id')->where(fn ($query) => $query->where('is_reserved', false))],
            'is_active' => 'nullable|boolean',
            'login_verification_enabled' => 'nullable|boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:' . MaxImageSize::KB,
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['login_verification_enabled'] = $request->boolean('login_verification_enabled');

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $path = 'images/user_image';
            if (! is_dir(public_path($path))) {
                mkdir(public_path($path), 0775, true);
            }
            $filename = 'user_'.time().'_'.uniqid().'.'.$file->extension();
            $file->move(public_path($path), $filename);
            $validated['image'] = $path.'/'.$filename;
        }

        User::create($validated);

        return redirect()->route('users.index')->with('success', 'User created successfully');
    }

    public function edit($id)
    {
        $user = User::findOrFail($id);
        $this->ensureCanManage($user);
        $roles = $this->assignableRoles()->get();
        return view('pages.users.edit', compact('user', 'roles'));
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $this->ensureCanManage($user);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:6|confirmed',
            'role_id' => ['nullable', Rule::in($this->assignableRoles()->pluck('id')->all())],
            'is_active' => 'nullable|boolean',
            'login_verification_enabled' => 'nullable|boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:' . MaxImageSize::KB,
        ]);

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->role_id = $data['role_id'] ?? null;
        $user->is_active = $request->boolean('is_active');
        $user->login_verification_enabled = $request->boolean('login_verification_enabled');

        if ($request->filled('password')) {
            $user->password = Hash::make($data['password']);
        }

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $path = 'images/user_image';
            if (! is_dir(public_path($path))) {
                mkdir(public_path($path), 0775, true);
            }
            $filename = 'user_'.$user->id.'_'.time().'.'.$file->extension();
            $file->move(public_path($path), $filename);
            $user->image = $path.'/'.$filename;
        }

        if (! $user->login_verification_enabled) {
            $user->login_verification_code = null;
            $user->login_verification_expires_at = null;
        }

        if (! $user->is_active) {
            $user->login_verification_code = null;
            $user->login_verification_expires_at = null;
        }

        $user->save();
        
        return redirect()->route('users.index')->with('success', 'User updated successfully');
    }

    public function bulkRole(Request $request)
    {
        $data = $request->validate([
            'user_ids' => ['required', 'array'],
            'user_ids.*' => ['integer'],
            'role_id' => ['required', Rule::in($this->assignableRoles()->pluck('id')->all())],
        ]);
        $role = Role::findOrFail($data['role_id']);

        // Nobody changes their own role here, so a slip cannot lock the person doing it out.
        $users = User::withoutPlatformAdmins()->with('role')
            ->whereIn('id', $data['user_ids'])
            ->whereKeyNot(auth()->id())
            ->get()
            ->filter(fn (User $user) => $this->canManage($user));

        // One save per user, so each change reaches the audit trail.
        $users->each(fn (User $user) => $user->update(['role_id' => $role->id]));

        return $users->isEmpty()
            ? back()->with('error', __('None of those users can be changed.'))
            : back()->with('success', trans_choice(':count user is now :role.|:count users are now :role.', $users->count(), ['count' => $users->count(), 'role' => $role->name]));
    }

    public function toggleStatus($id)
    {
        $user = User::findOrFail($id);
        $this->ensureCanManage($user);
        $user->is_active = ! $user->is_active;

        if (! $user->is_active) {
            $user->login_verification_code = null;
            $user->login_verification_expires_at = null;
        }

        $user->save();

        return back()->with('success', 'User status updated successfully');
    }

    public function makeSuperAdmin($id)
    {
        abort_unless(auth()->user()?->is_super_admin, 403);

        $user = User::findOrFail($id);
        $user->update(['is_super_admin' => true]);

        return back()->with('success', $user->name . ' is now a Super Admin.');
    }

    public function revokeSuperAdmin($id)
    {
        abort_unless(auth()->user()?->isPlatformAdmin(), 403);

        $user = User::with('role')->findOrFail($id);
        abort_if($user->isPlatformAdmin(), 404);

        if (! $user->is_super_admin && ! $user->role?->isInstituteSuperAdmin()) {
            return back()->with('error', $user->name . ' is not a Super Admin.');
        }

        $user->is_super_admin = false;

        if ($user->role?->isInstituteSuperAdmin()) {
            $user->role_id = null;
        }

        $user->save();

        return back()->with('success', $user->name . ' is no longer a Super Admin. Assign a new role from Edit if needed.');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        $this->ensureCanManage($user);
        $user->delete();
        return redirect()->route('users.index')->with('success', 'User deleted successfully');
    }

    /**
     * Reserved-role users are hidden from institute admins. The Platform Admin
     * may manage Super Admin role users, but Platform Admin accounts stay off-limits here.
     */
    private function ensureCanManage(User $user): void
    {
        abort_unless($this->canManage($user), 404);
    }

    private function canManage(User $user): bool
    {
        return ! $user->role?->is_reserved
            || (auth()->user()?->isPlatformAdmin() && ! $user->role->isPlatformAdmin());
    }

    private function assignableRoles()
    {
        return Role::query()
            ->when(
                auth()->user()?->isPlatformAdmin(),
                fn ($query) => $query->where(fn ($q) => $q->where('is_reserved', false)->orWhere('system_key', 'super_admin')),
                fn ($query) => $query->assignableToInstituteUsers(),
            )
            ->orderBy('name');
    }
}
