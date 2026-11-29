<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    /**
     * Menampilkan daftar audit log.
     */
    public function index(Request $request)
    {
        $query = AuditLog::with('user')
            ->latest('created_at');

        /*
        |--------------------------------------------------------------------------
        | Filter pencarian
        |--------------------------------------------------------------------------
        */

        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($q) use ($search) {
                $q->where('action', 'like', "%{$search}%")
                    ->orWhere('module', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery
                            ->where('username', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    });
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Filter module
        |--------------------------------------------------------------------------
        */

        if ($request->filled('module')) {
            $query->where('module', $request->input('module'));
        }

        /*
        |--------------------------------------------------------------------------
        | Filter action
        |--------------------------------------------------------------------------
        */

        if ($request->filled('action')) {
            $query->where('action', $request->input('action'));
        }

        /*
        |--------------------------------------------------------------------------
        | Data untuk filter
        |--------------------------------------------------------------------------
        */

        $modules = AuditLog::query()
            ->select('module')
            ->whereNotNull('module')
            ->distinct()
            ->orderBy('module')
            ->pluck('module');

        $actions = AuditLog::query()
            ->select('action')
            ->whereNotNull('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        /*
        |--------------------------------------------------------------------------
        | Pagination
        |--------------------------------------------------------------------------
        */

        $logs = $query
            ->paginate(15)
            ->withQueryString();

        return view('audit_logs.index', compact(
            'logs',
            'modules',
            'actions'
        ));
    }
}