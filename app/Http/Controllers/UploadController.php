<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Upload;
use App\Models\Warga;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UploadController extends Controller
{
    /**
     * Upload dokumen warga.
     */
    public function store(Request $request, Warga $warga)
    {
        $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:2048',
            ],
        ], [
            'file.required' => 'Dokumen wajib dipilih.',
            'file.file' => 'File yang dikirim tidak valid.',
            'file.mimes' => 'Format file hanya boleh PDF, JPG, JPEG, atau PNG.',
            'file.max' => 'Ukuran file maksimal 2 MB.',
        ]);

        $file = $request->file('file');

        /*
         * Nama file dibuat acak menggunakan UUID
         * agar nama asli file tidak digunakan sebagai
         * nama file di server.
         */
        $storedName = Str::uuid() . '.' . $file->extension();

        /*
         * File disimpan di storage private:
         *
         * storage/app/private/warga/{id-warga}
         *
         * File tidak dapat diakses langsung melalui URL publik.
         */
        $directory = 'warga/' . $warga->id;

        $filePath = $file->storeAs(
            $directory,
            $storedName,
            'local'
        );

        /*
         * Simpan metadata file ke database.
         */
        $upload = Upload::create([
            'warga_id' => $warga->id,
            'uploaded_by' => Auth::id(),
            'original_name' => $file->getClientOriginalName(),
            'stored_name' => $storedName,
            'file_path' => $filePath,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
        ]);

        /*
         * Audit Log
         */
        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'UPLOAD_DOCUMENT',
            'module' => 'UPLOAD',
            'description' =>
            'Dokumen warga berhasil diunggah. ' .
                'Warga ID=' . $warga->id .
                ' | Upload ID=' . $upload->id .
                ' | File=' . $file->getClientOriginalName(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()
            ->route('warga.show', $warga)
            ->with(
                'success',
                'Dokumen berhasil diunggah.'
            );
    }

    /**
     * Download dokumen warga.
     */
    public function download(Upload $upload)
    {
        $user = Auth::user();

        /*
         * Hanya Administrator dan Operator
         * yang boleh mengunduh dokumen.
         */
        if (
            !$user->isAdministrator() &&
            !$user->isOperator()
        ) {
            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'UNAUTHORIZED_ACCESS',
                'module' => 'UPLOAD',
                'description' =>
                'Percobaan mengunduh dokumen tanpa hak akses. ' .
                    'Upload ID=' . $upload->id .
                    ' | File=' . $upload->original_name,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            abort(
                403,
                'Anda tidak memiliki hak akses untuk mengunduh dokumen.'
            );
        }

        /*
         * Pastikan file masih tersedia
         * di private storage.
         */
        if (!Storage::disk('local')->exists($upload->file_path)) {
            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'DOWNLOAD_FAILED',
                'module' => 'UPLOAD',
                'description' =>
                'Percobaan mengunduh dokumen yang tidak ditemukan. ' .
                    'Upload ID=' . $upload->id .
                    ' | File=' . $upload->original_name,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            abort(
                404,
                'File dokumen tidak ditemukan.'
            );
        }

        /*
         * Audit Log download.
         */
        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'DOWNLOAD_DOCUMENT',
            'module' => 'UPLOAD',
            'description' =>
            'Dokumen warga diunduh. ' .
                'Upload ID=' . $upload->id .
                ' | File=' . $upload->original_name,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        /*
         * File dikirim sebagai download.
         */
        return Storage::disk('local')->download(
            $upload->file_path,
            $upload->original_name
        );
    }

    /**
     * Menghapus dokumen warga.
     */
    public function destroy(Upload $upload)
    {
        $user = Auth::user();

        /*
         * Hanya Administrator yang boleh
         * menghapus dokumen.
         */
        if (!$user->isAdministrator()) {
            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'UNAUTHORIZED_ACCESS',
                'module' => 'UPLOAD',
                'description' =>
                'Percobaan menghapus dokumen tanpa hak akses. ' .
                    'Upload ID=' . $upload->id .
                    ' | File=' . $upload->original_name,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            abort(
                403,
                'Hanya Administrator yang dapat menghapus dokumen.'
            );
        }

        /*
         * Simpan relasi warga SEBELUM record upload
         * dihapus dari database.
         */
        $warga = $upload->warga;

        /*
         * Hapus file fisik dari private storage.
         */
        if (Storage::disk('local')->exists($upload->file_path)) {
            Storage::disk('local')->delete($upload->file_path);
        }

        /*
         * Audit Log sebelum record upload dihapus.
         */
        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'DELETE_DOCUMENT',
            'module' => 'UPLOAD',
            'description' =>
            'Dokumen warga dihapus. ' .
                'Upload ID=' . $upload->id .
                ' | File=' . $upload->original_name,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        /*
         * Hapus metadata upload dari database.
         */
        $upload->delete();

        return redirect()
            ->route('warga.show', $warga)
            ->with(
                'success',
                'Dokumen berhasil dihapus.'
            );
    }
}
