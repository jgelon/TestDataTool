<?php

use App\Actions\Tokens\CreatePersonalAccessToken;
use App\Enums\ControlType;
use App\Enums\StorageType;
use App\Enums\TokenScope;
use App\Models\AuditLog;
use App\Models\DataObject;
use App\Models\DataObjectImport;
use App\Models\DataType;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function importType(): DataType
{
    $type = DataType::query()->create(['name' => 'person', 'display_name' => 'Person']);

    $type->properties()->createMany([
        ['name' => 'full_name', 'display_name' => 'Full name', 'storage_type' => StorageType::STRING, 'control_type' => ControlType::TEXTBOX, 'required' => true],
        ['name' => 'age', 'display_name' => 'Age', 'storage_type' => StorageType::INTEGER, 'control_type' => ControlType::NUMBER],
        ['name' => 'active', 'display_name' => 'Is active', 'storage_type' => StorageType::BOOLEAN, 'control_type' => ControlType::CHECKBOX],
        ['name' => 'country', 'display_name' => 'Country', 'storage_type' => StorageType::STRING, 'control_type' => ControlType::DROPDOWN, 'options' => ['Netherlands', 'Belgium']],
    ]);

    return $type;
}

function csvUpload(string $contents, string $name = 'people.csv'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $contents);
}

function startImport(User $user, DataType $type, string $csv, bool $header = true): DataObjectImport
{
    test()->actingAs($user)->post(route('dataobjects.import.store'), [
        'data_type_id' => $type->id,
        'file' => csvUpload($csv),
        'has_header' => $header ? '1' : '0',
    ])->assertSessionHasNoErrors();

    return DataObjectImport::query()->latest('id')->firstOrFail();
}

/** Maps by position: ['display_name', 'property:age', ''] */
function mapImport(User $user, DataObjectImport $import, array $mapping)
{
    return test()->actingAs($user)->post(route('dataobjects.import.mapping.save', $import), ['mapping' => $mapping]);
}

function runImport(User $user, DataObjectImport $import): array
{
    $progress = [];

    for ($step = 0; $step < 100; $step++) {
        $progress = test()->actingAs($user)->postJson(route('dataobjects.import.process', $import))->assertOk()->json();

        if ($progress['status'] === 'completed') {
            break;
        }
    }

    return $progress;
}

beforeEach(function () {
    Storage::fake('local');
    config(['import.chunk_size' => 2]);
});

describe('access', function () {
    it('is only for people who may create objects', function () {
        $type = importType();

        $this->get(route('dataobjects.import.create'))->assertRedirect(route('login'));
        $this->actingAs(userWithRole('ReadOnly'))->get(route('dataobjects.import.create'))->assertForbidden();
        $this->actingAs(userWithRole('ReadOnly'))->post(route('dataobjects.import.store'), [
            'data_type_id' => $type->id, 'file' => csvUpload("name\nA\n"),
        ])->assertForbidden();
        $this->actingAs(adminUser())->get(route('dataobjects.import.create'))->assertOk()->assertSee('Person');
    });

    it('offers the import next to creating an object, within a type too', function () {
        $type = importType();

        $this->actingAs(adminUser())->get(route('dataobjects.index'))
            ->assertSee(route('dataobjects.import.create', ['data_type' => $type->id]), false);
        $this->actingAs(adminUser())->get(route('dataobjects.list', ['data_type' => $type->id]))
            ->assertSee(route('dataobjects.import.create', ['data_type' => $type->id]), false);
        $this->actingAs(userWithRole('ReadOnly'))->get(route('dataobjects.index'))
            ->assertDontSee(route('dataobjects.import.create'), false);
    });

    it('preselects the data type', function () {
        $type = importType();

        $this->actingAs(adminUser())->get(route('dataobjects.import.create', ['data_type' => $type->id]))
            ->assertSee('value="'.$type->id.'" selected', false);
    });

    it('keeps an import to the person who started it', function () {
        $type = importType();
        $import = startImport(adminUser(), $type, "name\nA\n");

        $this->actingAs(adminUser())->get(route('dataobjects.import.mapping', $import))->assertNotFound();
        $this->actingAs(adminUser())->post(route('dataobjects.import.process', $import))->assertNotFound();
    });
});

