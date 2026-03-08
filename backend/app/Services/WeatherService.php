<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

// Trailhead weather via the Open-Meteo API with a 3-hour cache.
// Trekking regions are keyed by their district coordinates.

class WeatherService
{
    public const REGIONS = [
        'everest' => ['lat' => 27.9881, 'lng' => 86.9250, 'name' => 'Everest (Namche)'],
        'annapurna' => ['lat' => 28.2097, 'lng' => 83.9856, 'name' => 'Annapurna (Pokhara gate)'],
        'langtang' => ['lat' => 28.2210, 'lng' => 85.5380, 'name' => 'Langtang'],
        'mustang' => ['lat' => 28.6333, 'lng' => 83.7333, 'name' => 'Upper Mustang'],
        'manaslu' => ['lat' => 28.5500, 'lng' => 84.5667, 'name' => 'Manaslu'],
    ];

    public function current(string $region): array
    {
        if (! isset(self::REGIONS[$region])) {
            return ['error' => 'unknown region'];
        }

        $meta = self::REGIONS[$region];

        return Cache::remember("weather.$region", now()->addHours(3), function () use ($meta) {
            $response = Http::timeout(10)->get('https://api.open-meteo.com/v1/forecast', [
                'latitude' => $meta['lat'],
                'longitude' => $meta['lng'],
                'current' => 'temperature_2m,wind_speed_10m,precipitation',
                'daily' => 'temperature_2m_max,temperature_2m_min,precipitation_sum',
                'forecast_days' => 5,
            ]);

            if (! $response->successful()) {
                return ['region' => $meta['name'], 'available' => false];
            }

            $data = $response->json();

            return [
                'region' => $meta['name'],
                'available' => true,
                'current' => $data['current'] ?? [],
                'daily' => $data['daily'] ?? [],
            ];
        });
    }

    // Trekking-season heuristic: monsoon (Jun-Sep) means landslides and
    // leeches; winter high passes close. Feb-May and Oct-Nov are prime.
    public function seasonAdvisory(string $region, int $month): string
    {
        if (in_array($month, [6, 7, 8, 9])) {
            return 'Monsoon season: expect rain, slippery trails and flight delays to '.$metaName = self::REGIONS[$region]['name'].'.';
        }
        if (in_array($month, [12, 1, 2]) && in_array($region, ['everest', 'manaslu', 'mustang'])) {
            return 'Winter: high passes in '.$metaName = self::REGIONS[$region]['name'].' may be closed by snow.';
        }
        return 'Good trekking window for '.$metaName = self::REGIONS[$region]['name'].'.';
    }
}
