<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens;

    protected $fillable = [
        'name',
        'email',
        'image',
        'password',
        'role_id',
        'student_id',
        'is_super_admin',
        'is_active',
        'login_verification_enabled',
        'login_verification_code',
        'login_verification_expires_at',
        'password_change_verification_code',
        'password_change_verification_expires_at',
    ];

    /** @var array<string, true>|null */
    protected ?array $permissionLookup = null;

    protected mixed $permissionLookupRoleId = null;

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
            'is_active' => 'boolean',
            'login_verification_enabled' => 'boolean',
            'login_verification_expires_at' => 'datetime',
            'password_change_verification_expires_at' => 'datetime',
        ];
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function employee()
    {
        return $this->hasOne(Employee::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function studentDevices()
    {
        return $this->hasMany(StudentDevice::class);
    }

    public function chatConversations(): BelongsToMany
    {
        return $this->belongsToMany(ChatConversation::class, 'chat_conversation_participants')
            ->withPivot(['is_admin', 'muted_at', 'last_read_at'])
            ->withTimestamps();
    }

    public function sentChatMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'sender_id');
    }

    public function getImageUrlAttribute(): string
    {
        if ($this->image && file_exists(public_path($this->image))) {
            return asset($this->image);
        }

        return 'https://ui-avatars.com/api/?name=' . urlencode($this->name ?: 'User') . '&background=2563eb&color=fff&size=80';
    }

    public function hasPermission($permission)
    {
        if ($this->is_super_admin || $this->isPlatformAdmin()) {
            return true;
        }

        if (!$this->role_id) {
            return false;
        }

        return isset($this->permissionLookup()[mb_strtolower(trim((string) $permission))]);
    }

    public function hasAnyPermission($permissions)
    {
        if ($this->is_super_admin || $this->isPlatformAdmin()) {
            return true;
        }

        if (!$this->role_id) {
            return false;
        }

        $names = collect((array) $permissions)
            ->map(fn ($permission) => trim((string) $permission))
            ->filter()
            ->values()
            ->all();

        if (empty($names)) {
            return false;
        }

        $lookup = $this->permissionLookup();

        foreach ($names as $name) {
            if (isset($lookup[mb_strtolower($name)])) {
                return true;
            }
        }

        return false;
    }

    /**
     * The role's permission names, loaded with one query and kept on this
     * user object. A page checks hundreds of permissions (sidebar, header
     * search, hub cards), and each used to cost its own query.
     *
     * Keys are lower-cased to match MySQL's case-insensitive comparison.
     * The list is tied to role_id, so changing the role reloads it; call
     * forgetPermissions() after changing the role's permissions mid-request.
     *
     * @return array<string, true>
     */
    protected function permissionLookup(): array
    {
        if ($this->permissionLookup === null || $this->permissionLookupRoleId !== $this->role_id) {
            $this->permissionLookupRoleId = $this->role_id;
            $this->permissionLookup = Permission::query()
                ->join('role_permissions', 'role_permissions.permission_id', '=', 'permissions.id')
                ->where('role_permissions.role_id', $this->role_id)
                ->pluck('permissions.name')
                ->mapWithKeys(fn ($name) => [mb_strtolower(trim((string) $name)) => true])
                ->all();
        }

        return $this->permissionLookup;
    }

    /** @return array<int, string> the role's permission names, lower-cased and sorted */
    public function permissionNames(): array
    {
        if (! $this->role_id) {
            return [];
        }

        $names = array_keys($this->permissionLookup());
        sort($names);

        return $names;
    }

    public function forgetPermissions(): void
    {
        $this->permissionLookup = null;
        $this->permissionLookupRoleId = null;
    }

    public function refresh()
    {
        $this->forgetPermissions();

        return parent::refresh();
    }

    public function isPlatformAdmin(): bool
    {
        return $this->role?->isPlatformAdmin() === true;
    }

    /** Users who can open the chat page: the same rule as hasPermission('view_communications'). */
    public function scopeCanUseChat($query)
    {
        return $query->where(fn ($inner) => $inner
            ->where('users.is_super_admin', true)
            ->orWhereIn('users.role_id', Role::query()
                ->select('roles.id')
                ->where('roles.system_key', 'platform_admin')
                ->orWhereIn('roles.id', Permission::query()
                    ->join('role_permissions', 'role_permissions.permission_id', '=', 'permissions.id')
                    ->where('permissions.name', 'view_communications')
                    ->select('role_permissions.role_id'))));
    }

    public function scopeWithoutPlatformAdmins($query)
    {
        return $query->whereDoesntHave('role', fn ($roleQuery) => $roleQuery->where('system_key', 'platform_admin'));
    }
}
