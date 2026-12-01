<?php

namespace Database\Seeders;

use App\Models\DataObject;
use App\Models\DataType;
use Illuminate\Database\Seeder;

class DataObjectSeeder extends Seeder
{
    public function run(): void
    {
        $personType = DataType::where('name', 'person')->first();

        DataObject::create([
            'data_type_id' => $personType->id,
            'display_name' => 'Jan Jansen',
            'data' => [
                'first_name' => 'Jan',
                'last_name' => 'Jansen',
                'email' => 'jan.jansen@test.local',
                'birth_date' => '1980-05-01'
            ]
        ]);

        DataObject::create([
            'data_type_id' => $personType->id,
            'display_name' => 'Piet Peters',
            'data' => [
                'first_name' => 'Piet',
                'last_name' => 'Peters',
                'email' => 'piet.peters@test.local',
                'birth_date' => '1990-08-12'
            ]
        ]);

        $vehicleType = DataType::where('name', 'vehicle')->first();

        DataObject::create([
            'data_type_id' => $vehicleType->id,
            'display_name' => 'Tesla Model Y',
            'data' => [
                'license_plate' => 'AB-123-CD',
                'brand' => 'Tesla',
                'year' => 2024
            ]
        ]);

        DataObject::create([
            'data_type_id' => $vehicleType->id,
            'display_name' => 'Opel Astra',
            'data' => [
                'license_plate' => 'XY-789-ZT',
                'brand' => 'Opel',
                'year' => 2020
            ]
        ]);
    }
}