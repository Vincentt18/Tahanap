<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Services\SiteBackup;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function show(SiteBackup $siteBackup): View
    {
        return view('admin.backup', [
            'lastMadeAt' => $siteBackup->lastMadeAt(),
            'isOverdue' => $siteBackup->isOverdue(),
        ]);
    }

    public function download(Request $request, SiteBackup $siteBackup): StreamedResponse
    {
        $request->validate([
            'backup_password' => ['required', 'current_password'],
        ], attributes: ['backup_password' => __('password')]);

        if ((int) ini_get('max_execution_time') > 0 && function_exists('set_time_limit')) {
            set_time_limit(600);
        }

        $zip = $siteBackup->zip();
        $size = $zip->size();
        AdminAction::record($request->user(), 'backup_downloaded', number_format($size / 1_000_000, 1).' MB');

        return response()->streamDownload($zip->send(...), 'tahanap-backup-'.now()->format('Y-m-d-His').'.zip', [
            'Content-Type' => 'application/zip',
            'Content-Length' => (string) $size,
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
