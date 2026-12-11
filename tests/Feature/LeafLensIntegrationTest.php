<?php

use App\Jobs\AnalyzeReportPhotoWithLeafLens;
use App\Models\Report;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

it('stores LeafLens analysis on the report', function () {
    Storage::fake('public');
    Storage::disk('public')->put('reports/photos/test.webp', 'fake-image');

    $report = Report::factory()->create([
        'latitude' => -7.7956,
        'longitude' => 110.3695,
    ]);

    Http::fake([
        'leaflens.test/api/v1/scan' => Http::response([
            'scan_id' => 'scan-123',
            'result' => [
                'plant_name' => 'Tebu',
                'scientific_name' => 'Saccharum officinarum',
                'health_status' => 'Sehat',
                'care_summary' => 'Pertahankan kelembapan tanah.',
                'treatment_steps' => ['Periksa drainase kebun.'],
                'confidence_score' => 0.91,
            ],
        ]),
    ]);

    config(['services.leaflens.url' => 'https://leaflens.test']);

    (new AnalyzeReportPhotoWithLeafLens($report->id, 'reports/photos/test.webp'))->handle();

    $report->refresh();

    expect($report->leaflens_status)->toBe('completed')
        ->and($report->leaflens_analysis['plant_name'])->toBe('Tebu')
        ->and($report->leaflens_analysis['confidence_score'])->toBe(0.91);

    Http::assertSent(function ($request) {
        $fields = collect($request->data())->pluck('contents', 'name');

        return $request->url() === 'https://leaflens.test/api/v1/scan'
            && $request->hasFile('image_file')
            && $fields->get('source_type') === 'upload'
            && (float) $fields->get('latitude') === -7.7956
            && (float) $fields->get('longitude') === 110.3695;
    });
});

it('marks LeafLens analysis as failed after exhausted retries', function () {
    $report = Report::factory()->create(['leaflens_status' => 'analyzing']);

    (new AnalyzeReportPhotoWithLeafLens($report->id, 'reports/photos/missing.webp'))
        ->failed(new RuntimeException('LeafLens API tidak tersedia.'));

    expect($report->fresh()->leaflens_status)->toBe('failed');
});
