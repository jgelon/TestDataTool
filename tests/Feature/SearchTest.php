<?php

use App\Enums\ControlType;
use App\Enums\StorageType;
use App\Models\DataType;
use App\Models\User;

/**
 * A "Customer" type with a mix of filterable and non-filterable properties,
 * and three objects whose display names differ from their stored values.
 */
function makeSearchType(): DataType
{
    $type = DataType::query()->create([
        'name' => 'customer',
        'display_name' => 'Customer',
    ]);

    $type->properties()->createMany([
        ['name' => 'full_name', 'display_name' => 'Full name', 'storage_type' => StorageType::STRING, 'control_type' => ControlType::TEXTBOX, 'searchable' => true],
        ['name' => 'country', 'display_name' => 'Country', 'storage_type' => StorageType::STRING, 'control_type' => ControlType::DROPDOWN, 'options' => ['Netherlands', 'Belgium', 'Germany'], 'searchable' => true],
        ['name' => 'active', 'display_name' => 'Is active', 'storage_type' => StorageType::BOOLEAN, 'control_type' => ControlType::CHECKBOX, 'searchable' => true],
        ['name' => 'age', 'display_name' => 'Age', 'storage_type' => StorageType::INTEGER, 'control_type' => ControlType::NUMBER, 'searchable' => true],
        ['name' => 'notes', 'display_name' => 'Customer remarks', 'storage_type' => StorageType::TEXT, 'control_type' => ControlType::TEXTAREA, 'searchable' => true],
        ['name' => 'secret', 'display_name' => 'Private reference', 'storage_type' => StorageType::STRING, 'control_type' => ControlType::TEXTBOX, 'searchable' => false],
    ]);

    $type->objects()->create(['display_name' => 'Customer A', 'data' => [
        'full_name' => 'Avery Jansen', 'country' => 'Netherlands', 'active' => true, 'age' => 30,
        'notes' => 'likes cycling', 'secret' => 'hidden-token-1',
    ]]);
    $type->objects()->create(['display_name' => 'Customer B', 'data' => [
        'full_name' => 'Blair Peeters', 'country' => 'Belgium', 'active' => false, 'age' => '45',
        'notes' => null, 'secret' => 'zebra-secret',
    ]]);
    $type->objects()->create(['display_name' => 'Customer C', 'data' => [
        'full_name' => 'Casey Muller', 'country' => 'Germany', 'active' => true, 'age' => 30,
        'notes' => 'prefers email', 'secret' => null,
    ]]);

    return $type;
}

function searchResults(DataType $type, array $parameters = [])
{
    return test()
        ->actingAs(User::factory()->create())
        ->get(route('search.results', ['data_type' => $type->id, ...$parameters]));
}

it('requires authentication to search', function () {
    $type = makeSearchType();

    $this->get(route('search.index'))->assertRedirect(route('login'));
    $this->get(route('search.results', ['data_type' => $type->id, 'q' => 'x']))->assertRedirect(route('login'));
});

it('offers filters for searchable properties that can be filtered on', function () {
    $type = makeSearchType();

    $this->actingAs(User::factory()->create())
        ->get(route('search.index', ['data_type' => $type->id]))
        ->assertOk()
        ->assertSee('Full name')
        ->assertSee('Country')
        ->assertSee('Is active')
        ->assertSee('Age')
        ->assertDontSee('Customer remarks')
        ->assertDontSee('Private reference');
});

it('prefills the search window from the query string', function () {
    $type = makeSearchType();

    $this->actingAs(User::factory()->create())
        ->get(route('search.index', ['data_type' => $type->id, 'q' => 'jansen']))
        ->assertOk()
        ->assertSee('value="jansen"', false);
});

it('finds objects by a value in any searchable property, ignoring case', function () {
    $type = makeSearchType();

    searchResults($type, ['q' => 'jANSen'])
        ->assertOk()
        ->assertSee('Customer A')
        ->assertDontSee('Customer B')
        ->assertDontSee('Customer C');

    // Long text is not offered as a filter, but the search value still matches it.
    searchResults($type, ['q' => 'cycling'])->assertSee('Customer A')->assertDontSee('Customer C');
    searchResults($type, ['q' => 'Customer B'])->assertSee('Customer B')->assertDontSee('Customer A');
});

it('does not search properties that are not searchable', function () {
    $type = makeSearchType();

    searchResults($type, ['q' => 'zebra-secret'])
        ->assertOk()
        ->assertDontSee('Customer B')
        ->assertSee('No objects match your search.');
});

it('treats wildcard characters in the search value literally', function () {
    $type = makeSearchType();

    searchResults($type, ['q' => '%'])->assertSee('No objects match your search.');
    searchResults($type, ['q' => '_'])->assertSee('No objects match your search.');
});

it('only searches objects of the selected data type', function () {
    $type = makeSearchType();
    $other = DataType::query()->create(['name' => 'order', 'display_name' => 'Order']);
    $other->properties()->create(['name' => 'label', 'display_name' => 'Label', 'storage_type' => StorageType::STRING, 'control_type' => ControlType::TEXTBOX]);
    $other->objects()->create(['display_name' => 'Order 1', 'data' => ['label' => 'Avery']]);

    searchResults($type, ['q' => 'avery'])
        ->assertSee('Customer A')
        ->assertDontSee('Order 1');
});

