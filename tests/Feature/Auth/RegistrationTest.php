<?php

use App\Models\StoreType;
use App\Models\User;
use Database\Seeders\SubscriptionPlanSeeder;
use Database\Seeders\ThemeSeeder;
use Illuminate\Support\Facades\Hash;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register with a six character lowercase password', function (string $uri) {
    $this->seed([ThemeSeeder::class, SubscriptionPlanSeeder::class]);
    $response = $this->post($uri, [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'abcdef',
        'password_confirmation' => 'abcdef',
        'store_name' => 'My test store',
        'slug' => 'my-test-store',
        'store_type_id' => StoreType::where('slug', 'general-store')->value('id'),
    ]);

    $this->assertAuthenticated();
    $response->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));
    $user = User::where('email', 'test@example.com')->firstOrFail();
    expect($user->password)->not->toBe('abcdef');
    expect(Hash::check('abcdef', $user->password))->toBeTrue();
})->with(['/register', '/vendor/register']);

test('vendor registration rejects invalid passwords without creating an account or store', function (array $passwords, string $message) {
    $response = $this->post(route('vendor.register.store'), array_merge([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'store_name' => 'My test store',
        'slug' => 'my-test-store',
        'store_type_id' => StoreType::where('slug', 'general-store')->value('id'),
    ], $passwords));

    $response->assertSessionHasErrors(['password' => $message]);
    $this->assertGuest('web');
    $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    $this->assertDatabaseMissing('stores', ['slug' => 'my-test-store']);
})->with([
    'five characters' => [['password' => 'abcde', 'password_confirmation' => 'abcde'], 'The password field must be at least 6 characters.'],
    'missing password' => [[], 'The password field is required.'],
    'mismatched confirmation' => [['password' => 'abcdef', 'password_confirmation' => 'ghijkl'], 'The password field confirmation does not match.'],
    'over maximum length' => [['password' => str_repeat('a', 256), 'password_confirmation' => str_repeat('a', 256)], 'The password field must not be greater than 255 characters.'],
]);
