<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Regresi Fase 4 untuk detection use case DET-01..03 (F4.8).
 */
class DetectRunTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => true,
        ]);

        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action');
            $table->string('module');
            $table->text('description')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    private function log(string $action, string $description, ?int $userId = null, string $ip = '127.0.0.1'): void
    {
        AuditLog::create([
            'user_id' => $userId,
            'action' => $action,
            'module' => 'TEST',
            'description' => $description,
            'ip_address' => $ip,
        ]);
    }

    public function test_ketiga_deteksi_muncul_untuk_skenario_lab(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            $this->log('LOGIN_FAILED', "Percobaan login gagal untuk username: brute_lab. Percobaan ke-{$i}.");
        }
        for ($i = 1; $i <= 4; $i++) {
            $this->log('UNAUTHORIZED_ACCESS', 'Akses ditolak karena role tidak memiliki hak akses.', 3);
        }
        for ($i = 1; $i <= 6; $i++) {
            $this->log('DOWNLOAD_DOCUMENT', "Dokumen warga diunduh. Upload ID={$i}", 2);
        }

        $path = storage_path('framework/testing/detect-run.json');
        @unlink($path);

        $this->artisan('detect:run', ['--json' => $path])->assertSuccessful();

        $payload = json_decode(file_get_contents($path), true);
        $byId = collect($payload['findings'])->keyBy('id');

        $this->assertSame('brute_lab', $byId['DET-01']['entity']);
        $this->assertSame(6, $byId['DET-01']['count']);
        $this->assertSame('T1110 Brute Force', $byId['DET-01']['attck']);

        $this->assertSame('user_id=3', $byId['DET-02']['entity']);
        $this->assertSame(4, $byId['DET-02']['count']);

        $this->assertSame('user_id=2', $byId['DET-03']['entity']);
        $this->assertSame(6, $byId['DET-03']['count']);
    }

    public function test_tidak_ada_deteksi_untuk_trafik_normal(): void
    {
        $this->log('LOGIN_SUCCESS', 'Pengguna berhasil login ke sistem.', 1);
        $this->log('LOGIN_FAILED', 'Percobaan login gagal untuk username: admin_lab. Percobaan ke-1.');
        $this->log('DOWNLOAD_DOCUMENT', 'Dokumen warga diunduh. Upload ID=1', 2);

        $path = storage_path('framework/testing/detect-run-empty.json');
        @unlink($path);

        $this->artisan('detect:run', ['--json' => $path])->assertSuccessful();

        $payload = json_decode(file_get_contents($path), true);
        $this->assertSame([], $payload['findings']);
    }

    public function test_baris_di_luar_jendela_tidak_dihitung(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            $log = AuditLog::create([
                'action' => 'LOGIN_FAILED',
                'module' => 'AUTH',
                'description' => 'Percobaan login gagal untuk username: old_lab.',
                'ip_address' => '127.0.0.1',
            ]);
            DB::table('audit_logs')->where('id', $log->id)->update([
                'created_at' => now('UTC')->subHours(2),
            ]);
        }

        $path = storage_path('framework/testing/detect-run-window.json');
        @unlink($path);

        $this->artisan('detect:run', ['--json' => $path])->assertSuccessful();

        $payload = json_decode(file_get_contents($path), true);
        $this->assertSame([], $payload['findings']);
    }
}
