<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Jejak audit (hanya baca, hanya admin). Tidak ada rute ubah atau hapus. */
class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'kelompok' => ['nullable', 'string', 'in:' . implode(',', array_keys(AuditLog::GROUPS))],
            'cari' => ['nullable', 'string', 'max:100'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $cari = trim((string) ($data['cari'] ?? ''));
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $cari);

        $logs = AuditLog::query()
            ->when($data['kelompok'] ?? null, fn ($q, $g) => $q->where('action', 'like', $g . '.%'))
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w
                ->whereRaw("description LIKE ? ESCAPE '!'", ["%{$escaped}%"])
                ->orWhereRaw("actor_name LIKE ? ESCAPE '!'", ["%{$escaped}%"])))
            ->when($data['dari'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', $d . ' 00:00:00'))
            ->when($data['sampai'] ?? null, fn ($q, $d) => $q->where('created_at', '<=', $d . ' 23:59:59'))
            ->latest('id')
            ->paginate(30)->withQueryString();

        return view('admin.audit.index', ['logs' => $logs, 'groups' => AuditLog::GROUPS, 'f' => $data]);
    }
}
