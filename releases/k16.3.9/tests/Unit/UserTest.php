<?php

use App\Models\Literature;
use App\Models\Role;
use App\Models\Tag;
use App\Models\User;

uses(Tests\TestCase::class);

test('account eligibility depends on activation and the failed login limit', function (
    ?int $active,
    ?int $failures,
    bool $isActive,
    bool $isLocked,
    bool $canAuthenticate,
) {
    $user = new User(['is_active' => $active, 'login_failed' => $failures]);

    expect($user->isActiveAccount())->toBe($isActive)
        ->and($user->isLoginLocked())->toBe($isLocked)
        ->and($user->canAuthenticate())->toBe($canAuthenticate);
})->with([
    'active below the limit' => [1, 4, true, false, true],
    'active at the limit' => [1, 5, true, true, false],
    'active above the limit' => [1, 6, true, true, false],
    'unset failure count' => [1, null, true, false, true],
    'inactive' => [0, 0, false, false, false],
    'unset activation' => [null, 0, false, false, false],
]);

test('tag use and literature access depend on the role and shared tags', function (
    string $roleName,
    array $userTagIds,
    array $literatureTagIds,
    bool $usesTags,
    bool $hasTag,
    bool $canAccess,
) {
    $user = new User;
    $user->setRelation('roles', collect([new Role(['name' => $roleName])]));
    $literature = new Literature;

    foreach ([[$user, $userTagIds], [$literature, $literatureTagIds]] as [$model, $tagIds]) {
        $model->setRelation('tags', collect($tagIds)->map(
            fn (int $id): Tag => (new Tag)->forceFill(['id' => $id]),
        ));
    }

    expect($user->usesTags())->toBe($usesTags)
        ->and($user->hasTag(2))->toBe($hasTag)
        ->and($user->hasTag())->toBeFalse()
        ->and($user->sharesTagsWithLiterature($literature))->toBe($canAccess);
})->with([
    'administrator without tags' => ['Administrator', [], [], false, false, true],
    'moderator with one shared tag' => ['Moderator', [1, 2], [2, 3], true, true, true],
    'moderator with different tags' => ['Moderator', [2], [1], true, true, false],
    'moderator without tags' => ['Moderator', [], [2], true, false, false],
    'untagged literature' => ['Moderator', [2], [], true, true, false],
    'developer with a shared tag' => ['Developer', [2], [2], false, false, true],
    'developer without tags' => ['Developer', [], [2], false, false, true],
    'ordinary user with a shared tag' => ['User', [2], [2], false, false, false],
]);
