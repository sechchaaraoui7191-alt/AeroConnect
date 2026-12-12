<?php

return [
    'geocoder' => env('REVIEWS_GEOCODER_URL', 'https://photon.komoot.io'),
    'tiles' => env('REVIEWS_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
    'attribution' => env('REVIEWS_TILE_ATTRIBUTION', '© OpenStreetMap contributors'),
];
