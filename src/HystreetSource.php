<?php

namespace SmartCityStack\PedestriansHystreet;

use App\Services\Pedestrians\PedestrianSource;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

class HystreetSource implements PedestrianSource
{
    public function name(): string
    {
        return 'Hystreet v2';
    }

    public function isConfigured(): bool
    {
        return filled(config('pedestrians-hystreet.secret'));
    }

    public function locations(?string $externalId): iterable
    {
        if ($externalId === null) {
            $data = $this->get('locations');
            $locations = $data['locations'] ?? throw new UnexpectedValueException('Missing Hystreet locations.');
        } else {
            $data = $this->get($this->locationPath($externalId));
            $locations = [$data['location'] ?? throw new UnexpectedValueException('Missing Hystreet location.')];
            if ((string) ($locations[0]['id'] ?? '') !== $externalId) {
                throw new UnexpectedValueException('Unexpected Hystreet location ID.');
            }
        }

        foreach ($locations as $location) {
            $city = $location['city'];

            yield [
                'external_id' => (string) $location['id'],
                'name' => $location['name'],
                'city' => is_array($city) ? $city['name'] : $city,
                'state' => $location['state'] ?? $city['state'] ?? null,
                'population' => $city['population'] ?? null,
            ];
        }
    }

    public function hourlyCounts(string $externalId, CarbonImmutable $from, CarbonImmutable $to): iterable
    {
        $data = $this->get($this->locationPath($externalId).'/measurements', [
            'from' => $from->toIso8601String(),
            'to' => $to->toIso8601String(),
            'resolution' => 'hour',
            'with_object_type' => 'PERSON',
        ]);

        if ($data === null) {
            return;
        }

        if ((string) ($data['location_id'] ?? '') !== $externalId) {
            throw new UnexpectedValueException('Unexpected Hystreet location ID.');
        }

        foreach ($data['measurements'] ?? throw new UnexpectedValueException('Missing Hystreet measurements.') as $measurement) {
            $timestamp = $measurement['measured_at'] ?? throw new UnexpectedValueException('Missing Hystreet measurement time.');
            $time = CarbonImmutable::parse($timestamp)->utc();
            if ($time->lt($from) || $time->gte($to)) {
                continue;
            }

            $quality = array_unique(array_column($measurement['counts'] ?? [], 'collection_type'));
            $quality = array_values(array_intersect($quality, ['measured', 'modeled', 'mixed']));

            yield [
                'observed_at' => $time,
                'count' => $measurement['total_count'],
                'quality' => count($quality) > 1 ? 'mixed' : ($quality[0] ?? 'unknown'),
            ];
        }
    }

    private function locationPath(string $externalId): string
    {
        if (!ctype_digit($externalId)) {
            throw new UnexpectedValueException('Invalid Hystreet location ID.');
        }

        return 'locations/'.$externalId;
    }

    private function get(string $path, array $query = []): ?array
    {
        $response = Http::acceptJson()
            ->withHeader('X-API-Token', config('pedestrians-hystreet.secret'))
            ->connectTimeout(5)
            ->timeout(15)
            ->get('https://api.hystreet.com/v2/'.$path, $query);

        if ($response->noContent()) {
            return null;
        }

        return $response->throw()->json();
    }
}
