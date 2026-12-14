<?php

namespace App\Support;

use App\Models;
use App\Models\AuditTrail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Collects what a request created, changed and deleted, and saves it as one audit entry.
 * Changes are kept only once their transaction commits.
 */
class AuditRecorder
{
    private const HIDDEN = '[hidden]';

    /** Machine chatter and message content, which do not belong in an audit log. */
    private const SKIP = [
        Models\AuditTrail::class,
        Models\AuditChange::class,
        Models\ChatConversation::class,
        Models\ChatMessage::class,
        Models\ChatMessageReaction::class,
        Models\EmailSmsLog::class,
        Models\MobileNotification::class,
        Models\MobileNotificationLog::class,
        Models\Notification::class,
        Models\ResultEmailStatus::class,
        Models\StudentDevice::class,
        \Illuminate\Notifications\DatabaseNotification::class,
        \Laravel\Sanctum\PersonalAccessToken::class,
    ];

    private const IGNORED_COLUMNS = ['created_at', 'updated_at', 'remember_token', 'last_login_at', 'last_seen_at', 'last_used_at'];

    private const SECRET_COLUMNS = '/password|token|secret|api_?key|credential|private_key|(^|_)(otp|pin)($|_)/i';

    private const LABEL_COLUMNS = ['name', 'name_en', 'full_name', 'student_name', 'applicant_name', 'title', 'invoice_no', 'receipt_no', 'transaction_no', 'reference_no', 'code'];

    private bool $active = false;

    private array $pending = [];

    public function start(): void
    {
        $this->active = true;
        $this->pending = [];
    }

    public function record(string $event, Model $model): void
    {
        if (! $this->active || in_array($model::class, self::SKIP, true)) {
            return;
        }

        $old = $new = null;

        if ($event === 'created') {
            $new = $this->clean($model, $model->getAttributes());
        } elseif ($event === 'deleted') {
            $old = $this->clean($model, $model->getAttributes());
        } else {
            $keys = array_diff(array_keys($model->getChanges()), self::IGNORED_COLUMNS);
            $old = $this->clean($model, collect($keys)->mapWithKeys(fn ($key) => [$key => $model->getRawOriginal($key)])->all());
            $new = $this->clean($model, collect($keys)->mapWithKeys(fn ($key) => [$key => $model->getAttributes()[$key] ?? null])->all());

            if ($new === []) {
                return;
            }
        }

        $this->push($event, $model, $old, $new);
    }

    /** sync() on a many-to-many relation fires no model events, so compare the ids around it. */
    public function sync(BelongsToMany $relation, array $ids): array
    {
        $related = $relation->getRelated();
        $key = $related->getKeyName();
        $names = fn () => (clone $relation)->get()->sortBy($key)
            ->map(fn (Model $item) => $this->label($item) ?: '#'.$item->getKey())->implode(', ');

        $before = $names();
        $result = $relation->sync($ids);
        $after = $names();

        if ($this->active && $before !== $after) {
            $column = $relation->getRelationName();
            $this->push('updated', $relation->getParent(), [$column => $before], [$column => $after]);
        }

        return $result;
    }

    public function flush(Request $request, Response $response): void
    {
        if (! $this->active) {
            return;
        }

        $changes = $this->withoutUnchangedReplacements($this->pending);
        $hadChanges = $this->pending !== [];
        $this->active = false;
        $this->pending = [];

        $routeName = (string) $request->route()?->getName();
        $verb = ['store' => 'created', 'update' => 'updated'][Str::afterLast($routeName, '.')] ?? null;

        if ($changes === []) {
            // A save that wrote nothing we can see is still listed, unless it failed.
            $flashed = $request->hasSession() ? $request->session()->get('_flash.new', []) : [];
            $failed = $response->getStatusCode() >= 400 || array_intersect($flashed, ['errors', 'error']) !== [];

            if ($hadChanges || $verb === null || $failed || ! $request->user()) {
                return;
            }
        }

        $events = array_column($changes, 'event');
        $event = in_array('deleted', $events, true) ? 'deleted'
            : (in_array($verb, $events, true) ? $verb : ($events[0] ?? $verb));
        $primary = collect($changes)->firstWhere('event', $event);
        $module = $primary['module'] ?? $this->moduleFromRoute($routeName);
        $word = ['created' => 'Created', 'updated' => 'Updated', 'deleted' => 'Deleted'][$event];

        $description = $primary ? $this->describe($primary) : ($event === 'created' ? "Created a new {$module}." : "Updated the {$module}.");

        if (count($changes) > 1) {
            $more = count($changes) - 1;
            $description .= " and {$more} more ".Str::plural('change', $more);
        }

        $trail = AuditTrail::record("{$word} {$module}", $description, $request->user(), [
            'event' => $event,
            'module' => $module,
            'route_name' => $routeName ?: null,
            'http_method' => $request->method(),
            'ip_address' => $request->ip(),
        ]);

        foreach (array_chunk($changes, 200) as $chunk) {
            DB::table('audit_changes')->insert(array_map(fn (array $change) => [
                'audit_trail_id' => $trail->id,
                'old_values' => $change['old_values'] === null ? null : json_encode($change['old_values'], JSON_INVALID_UTF8_SUBSTITUTE),
                'new_values' => $change['new_values'] === null ? null : json_encode($change['new_values'], JSON_INVALID_UTF8_SUBSTITUTE),
            ] + $change, $chunk));
        }
    }