describe('uploading', function () {
    it('reads the columns, the examples and the number of rows', function () {
        $type = importType();
        $user = adminUser();

        $import = startImport($user, $type, "Name,Age\nAvery,30\nBo,25\n\n,\nCy,41\n");

        expect($import->headers)->toBe(['Name', 'Age'])
            ->and($import->total_rows)->toBe(3)
            ->and($import->column_count)->toBe(2)
            ->and($import->delimiter)->toBe(',')
            ->and($import->preview[0])->toBe(['Avery', '30'])
            ->and($import->status)->toBe('uploaded');
        Storage::disk('local')->assertExists($import->file_path);
    });

    it('detects a semicolon, as Excel writes it', function () {
        $import = startImport(adminUser(), importType(), "Name;Age\nAvery;30\n");

        expect($import->delimiter)->toBe(';')->and($import->headers)->toBe(['Name', 'Age']);
    });

    it('counts the first row as data without a header row', function () {
        $import = startImport(adminUser(), importType(), "Avery,30\nBo,25\n", header: false);

        expect($import->total_rows)->toBe(2)->and($import->headers)->toBeNull();
    });

    it('reads files saved as Windows-1252 and files with a byte order mark', function () {
        $user = adminUser();
        $type = importType();

        $import = startImport($user, $type, "\xEF\xBB\xBFName,Full name\nZo\xEB,Zo\xEB\n");
        expect($import->headers)->toBe(['Name', 'Full name']);

        mapImport($user, $import, ['display_name', 'property:full_name'])->assertRedirect(route('dataobjects.import.show', $import));
        runImport($user, $import);
        expect(DataObject::first()->display_name)->toBe('Zoë');
    });

    it('refuses an empty file, a file with only a header and a file with too many rows', function () {
        $type = importType();
        $user = adminUser();

        $this->actingAs($user)->post(route('dataobjects.import.store'), ['data_type_id' => $type->id, 'file' => csvUpload(''), 'has_header' => '1'])
            ->assertSessionHasErrors('file');
        $this->actingAs($user)->post(route('dataobjects.import.store'), ['data_type_id' => $type->id, 'file' => csvUpload("Name,Age\n"), 'has_header' => '1'])
            ->assertSessionHasErrors('file');

        config(['import.max_rows' => 2]);
        $this->actingAs($user)->post(route('dataobjects.import.store'), ['data_type_id' => $type->id, 'file' => csvUpload("Name\nA\nB\nC\n"), 'has_header' => '1'])
            ->assertSessionHasErrors('file');

        expect(DataObjectImport::count())->toBe(0)->and(Storage::disk('local')->allFiles('imports'))->toBe([]);
    });

    it('needs a known data type and a file', function () {
        $this->actingAs(adminUser())->post(route('dataobjects.import.store'), [])->assertSessionHasErrors(['data_type_id', 'file']);
    });
});

