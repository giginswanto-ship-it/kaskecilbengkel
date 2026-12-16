<?php

namespace App\Http\Controllers;

use App\Models\PengaturanSistem;
use App\Models\RekapKas;
use App\Models\TransaksiBank;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private function buildSqlState(): array
    {
        $records = RekapKas::with('expenses')
            ->orderByDesc('tanggal')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (RekapKas $r) => $r->toFrontendArray())
            ->values()
            ->all();

        $bankTransactions = TransaksiBank::orderByDesc('tanggal')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (TransaksiBank $t) => $t->toFrontendArray())
            ->values()
            ->all();

        return [
            'appName' => 'Monitor Kas Kecil Bengkel',
            'version' => '2.0.0-laravel-sql',
            'driver' => config('database.default'),
            'lastBackup' => now()->toISOString(),
            'appSettings' => PengaturanSistem::getAppSettings(),
            'bankSettings' => PengaturanSistem::getBankSettings(),
            'bankTransactions' => $bankTransactions,
            'records' => $records,
        ];
    }

    public function kasir(): View
    {
        return view('kasir', [
            'initialDatabase' => $this->buildSqlState(),
        ]);
    }

    public function bank(): View
    {
        return view('monitoring-bank', [
            'initialDatabase' => $this->buildSqlState(),
        ]);
    }
}
