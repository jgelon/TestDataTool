<?php

it('decides which users may update which user', function (string $actorRole, string $targetRole, bool $allowed) {
    $actor = userWithRole($actorRole);
    $target = userWithRole($targetRole);

    expect($actor->can('update', $target))->toBe($allowed);
})->with([
    'admin updates a user' => ['Admin', 'User', true],
    'admin updates another admin' => ['Admin', 'Admin', true],
    'admin updates a super-admin' => ['Admin', 'Super-Admin', false],
    'super-admin updates a super-admin' => ['Super-Admin', 'Super-Admin', true],
    'user updates a user' => ['User', 'User', false],
    'read-only updates a user' => ['ReadOnly', 'User', false],
]);

it('decides which users may delete which user', function (string $actorRole, string $targetRole, bool $allowed) {
    $actor = userWithRole($actorRole);
    $target = userWithRole($targetRole);

    expect($actor->can('delete', $target))->toBe($allowed);
})->with([
    'admin deletes a user' => ['Admin', 'User', true],
    'admin deletes a super-admin' => ['Admin', 'Super-Admin', false],
    'super-admin deletes a super-admin' => ['Super-Admin', 'Super-Admin', true],
    'user deletes a user' => ['User', 'User', false],
]);

it('never lets a user delete their own account', function (string $role) {
    $user = userWithRole($role);

    expect($user->can('delete', $user))->toBeFalse();
})->with(['Super-Admin', 'Admin']);

it('lets a user with permission update their own account', function () {
    $admin = adminUser();

    expect($admin->can('update', $admin))->toBeTrue();
});

it('does not let anybody edit an account that an identity provider manages', function () {
    config(['auth.user_source' => 'oidc']);
    $superAdmin = userWithRole('Super-Admin');
    $target = userWithRole('User');

    expect($superAdmin->can('update', $target))->toBeFalse()
        ->and($superAdmin->can('delete', $target))->toBeTrue();
});
