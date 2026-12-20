<?php

declare(strict_types=1);

namespace App\Infrastructure\Observability;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class HttpMetrics
{
    private const array BUCKETS = ['0.005', '0.01', '0.025', '0.05', '0.1', '0.25', '0.5', '1', '2.5', '5', '10'];

    public function __construct(
        #[Autowire('%kernel.project_dir%/var')] private string $directory,
        #[Autowire('%app.observability.service%')] private string $service,
    ) {
    }

    public function observe(string $route, string $method, int $status, float $seconds): void
    {
        // Отдельный inode для flock: файл данных заменяется атомарно.
        $lock = @fopen($this->directory . '/http-metrics.lock', 'c');
        if ($lock === false) {
            throw new \RuntimeException('Cannot open metrics lock');
        }

        try {
            if (!flock($lock, LOCK_EX)) {
                throw new \RuntimeException('Cannot acquire metrics lock');
            }
            $series = $this->read();
            $key = $route . '|' . $method . '|' . $status;
            $sample = $series[$key] ?? ['count' => 0, 'sum' => 0.0, 'buckets' => array_fill(0, count(self::BUCKETS), 0)];
            ++$sample['count'];
            $sample['sum'] += $seconds;
            foreach (self::BUCKETS as $i => $bound) {
                if ($seconds <= (float) $bound) {
                    ++$sample['buckets'][$i];
                }
            }
            $series[$key] = $sample;
            $path = $this->directory . '/http-metrics.json';
            $pending = $path . '.new';
            $json = json_encode($series, JSON_THROW_ON_ERROR);
            if (@file_put_contents($pending, $json) !== strlen($json) || !@rename($pending, $path)) {
                @unlink($pending);
                throw new \RuntimeException('Cannot publish metrics');
            }
        } finally {
            fclose($lock);
        }
    }

    public function render(): string
    {
        $series = $this->read();
        $lines = [
            '# HELP app_http_requests_total Completed HTTP requests.',
            '# TYPE app_http_requests_total counter',
        ];
        $histogram = [
            '# HELP app_http_request_duration_seconds HTTP request duration in seconds.',
            '# TYPE app_http_request_duration_seconds histogram',
        ];
        foreach ($series as $key => $sample) {
            [$route, $method, $status] = explode('|', $key);
            $labels = sprintf('service="%s",route="%s",method="%s",status="%s"', $this->service, $route, $method, $status);
            $lines[] = sprintf('app_http_requests_total{%s} %d', $labels, $sample['count']);
            foreach (self::BUCKETS as $i => $bound) {
                $histogram[] = sprintf('app_http_request_duration_seconds_bucket{%s,le="%s"} %d', $labels, $bound, $sample['buckets'][$i]);
            }
            $histogram[] = sprintf('app_http_request_duration_seconds_bucket{%s,le="+Inf"} %d', $labels, $sample['count']);
            $histogram[] = sprintf('app_http_request_duration_seconds_sum{%s} %.9F', $labels, $sample['sum']);
            $histogram[] = sprintf('app_http_request_duration_seconds_count{%s} %d', $labels, $sample['count']);
        }

        return implode("\n", [...$lines, ...$histogram]) . "\n";
    }

    private function read(): array
    {
        $path = $this->directory . '/http-metrics.json';
        clearstatcache(true, $path);
        if (!is_file($path)) {
            return [];
        }
        $data = @file_get_contents($path);
        if ($data === false) {
            throw new \RuntimeException('Cannot read metrics');
        }

        return json_decode($data, true, flags: JSON_THROW_ON_ERROR);
    }
}
