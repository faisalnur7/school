<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolSetting extends Model
{
    protected $fillable = [
        'name', 'name_bn', 'short_name', 'address', 'address_bn', 'eiin', 'ipemis_code', 'school_code',
        'from_class', 'to_class', 'slogan',
        'website', 'email', 'facebook_page', 'whatsapp_number', 'whatsapp_qr', 'principal_signature',
        'contact_number_1', 'contact_number_2',
        'primary_color', 'secondary_color',
        'logo', 'favicon', 'letter_head',
        'principal_designation', 'principal_name', 'principal_school_name', 'principal_phone',
        'transfer_certificate_template', 'testimonial_template',
    ];

    private const CURRENT_KEY = 'school-setting.current';

    /**
     * The school's settings row. Layouts, headers and reports ask for it several times per page,
     * so it is read once per request (held in the container, which is new for every request and
     * test) and each caller gets its own copy to change freely. Saving or deleting it, and each
     * queued job, clears the copy (see AppServiceProvider).
     */
    public static function current(): self
    {
        $app = app();

        if (! $app->bound(self::CURRENT_KEY)) {
            $app->instance(self::CURRENT_KEY, static::firstOrNew(['id' => 1]));
        }

        return clone $app->make(self::CURRENT_KEY);
    }

    public static function forgetCurrent(): void
    {
        app()->forgetInstance(self::CURRENT_KEY);
    }

    protected static function booted(): void
    {
        static::saved(fn () => static::forgetCurrent());
        static::deleted(fn () => static::forgetCurrent());
    }
}
