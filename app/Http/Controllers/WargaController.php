<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Warga;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WargaController extends Controller
{
    /**
     * Menampilkan daftar data warga.
     */
    public function index(Request $request)
    {
        $query = Warga::query();

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('nik', 'like', "%{$search}%")
                    ->orWhere('nama', 'like', "%{$search}%")
                    ->orWhere('kelurahan', 'like', "%{$search}%")
                    ->orWhere('kecamatan', 'like', "%{$search}%");
            });
        }

        $wargas = $query
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('warga.index', compact('wargas'));
    }

    /**
     * Menampilkan form tambah warga.
     */
    public function create()
    {
        return view('warga.create');
    }

    /**
     * Menyimpan data warga baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nik' => [
                'required',
                'digits:16',
                'unique:warga,nik',
            ],

            'nama' => [
                'required',
                'string',
                'max:150',
            ],

            'tempat_lahir' => [
                'nullable',
                'string',
                'max:100',
            ],

            'tanggal_lahir' => [
                'nullable',
                'date',
            ],

            'jenis_kelamin' => [
                'required',
                Rule::in(['L', 'P']),
            ],

            'alamat' => [
                'required',
                'string',
            ],

            'rt' => [
                'nullable',
                'string',
                'max:5',
            ],

            'rw' => [
                'nullable',
                'string',
                'max:5',
            ],

            'kelurahan' => [
                'nullable',
                'string',
                'max:100',
            ],

            'kecamatan' => [
                'nullable',
                'string',
                'max:100',
            ],

            'agama' => [
                'nullable',
                'string',
                'max:50',
            ],

            'status_perkawinan' => [
                'nullable',
                'string',
                'max:50',
            ],

            'pekerjaan' => [
                'nullable',
                'string',
                'max:100',
            ],

            'no_hp' => [
                'nullable',
                'string',
                'max:20',
            ],
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus terdiri dari tepat 16 digit.',
            'nik.unique' => 'NIK tersebut sudah terdaftar.',

            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.max' => 'Nama maksimal 150 karakter.',

            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'jenis_kelamin.in' => 'Jenis kelamin tidak valid.',

            'alamat.required' => 'Alamat lengkap wajib diisi.',
        ]);

        $warga = Warga::create($validated);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'CREATE',
            'module' => 'WARGA',
            'description' => "Menambahkan data warga dengan NIK {$warga->nik}.",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()
            ->route('warga.index')
            ->with('success', 'Data warga berhasil ditambahkan.');
    }

    /**
     * Menampilkan detail warga beserta dokumen yang dimiliki.
     */
    public function show(Warga $warga)
    {
        /*
         * Mengambil dokumen milik warga sekaligus
         * data user yang melakukan upload.
         */
        $warga->load([
            'uploads.uploader',
        ]);

        AuditLog::create([
            'user_id' => request()->user()->id,
            'action' => 'VIEW',
            'module' => 'WARGA',
            'description' => "Melihat detail data warga dengan NIK {$warga->nik}.",
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return view('warga.show', compact('warga'));
    }

    /**
     * Menampilkan form edit warga.
     */
    public function edit(Warga $warga)
    {
        return view('warga.edit', compact('warga'));
    }

    /**
     * Memperbarui data warga.
     */
    public function update(Request $request, Warga $warga)
    {
        $validated = $request->validate([
            'nik' => [
                'required',
                'digits:16',
                Rule::unique('warga', 'nik')->ignore($warga->id),
            ],

            'nama' => [
                'required',
                'string',
                'max:150',
            ],

            'tempat_lahir' => [
                'nullable',
                'string',
                'max:100',
            ],

            'tanggal_lahir' => [
                'nullable',
                'date',
            ],

            'jenis_kelamin' => [
                'required',
                Rule::in(['L', 'P']),
            ],

            'alamat' => [
                'required',
                'string',
            ],

            'rt' => [
                'nullable',
                'string',
                'max:5',
            ],

            'rw' => [
                'nullable',
                'string',
                'max:5',
            ],

            'kelurahan' => [
                'nullable',
                'string',
                'max:100',
            ],

            'kecamatan' => [
                'nullable',
                'string',
                'max:100',
            ],

            'agama' => [
                'nullable',
                'string',
                'max:50',
            ],

            'status_perkawinan' => [
                'nullable',
                'string',
                'max:50',
            ],

            'pekerjaan' => [
                'nullable',
                'string',
                'max:100',
            ],

            'no_hp' => [
                'nullable',
                'string',
                'max:20',
            ],
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus terdiri dari tepat 16 digit.',
            'nik.unique' => 'NIK tersebut sudah digunakan oleh warga lain.',

            'nama.required' => 'Nama lengkap wajib diisi.',

            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'jenis_kelamin.in' => 'Jenis kelamin tidak valid.',

            'alamat.required' => 'Alamat lengkap wajib diisi.',
        ]);

        $warga->update($validated);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'UPDATE',
            'module' => 'WARGA',
            'description' => "Memperbarui data warga dengan NIK {$warga->nik}.",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()
            ->route('warga.index')
            ->with('success', 'Data warga berhasil diperbarui.');
    }

    /**
     * Menghapus data warga.
     */
    public function destroy(Request $request, Warga $warga)
    {
        $nik = $warga->nik;
        $nama = $warga->nama;

        $warga->delete();

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'DELETE',
            'module' => 'WARGA',
            'description' => "Menghapus data warga {$nama} dengan NIK {$nik}.",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()
            ->route('warga.index')
            ->with('success', 'Data warga berhasil dihapus.');
    }
}