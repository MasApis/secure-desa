<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

/**
 * Detection use cases Fase 4 atas audit_logs (bukan file log).
 * Output JSON dipakai sebagai evidence DET-01..03.
 */
class DetectRun extends Command
{
    protected $signature = 'detect:run {--json= : Path file JSON output}';

    protected $description = 'Jalankan detection use case Fase 4 (DET-01..03) atas audit_logs';

    public function handle(): int
    {
        // audit_logs.created_at disimpan UTC (lihat AuditLog::getCreatedAtAttribute),
        // jadi jendela waktu dihitung dalam UTC juga.
        $now = Carbon::now('UTC');
        $findings = [];

        // DET-01 — brute force / password spraying (T1110).
        // >=5 LOGIN_FAILED/LOGIN_BLOCKED untuk username sama dalam 10 menit.
        $brute = AuditLog::query()
            ->whereIn('action', ['LOGIN_FAILED', 'LOGIN_BLOCKED'])
            ->where('created_at', '>=', $now->copy()->subMinutes(10))
            ->get()
            ->groupBy(fn ($log) => preg_match('/username\s*[:=]?\s*([A-Za-z0-9_-]+)/i', (string) $log->description, $m) ? $m[1] : 'unknown')
            ->filter(fn ($rows) => $rows->count() >= 5);

        foreach ($brute as $user => $rows) {
            $findings[] = [
                'id' => 'DET-01',
                'hypothesis' => 'Percobaan login berulang menandakan brute force/spraying',
                'attck' => 'T1110 Brute Force',
                'entity' => trim((string) $user),
                'count' => $rows->count(),
                'first_seen' => $rows->min('created_at')?->toIso8601String(),
                'last_seen' => $rows->max('created_at')?->toIso8601String(),
                'sources' => $rows->pluck('ip_address')->unique()->values()->all(),
            ];
        }

        // DET-02 — akses area terlarang (T1078 Valid Accounts / T1531).
        // >=3 UNAUTHORIZED_ACCESS per user dalam 10 menit.
        $unauth = AuditLog::query()
            ->where('action', 'UNAUTHORIZED_ACCESS')
            ->where('created_at', '>=', $now->copy()->subMinutes(10))
            ->get()
            ->groupBy('user_id')
            ->filter(fn ($rows) => $rows->count() >= 3);

        foreach ($unauth as $userId => $rows) {
            $findings[] = [
                'id' => 'DET-02',
                'hypothesis' => 'Role valid mencoba endpoint di luar haknya',
                'attck' => 'T1078 Valid Accounts',
                'entity' => 'user_id='.$userId,
                'count' => $rows->count(),
                'first_seen' => $rows->min('created_at')?->toIso8601String(),
                'last_seen' => $rows->max('created_at')?->toIso8601String(),
                'sources' => $rows->pluck('ip_address')->unique()->values()->all(),
            ];
        }

        // DET-03 — pengunduhan massal dokumen (T1530 Data from Information Repositories).
        // >=5 DOWNLOAD_DOCUMENT oleh user sama dalam 10 menit.
        $bulk = AuditLog::query()
            ->where('action', 'DOWNLOAD_DOCUMENT')
            ->where('created_at', '>=', $now->copy()->subMinutes(10))
            ->get()
            ->groupBy('user_id')
            ->filter(fn ($rows) => $rows->count() >= 5);

        foreach ($bulk as $userId => $rows) {
            $findings[] = [
                'id' => 'DET-03',
                'hypothesis' => 'Pengunduhan dokumen massal menandakan data collection',
                'attck' => 'T1530 Data from Information Repositories',
                'entity' => 'user_id='.$userId,
                'count' => $rows->count(),
                'first_seen' => $rows->min('created_at')?->toIso8601String(),
                'last_seen' => $rows->max('created_at')?->toIso8601String(),
                'sources' => $rows->pluck('ip_address')->unique()->values()->all(),
            ];
        }

        $this->table(
            ['ID', 'Entity', 'Count', 'ATT&CK'],
            array_map(fn ($f) => [$f['id'], $f['entity'], $f['count'], $f['attck']], $findings)
        );

        if ($path = $this->option('json')) {
            File::ensureDirectoryExists(dirname($path));
            File::put($path, json_encode([
                'generated_at' => $now->toIso8601String(),
                'window_minutes' => 10,
                'findings' => $findings,
            ], JSON_PRETTY_PRINT));
            $this->info('JSON: '.$path);
        }

        $this->info(count($findings).' deteksi');

        return self::SUCCESS;
    }
}
