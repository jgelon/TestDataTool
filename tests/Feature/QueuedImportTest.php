<?php

use App\Actions\Imports\ProcessCsvImportChunk;
use App\Jobs\RunCsvImport;
use App\Models\DataObject;
use App\Models\DataObjectImport;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;

function useQueueWorker(bool $enabled = true, string $connection = 'database'): void
{
    config(['import.queue' => $enabled, 'queue.default' => $connection]);
}

function runningImport($user, string $csv)
{
    $import = startImport($user, importType(), $csv);
    mapImport($user, $import, ['display_name', 'property:full_name']);

    return $import->fresh();
}

describe('handing the import to the queue', function () {
    it('queues a job when a worker is switched on, and creates nothing yet', function () {
        useQueueWorker();
        Queue::fake();
        $user = adminUser();
        $import = startImport($user, importType(), "Name,Full name\nA,a\nB,b\n");

        mapImport($user, $import, ['display_name', 'property:full_name'])->assertRedirect(route('dataobjects.import.show', $import));

        Queue::assertPushed(RunCsvImport::class, fn (RunCsvImport $job) => $job->importId === $import->id);
        expect($import->fresh()->queued_at)->not->toBeNull()->and($import->fresh()->isQueued())->toBeTrue()
            ->and(DataObject::count())->toBe(0);

        $this->actingAs($user)->get(route('dataobjects.import.show', $import))->assertOk()->assertSee('The import runs in the background');
    });

    it('stays driven by the browser by default', function () {
        Queue::fake();
        $user = adminUser();
        $import = startImport($user, importType(), "Name,Full name\nA,a\n");

        mapImport($user, $import, ['display_name', 'property:full_name']);

        Queue::assertNothingPushed();
        expect($import->fresh()->queued_at)->toBeNull();
        $this->actingAs($user)->get(route('dataobjects.import.show', $import))->assertDontSee('The import runs in the background');
    });

    it('stays driven by the browser with the sync queue connection', function () {
        useQueueWorker(true, 'sync');
        Queue::fake();
        $user = adminUser();
        $import = startImport($user, importType(), "Name,Full name\nA,a\n");

        mapImport($user, $import, ['display_name', 'property:full_name']);

        Queue::assertNothingPushed();
        expect(RunCsvImport::enabled())->toBeFalse();
    });
});

describe('the job', function () {
    it('imports the whole file and does not queue itself again', function () {
        Queue::fake();
        $user = adminUser();
        $import = runningImport($user, "Name,Full name\nA,a\nB,b\nC,c\nD,d\nE,e\n");

        (new RunCsvImport($import->id))->handle(app(ProcessCsvImportChunk::class));

        expect($import->fresh()->status)->toBe('completed')->and($import->fresh()->created_rows)->toBe(5)->and(DataObject::count())->toBe(5);
        Queue::assertNothingPushed();
        expect(\App\Models\AuditLog::where('event', 'dataobject.imported')->count())->toBe(1);
    });

    it('queues itself again, later, when somebody else is busy with the import', function () {
        Queue::fake();
        $user = adminUser();
        $import = runningImport($user, "Name,Full name\nA,a\nB,b\n");
        $lock = Cache::lock('data-object-import-'.$import->id, 60);
        $lock->get();

        (new RunCsvImport($import->id))->handle(app(ProcessCsvImportChunk::class));

        Queue::assertPushed(RunCsvImport::class, fn (RunCsvImport $job) => $job->importId === $import->id && $job->delay !== null);
        expect($import->fresh()->status)->toBe('running')->and(DataObject::count())->toBe(0);
        $lock->release();
    });

    it('does nothing for an import that is finished or gone', function () {
        Queue::fake();
        $user = adminUser();
        $import = runningImport($user, "Name,Full name\nA,a\n");
        runImport($user, $import);

        (new RunCsvImport($import->id))->handle(app(ProcessCsvImportChunk::class));
        (new RunCsvImport(999999))->handle(app(ProcessCsvImportChunk::class));

        Queue::assertNothingPushed();
        expect(DataObject::count())->toBe(1);
    });

    it('lets the browser take over when the job fails', function () {
        $user = adminUser();
        $import = runningImport($user, "Name,Full name\nA,a\n");
        $import->forceFill(['queued_at' => now()])->save();

        (new RunCsvImport($import->id))->failed(new RuntimeException('worker died'));

        expect($import->fresh()->queued_at)->toBeNull()->and($import->fresh()->isQueued())->toBeFalse();
    });

    it('can still be carried on in the browser while it is queued', function () {
        $user = adminUser();
        $import = runningImport($user, "Name,Full name\nA,a\nB,b\n");
        $import->forceFill(['queued_at' => now()])->save();

        $result = runImport($user, $import);

        expect($result['status'])->toBe('completed')->and(DataObject::count())->toBe(2);
    });
});

describe('following the progress', function () {
    it('gives the progress without handling any rows', function () {
        $user = adminUser();
        $import = runningImport($user, "Name,Full name\nA,a\nB,b\n");

        $this->actingAs($user)->getJson(route('dataobjects.import.progress', $import))
            ->assertOk()->assertJsonPath('status', 'running')->assertJsonPath('total', 2)->assertJsonPath('processed', 0);

        expect(DataObject::count())->toBe(0);
    });

    it('is for the person who started the import', function () {
        $import = runningImport(adminUser(), "Name,Full name\nA,a\n");

        $other = userWithRole('User');
        $other->givePermissionTo('dataobject.create');

        $this->actingAs($other)->getJson(route('dataobjects.import.progress', $import))->assertNotFound();
        // Administrators who manage imports can follow any import.
        $this->actingAs(adminUser())->getJson(route('dataobjects.import.progress', $import))->assertOk();
    });

    it('requires authentication', function () {
        $this->getJson(route('dataobjects.import.progress', 1))->assertUnauthorized();
    });
});
