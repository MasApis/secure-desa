<?php

namespace Tests\Feature;

use App\Models\Upload;
use App\Models\User;
use App\Models\Warga;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadAuthorizationTest extends TestCase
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

        $this->createTestSchema();
    }

    private function createTestSchema(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->nullable();
            $table->string('password');
            $table->string('role');
            $table->string('status')->default('active');
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });

        Schema::create('warga', function (Blueprint $table) {
            $table->id();
            $table->string('nik', 16)->unique();
            $table->string('nama', 150);
            $table->string('tempat_lahir')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('jenis_kelamin', 1);
            $table->text('alamat');
            $table->string('rt', 5)->nullable();
            $table->string('rw', 5)->nullable();
            $table->string('kelurahan')->nullable();
            $table->string('kecamatan')->nullable();
            $table->string('agama')->nullable();
            $table->string('status_perkawinan')->nullable();
            $table->string('pekerjaan')->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('uploads', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('warga_id');
            $table->unsignedBigInteger('uploaded_by');
            $table->string('original_name');
            $table->string('stored_name');
            $table->string('file_path', 500);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action', 100);
            $table->string('module', 100);
            $table->text('description')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function test_operator_cannot_delete_uploaded_document(): void
    {
        Storage::fake('local');

        $operator = $this->createUser('operator');
        $upload = $this->createTestUpload();

        $response = $this->actingAs($operator)
            ->delete(route('warga.upload.destroy', $upload));

        $response->assertForbidden();

        $this->assertDatabaseHas('uploads', [
            'id' => $upload->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $operator->id,
            'action' => 'UNAUTHORIZED_ACCESS',
            'module' => 'AUTHORIZATION',
        ]);
    }

    public function test_warga_cannot_delete_uploaded_document(): void
    {
        Storage::fake('local');

        $wargaUser = $this->createUser('warga');
        $upload = $this->createTestUpload();

        $response = $this->actingAs($wargaUser)
            ->delete(route('warga.upload.destroy', $upload));

        $response->assertForbidden();

        $this->assertDatabaseHas('uploads', [
            'id' => $upload->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $wargaUser->id,
            'action' => 'UNAUTHORIZED_ACCESS',
            'module' => 'AUTHORIZATION',
        ]);
    }

    public function test_administrator_can_delete_test_document(): void
    {
        Storage::fake('local');

        $admin = $this->createUser('administrator');
        $upload = $this->createTestUpload();

        Storage::disk('local')->put(
            $upload->file_path,
            'dokumen uji'
        );

        $response = $this->actingAs($admin)
            ->delete(route('warga.upload.destroy', $upload));

        $response->assertRedirect();

        $this->assertDatabaseMissing('uploads', [
            'id' => $upload->id,
        ]);

        Storage::disk('local')->assertMissing($upload->file_path);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'DELETE_DOCUMENT',
            'module' => 'UPLOAD',
        ]);
    }

    private function createUser(string $role): User
    {
        return User::create([
            'name' => 'User Test ' . $role,
            'username' => 'test_' . $role,
            'email' => 'test_' . $role . '@example.test',
            'password' => 'password-test',
            'role' => $role,
            'status' => 'active',
        ]);
    }

    private function createTestUpload(): Upload
    {
        $warga = Warga::create([
            'nik' => '9999999999999999',
            'nama' => 'Warga Pengujian',
            'jenis_kelamin' => 'L',
            'alamat' => 'Alamat khusus pengujian',
        ]);

        $admin = User::where('role', 'administrator')->first();

        if (!$admin) {
            $admin = $this->createUser('administrator');
        }

        $path = 'warga/' . $warga->id . '/dokumen-uji.pdf';

        Storage::disk('local')->put($path, 'dokumen uji');

        return Upload::create([
            'warga_id' => $warga->id,
            'uploaded_by' => $admin->id,
            'original_name' => 'dokumen-uji.pdf',
            'stored_name' => 'dokumen-uji.pdf',
            'file_path' => $path,
            'mime_type' => 'application/pdf',
            'file_size' => strlen('dokumen uji'),
        ]);
    }
}