describe('linking the columns', function () {
    it('suggests properties from the column names', function () {
        $type = importType();
        $user = adminUser();
        $import = startImport($user, $type, "Name,Age,Is active,Remarks\nAvery,30,yes,x\n");

        $response = $this->actingAs($user)->get(route('dataobjects.import.mapping', $import))->assertOk();

        $response->assertSee('Column 1')->assertSee('Remarks')->assertSee('Avery');
        $response->assertSee('<option value="display_name" selected>', false)
            ->assertSee('<option value="property:age" selected>', false)
            ->assertSee('<option value="property:active" selected>', false);
    });

    it('needs the object name, and every required property, and no property twice', function () {
        $type = importType();
        $user = adminUser();
        $import = startImport($user, $type, "A,B,C\nx,1,2\n");

        mapImport($user, $import, ['property:full_name', 'property:age', ''])->assertSessionHasErrors('mapping');
        mapImport($user, $import, ['display_name', 'property:age', ''])->assertSessionHasErrors('mapping');
        mapImport($user, $import, ['display_name', 'property:full_name', 'property:full_name'])->assertSessionHasErrors('mapping');
        mapImport($user, $import, ['display_name', 'display_name', 'property:full_name'])->assertSessionHasErrors('mapping');
        mapImport($user, $import, ['display_name', 'property:nonsense', 'property:full_name'])->assertSessionHasErrors('mapping.1');

        expect($import->fresh()->status)->toBe('uploaded');
    });

    it('starts the import with a complete mapping', function () {
        $type = importType();
        $user = adminUser();
        $import = startImport($user, $type, "A,B,C\nx,1,2\n");

        mapImport($user, $import, ['display_name', 'property:full_name', ''])->assertRedirect(route('dataobjects.import.show', $import));

        expect($import->fresh()->status)->toBe('running')->and($import->fresh()->mapping)->toBe(['display_name', 'property:full_name', '']);
    });

    it('sends you back to the right step', function () {
        $type = importType();
        $user = adminUser();
        $import = startImport($user, $type, "A,B\nx,y\n");

        $this->actingAs($user)->get(route('dataobjects.import.show', $import))->assertRedirect(route('dataobjects.import.mapping', $import));

        mapImport($user, $import, ['display_name', 'property:full_name']);
        $this->actingAs($user)->get(route('dataobjects.import.mapping', $import))->assertRedirect(route('dataobjects.import.show', $import));
        $this->actingAs($user)->post(route('dataobjects.import.process', startImport($user, $type, "A\nx\n")))->assertNotFound();
    });
});

