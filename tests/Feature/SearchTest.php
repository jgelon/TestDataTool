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
        ['name' => 'full_name', 'display_name' => 'Full name', 'storage_type' => StorageType::STRING, 'control_type' => ControlType::TEXTBOX, 'searchable' => true, 'masked' => true],
        ['name' => 'country', 'display_name' => 'Country', 'storage_type' => StorageType::STRING, 'control_type' => ControlType::DROPDOWN, 'options' => ['Netherlands', 'Belgium', 'Germany'], 'searchable' => true],
        ['name' => 'active', 'display_name' => 'Is active', 'storage_type' => StorageType::BOOLEAN, 'control_type' => ControlType::CHECKBOX, 'searchable' => true],
        ['name' => 'age', 'display_name' => 'Age', 'storage_type' => StorageType::INTEGER, 'control_type' => ControlType::NUMBER, 'searchable' => true],
        ['name' => 'notes', 'display_name' => 'Customer remarks', 'storage_type' => StorageType::TEXT, 'control_type' => ControlType::TEXTAREA, 'searchable' => true],
        ['name' => 'secret', 'display_name' => 'Private reference', 'storage_type' => StorageType::STRING, 'control_type' => ControlType::TEXTBOX, 'searchable' => false, 'masked' => true],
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
        ->assertSee('C••••••A')
        ->assertDontSee('C••••••B')
        ->assertDontSee('C••••••C');

    // Long text is not offered as a filter, but the search value still matches it.
    searchResults($type, ['q' => 'cycling'])->assertSee('C••••••A')->assertDontSee('C••••••C');
    searchResults($type, ['q' => 'Customer B'])->assertSee('C••••••B')->assertDontSee('C••••••A');
});

it('does not search properties that are not searchable', function () {
    $type = makeSearchType();

    searchResults($type, ['q' => 'zebra-secret'])
        ->assertOk()
        ->assertDontSee('C••••••B')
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
        ->assertSee('C••••••A')
        ->assertDontSee('O••••••');
});

it('accepts several values for one filter and matches any of them', function () {
    $type = makeSearchType();

    searchResults($type, ['filters' => ['country' => ['Netherlands', 'Belgium']]])
        ->assertOk()
        ->assertSee('C••••••A')
        ->assertSee('C••••••B')
        ->assertDontSee('C••••••C');
});

it('requires every property that has a filter to match', function () {
    $type = makeSearchType();

    searchResults($type, ['filters' => ['country' => ['Netherlands', 'Belgium'], 'active' => ['0']]])
        ->assertSee('C••••••B')
        ->assertDontSee('C••••••A')
        ->assertDontSee('C••••••C');
});

it('combines the search value with filters', function () {
    $type = makeSearchType();

    searchResults($type, ['q' => 'e', 'filters' => ['country' => ['Germany']]])
        ->assertSee('C••••••C')
        ->assertDontSee('C••••••A')
        ->assertDontSee('C••••••B');
});

it('filters checkbox properties on yes and no', function () {
    $type = makeSearchType();

    searchResults($type, ['filters' => ['active' => ['1']]])
        ->assertSee('C••••••A')
        ->assertSee('C••••••C')
        ->assertDontSee('C••••••B');

    searchResults($type, ['filters' => ['active' => ['0']]])
        ->assertSee('C••••••B')
        ->assertDontSee('C••••••A');
});

it('filters text properties on contains, with several values', function () {
    $type = makeSearchType();

    searchResults($type, ['filters' => ['full_name' => ['avery', 'CASEY']]])
        ->assertSee('C••••••A')
        ->assertSee('C••••••C')
        ->assertDontSee('C••••••B');
});

it('filters number properties whether they were stored as numbers or as text', function () {
    $type = makeSearchType();

    searchResults($type, ['filters' => ['age' => ['30']]])
        ->assertSee('C••••••A')
        ->assertSee('C••••••C')
        ->assertDontSee('C••••••B');

    searchResults($type, ['filters' => ['age' => ['45']]])
        ->assertSee('C••••••B')
        ->assertDontSee('C••••••A');
});

it('ignores filters on properties that cannot be filtered on', function () {
    $type = makeSearchType();

    // Without a usable criterion every object is listed.
    searchResults($type, ['filters' => ['secret' => ['zebra-secret'], 'unknown' => ['x'], 'notes' => ['likes cycling']]])
        ->assertOk()
        ->assertSee('C••••••A')
        ->assertSee('C••••••B')
        ->assertSee('C••••••C');

    searchResults($type, ['q' => 'jansen', 'filters' => ['secret' => ['nothing-matches-this']]])
        ->assertSee('C••••••A');
});

