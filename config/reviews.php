<?php

return [
    'geocoder' => env('REVIEWS_GEOCODER_URL', 'https://photon.komoot.io'),
    'tiles' => env('REVIEWS_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
    'attribution' => env('REVIEWS_TILE_ATTRIBUTION', '© OpenStreetMap contributors'),
    'night_tiles' => env('REVIEWS_NIGHT_TILE_URL', 'https://gibs.earthdata.nasa.gov/wmts/epsg3857/best/VIIRS_CityLights_2012/default//GoogleMapsCompatible_Level8/{z}/{y}/{x}.jpg'),
];
