<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $aksi = $request->validate(['aksi' => ['nullable', 'string', 'max:60']])['aksi'] ?? null;

        return view('admin.audit', [
            'logs' => AuditLog::with('user')
                ->when($aksi, fn ($q) => $q->where('aksi', 'like', addcslashes($aksi, '%_\\').'%'))
                ->latest('id')->paginate(30)->withQueryString(),
            'aksi' => $aksi,
        ]);
    }
}
