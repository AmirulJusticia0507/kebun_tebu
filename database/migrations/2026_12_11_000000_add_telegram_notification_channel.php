<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('notifications') || DB::getDriverName() === 'sqlite') {
            return;
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE notifications DROP CONSTRAINT IF EXISTS notifications_channel_check');
            DB::statement('ALTER TABLE notifications ALTER COLUMN channel TYPE VARCHAR(32)');
        } else {
            DB::statement("ALTER TABLE notifications MODIFY channel VARCHAR(32) NOT NULL DEFAULT 'database'");
        }
    }

    public function down(): void
    {
        if (DB::getSchemaBuilder()->hasTable('notifications') && DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE notifications MODIFY channel ENUM('database', 'whatsapp', 'email', 'push') NOT NULL DEFAULT 'database'");
        }
    }
};
