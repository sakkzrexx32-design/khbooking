<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CronController extends Controller
{
    public function depositReminders(Request $request)
    {
        // Cron endpoints must ack 2xx immediately; enqueue/background the actual work.
        $secret = (string) env('WEBHOOK_CRON_SECRET');
        $token = (string) $request->bearerToken();
        if ($secret === '' || $token === '' || ! hash_equals($secret, $token)) {
            return response()->json(['error' => 'unauthorized'], 401);
        }
        $runId = (string) ($request->header('X-Webhook-Id') ?: $request->json('run_id') ?: '');
        if ($runId === '' || strlen($runId) > 120) {
            return response()->json(['error' => 'missing run id'], 400);
        }
        if (! DB::table('cron_runs')->insertOrIgnore(['run_id' => $runId, 'created_at' => now()])) {
            return response()->json(['status' => 'duplicate'], 200);
        }

        $cmd = sprintf('cd %s && %s artisan bookings:remind-deposits --url=%s >> %s 2>&1 &',
            escapeshellarg(base_path()), escapeshellarg(PHP_BINARY ?: 'php'),
            escapeshellarg($request->getSchemeAndHttpHost()), escapeshellarg(storage_path('logs/cron.log')));
        exec($cmd);

        return response()->json(['status' => 'accepted'], 202);
    }
}
