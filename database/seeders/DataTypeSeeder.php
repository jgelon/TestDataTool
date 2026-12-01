<?php

namespace Database\Seeders;

use App\Enums\StorageType;
use App\Enums\ControlType;
use App\Models\DataType;
use App\Models\DataTypeProperty;
use Illuminate\Database\Seeder;

class DataTypeSeeder extends Seeder
{
    public function run(): void
    {
        $person = DataType::create([
            'name' => 'person',
            'display_name' => 'Persoon',
        ]);

        DataTypeProperty::insert([
            [
                'data_type_id' => $person->id,
                'name' => 'first_name',
                'display_name' => 'Voornaam',
                'storage_type' => StorageType::STRING->value,
                'control_type' => ControlType::TEXTBOX->value,
                'required' => true,
                'searchable' => true,
                'sort_order' => 1,
            ],
            [
                'data_type_id' => $person->id,
                'name' => 'last_name',
                'display_name' => 'Achternaam',
                'storage_type' => StorageType::STRING->value,
                'control_type' => ControlType::TEXTBOX->value,
                'required' => true,
                'searchable' => true,
                'sort_order' => 2,
            ],
            [
                'data_type_id' => $person->id,
                'name' => 'email',
                'display_name' => 'Email',
                'storage_type' => StorageType::STRING->value,
                'control_type' => ControlType::TEXTBOX->value,
                'required' => true,
                'searchable' => true,
                'sort_order' => 3,
            ],
            [
                'data_type_id' => $person->id,
                'name' => 'birth_date',
                'display_name' => 'Geboortedatum',
                'storage_type' => 'date',
                'control_type' => 'date',
                'required' => false,
                'searchable' => true,
                'sort_order' => 4,
            ],
        ]);

        $vehicle = DataType::create([
            'name' => 'vehicle',
            'display_name' => 'Voertuig',
        ]);

        DataTypeProperty::insert([
            [
                'data_type_id' => $vehicle->id,
                'name' => 'license_plate',
                'display_name' => 'Kenteken',
                'storage_type' => StorageType::STRING->value,
                'control_type' => ControlType::TEXTBOX->value,
                'required' => true,
                'searchable' => true,
                'sort_order' => 1,
            ],
            [
                'data_type_id' => $vehicle->id,
                'name' => 'brand',
                'display_name' => 'Merk',
                'storage_type' => StorageType::STRING->value,
                'control_type' => ControlType::TEXTBOX->value,
                'required' => true,
                'searchable' => true,
                'sort_order' => 2,
            ],
            [
                'data_type_id' => $vehicle->id,
                'name' => 'year',
                'display_name' => 'Bouwjaar',
                'storage_type' => 'integer',
                'control_type' => 'number',
                'required' => true,
                'searchable' => true,
                'sort_order' => 3,
            ],
        ]);
    }
}