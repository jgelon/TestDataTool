<?php

use App\Jobs\RunCsvImport;
use App\Models\AuditLog;
use App\Models\DataObject;
use App\Models\DataObjectImport;
use App\Models\DataType;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    config(['import.chunk_size' => 2]);
});

function ageImport(DataObjectImport $import, int $minutes = 10): void
{
    // A plain query leaves updated_at alone.
    DataObjectImport::query()->whereKey($import->id)->update(['updated_at' => now()->subMinutes($minutes)]);
}

function startedImport(User $user, string $csv = "Name,Full name\nA,a\nB,b\nC,c\n"): DataObjectImport
{
    $type = DataType::query()->where('name', 'person')->first() ?? importType();
    $import = startImport($user, $type, $csv);
    mapImport($user, $import, ['display_name', 'property:full_name']);

    return $import->fresh();
}

function skippedLines(string $content): array
{
    return array_map('str_getcsv', explode("\n", trim(substr($content, str_starts_with($content, "\xEF\xBB\xBF") ? 3 : 0))));
}

describe('how an import is doing', function () {
    it('tells running, stalled, failed, uploaded and completed apart', function () {
        $user = adminUser();
        $running = startedImport($user);
        $stalled = startedImport($user);
        $failed = startedImport($user);
        $done = startedImport($user, "Name,Full name\nA,a\n");
        runImport($user, $done);
        ageImport($stalled);
        $failed->forceFill(['failure' => 'boom'])->save();
        // Last, because a new upload replaces the earlier uploads that were never linked.
        $uploaded = startImport($user, DataType::where('name', 'person')->first(), "Name,Full name\nA,a\n");

        expect($uploaded->fresh()->health())->toBe('uploaded')
            ->and($running->fresh()->health())->toBe('running')
            ->and($stalled->fresh()->health())->toBe('stalled')
            ->and($failed->fresh()->health())->toBe('failed')
            ->and($done->fresh()->health())->toBe('completed')
            ->and(DataObjectImport::needingAttention()->pluck('id')->sort()->values()->all())->toBe([$stalled->id, $failed->id]);
    });

    it('does not count a finished import as stalled, however long ago it ran', function () {
        $user = adminUser();
        $done = startedImport($user, "Name,Full name\nA,a\n");
        runImport($user, $done);
        ageImport($done, 600);

        expect($done->fresh()->needsAttention())->toBeFalse();
    });

    it('remembers why an import stopped, and carries on after a resume', function () {
        $admin = adminUser();
        $import = startedImport($admin, "Name,Full name\nA,a\nB,b\n");
        $contents = Storage::disk('local')->get($import->file_path);
        Storage::disk('local')->delete($import->file_path);

        $this->actingAs($admin)->postJson(route('dataobjects.import.process', $import))->assertStatus(500);
        expect($import->fresh()->failure)->not->toBeNull()->and($import->fresh()->health())->toBe('failed');

        Storage::disk('local')->put($import->file_path, $contents);
        $this->actingAs($admin)->post(route('admin.imports.resume', $import))->assertRedirect(route('dataobjects.import.show', $import));
        expect($import->fresh()->failure)->toBeNull();

        $result = runImport($admin, $import);
        expect($result['status'])->toBe('completed')->and(DataObject::count())->toBe(2);
    });
});

