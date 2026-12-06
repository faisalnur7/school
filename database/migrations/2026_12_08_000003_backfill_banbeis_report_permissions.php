<?php

use App\Models\Permission;
use App\Models\PermissionCategory;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /** permission => [category, display name, roles that get it] */
    private const PERMISSIONS = [
        'view_annual_survey_reports' => ['Students', 'View Annual Survey Reports', ['Super Admin', 'Admin']],
        'manage_annual_survey_settings' => ['Students', 'Manage Annual Survey Settings', ['Super Admin', 'Admin']],
        'manage_public_exam_results' => ['Students', 'Manage Public Exam Candidates', ['Super Admin', 'Admin']],
    ];

    public function up(): void
    {
        foreach (self::PERMISSIONS as $name => [$category, $displayName, $roles]) {
            $permission = Permission::query()->firstOrCreate(
                ['name' => $name],
                [
                    'display_name' => $displayName,
                    'category_id' => PermissionCategory::query()->where('name', $category)->value('id'),
                ]
            );

            Role::query()->whereIn('name', $roles)->get()
                ->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([$permission->id]));
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::PERMISSIONS) as $name) {
            $permission = Permission::query()->where('name', $name)->first();
            if (! $permission) {
                continue;
            }
            $permission->roles()->detach();
            $permission->delete();
        }
    }
};