describe('running the import', function () {
    it('creates the objects step by step and shows the progress', function () {
        $type = importType();
        $user = adminUser();
        $import = startImport($user, $type, "Name,Full name,Age,Is active,Country\nOne,Avery Jansen,30,yes,Netherlands\nTwo,Bo Peters,25,nee,Belgium\nThree,Cy Smit,41,1,\nFour,Di Bos,,,\nFive,Ed Vos,50,ja,Netherlands\n");
        mapImport($user, $import, ['display_name', 'property:full_name', 'property:age', 'property:active', 'property:country']);

        $first = $this->actingAs($user)->postJson(route('dataobjects.import.process', $import))->assertOk()->json();

        expect($first)->toMatchArray(['status' => 'running', 'total' => 5, 'processed' => 2, 'created' => 2, 'failed' => 0, 'percentage' => 40]);
        expect(DataObject::count())->toBe(2);

        $last = runImport($user, $import);

        expect($last)->toMatchArray(['status' => 'completed', 'processed' => 5, 'created' => 5, 'failed' => 0, 'percentage' => 100])
            ->and(DataObject::count())->toBe(5);

        $one = DataObject::where('display_name', 'One')->firstOrFail();
        expect($one->data)->toEqual(['full_name' => 'Avery Jansen', 'age' => '30', 'active' => true, 'country' => 'Netherlands'])
            ->and($one->created_by)->toBe($user->id)
            ->and($one->data_type_id)->toBe($type->id)
            ->and(DataObject::where('display_name', 'Two')->first()->data['active'])->toBeFalse()
            ->and(DataObject::where('display_name', 'Four')->first()->data['age'])->toBeNull();
    });

    it('skips rows that are not valid and says which and why', function () {
        $type = importType();
        $user = adminUser();
        $import = startImport($user, $type, "Name,Full name,Age,Country\nGood,Avery,30,Belgium\nNoName,,31,Belgium\nBadAge,Bo,old,Belgium\nBadCountry,Cy,5,Mars\n,Di,5,Belgium\nGood2,Ed,9,Belgium\n");
        mapImport($user, $import, ['display_name', 'property:full_name', 'property:age', 'property:country']);

        $result = runImport($user, $import);

        expect($result)->toMatchArray(['status' => 'completed', 'total' => 6, 'created' => 2, 'failed' => 4]);
        expect(DataObject::pluck('display_name')->all())->toBe(['Good', 'Good2']);

        $errors = $import->fresh()->errors;
        // Rows are numbered as in the file, the header row being row 1.
        expect(collect($errors)->pluck('row')->all())->toBe([3, 4, 5, 6]);
    });

    it('keeps text that looks like a yes or no word in text properties', function () {
        $type = importType();
        $user = adminUser();
        $import = startImport($user, $type, "Name,Full name\nOne,N\nTwo,Yes\n");
        mapImport($user, $import, ['display_name', 'property:full_name']);

        runImport($user, $import);

        expect(DataObject::where('display_name', 'One')->first()->data['full_name'])->toBe('N')
            ->and(DataObject::where('display_name', 'Two')->first()->data['full_name'])->toBe('Yes');
    });

    it('reads quoted fields with separators and line breaks', function () {
        $type = importType();
        $user = adminUser();
        $import = startImport($user, $type, "Name,Full name\n\"Smith, Anna\",\"Anna\nSmith\"\nPlain,Bo\n");
        mapImport($user, $import, ['display_name', 'property:full_name']);

        runImport($user, $import);

        expect(DataObject::where('display_name', 'Smith, Anna')->first()->data['full_name'])->toBe("Anna\nSmith")
            ->and(DataObject::count())->toBe(2);
    });

    it('works without a header row', function () {
        $type = importType();
        $user = adminUser();
        $import = startImport($user, $type, "Avery,Avery Jansen\nBo,Bo Peters\n", header: false);
        mapImport($user, $import, ['display_name', 'property:full_name']);

        runImport($user, $import);

        expect(DataObject::pluck('display_name')->all())->toBe(['Avery', 'Bo']);
    });

    it('can be left and carried on later', function () {
        $type = importType();
        $user = adminUser();
        $import = startImport($user, $type, "Name,Full name\nA,a\nB,b\nC,c\nD,d\nE,e\n");
        mapImport($user, $import, ['display_name', 'property:full_name']);

        $this->actingAs($user)->postJson(route('dataobjects.import.process', $import));
        expect(DataObject::count())->toBe(2);

        $this->actingAs($user)->get(route('dataobjects.import.show', $import))->assertOk()->assertSee('Importing');

        runImport($user, $import);
        expect(DataObject::count())->toBe(5);
    });

    it('does nothing when the import is already finished', function () {
        $type = importType();
        $user = adminUser();
        $import = startImport($user, $type, "Name,Full name\nA,a\n");
        mapImport($user, $import, ['display_name', 'property:full_name']);
        runImport($user, $import);

        $this->actingAs($user)->postJson(route('dataobjects.import.process', $import))->assertOk()->assertJsonPath('status', 'completed');

        expect(DataObject::count())->toBe(1);
    });

    it('removes the file when done and shows the result', function () {
        $type = importType();
        $user = adminUser();
        $import = startImport($user, $type, "Name,Full name\nA,a\n,b\n");
        $path = $import->file_path;
        mapImport($user, $import, ['display_name', 'property:full_name']);
        runImport($user, $import);

        Storage::disk('local')->assertMissing($path);
        expect($import->fresh()->file_path)->toBeNull();

        $this->actingAs($user)->get(route('dataobjects.import.show', $import))
            ->assertOk()->assertSee('The import is finished')->assertSee('Rows that were skipped')->assertSee('Row 3');
    });

    it('records one audit line for the whole import instead of one per object', function () {
        $type = importType();
        $user = adminUser();
        $import = startImport($user, $type, "Name,Full name\nA,a\nB,b\n,c\n");
        mapImport($user, $import, ['display_name', 'property:full_name']);
        runImport($user, $import);

        expect(AuditLog::where('event', 'dataobject.created')->count())->toBe(0);

        $line = AuditLog::where('event', 'dataobject.imported')->firstOrFail();
        expect($line->user_id)->toBe($user->id)->and($line->properties)->toMatchArray(['created' => 2, 'failed' => 1]);
    });

    it('still records a line for an object created the normal way', function () {
        $type = importType();
        $this->actingAs(adminUser());

        $type->objects()->create(['display_name' => 'Manual', 'data' => []]);

        expect(AuditLog::where('event', 'dataobject.created')->count())->toBe(1);
    });
});

