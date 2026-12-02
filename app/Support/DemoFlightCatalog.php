<?php

namespace App\Support;

final class DemoFlightCatalog
{
    public static function all(): array
    {
        return [
            [
                'id' => 'ae102',
                'number' => 'AE102',
                'origin' => 'Marrakech',
                'origin_code' => 'RAK',
                'destination' => 'Paris',
                'destination_code' => 'CDG',
                'departure' => '10:40',
                'arrival' => '13:55',
                'gate' => 'A12',
                'terminal' => '1',
                'boarding' => '10:05',
                'status' => 'on_time',
                'status_label' => 'À l’heure',
                'delay_minutes' => 0,
            ],
            [
                'id' => 'ae204',
                'number' => 'AE204',
                'origin' => 'Marrakech',
                'origin_code' => 'RAK',
                'destination' => 'Madrid',
                'destination_code' => 'MAD',
                'departure' => '11:15',
                'arrival' => '13:10',
                'gate' => 'B04',
                'terminal' => '1',
                'boarding' => '10:40',
                'status' => 'boarding',
                'status_label' => 'Embarquement',
                'delay_minutes' => 0,
            ],
            [
                'id' => 'ae306',
                'number' => 'AE306',
                'origin' => 'Marrakech',
                'origin_code' => 'RAK',
                'destination' => 'Lyon',
                'destination_code' => 'LYS',
                'departure' => '11:50',
                'arrival' => '15:00',
                'gate' => 'A08',
                'terminal' => '1',
                'boarding' => '11:15',
                'status' => 'delayed',
                'status_label' => 'Retardé',
                'delay_minutes' => 20,
            ],
            [
                'id' => 'ae408',
                'number' => 'AE408',
                'origin' => 'Marrakech',
                'origin_code' => 'RAK',
                'destination' => 'Casablanca',
                'destination_code' => 'CMN',
                'departure' => '12:20',
                'arrival' => '13:15',
                'gate' => 'C02',
                'terminal' => '1',
                'boarding' => '11:45',
                'status' => 'on_time',
                'status_label' => 'À l’heure',
                'delay_minutes' => 0,
            ],
            [
                'id' => 'ae510',
                'number' => 'AE510',
                'origin' => 'Marrakech',
                'origin_code' => 'RAK',
                'destination' => 'Marseille',
                'destination_code' => 'MRS',
                'departure' => '13:05',
                'arrival' => '15:55',
                'gate' => 'B06',
                'terminal' => '1',
                'boarding' => '12:30',
                'status' => 'on_time',
                'status_label' => 'À l’heure',
                'delay_minutes' => 0,
            ],
        ];
    }

    public static function airports(): array
    {
        return [
            ['city' => 'Marrakech', 'code' => 'RAK'],
            ['city' => 'Paris', 'code' => 'CDG'],
            ['city' => 'Madrid', 'code' => 'MAD'],
            ['city' => 'Lyon', 'code' => 'LYS'],
            ['city' => 'Casablanca', 'code' => 'CMN'],
            ['city' => 'Marseille', 'code' => 'MRS'],
        ];
    }
}
