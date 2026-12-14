<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('chat_conversations', function (Blueprint $table) {
            // Goes up when a message is edited, deleted or reacted to, so open screens know to reload.
            $table->unsignedInteger('revision')->default(0);
        });

        $this->move(fn (string $path) => public_path($path), fn (string $path) => Storage::disk('local')->path($path));
    }

    public function down(): void
    {
        $this->move(fn (string $path) => Storage::disk('local')->path($path), fn (string $path) => public_path($path));

        Schema::table('chat_conversations', function (Blueprint $table) {
            $table->dropColumn('revision');
        });
    }

    // Chat images were served straight from public/, to anyone with the link. Move the ones
    // in use to private storage; the stored relative path stays the same.
    private function move(Closure $from, Closure $to): void
    {
        DB::table('chat_messages')->whereNotNull('attachment_path')->orderBy('id')->pluck('attachment_path')
            ->each(function (string $path) use ($from, $to) {
                if (! str_starts_with($path, 'chat/') || str_contains($path, '..') || ! File::isFile($from($path))) {
                    return;
                }

                File::ensureDirectoryExists(dirname($to($path)));
                File::move($from($path), $to($path));
            });
    }
};
