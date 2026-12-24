<?php

namespace App\Data\Doi;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * One entry in a geolocation's polygon. DataCite sends a polygon as a list of entries that
 * each hold a single point: one of its corners, or a point inside it.
 */
class GeoLocationPolygonData extends Data
{
    public function __construct(
        public GeoLocationPointData|Optional $polygonPoint = new Optional,
        public GeoLocationPointData|Optional $inPolygonPoint = new Optional,
    ) {}
}