describe('the administration page', function () {
    it('is for people who may read imports', function () {
        $this->get(route('admin.imports.index'))->assertRedirect(route('login'));
        $this->get(route('admin.imports.show', 1))->assertRedirect(route('login'));

        $import = startedImport(adminUser());
        foreach (['User', 'ReadOnly'] as $role) {
            $this->actingAs(userWithRole($role))->get(route('admin.imports.index'))->assertForbidden();
            $this->actingAs(userWithRole($role))->get(route('admin.imports.show', $import))->assertForbidden();
            $this->actingAs(userWithRole($role))->post(route('admin.imports.resume', $import))->assertForbidden();
            $this->actingAs(userWithRole($role))->delete(route('admin.imports.destroy', $import))->assertForbidden();
        }

        $this->actingAs(adminUser())->get(route('admin.imports.index'))->assertOk()->assertSee('Imports');
        $this->actingAs(adminUser())->get(route('admin.imports.show', $import))->assertOk();
    });

    it('separates reading from managing', function () {
        $import = startedImport(adminUser());
        ageImport($import);
        $reader = userWithRole('User');
        $reader->givePermissionTo('admin.import.read');

        $resume = route('admin.imports.resume', $import);
        $this->actingAs($reader)->get(route('admin.imports.index'))->assertOk()->assertDontSee($resume, false);
        $this->actingAs($reader)->get(route('admin.imports.show', $import))->assertOk()->assertDontSee($resume, false);
        $this->actingAs(adminUser())->get(route('admin.imports.show', $import))->assertSee($resume, false);
        $this->actingAs($reader)->post(route('admin.imports.resume', $import))->assertForbidden();
        $this->actingAs($reader)->delete(route('admin.imports.destroy', $import))->assertForbidden();
        $this->actingAs($reader)->post(route('dataobjects.import.process', $import))->assertForbidden();
    });

    it('lists the imports of everybody and filters on those that need attention', function () {
        $owner = adminUser();
        $fresh = startedImport($owner);
        $stalled = startedImport($owner);
        $failed = startedImport($owner);
        DataObjectImport::whereKey($fresh->id)->update(['original_name' => 'fresh-file.csv']);
        DataObjectImport::whereKey($stalled->id)->update(['original_name' => 'stalled-file.csv']);
        DataObjectImport::whereKey($failed->id)->update(['original_name' => 'failed-file.csv', 'failure' => 'boom']);
        ageImport($stalled);

        $admin = adminUser();
        $this->actingAs($admin)->get(route('admin.imports.index'))
            ->assertSee('fresh-file.csv')->assertSee('stalled-file.csv')->assertSee('failed-file.csv')
            ->assertSee('2 imports have failed or stalled');
        $this->actingAs($admin)->get(route('admin.imports.index', ['status' => 'attention']))
            ->assertDontSee('fresh-file.csv')->assertSee('stalled-file.csv')->assertSee('failed-file.csv');
        $this->actingAs($admin)->get(route('admin.imports.index', ['status' => 'bogus']))->assertSessionHasErrors('status');
    });

    it('shows the error and the skipped rows of an import', function () {
        $admin = adminUser();
        $import = startedImport($admin, "Name,Full name\nA,a\nB,\nC,c\n");
        runImport($admin, $import);
        $import->forceFill(['failure' => 'Something broke'])->save();

        $this->actingAs($admin)->get(route('admin.imports.show', $import))
            ->assertOk()->assertSee('Something broke')->assertSee('1 row was skipped')->assertSee('Row 3')
            ->assertSee(route('dataobjects.import.skipped', $import), false);
    });
});

describe('resuming', function () {
    it('lets the administrator carry on in the browser when no worker is switched on', function () {
        Queue::fake();
        $admin = adminUser();
        $owner = adminUser();
        $import = startedImport($owner, "Name,Full name\nA,a\nB,b\nC,c\n");
        ageImport($import);

        $this->actingAs($admin)->post(route('admin.imports.resume', $import))
            ->assertRedirect(route('dataobjects.import.show', $import))->assertSessionHas('status');

        Queue::assertNothingPushed();
        expect($import->fresh()->health())->toBe('running');
        $this->actingAs($admin)->get(route('dataobjects.import.show', $import))->assertOk()->assertDontSee('Imported the wrong file?');

        $result = runImport($admin, $import);

        expect($result['status'])->toBe('completed')
            ->and(DataObject::pluck('created_by')->unique()->all())->toBe([$owner->id]);
        $line = AuditLog::where('event', 'dataobject.import_resumed')->firstOrFail();
        expect($line->user_id)->toBe($admin->id)->and($line->properties)->toMatchArray(['mode' => 'browser', 'imported_by' => $owner->email]);
    });

    it('hands the import to the queue again when a worker is switched on', function () {
        useQueueWorker();
        Queue::fake();
        $admin = adminUser();
        $import = startedImport($admin);
        $import->forceFill(['failure' => 'worker died'])->save();

        $this->actingAs($admin)->post(route('admin.imports.resume', $import))->assertRedirect(route('admin.imports.show', $import));

        Queue::assertPushed(RunCsvImport::class, fn (RunCsvImport $job) => $job->importId === $import->id);
        expect($import->fresh()->failure)->toBeNull()->and($import->fresh()->isQueued())->toBeTrue()
            ->and(AuditLog::where('event', 'dataobject.import_resumed')->first()->properties['mode'])->toBe('queued');
    });

    it('does not resume what cannot be resumed', function () {
        $admin = adminUser();
        $done = startedImport($admin, "Name,Full name\nA,a\n");
        runImport($admin, $done);
        $lost = startedImport($admin);
        Storage::disk('local')->delete($lost->file_path);
        ageImport($lost);
        $uploaded = startImport($admin, DataType::where('name', 'person')->first(), "Name,Full name\nA,a\n");

        foreach ([$done, $lost, $uploaded] as $import) {
            $this->actingAs($admin)->post(route('admin.imports.resume', $import))->assertSessionHas('error');
        }

        expect(AuditLog::where('event', 'dataobject.import_resumed')->count())->toBe(0);
    });
});

