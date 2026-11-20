<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('updates only the intended user password', function () {
    $user = User::factory()->create(['email' => 'izahar@codeinnovers.com']);
    $otherUser = User::factory()->create();

    $this->artisan('user:update-password')
        ->expectsQuestion('New password (at least 8 characters)', 'new-test-password')
        ->expectsQuestion('Confirm new password', 'new-test-password')
        ->assertSuccessful();

    expect(Hash::check('new-test-password', $user->fresh()->password))->toBeTrue()
        ->and($otherUser->fresh()->password)->toBe($otherUser->password);
});

it('keeps the current password when confirmation differs', function () {
    $user = User::factory()->create(['email' => 'izahar@codeinnovers.com']);

    $this->artisan('user:update-password')
        ->expectsQuestion('New password (at least 8 characters)', 'new-test-password')
        ->expectsQuestion('Confirm new password', 'different-password')
        ->assertFailed();

    expect($user->fresh()->password)->toBe($user->password);
});
