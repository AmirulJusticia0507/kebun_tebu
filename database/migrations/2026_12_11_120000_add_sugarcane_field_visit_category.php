<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('categories')->updateOrInsert(
            ['name' => 'Kunjungan Kebun Tebu'],
            [
                'icon_marker' => null,
                'color_code' => '#16a34a',
                'sla_hours' => 72,
                'checklist_template' => json_encode([
                    'Varietas tebu',
                    'Fase pertumbuhan',
                    'Estimasi luas amatan (hektar)',
                    'Kondisi umum tanaman',
                    'Hama atau penyakit yang ditemukan',
                    'Gulma dan kondisi saluran air',
                    'Tindakan yang dilakukan',
                    'Kebutuhan bantuan',
                    'Rencana kunjungan berikutnya',
                ]),
                'created_at' => $now,
                'updated_at' => $now,
            ],
        );
    }

    public function down(): void
    {
        $categoryId = DB::table('categories')
            ->where('name', 'Kunjungan Kebun Tebu')
            ->value('id');

        if ($categoryId && ! DB::table('reports')->where('category_id', $categoryId)->exists()) {
            DB::table('categories')->where('id', $categoryId)->delete();
        }
    }
};
