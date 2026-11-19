<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\ActivityLabels;
use App\Support\Fmt;
use Illuminate\Http\Request;

/** Log Aktivitas (khusus Owner). */
class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $f = [
            'user'   => $request->query('user'),
            'aksi'   => $request->query('aksi'),
            'dari'   => $request->query('dari'),
            'sampai' => $request->query('sampai'),
        ];

        $q = ActivityLog::query();
        if ($f['user'] === 'tamu') {
            $q->whereNull('user_id');
        } elseif ($f['user']) {
            $q->where('user_id', (int) $f['user']);
        }
        if ($f['aksi'] && isset(ActivityLabels::ACTIONS[$f['aksi']])) {
            $q->where('action', $f['aksi']);
        }
        if ($f['dari'] && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['dari'])) {
            $q->where('created_at', '>=', $f['dari'] . ' 00:00:00');
        }
        if ($f['sampai'] && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['sampai'])) {
            $q->where('created_at', '<=', $f['sampai'] . ' 23:59:59');
        }

        return view('log.index', [
            'logs'     => $q->orderByDesc('created_at')->orderByDesc('id')->paginate(Fmt::PER_PAGE)->withQueryString(),
            'users'    => User::orderBy('name')->get(['id', 'name']),
            'filters'  => $f,
            'filtered' => (bool) array_filter($f),
        ]);
    }
}