    private function push(string $event, Model $model, ?array $old, ?array $new): void
    {
        $change = [
            'event' => $event,
            'model_type' => $model::class,
            'model_id' => (string) $model->getKey(),
            'record_label' => Str::limit($this->label($model), 150) ?: null,
            'module' => Str::headline(class_basename($model)),
            'old_values' => $old,
            'new_values' => $new,
        ];

        // Runs at once outside a transaction, and never if the transaction rolls back.
        DB::afterCommit(function () use ($change) {
            $this->pending[] = $change;
        });
    }

    private function clean(Model $model, array $attributes): array
    {
        $casts = $model->getCasts();
        // Settings stored as key/value rows carry the secret under "value".
        $secretRow = preg_match(self::SECRET_COLUMNS, (string) ($model->getAttributes()['key'] ?? ''));

        return collect($attributes)
            ->except(self::IGNORED_COLUMNS)
            ->map(function ($value, $column) use ($model, $casts, $secretRow) {
                $secret = preg_match(self::SECRET_COLUMNS, $column)
                    || in_array($column, $model->getHidden(), true)
                    || str_starts_with((string) ($casts[$column] ?? ''), 'encrypted')
                    || ($secretRow && $column === 'value');

                if ($secret) {
                    return $value === null ? null : self::HIDDEN;
                }

                return $value instanceof \DateTimeInterface ? $value->format('Y-m-d H:i:s') : (is_object($value) ? (string) json_encode($value) : $value);
            })
            ->all();
    }

    private function label(Model $model): string
    {
        foreach (self::LABEL_COLUMNS as $column) {
            $value = $model->getAttributes()[$column] ?? null;

            if (is_scalar($value) && trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }

        return '';
    }

    private function describe(array $change): string
    {
        $record = $change['module'].' '.($change['record_label'] ? "“{$change['record_label']}”" : '#'.$change['model_id']);

        if ($change['event'] !== 'updated') {
            return ($change['event'] === 'created' ? 'Created ' : 'Deleted ').$record;
        }

        $fields = collect($change['new_values'])->take(3)->map(fn ($new, $column) => Str::headline($column).' '
            .$this->short($change['old_values'][$column] ?? null).' → '.$this->short($new))->implode(', ');

        return "Changed {$record}: {$fields}";
    }

    private function short(mixed $value): string
    {
        return $value === null || $value === '' ? '—' : Str::limit((string) (is_array($value) ? json_encode($value) : $value), 40);
    }

    /** Screens that delete all rows and write them again should list only what differs. */
    private function withoutUnchangedReplacements(array $changes): array
    {
        $signature = function (array $values): string {
            $values = array_filter(
                array_diff_key($values, ['id' => 1, 'deleted_at' => 1]),
                fn ($value) => ! in_array($value, [null, '', 0, '0', false], true)
            );
            ksort($values);

            return json_encode(array_map(fn ($v) => is_numeric($v) || is_bool($v) ? (string) (float) $v : $v, $values));
        };

        $deleted = [];

        foreach ($changes as $index => $change) {
            if ($change['event'] === 'deleted') {
                $deleted[$change['model_type']][$signature($change['old_values'])][] = $index;
            }
        }

        foreach ($changes as $index => $change) {
            if ($change['event'] !== 'created') {
                continue;
            }

            $key = $signature($change['new_values']);

            if (! empty($deleted[$change['model_type']][$key])) {
                unset($changes[array_shift($deleted[$change['model_type']][$key])], $changes[$index]);
            }
        }

        return array_values($changes);
    }

    private function moduleFromRoute(string $routeName): string
    {
        $segments = explode('.', $routeName);
        array_pop($segments);

        return Str::headline(str_replace(['-', '_'], ' ', end($segments) ?: 'Record'));
    }
}