it('lists every unclaimed object when searching without a value or filter', function () {
    $type = makeSearchType();

    searchResults($type)
        ->assertOk()
        ->assertSee('All objects of this data type')
        ->assertSee('3 results')
        ->assertSee('C••••••A')
        ->assertSee('C••••••C');

    searchResults($type, ['q' => '   ', 'filters' => ['country' => ['']]])
        ->assertOk()
        ->assertSee('3 results');
});

it('sends searches for an unknown data type back to the search window', function () {
    makeSearchType();

    $this->actingAs(User::factory()->create())
        ->get(route('search.results', ['data_type' => 9999, 'q' => 'x']))
        ->assertRedirect(route('search.index', ['data_type' => 9999]))
        ->assertSessionHasErrors('data_type');
});

it('masks the object and only the properties that are marked as masked', function () {
    $type = makeSearchType();

    $response = searchResults($type, ['filters' => ['country' => ['Netherlands']]])
        ->assertOk()
        ->assertSee('C••••••A')
        ->assertSee('Av••••••n')
        ->assertSee('hi••••••1')
        ->assertSee('Netherlands')
        ->assertSee('View details');

    // Masked values and the object name may not be in the page, not even hidden.
    $response
        ->assertDontSee('Customer A')
        ->assertDontSee('Avery Jansen')
        ->assertDontSee('hidden-token-1');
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
        ->assertViewHas('results', fn ($results): bool => $results->count() === 15);

    // Page two still has the filter: 17 matches, not all 19 objects.
    searchResults($type, ['filters' => ['country' => ['Germany']], 'page' => 2])
        ->assertViewHas('results', fn ($results): bool => $results->count() === 2);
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

function makeDateSearchType(): DataType
{
    $type = DataType::query()->create(['name' => 'booking', 'display_name' => 'Booking']);

    $type->properties()->createMany([
        ['name' => 'guest', 'display_name' => 'Guest', 'storage_type' => StorageType::STRING, 'control_type' => ControlType::TEXTBOX, 'searchable' => true],
        ['name' => 'arrival', 'display_name' => 'Arrival', 'storage_type' => StorageType::DATE, 'control_type' => ControlType::TEXTBOX, 'searchable' => true],
        ['name' => 'created_at', 'display_name' => 'Created at', 'storage_type' => StorageType::DATETIME, 'control_type' => ControlType::TEXTBOX, 'searchable' => true],
    ]);

    $type->objects()->create(['display_name' => 'Booking 1', 'data' => ['guest' => 'Jan de Vries', 'arrival' => '2026-12-01', 'created_at' => '2026-11-30T09:00']]);
    $type->objects()->create(['display_name' => 'Booking 2', 'data' => ['guest' => 'Janneke Smit', 'arrival' => '2026-12-05', 'created_at' => '2026-12-04 23:30:00']]);
    $type->objects()->create(['display_name' => 'Booking 3', 'data' => ['guest' => 'Piet Jansen', 'arrival' => '2026-12-10', 'created_at' => '2026-12-09T08:15']]);
    $type->objects()->create(['display_name' => 'Booking 4', 'data' => ['guest' => 'Karel Bakker', 'arrival' => '2027-01-02', 'created_at' => '2026-12-31T12:00']]);

    return $type;
}

it('searches dates between a start and an end, both included', function () {
    $type = makeDateSearchType();

    searchResults($type, ['ranges' => ['arrival' => ['from' => '2026-12-05', 'to' => '2026-12-10']]])
        ->assertOk()
        ->assertSee('B••••••2')
        ->assertSee('B••••••3')
        ->assertDontSee('B••••••1')
        ->assertDontSee('B••••••4');
});

it('accepts a date range with only a start or only an end', function () {
    $type = makeDateSearchType();

    searchResults($type, ['ranges' => ['arrival' => ['from' => '2026-12-10']]])
        ->assertSee('B••••••3')->assertSee('B••••••4')
        ->assertDontSee('B••••••1')->assertDontSee('B••••••2');

    searchResults($type, ['ranges' => ['arrival' => ['to' => '2026-12-01']]])
        ->assertSee('B••••••1')
        ->assertDontSee('B••••••2')->assertDontSee('B••••••4');
});

it('treats plain end dates of a date-time range as the whole day', function () {
    $type = makeDateSearchType();

    searchResults($type, ['ranges' => ['created_at' => ['from' => '2026-12-04', 'to' => '2026-12-04']]])
        ->assertSee('B••••••2')
        ->assertDontSee('B••••••1')->assertDontSee('B••••••3');

    searchResults($type, ['ranges' => ['created_at' => ['from' => '2026-11-30T09:00', 'to' => '2026-12-04T23:30']]])
        ->assertSee('B••••••1')->assertSee('B••••••2')
        ->assertDontSee('B••••••3');
});

it('rejects a date range that ends before it starts', function () {
    $type = makeDateSearchType();

    searchResults($type, ['ranges' => ['arrival' => ['from' => '2026-12-10', 'to' => '2026-12-01']]])
        ->assertRedirect()
        ->assertSessionHasErrors('ranges.arrival.to');
});

it('shows start and end fields for date properties in the search window', function () {
    $type = makeDateSearchType();

    $this->actingAs(User::factory()->create())
        ->get(route('search.index', ['data_type' => $type->id, 'ranges' => ['arrival' => ['from' => '2026-12-05']]]))
        ->assertOk()
        ->assertSee('name="ranges[arrival][from]"', false)
        ->assertSee('name="ranges[arrival][to]"', false)
        ->assertSee('value="2026-12-05"', false);
});

it('suggests stored values that start with the typed letters', function () {
    $type = makeDateSearchType();

    $this->actingAs(User::factory()->create())
        ->getJson(route('search.suggestions', ['data_type' => $type->id, 'property' => 'guest', 'q' => 'J']))
        ->assertOk()
        ->assertExactJson(['suggestions' => ['Jan de Vries', 'Janneke Smit']]);
});

it('limits and treats wildcards literally in suggestions', function () {
    $type = makeDateSearchType();

    $this->actingAs(User::factory()->create())
        ->getJson(route('search.suggestions', ['data_type' => $type->id, 'property' => 'guest', 'q' => '%']))
        ->assertOk()
        ->assertExactJson(['suggestions' => []]);

    foreach (range(1, 15) as $number) {
        $type->objects()->create(['display_name' => "Extra $number", 'data' => ['guest' => "Jo $number"]]);
    }

    $response = $this->getJson(route('search.suggestions', ['data_type' => $type->id, 'property' => 'guest', 'q' => 'Jo']))
        ->assertOk();

    expect($response->json('suggestions'))->toHaveCount(10);
});

it('only suggests values for free-text properties and requires authentication', function () {
    $type = makeDateSearchType();

    $this->getJson(route('search.suggestions', ['data_type' => $type->id, 'property' => 'guest', 'q' => 'J']))->assertUnauthorized();

    $this->actingAs(User::factory()->create())
        ->getJson(route('search.suggestions', ['data_type' => $type->id, 'property' => 'arrival', 'q' => '2']))
        ->assertNotFound();
});

it('does not suggest values of masked properties', function () {
    $type = makeSearchType();

    $this->actingAs(User::factory()->create())
        ->getJson(route('search.suggestions', ['data_type' => $type->id, 'property' => 'full_name', 'q' => 'A']))
        ->assertNotFound();
});

it('lists only the properties marked to show in the results, but all of them on the details page', function () {
    $type = makeSearchType();
    // Long text is not offered as a filter, so its label only shows up where values are listed.
    $type->properties()->where('name', 'notes')->update(['show_in_results' => false]);

    searchResults($type, ['q' => 'Avery'])
        ->assertOk()
        ->assertSee('Full name')
        ->assertDontSee('Customer remarks')
        ->assertDontSee('likes cycling');

    $object = $type->objects()->where('display_name', 'Customer A')->firstOrFail();

    $this->actingAs(User::factory()->create())
        ->get(route('search.show', $object))
        ->assertOk()
        ->assertSee('Customer remarks')
        ->assertSee('likes cycling');
});

it('offers the filters again on the results page, filled in with the current search', function () {
    $type = makeSearchType();

    searchResults($type, ['q' => 'Avery', 'filters' => ['country' => ['Netherlands']], 'include_claimed' => '1'])
        ->assertOk()
        ->assertSee('Refine search')
        ->assertSee('Update results')
        ->assertSee('value="Avery"', false)
        ->assertSee('type="checkbox" value="1" checked', false)
        ->assertSee('name="data_type" value="'.$type->id.'"', false);
});
