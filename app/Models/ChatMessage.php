<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class ChatMessage extends Model
{
    protected $fillable = [
        'chat_conversation_id',
        'sender_id',
        'body',
        'attachment_path',
        'attachment_name',
        'attachment_mime',
        'attachment_size',
        'is_system',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'attachment_size' => 'integer',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatConversation::class, 'chat_conversation_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(ChatMessageReaction::class, 'chat_message_id');
    }

    public function getAttachmentUrlAttribute(): ?string
    {
        if (! $this->attachment_path) {
            return null;
        }

        if (! $this->attachmentFile()) {
            return null;
        }

        // Served by the app, so only people in the conversation can open it.
        return route('communications.messages.attachment', [$this->chat_conversation_id, $this->id]);
    }

    /** Where the attached file is on disk, or null if it is gone. */
    public function attachmentFile(): ?string
    {
        $path = ltrim((string) $this->attachment_path, '/');

        if ($path === '' || str_contains($path, '..')) {
            return null;
        }

        // public/ is where older uploads are until the migration has moved them.
        foreach ([Storage::disk('local')->path($path), public_path($path)] as $file) {
            if (File::isFile($file)) {
                return $file;
            }
        }

        return null;
    }

    public function deleteAttachmentFile(): void
    {
        if ($file = $this->attachmentFile()) {
            File::delete($file);
        }
    }

    /** Messages from other people that this user has not read, across all their conversations. */
    public static function unreadCountFor(int $userId): int
    {
        return static::query()
            ->join('chat_conversation_participants as p', function ($join) use ($userId) {
                $join->on('p.chat_conversation_id', '=', 'chat_messages.chat_conversation_id')
                    ->where('p.user_id', '=', $userId);
            })
            ->where(fn ($query) => $query->whereNull('chat_messages.sender_id')->orWhere('chat_messages.sender_id', '!=', $userId))
            ->where(fn ($query) => $query->whereNull('p.last_read_at')->orWhereColumn('chat_messages.created_at', '>', 'p.last_read_at'))
            ->count();
    }

    public function getIsImageAttachmentAttribute(): bool
    {
        if (! $this->attachment_mime) {
            return false;
        }

        return str_starts_with($this->attachment_mime, 'image/');
    }
}
