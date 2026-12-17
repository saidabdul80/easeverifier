<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TEXT_FIELDS = ['about', 'ingredients', 'steps', 'serve_with', 'tips'];

    /**
     * Keep the cookbook halal (database/data/naija-kitchen-halal.json): pork and alcoholic dishes are hidden, and the rest
     * lose pork, wine, alcoholic bitters and alcoholic drink pairings. Each change is made only where the original text
     * is still there, so anything an admin has rewritten is left alone. Hidden dishes can be shown again in the admin.
     */
    public function up(): void
    {
        $spec = json_decode(file_get_contents(database_path('data/naija-kitchen-halal.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($spec): void {
            DB::table('naija_kitchen_recipes')->whereIn('recipe_id', $spec['hide'])->where('status', 'published')
                ->update(['status' => 'hidden', 'updated_at' => now()]);

            foreach (DB::table('naija_kitchen_recipes')->whereIn('recipe_id', array_keys($spec['edits']))->get() as $row) {
                $changes = $this->edit($row, $spec['edits'][$row->recipe_id]);

                if ($changes) {
                    DB::table('naija_kitchen_recipes')->where('id', $row->id)->update([...$changes, 'updated_at' => now()]);
                }
            }
        });

        Cache::forget('naija-kitchen:catalogue');
    }

    /**
     * The dishes stay hidden and the edits stay: putting pork and alcohol back is done by hand in the admin if wanted.
     */
    public function down(): void {}

    /**
     * @param  array{replace?: array<int, array{0: string, 1: string|null}>, drop_steps?: array<int, string>, items?: array<string, string|null>}  $edit
     * @return array<string, string>
     */
    private function edit(object $row, array $edit): array
    {
        $fields = [];

        foreach (self::TEXT_FIELDS as $field) {
            $fields[$field] = $field === 'about' ? (string) $row->about : (json_decode((string) $row->{$field}, true) ?? []);
        }

        $before = $fields;

        foreach ($edit['replace'] ?? [] as [$old, $new]) {
            foreach ($fields as $field => $value) {
                $fields[$field] = $this->swap($value, $old, $new);
            }
        }

        if ($drop = $edit['drop_steps'] ?? []) {
            $fields['steps'] = array_values(array_filter($fields['steps'], fn ($step): bool => ! (is_array($step) && in_array($step[0] ?? null, $drop, true))));
        }

        $changes = [];

        foreach ($fields as $field => $value) {
            if ($value !== $before[$field]) {
                $changes[$field] = $field === 'about' ? $value : json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            }
        }

        if ($renames = $edit['items'] ?? []) {
            $items = json_decode((string) $row->items, true) ?? [];
            $edited = [];

            foreach ($items as $item) {
                if (! array_key_exists($item['n'] ?? '', $renames)) {
                    $edited[] = $item;
                } elseif ($renames[$item['n']] !== null) {
                    $edited[] = [...$item, 'n' => $renames[$item['n']]];
                }
            }

            if ($edited !== $items) {
                $changes['items'] = json_encode($edited, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            }
        }

        return $changes;
    }

    /**
     * Replace text everywhere in a field. With no new text, a list entry that is exactly the old text is removed.
     */
    private function swap(mixed $value, string $old, ?string $new): mixed
    {
        if (is_string($value)) {
            return str_replace($old, $new ?? '', $value);
        }

        if (! is_array($value)) {
            return $value;
        }

        $kept = array_filter($value, fn ($entry): bool => ! ($new === null && $entry === $old));

        return array_values(array_map(fn ($entry) => $this->swap($entry, $old, $new), $kept));
    }
};
