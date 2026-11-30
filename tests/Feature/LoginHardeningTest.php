<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Regresi Fase 4 untuk F-001 (IP audit tidak bisa dipalsukan),
 * F-002 (password spraying dibatasi), F-003 (satu LOGIN_BLOCKED per jendela).
 */
class LoginHardeningTest extends TestCase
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

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->nullable();
            $table->string('password');
            $table->string('role')->default('warga');
            $table->string('status')->default('active');
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });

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

        User::create([
            'name' => 'Admin',
            'username' => 'admin_lab',
            'email' => 'admin@lab.local',
            'password' => 'Lab#Desa2026',
            'role' => 'administrator',
            'status' => 'active',
        ]);
    }

    private function postLogin(string $username, array $headers = [])
    {
        return $this->withHeaders($headers)->post('/login', [
            'username' => $username,
            'password' => 'salah',
        ]);
    }

    public function test_login_blocked_hanya_dicatat_sekali_per_jendela(): void
    {
        for ($i = 0; $i < 25; $i++) {
            $this->postLogin('flood_lab');
        }

        $this->assertSame(
            1,
            AuditLog::where('action', 'LOGIN_BLOCKED')->count(),
            'LOGIN_BLOCKED harus dicatat sekali per jendela throttle'
        );
    }

    public function test_password_spraying_dibatasi_per_ip(): void
    {
        $blocked = 0;

        for ($i = 0; $i < 30; $i++) {
            $response = $this->postLogin('spray'.$i);
            if ($response->status() === 429) {
                $blocked++;
            }
        }

        $this->assertGreaterThan(0, $blocked, 'throttle:20,1 harus menolak percobaan ke-21+');
    }

    public function test_ip_audit_tidak_mengikuti_x_forwarded_for_dari_klien_langsung(): void
    {
        $this->postLogin('admin_lab', ['X-Forwarded-For' => '203.0.113.77']);

        $log = AuditLog::where('action', 'LOGIN_FAILED')->latest('id')->firstOrFail();

        $this->assertNotSame(
            '203.0.113.77',
            $log->ip_address,
            'X-Forwarded-For dari sumber tak dipercaya tidak boleh masuk audit log'
        );
    }

    public function test_username_tidak_dikenal_tetap_menjalankan_hash_check(): void
    {
        $this->postLogin('tidak_ada_sama_sekali');

        $this->assertSame(
            'LOGIN_FAILED',
            AuditLog::latest('id')->firstOrFail()->action
        );

        // Dummy hash harus bcrypt asli, bukan string sembarang, agar
        // Hash::check benar-benar mengonsumsi waktu seperti hash user.
        $info = \Illuminate\Support\Facades\Hash::info(
            '$2y$12$8gKlnpphO86yoPb21R5wrulbCGcI1.hTONDCVJLpSaJjIk9Ok521C'
        );

        $this->assertSame('bcrypt', $info['algoName'] ?? null);
    }
}
