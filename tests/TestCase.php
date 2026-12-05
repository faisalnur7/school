<?php

namespace Tests;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Give a user the named permissions (as checked by the `permission:` route middleware),
     * through a role of their own. Permissions are created if the migrations didn't seed them.
     */
    /**
     * A real JPEG with a script after the image data, uploaded under the given name. Validation checks the content,
     * which is a valid image, so only the name shows whether it would be saved as something else.
     */
    protected function disguisedImage(string $name, int $width = 300, int $height = 450): \Illuminate\Http\UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'img');
        imagejpeg(imagecreatetruecolor($width, $height), $path);
        file_put_contents($path, '<script>alert(1)</script>', FILE_APPEND);

        return new \Illuminate\Http\UploadedFile($path, $name, null, null, true);
    }

    protected function grantPermissions(User $user, string ...$names): User
    {
        $role = $user->role_id ? Role::findOrFail($user->role_id) : Role::create(['name' => 'Test role ' . $user->id]);

        $ids = collect($names)->map(fn (string $name) => Permission::firstOrCreate(
            ['name' => $name],
            ['display_name' => $name]
        )->id);

        $role->permissions()->syncWithoutDetaching($ids->all());
        $user->forceFill(['role_id' => $role->id])->save();

        return $user->refresh();
    }
}