describe('removing', function () {
    it('removes a stalled import with its files, and keeps the objects', function () {
        $admin = adminUser();
        $import = startedImport($admin, "Name,Full name\nA,a\nB,\nC,c\n");
        $this->actingAs($admin)->postJson(route('dataobjects.import.process', $import));
        $import = $import->fresh();
        expect($import->failed_file_path)->not->toBeNull();
        $files = [$import->file_path, $import->failed_file_path];
        ageImport($import);

        $this->actingAs($admin)->delete(route('admin.imports.destroy', $import))->assertRedirect(route('admin.imports.index'));

        expect(DataObjectImport::find($import->id))->toBeNull()->and(DataObject::count())->toBe(1)
            ->and(DataObject::first()->data_object_import_id)->toBeNull();
        foreach ($files as $file) {
            Storage::disk('local')->assertMissing($file);
        }
        expect(AuditLog::where('event', 'dataobject.import_discarded')->count())->toBe(1);
    });

    it('leaves an import that is making progress alone', function () {
        $admin = adminUser();
        $import = startedImport($admin);

        $this->actingAs($admin)->delete(route('admin.imports.destroy', $import))->assertSessionHas('error');

        expect(DataObjectImport::find($import->id))->not->toBeNull();
    });
});

describe('the skipped rows', function () {
    function importWithSkippedRows(User $owner)
    {
        $import = startedImport($owner, "Name,Full name\nA,a\nB,\nC,c\nD,\nE,\nF,f\n");
        runImport($owner, $import);

        return $import->fresh();
    }

    it('are kept in a file with the reason, over all steps of the import', function () {
        $owner = adminUser();
        $import = importWithSkippedRows($owner);

        $response = $this->actingAs($owner)->get(route('dataobjects.import.skipped', $import))
            ->assertOk()->assertDownload('people-skipped.csv');
        $content = $response->streamedContent();
        $lines = skippedLines($content);

        expect($content)->toStartWith("\xEF\xBB\xBF")
            ->and($lines[0])->toBe(['Name', 'Full name', 'Import error'])
            ->and(array_column($lines, 0))->toBe(['Name', 'B', 'D', 'E'])
            ->and($lines[1][2])->toContain('required')
            ->and($import->failed_rows)->toBe(3);
    });

    it('get generic column names when the file has no header row', function () {
        $owner = adminUser();
        $import = startImport($owner, importType(), "A,\nB,b\n", header: false);
        mapImport($owner, $import, ['display_name', 'property:full_name']);
        runImport($owner, $import);

        $lines = skippedLines($this->actingAs($owner)->get(route('dataobjects.import.skipped', $import))->streamedContent());

        expect($lines[0])->toBe(['Column 1', 'Column 2', 'Import error'])->and($lines[1][0])->toBe('A');
    });

    it('can be downloaded by the person who imported and by administrators, not by others', function () {
        $owner = userWithRole('User');
        $owner->givePermissionTo('dataobject.create');
        $import = importWithSkippedRows($owner);

        $this->actingAs($owner)->get(route('dataobjects.import.skipped', $import))->assertOk();
        $this->actingAs(adminUser())->get(route('dataobjects.import.skipped', $import))->assertOk();
        $this->actingAs(userWithRole('ReadOnly'))->get(route('dataobjects.import.skipped', $import))->assertNotFound();
    });

    it('requires authentication', function () {
        $this->get(route('dataobjects.import.skipped', 1))->assertRedirect(route('login'));
    });

    it('are offered on the import page only when there are some', function () {
        $owner = adminUser();
        $clean = startedImport($owner, "Name,Full name\nA,a\n");
        runImport($owner, $clean);
        $dirty = importWithSkippedRows($owner);

        $this->actingAs($owner)->get(route('dataobjects.import.show', $dirty))->assertSee('Download the skipped rows');
        $this->actingAs($owner)->get(route('dataobjects.import.show', $clean))->assertDontSee('Download the skipped rows');
        $this->actingAs($owner)->get(route('dataobjects.import.skipped', $clean))->assertNotFound();
    });
});

describe('for the person who imports', function () {
    it('lists the recent imports on the first step', function () {
        $user = adminUser();
        $import = startedImport($user);
        DataObjectImport::whereKey($import->id)->update(['original_name' => 'recent-file.csv']);

        $this->actingAs($user)->get(route('dataobjects.import.create'))->assertSee('Your recent imports')->assertSee('recent-file.csv');
        $this->actingAs(adminUser())->get(route('dataobjects.import.create'))->assertDontSee('recent-file.csv');
    });

    it('sends an administrator who looks at somebody else\'s upload to the administration page', function () {
        $import = startImport(adminUser(), importType(), "Name,Full name\nA,a\n");

        $this->actingAs(adminUser())->get(route('dataobjects.import.show', $import))->assertRedirect(route('admin.imports.show', $import));
    });
});
