<?php

use App\Actions\DataObjects\CreateDataObject;
use App\Actions\DataObjects\UpdateDataObject;
use App\Actions\DataTypes\CreateDataType;
use App\Actions\DataTypes\UpdateDataType;
use App\Actions\Search\SearchDataObjects;
use App\Enums\ControlType;
use App\Enums\StorageType;
use App\Models\DataType;
use App\Models\User;
use Illuminate\Database\QueryException;

function actionProperty(string $name, array $overrides = []): array
{
    return [
        'name' => $name,
        'display_name' => ucfirst($name),
        'storage_type' => 'string',
        'control_type' => 'textbox',
        ...$overrides,
    ];
}

function makeActionType(): DataType
{
    return app(CreateDataType::class)->handle([
        'name' => 'person',
        'display_name' => 'Person',
        'properties' => [
            actionProperty('full_name', ['masked' => true]),
            actionProperty('active', ['storage_type' => 'boolean', 'control_type' => 'checkbox']),
            actionProperty('country', ['control_type' => 'dropdown', 'options' => ['Netherlands', 'Belgium']]),
        ],
    ], null);
}

it('creates a data type with ordered properties and the creator', function () {
    $user = User::factory()->create();

    $dataType = app(CreateDataType::class)->handle([
        'name' => 'person',
        'display_name' => 'Person',
        'description' => 'A person',
        'properties' => [
            actionProperty('first'),
            actionProperty('second', ['control_type' => 'radio', 'options' => ['a', 'b']]),
            actionProperty('third', ['options' => ['ignored']]),
        ],
    ], $user);

    expect($dataType->is_active)->toBeTrue()
        ->and($dataType->created_by)->toBe($user->id)
        ->and($dataType->properties->pluck('name')->all())->toBe(['first', 'second', 'third'])
        ->and($dataType->properties->pluck('sort_order')->all())->toBe([0, 1, 2])
        // Options are only kept for dropdown and radio controls.
        ->and($dataType->properties[1]->options)->toBe(['a', 'b'])
        ->and($dataType->properties[2]->options)->toBeNull()
        ->and($dataType->properties[0]->searchable)->toBeTrue();
});

it('creates no data type when its properties cannot be saved', function () {
    expect(fn () => app(CreateDataType::class)->handle([
        'name' => 'broken',
        'display_name' => 'Broken',
        'properties' => [actionProperty('same'), actionProperty('same')],
    ], null))->toThrow(QueryException::class);

    expect(DataType::query()->count())->toBe(0);
});

it('updates a data type: renames, swaps, adds and removes properties', function () {
    $dataType = makeActionType();
    [$name, $active, $country] = $dataType->properties->all();

    app(UpdateDataType::class)->handle($dataType, [
        'name' => 'human',
        'display_name' => 'Human',
        'properties' => [
            // The first two properties swap names within one update.
            actionProperty('active', ['id' => $name->id]),
            actionProperty('full_name', ['id' => $active->id, 'storage_type' => 'boolean', 'control_type' => 'checkbox']),
            actionProperty('brand_new'),
            // $country is no longer listed and is removed.
        ],
    ]);

    $dataType->refresh();

    expect($dataType->name)->toBe('human')
        ->and($dataType->is_active)->toBeTrue()
        ->and($dataType->properties->pluck('name', 'id')->all())->toBe([
            $name->id => 'active',
            $active->id => 'full_name',
            $dataType->properties[2]->id => 'brand_new',
        ])
        ->and($dataType->properties()->whereKey($country->id)->exists())->toBeFalse();
});

it('creates a data object with only the properties of its type', function () {
    $dataType = makeActionType();
    $user = User::factory()->create();

    $dataObject = app(CreateDataObject::class)->handle(
        $dataType,
        'Avery',
        ['full_name' => 'Avery Jansen', 'active' => '0', 'unknown' => 'dropped'],
        $user,
    );

    expect($dataObject->display_name)->toBe('Avery')
        ->and($dataObject->created_by)->toBe($user->id)
        ->and($dataObject->fresh()->data)->toBe([
            'full_name' => 'Avery Jansen',
            'active' => false,
            'country' => null,
        ]);
});

it('updates a data object without changing its data type', function () {
    $dataType = makeActionType();
    $dataObject = app(CreateDataObject::class)->handle($dataType, 'Avery', ['full_name' => 'Avery', 'active' => true], null);

    app(UpdateDataObject::class)->handle($dataObject, 'Avery J.', ['active' => 'true', 'country' => 'Belgium']);

    $dataObject->refresh();

    expect($dataObject->display_name)->toBe('Avery J.')
        ->and($dataObject->data_type_id)->toBe($dataType->id)
        ->and($dataObject->data)->toBe(['full_name' => null, 'active' => true, 'country' => 'Belgium']);
});

it('returns search results with masked values only', function () {
    $dataType = makeActionType();
    $create = app(CreateDataObject::class);
    $create->handle($dataType, 'Avery', ['full_name' => 'Avery Jansen', 'active' => true, 'country' => 'Netherlands'], null);
    $create->handle($dataType, 'Blair', ['full_name' => 'Blair Peeters', 'active' => false, 'country' => 'Belgium'], null);

    $results = app(SearchDataObjects::class)->handle($dataType, 'jansen', [], 10);

    expect($results->total())->toBe(1)
        ->and($results->items()[0]['display_name'])->toBe('A••••')
        ->and($results->items()[0]['values'][0])->toBe(['name' => 'full_name', 'label' => 'Full_name', 'value' => 'Av••••••n'])
        ->and(json_encode($results->items()))->not->toContain('Jansen');

    $filtered = app(SearchDataObjects::class)->handle($dataType, null, ['country' => ['Belgium']]);

    expect($filtered->pluck('display_name')->all())->toBe(['B••••']);
});
