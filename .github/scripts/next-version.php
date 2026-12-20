<?php

/**
 * Works out the next semantic version from the git history, much like GitVersion does.
 *
 * It takes the highest `vX.Y.Z` tag reachable from HEAD and looks at every change that was merged into
 * the current branch after it (first parent only, so a merged pull request counts once). The size of the
 * bump follows from the branch the pull request came from:
 *
 *   feature/*, feat/*                    minor
 *   fix/*, chore/*, docs/*, anything else  patch
 *   breaking/*, major/*                  major
 *
 * A message can overrule this with `+semver: major`, `+semver: minor`, `+semver: patch` or `+semver: none`.
 * The pull request title ends up in the body of the merge commit, so it can go there.
 *
 * Usage: php .github/scripts/next-version.php
 *
 * Prints the next version without the `v` (for example `1.4.0`), or nothing when there is nothing new to
 * release. Without any tag the first release is 0.1.0. Push a `v1.0.0` tag yourself to start from there.
 * No dependencies, only PHP and git, so it also runs in a job that did not install Composer packages.
 */

const BUMP_NONE = 0;
const BUMP_PATCH = 1;
const BUMP_MINOR = 2;
const BUMP_MAJOR = 3;

/**
 * @param  list<string>  $messages  The full messages (subject and body) of the changes since the latest tag.
 */
function determineBump(array $messages): int
{
    $bump = BUMP_NONE;

    foreach ($messages as $message) {
        $bump = max($bump, bumpForMessage($message));
    }

    return $bump;
}

function bumpForMessage(string $message): int
{
    if (preg_match('/\+semver:\s*(major|breaking|minor|feature|patch|fix|none|skip)\b/i', $message, $match) === 1) {
        return match (strtolower($match[1])) {
            'major', 'breaking' => BUMP_MAJOR,
            'minor', 'feature' => BUMP_MINOR,
            'patch', 'fix' => BUMP_PATCH,
            default => BUMP_NONE,
        };
    }

    // "Merge pull request #12 from owner/feature/some-name" (the part after the owner is the branch name).
    if (preg_match('/^Merge pull request #\d+ from [^\/\s]+\/(\S+)/m', $message, $match) === 1) {
        return bumpForBranch($match[1]);
    }

    return BUMP_PATCH;
}

function bumpForBranch(string $branch): int
{
    return match (strtolower(explode('/', $branch, 2)[0])) {
        'breaking', 'major' => BUMP_MAJOR,
        'feature', 'feat' => BUMP_MINOR,
        default => BUMP_PATCH,
    };
}

/**
 * @param  list<string>  $messages  The full messages of the changes since the latest tag, newest first.
 * @return string|null The next version, or null when nothing needs releasing.
 */
function nextVersion(?string $latestTag, array $messages): ?string
{
    if ($latestTag === null) {
        return $messages === [] ? null : '0.1.0';
    }

    if (preg_match('/^v?(\d+)\.(\d+)\.(\d+)$/', $latestTag, $match) !== 1) {
        throw new InvalidArgumentException("Tag [{$latestTag}] is not a version.");
    }

    [, $major, $minor, $patch] = array_map('intval', $match);

    return match (determineBump($messages)) {
        BUMP_MAJOR => ($major + 1).'.0.0',
        BUMP_MINOR => "{$major}.".($minor + 1).'.0',
        BUMP_PATCH => "{$major}.{$minor}.".($patch + 1),
        default => null,
    };
}

function git(string ...$arguments): string
{
    $command = 'git '.implode(' ', array_map('escapeshellarg', $arguments)).' 2>&1';
    exec($command, $output, $status);

    if ($status !== 0) {
        throw new RuntimeException("{$command} failed: ".implode("\n", $output));
    }

    return implode("\n", $output);
}

function latestVersionTag(): ?string
{
    $tags = array_filter(explode("\n", git('tag', '--merged', 'HEAD', '--list', 'v[0-9]*.[0-9]*.[0-9]*', '--sort=-v:refname')));

    return $tags === [] ? null : reset($tags);
}

/**
 * @return list<string>
 */
function messagesSince(?string $tag): array
{
    $range = $tag === null ? ['HEAD'] : ["{$tag}..HEAD"];
    $log = git('log', '--first-parent', '--format=%B%x1e', ...$range);

    return array_values(array_filter(array_map('trim', explode("\x1e", $log))));
}

// Only run when called as a script, so the functions above can be included in a test.
if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    $tag = latestVersionTag();
    $version = nextVersion($tag, messagesSince($tag));

    if ($version !== null) {
        echo $version.PHP_EOL;
    }
}
