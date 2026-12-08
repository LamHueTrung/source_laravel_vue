<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class CheckSupabaseConnectionCommand extends Command
{
    protected $signature = 'supabase:check';

    protected $description = 'Kiểm tra kết nối PostgreSQL Supabase (connection supabase_gis) và trạng thái PostGIS.';

    public function handle(): int
    {
        $host = config('database.connections.supabase_gis.host');
        if (empty($host) || $host === '127.0.0.1') {
            $this->warn('Chưa cấu hình SUPABASE_DB_HOST trong .env.');

            return self::FAILURE;
        }

        try {
            $conn = DB::connection('supabase_gis');
            $version = $conn->selectOne('SELECT version() AS v');
            $this->info('Kết nối Supabase PostgreSQL thành công!');
            $this->line('Version: '.($version->v ?? 'unknown'));

            $postgis = $conn->selectOne("SELECT extname, extversion FROM pg_extension WHERE extname = 'postgis'");
            if ($postgis) {
                $this->info("PostGIS đã được bật: v{$postgis->extversion}");
            } else {
                $this->warn('PostGIS chưa được bật. Vào Supabase Dashboard -> Database -> Extensions để bật "postgis".');
            }

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Kết nối Supabase PostgreSQL thất bại: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
