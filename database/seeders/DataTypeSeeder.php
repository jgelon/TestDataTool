<?php

namespace Database\Seeders;

use App\Enums\ControlType;
use App\Enums\StorageType;
use App\Models\DataType;
use Illuminate\Database\Seeder;

class DataTypeSeeder extends Seeder
{
    public function run(): void
    {
        $person = DataType::firstOrCreate(
            ['name' => 'person'],
            ['display_name' => 'Persoon'],
        );

        $personProperties = [
            [
                'name' => 'first_name',
                'display_name' => 'Voornaam',
                'storage_type' => StorageType::STRING->value,
                'control_type' => ControlType::TEXTBOX->value,
                'required' => true,
                'searchable' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'last_name',
                'display_name' => 'Achternaam',
                'storage_type' => StorageType::STRING->value,
                'control_type' => ControlType::TEXTBOX->value,
                'required' => true,
                'searchable' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'email',
                'display_name' => 'Email',
                'storage_type' => StorageType::STRING->value,
                'control_type' => ControlType::TEXTBOX->value,
                'required' => true,
                'searchable' => true,
                'sort_order' => 3,
            ],
            [
                'name' => 'birth_date',
                'display_name' => 'Geboortedatum',
                'storage_type' => 'date',
                'control_type' => 'date',
                'required' => false,
                'searchable' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($personProperties as $property) {
            $person->properties()->firstOrCreate(
                ['name' => $property['name']],
                $property,
            );
        }

        $vehicle = DataType::firstOrCreate(
            ['name' => 'vehicle'],
            ['display_name' => 'Voertuig'],
        );

        $vehicleProperties = [
            [
                'name' => 'license_plate',
                'display_name' => 'Kenteken',
                'storage_type' => StorageType::STRING->value,
                'control_type' => ControlType::TEXTBOX->value,
                'required' => true,
                'searchable' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'brand',
                'display_name' => 'Merk',
                'storage_type' => StorageType::STRING->value,
                'control_type' => ControlType::TEXTBOX->value,
                'required' => true,
                'searchable' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'year',
                'display_name' => 'Bouwjaar',
                'storage_type' => 'integer',
                'control_type' => 'number',
                'required' => true,
                'searchable' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($vehicleProperties as $property) {
            $vehicle->properties()->firstOrCreate(
                ['name' => $property['name']],
                $property,
            );
        }
    }
}
