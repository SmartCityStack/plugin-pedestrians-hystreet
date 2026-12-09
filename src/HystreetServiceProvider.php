<?php

namespace SmartCityStack\PedestriansHystreet;

use App\Services\Pedestrians\PedestrianSource;
use App\Services\SourceRegistry;
use Illuminate\Support\ServiceProvider;

class HystreetServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/pedestrians-hystreet.php', 'pedestrians-hystreet');
    }

    public function boot(SourceRegistry $sources): void
    {
        $sources->register(PedestrianSource::class, 'hystreet', HystreetSource::class);
    }
}
