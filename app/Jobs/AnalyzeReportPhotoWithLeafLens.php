<?php

namespace App\Jobs;

use App\Models\Report;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class AnalyzeReportPhotoWithLeafLens implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 80;

    public array $backoff = [10, 30, 60];

    public function __construct(
        public int $reportId,
        public string $photoPath,
    ) {}

    /**
     * @throws RequestException
     */
    public function handle(): void
    {
        $report = Report::find($this->reportId);

        if (! $report) {
            return;
        }

        if (! Storage::disk('public')->exists($this->photoPath)) {
            $report->update(['leaflens_status' => 'failed']);

            return;
        }

        $apiUrl = rtrim((string) config('services.leaflens.url'), '/');

        if ($apiUrl === '') {
            $report->update(['leaflens_status' => 'not_configured']);

            return;
        }

        $report->update(['leaflens_status' => 'analyzing']);

        $image = Storage::disk('public')->get($this->photoPath);
        $mimeType = Storage::disk('public')->mimeType($this->photoPath) ?: 'image/webp';

        $response = Http::connectTimeout(5)
            ->timeout(70)
            ->attach('image_file', $image, basename($this->photoPath), ['Content-Type' => $mimeType])
            ->post("{$apiUrl}/api/v1/scan", [
                'source_type' => 'upload',
                'location_type' => 'Outdoor',
                'latitude' => (float) $report->latitude,
                'longitude' => (float) $report->longitude,
            ]);

        $response->throw();

        $analysis = $response->json('result');

        if (! is_array($analysis) || ! is_string($analysis['plant_name'] ?? null)) {
            throw new RuntimeException('LeafLens mengembalikan hasil analisis yang tidak valid.');
        }

        $report->update([
            'leaflens_analysis' => $analysis,
            'leaflens_status' => 'completed',
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        Report::whereKey($this->reportId)->update(['leaflens_status' => 'failed']);

        if ($exception) {
            report($exception);
        }
    }
}
