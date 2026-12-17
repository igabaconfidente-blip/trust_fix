<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE service_requests MODIFY status ENUM('REQUESTED','ACCEPTED','QUOTED','DECLINED','CANCELLED') NOT NULL DEFAULT 'REQUESTED'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE service_requests MODIFY status ENUM('REQUESTED','QUOTED','DECLINED','CANCELLED') NOT NULL DEFAULT 'REQUESTED'");
    }
};
