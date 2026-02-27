<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;

class HealthCheckService
{
    public function run()
    {
        $results = [
            'database' => $this->checkDatabase(),
            'storage' => $this->checkStorage(),
            'cache' => $this->checkCache(),
            'queue' => $this->checkQueue(),
            'logging' => $this->checkLogging(),
            'environment' => $this->checkEnvironment(),
            'disk_space' => $this->checkDiskSpace(),
        ];

        $overallStatus = 'OK';
        foreach ($results as $check) {
            if ($check['status'] === 'Critical') {
                $overallStatus = 'Critical';
                break;
            }
            if ($check['status'] === 'Warning') {
                $overallStatus = 'Warning';
            }
        }

        $report = [
            'status' => $overallStatus,
            'timestamp' => now()->toDateTimeString(),
            'checks' => $results,
        ];

        Log::info('System Health Check executed', $report);

        return $report;
    }

    protected function checkDatabase()
    {
        try {
            DB::connection()->getPdo();
            return ['status' => 'OK', 'message' => 'Connected successfully.'];
        } catch (\Exception $e) {
            return ['status' => 'Critical', 'message' => 'Connection failed: ' . $e->getMessage()];
        }
    }

    protected function checkStorage()
    {
        $path = storage_path();
        if (is_writable($path)) {
            return ['status' => 'OK', 'message' => 'Storage is writable.'];
        }
        return ['status' => 'Critical', 'message' => 'Storage is not writable at ' . $path];
    }

    protected function checkCache()
    {
        try {
            Cache::put('health_check', true, 10);
            if (Cache::get('health_check')) {
                return ['status' => 'OK', 'message' => 'Cache is working. Driver: ' . config('cache.default')];
            }
            return ['status' => 'Critical', 'message' => 'Cache failed to retrieve data.'];
        } catch (\Exception $e) {
            return ['status' => 'Critical', 'message' => 'Cache error: ' . $e->getMessage()];
        }
    }

    protected function checkQueue()
    {
        $driver = config('queue.default');
        if ($driver === 'sync') {
            return ['status' => 'Warning', 'message' => 'Queue driver is set to "sync". Background processing is disabled.'];
        }
        return ['status' => 'OK', 'message' => 'Queue driver: ' . $driver];
    }

    protected function checkLogging()
    {
        $logFile = storage_path('logs/laravel.log');
        if (File::exists($logFile)) {
            if (is_writable($logFile)) {
                return ['status' => 'OK', 'message' => 'Logging is active and writable.'];
            }
            return ['status' => 'Critical', 'message' => 'Log file exists but is not writable.'];
        }
        return ['status' => 'Warning', 'message' => 'Log file does not exist yet.'];
    }

    protected function checkEnvironment()
    {
        $phpVersion = PHP_VERSION;
        $requiredExtensions = ['pdo_mysql', 'bcmath', 'ctype', 'fileinfo', 'json', 'mbstring', 'openssl', 'tokenizer', 'xml'];
        $missing = [];

        foreach ($requiredExtensions as $ext) {
            if (!extension_loaded($ext)) {
                $missing[] = $ext;
            }
        }

        if (version_compare($phpVersion, '8.2.0', '<')) {
            return ['status' => 'Critical', 'message' => 'PHP version ' . $phpVersion . ' is below 8.2.0 requirement.'];
        }

        if (!empty($missing)) {
            return ['status' => 'Critical', 'message' => 'Missing PHP extensions: ' . implode(', ', $missing)];
        }

        return ['status' => 'OK', 'message' => 'PHP ' . $phpVersion . ' environment is healthy.'];
    }

    protected function checkDiskSpace()
    {
        $free = disk_free_space(base_path());
        $total = disk_total_space(base_path());
        $usedPercent = 100 - (($free / $total) * 100);

        if ($usedPercent > 90) {
            return ['status' => 'Critical', 'message' => 'Disk space critically low: ' . round($usedPercent, 2) . '% used.'];
        }
        if ($usedPercent > 80) {
            return ['status' => 'Warning', 'message' => 'Disk space running low: ' . round($usedPercent, 2) . '% used.'];
        }

        return [
            'status' => 'OK',
            'message' => 'Disk space healthy.',
            'details' => [
                'total' => round($total / 1024 / 1024 / 1024, 2) . ' GB',
                'free' => round($free / 1024 / 1024 / 1024, 2) . ' GB',
                'used_percent' => round($usedPercent, 1) . '%'
            ]
        ];
    }
}
