<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Scans of the student's identity documents. Each column holds a path on the private
 * "local" disk (storage/app/private), never a public URL: the files are served through
 * StudentController::document, which checks the user's permission.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('birth_certificate_file')->nullable()->after('birth_certificate_number');
            $table->string('father_nid_file')->nullable()->after('father_nid_number');
            $table->string('mother_nid_file')->nullable()->after('mother_nid_number');
            $table->string('guardian_nid_file')->nullable()->after('guardian_email');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['birth_certificate_file', 'father_nid_file', 'mother_nid_file', 'guardian_nid_file']);
        });
    }
};
