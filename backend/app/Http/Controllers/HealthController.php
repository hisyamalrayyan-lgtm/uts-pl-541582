<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class HealthController extends Controller
{
    /**
     * Memeriksa kesehatan sistem (basis data dan cache).
     * Mengembalikan HTTP 200 jika healthy, 503 jika ada komponen bermasalah.
     */
    public function check(Request $request): JsonResponse
    {
        $status = 200;
        $dbStatus = 'up';
        $dbError = null;
        $cacheStatus = 'up';
        $cacheError = null;

        // 1. Periksa Koneksi Basis Data secara nyata
        try {
            DB::connection()->getPdo();
            DB::select('SELECT 1');
        } catch (\Throwable $e) {
            $status = 503;
            $dbStatus = 'down';
            $dbError = $e->getMessage();

            Log::error('Pemeriksaan kesehatan basis data gagal', [
                'actor'   => 'healthcheck_probe',
                'action'  => 'check_database',
                'service' => 'database',
                'reason'  => 'Gagal terhubung ke host database: ' . $dbError,
            ]);
        }

        // 2. Periksa Layanan Cache secara nyata
        try {
            $key = 'health_probe_' . bin2hex(random_bytes(4));
            Cache::put($key, 'ok', 10);
            if (Cache::get($key) !== 'ok') {
                throw new \RuntimeException('Cache write-read verification mismatch');
            }
            Cache::forget($key);
        } catch (\Throwable $e) {
            $status = 503;
            $cacheStatus = 'down';
            $cacheError = $e->getMessage();

            Log::error('Pemeriksaan kesehatan cache gagal', [
                'actor'   => 'healthcheck_probe',
                'action'  => 'check_cache',
                'service' => 'cache',
                'reason'  => 'Gagal membaca atau menulis pada store cache: ' . $cacheError,
            ]);
        }

        $overallStatus = ($status === 200) ? 'healthy' : 'unhealthy';

        $response = [
            'status'    => $overallStatus,
            'timestamp' => now()->toIso8601String(),
            'checks'    => [
                'database' => [
                    'status' => $dbStatus,
                    'error'  => $dbError,
                ],
                'cache' => [
                    'status' => $cacheStatus,
                    'error'  => $cacheError,
                ],
            ],
        ];

        return response()->json($response, $status);
    }
}