describe('the API', function () {
    function importApi(User $user, array $payload, TokenScope $scope = TokenScope::Write)
    {
        app('auth')->forgetGuards();
        $token = app(CreatePersonalAccessToken::class)->handle($user, 'Import', $scope, now()->addDay())->plainText;
        app('auth')->forgetGuards();

        return test()->withToken($token)->postJson('/api/v1/dataobjects/import', $payload);
    }

    it('creates the objects of a JSON array', function () {
        $type = importType();
        $user = adminUser();

        $response = importApi($user, ['data_type_id' => $type->id, 'objects' => [
            ['display_name' => 'Avery', 'data' => ['full_name' => 'Avery Jansen', 'age' => 30, 'active' => true]],
            ['display_name' => 'Bo', 'data' => ['full_name' => 'Bo Peters', 'country' => 'Belgium']],
        ]])->assertOk();

        $response->assertJsonPath('data.total', 2)->assertJsonPath('data.created', 2)->assertJsonPath('data.failed', 0)
            ->assertJsonPath('data.results.0.status', 'created')->assertJsonPath('data.results.1.index', 1);

        expect(DataObject::pluck('display_name')->all())->toBe(['Avery', 'Bo'])
            ->and(DataObject::first()->created_by)->toBe($user->id)
            ->and(DataObject::first()->data['age'])->toBe(30);
        expect(AuditLog::where('event', 'dataobject.created')->count())->toBe(0);
        expect(AuditLog::where('event', 'dataobject.imported')->firstOrFail()->properties)->toMatchArray(['created' => 2, 'failed' => 0, 'via' => 'api']);
    });

    it('reports the objects that are not valid by position and creates the rest', function () {
        $type = importType();

        $response = importApi(adminUser(), ['data_type_id' => $type->id, 'objects' => [
            ['display_name' => 'Good', 'data' => ['full_name' => 'A']],
            ['display_name' => 'Bad', 'data' => ['full_name' => 'B', 'country' => 'Mars']],
            ['data' => ['full_name' => 'C']],
            ['display_name' => 'NoRequired', 'data' => []],
        ]])->assertOk();

        $response->assertJsonPath('data.created', 1)->assertJsonPath('data.failed', 3)
            ->assertJsonPath('data.results.1.status', 'failed')->assertJsonPath('data.results.3.index', 3);
        expect($response->json('data.results.1.errors'))->not->toBeEmpty();
        expect(DataObject::pluck('display_name')->all())->toBe(['Good']);
    });

    it('limits the size of one request and needs a data type and objects', function () {
        $type = importType();
        config(['import.api_max_objects' => 2]);

        importApi(adminUser(), ['data_type_id' => $type->id, 'objects' => [['display_name' => 'a'], ['display_name' => 'b'], ['display_name' => 'c']]])
            ->assertUnprocessable()->assertJsonValidationErrors('objects');
        importApi(adminUser(), ['objects' => [['display_name' => 'a']]])->assertUnprocessable()->assertJsonValidationErrors('data_type_id');
        importApi(adminUser(), ['data_type_id' => $type->id, 'objects' => []])->assertUnprocessable()->assertJsonValidationErrors('objects');
        importApi(adminUser(), ['data_type_id' => $type->id, 'objects' => ['text']])->assertUnprocessable();
    });

    it('needs permission to create objects and a token that may write', function () {
        $type = importType();
        $payload = ['data_type_id' => $type->id, 'objects' => [['display_name' => 'a', 'data' => ['full_name' => 'x']]]];

        importApi(userWithRole('ReadOnly'), $payload)->assertForbidden();
        importApi(adminUser(), $payload, TokenScope::Read)->assertForbidden();

        expect(DataObject::count())->toBe(0);
    });
});
