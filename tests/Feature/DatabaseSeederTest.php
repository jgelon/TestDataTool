<?php

use Database\Seeders\DatabaseSeeder;

it('does not duplicate seeded data when the database seeder runs repeatedly', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseCount('data_types', 2);
    $this->assertDatabaseCount('data_type_properties', 7);
    $this->assertDatabaseCount('data_objects', 4);
});
