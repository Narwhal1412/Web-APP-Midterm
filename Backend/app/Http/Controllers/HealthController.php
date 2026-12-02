<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class HealthController extends Controller
{
    public function health(){
        try {
            // Establish the current PDO connection
            DB::connection()->getPdo();
            $db = "ok";
        } catch (\Throwable $e){
            $db = "down";
        }

        try {
            Redis::connection('cache')->ping();
            $redis = "ok";
        }catch (\Throwable $e){
            $redis = "down";
        }
        
        // PID 1 in the container is 'php artisan serve', made via exec command,
        // so its mtime tracks container uptime
        $uptimeSeconds = file_exists('/proc/1') ? max(0,time() - filemtime('/proc/1')) : null;

        $healthy = ($db === 'ok' && $redis === 'ok');

        return response() -> json([
            'db' => $db, 
            'redis' => $redis,
            'container' => gethostname(),
            'uptime_s' => $uptimeSeconds
        ], $healthy ? 200 : 503);
    }
}