it('accepts several values for one filter and matches any of them', function () {
    $type = makeSearchType();

    searchResults($type, ['filters' => ['country' => ['Netherlands', 'Belgium']]])
        ->assertOk()
        ->assertSee('Customer A')
        ->assertSee('Customer B')
        ->assertDontSee('Customer C');
});

it('requires every property that has a filter to match', function () {
    $type = makeSearchType();

    searchResults($type, ['filters' => ['country' => ['Netherlands', 'Belgium'], 'active' => ['0']]])
        ->assertSee('Customer B')
        ->assertDontSee('Customer A')
        ->assertDontSee('Customer C');
});

it('combines the search value with filters', function () {
    $type = makeSearchType();

    searchResults($type, ['q' => 'e', 'filters' => ['country' => ['Germany']]])
        ->assertSee('Customer C')
        ->assertDontSee('Customer A')
        ->assertDontSee('Customer B');
});

it('filters checkbox properties on yes and no', function () {
    $type = makeSearchType();

    searchResults($type, ['filters' => ['active' => ['1']]])
        ->assertSee('Customer A')
        ->assertSee('Customer C')
        ->assertDontSee('Customer B');

    searchResults($type, ['filters' => ['active' => ['0']]])
        ->assertSee('Customer B')
        ->assertDontSee('Customer A');
});

it('filters text properties on contains, with several values', function () {
    $type = makeSearchType();

    searchResults($type, ['filters' => ['full_name' => ['avery', 'CASEY']]])
        ->assertSee('Customer A')
        ->assertSee('Customer C')
        ->assertDontSee('Customer B');
});

it('filters number properties whether they were stored as numbers or as text', function () {
    $type = makeSearchType();

    searchResults($type, ['filters' => ['age' => ['30']]])
        ->assertSee('Customer A')
        ->assertSee('Customer C')
        ->assertDontSee('Customer B');

    searchResults($type, ['filters' => ['age' => ['45']]])
        ->assertSee('Customer B')
        ->assertDontSee('Customer A');
});

it('ignores filters on properties that cannot be filtered on', function () {
    $type = makeSearchType();

    // Without a usable criterion the search is refused instead of listing everything.
    searchResults($type, ['filters' => ['secret' => ['zebra-secret'], 'unknown' => ['x'], 'notes' => ['likes cycling']]])
        ->assertRedirect(route('search.index', ['data_type' => $type->id]))
        ->assertSessionHasErrors('q');

    searchResults($type, ['q' => 'jansen', 'filters' => ['secret' => ['nothing-matches-this']]])
        ->assertSee('Customer A');
});

it('sends searches without a value or filter back to the search window', function () {
    $type = makeSearchType();

    searchResults($type)
        ->assertRedirect(route('search.index', ['data_type' => $type->id]))
        ->assertSessionHasErrors('q');

    searchResults($type, ['q' => '   ', 'filters' => ['country' => ['']]])
        ->assertRedirect(route('search.index', ['data_type' => $type->id]))
        ->assertSessionHasErrors('q');
});

it('sends searches for an unknown data type back to the search window', function () {
    makeSearchType();

    $this->actingAs(User::factory()->create())
        ->get(route('search.results', ['data_type' => 9999, 'q' => 'x']))
        ->assertRedirect(route('search.index', ['data_type' => 9999]))
        ->assertSessionHasErrors('data_type');
});

it('only shows partially obfuscated values in the results', function () {
    $type = makeSearchType();

    $response = searchResults($type, ['filters' => ['country' => ['Netherlands']]])
        ->assertOk()
        ->assertSee('Customer A')
        ->assertSee('Av••••••n')
        ->assertSee('hi••••••1')
        ->assertSee('Claim to reveal');

    // None of the real values may be in the page, not even hidden.
    $response
        ->assertDontSee('Avery Jansen')
        ->assertDontSee('Jansen')
        ->assertDontSee('hidden-token-1')
        ->assertDontSee('likes cycling');
});

it('keeps the search criteria when paging through results', function () {
    $type = makeSearchType();

    foreach (range(1, 16) as $number) {
        $type->objects()->create([
            'display_name' => sprintf('Bulk %02d', $number),
            'data' => ['country' => 'Germany'],
        ]);
    }

    searchResults($type, ['filters' => ['country' => ['Germany']]])
        ->assertSee('17 results')
        ->assertSee('Bulk 13')
        ->assertDontSee('Bulk 16');

    searchResults($type, ['filters' => ['country' => ['Germany']], 'page' => 2])
        ->assertSee('Bulk 16')
        ->assertDontSee('Bulk 01');
});

it('links back to the search window with the current criteria', function () {
    $type = makeSearchType();
    $url = route('search.index', [
        'data_type' => $type->id,
        'q' => 'jansen',
        'filters' => ['country' => ['Netherlands']],
    ]);

    searchResults($type, ['q' => 'jansen', 'filters' => ['country' => ['Netherlands']]])
        ->assertSee(htmlspecialchars($url), false)
        ->assertSee('Modify search');
});
