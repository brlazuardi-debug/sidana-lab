<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\TransaksiDitolak;
use App\Http\Controllers\Controller;
use App\Http\Requests\TarikDanaRequest;
use App\Models\AuditLog;
use App\Services\DompetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class DompetController extends Controller
{
    public function show(Request $request, DompetService $service)
    {
        $dompet = $service->dompetUntuk($request->user());

        return response()->json([
            'saldo' => $dompet->saldo,
            'mutasi' => $dompet->mutasi()->latest('id')->limit(10)
                ->get(['jenis', 'jumlah', 'saldo_akhir', 'keterangan', 'created_at']),
        ]);
    }

    /** POST /api/v1/dompet/tarik — butuh ability dompet:withdraw + PIN + throttle:pin */
    public function tarik(TarikDanaRequest $request, DompetService $service)
    {
        $user = $request->user();

        if (! $user->pin || ! Hash::check($request->validated('pin'), $user->pin)) {
            AuditLog::catat('pin.salah', 'Penarikan dompet via API');

            return response()->json(['message' => 'PIN salah atau belum diatur.'], 422);
        }

        try {
            $mutasi = $service->tarik($user, (int) $request->validated('jumlah'));
        } catch (TransaksiDitolak $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Penarikan berhasil.',
            'saldo_akhir' => $mutasi->saldo_akhir,
        ]);
    }
}
