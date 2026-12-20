<?php

require_once __DIR__.'/../../.github/scripts/next-version.php';

function mergeOf(string $branch, string $title = 'Some change'): string
{
    return "Merge pull request #1 from jgelon/{$branch}\n\n{$title}";
}

it('bumps the version by the kind of branch that was merged', function (string $branch, string $expected) {
    expect(nextVersion('v1.4.2', [mergeOf($branch)]))->toBe($expected);
})->with([
    'feature' => ['feature/new-thing', '1.5.0'],
    'feat' => ['feat/new-thing', '1.5.0'],
    'fix' => ['fix/broken-thing', '1.4.3'],
    'chore' => ['chore/tidy-up', '1.4.3'],
    'docs' => ['docs/readme', '1.4.3'],
    'unknown prefix' => ['experiment/idea', '1.4.3'],
    'breaking' => ['breaking/new-api', '2.0.0'],
    'major' => ['major/rewrite', '2.0.0'],
]);

it('uses the largest bump of all changes since the tag', function () {
    $messages = [mergeOf('fix/one'), mergeOf('feature/two'), mergeOf('docs/three')];

    expect(nextVersion('v1.4.2', $messages))->toBe('1.5.0');
});

it('treats a direct commit as a patch', function () {
    expect(nextVersion('v1.4.2', ['Fix a typo']))->toBe('1.4.3');
});

it('lets a message overrule the branch name', function (string $marker, ?string $expected) {
    expect(nextVersion('v1.4.2', [mergeOf('fix/small', "Big change {$marker}")]))->toBe($expected);
})->with([
    'major' => ['+semver: major', '2.0.0'],
    'breaking' => ['+semver: breaking', '2.0.0'],
    'minor' => ['+semver: minor', '1.5.0'],
    'none' => ['+semver: none', null],
    'skip' => ['+semver: skip', null],
]);

it('returns nothing when there are no changes since the tag', function () {
    expect(nextVersion('v1.4.2', []))->toBeNull()
        ->and(nextVersion(null, []))->toBeNull();
});

it('starts at 0.1.0 when there is no tag yet', function () {
    expect(nextVersion(null, [mergeOf('feature/first')]))->toBe('0.1.0');
});

it('rejects a tag that is not a version', function () {
    nextVersion('v1.4', [mergeOf('fix/one')]);
})->throws(InvalidArgumentException::class);
