<?php

namespace App\Console\Commands;

use App\Services\Verification\VerificationPhotoStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MigrateVerificationPhotos extends Command
{
    protected $signature = 'verification:migrate-photos
        {--chunk=100 : Rows read per batch}
        {--limit=0 : Stop after this many rows have been read (0 = no limit)}
        {--from-id=0 : Resume after this verification_requests id}
        {--sleep=200 : Milliseconds to pause between batches, to go easy on MySQL}
        {--dry-run : Only count the photos that would be moved}';

    protected $description = 'Gradually move base64 photos stored in verification_requests.response_data to object storage';

    public function handle(VerificationPhotoStore $store): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if (! $dryRun && ! $store->enabled()) {
            $this->error('Photo storage is disabled: set VERIFICATION_PHOTOS_DISK and the disk\'s bucket first.');

            return self::FAILURE;
        }

        $chunk = max(1, (int) $this->option('chunk'));
        $limit = max(0, (int) $this->option('limit'));
        $sleep = max(0, (int) $this->option('sleep'));
        $lastId = max(0, (int) $this->option('from-id'));
        $stats = ['read' => 0, 'rows' => 0, 'photos' => 0, 'bytes' => 0, 'skipped' => 0];

        $this->info(($dryRun ? '[dry run] ' : '').'Scanning verification_requests after id '.$lastId.'...');

        while ($limit === 0 || $stats['read'] < $limit) {
            $rows = DB::table('verification_requests')
                ->select(['id', 'user_id', 'reference', 'response_data', 'updated_at'])
                ->where('id', '>', $lastId)
                ->whereNotNull('response_data')
                ->orderBy('id')
                ->limit($limit === 0 ? $chunk : min($chunk, $limit - $stats['read']))
                ->get();

            if ($rows->isEmpty()) {
                break;
            }

            foreach ($rows as $row) {
                $lastId = (int) $row->id;
                $stats['read']++;
                $this->migrateRow($store, $row, $dryRun, $stats);
            }

            $this->line(sprintf(
                '  up to id %d: read %d, rows with photos %d, photos %d (%s)',
                $lastId, $stats['read'], $stats['rows'], $stats['photos'], $this->humanBytes($stats['bytes']),
            ));

            if ($sleep > 0) {
                usleep($sleep * 1000);
            }
        }

        $this->newLine();
        $this->info(sprintf(
            '%s %d photos (%s) from %d rows. Rows read: %d. Skipped (changed while running): %d. Last id: %d.',
            $dryRun ? 'Would move' : 'Moved',
            $stats['photos'], $this->humanBytes($stats['bytes']), $stats['rows'], $stats['read'], $stats['skipped'], $lastId,
        ));

        if (! $dryRun && $stats['rows'] > 0) {
            $this->comment('MySQL only gives the disk space back after: OPTIMIZE TABLE verification_requests;');
        }

        return self::SUCCESS;
    }

    private function migrateRow(VerificationPhotoStore $store, object $row, bool $dryRun, array &$stats): void
    {
        // Skip payloads too small to hold a photo without decoding them.
        if (strlen((string) $row->response_data) < 200) {
            return;
        }

        $data = json_decode((string) $row->response_data, true);

        if (! is_array($data)) {
            return;
        }

        $found = $store->scan($data);

        if ($found['count'] === 0) {
            return;
        }

        if ($dryRun) {
            $stats['rows']++;
            $stats['photos'] += $found['count'];
            $stats['bytes'] += $found['bytes'];

            return;
        }

        [$newData, $paths] = $store->extract($data, $row->reference, $row->user_id);

        if ($paths === []) {
            return; // every upload failed; the photos stay inline and a warning was logged
        }

        // Only write if the row is unchanged since it was read, and keep updated_at as it was.
        $updated = DB::table('verification_requests')
            ->where('id', $row->id)
            ->when(
                $row->updated_at === null,
                fn ($query) => $query->whereNull('updated_at'),
                fn ($query) => $query->where('updated_at', $row->updated_at),
            )
            ->update(['response_data' => json_encode($newData), 'updated_at' => $row->updated_at]);

        if ($updated === 0) {
            $store->delete($paths);
            $stats['skipped']++;

            return;
        }

        $stats['rows']++;
        $stats['photos'] += count($paths);
        $stats['bytes'] += $found['bytes'];
    }

    private function humanBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $power = $bytes > 0 ? min((int) floor(log($bytes, 1024)), count($units) - 1) : 0;

        return round($bytes / (1024 ** $power), 1).' '.$units[$power];
    }
}
