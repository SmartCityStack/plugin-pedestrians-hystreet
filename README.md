# Hystreet pedestrian counting source

Composer package for the SmartCityStack backend. It requires PHP 8.5 or
newer within the PHP 8 series, Laravel 13, and a backend revision that provides
the PedestrianSource contract and SourceRegistry.

## Installation

From the backend directory, add the GitHub VCS repository and install a
tagged release:

```bash
composer config repositories.hystreet vcs https://github.com/SmartCityStack/plugin-pedestrians-hystreet.git
composer require "smartcitystack/plugin-pedestrians-hystreet:^0.1"
```

The example targets the first release, `v0.1.0`. Composer derives the
package version from the Git tag. If the package is listed on Packagist, the
VCS configuration step is optional. Laravel discovers the service provider
and registers the `hystreet` source.

## Configuration and import

Set HYSTREET_SECRET in the backend environment. Initialize locations and
import hourly counts from the backend:

    php artisan passer:location --source=hystreet
    php artisan passer:update --source=hystreet

The plugin queries Hystreet v2 with the PERSON filter. The backend validates
and persists the normalized locations and counts.
