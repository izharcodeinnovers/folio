<?php

use App\Models\Plan;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->withoutVite());

it('serves configured active monthly and yearly prices to guests', function (string $routeName) {
    $monthly = Plan::factory()->create(['interval' => 'month', 'amount_minor' => 2900]);
    $yearly = Plan::factory()->create(['interval' => 'year', 'amount_minor' => 24900]);
    Plan::factory()->create(['active' => false]);

    $this->get(route($routeName))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component($routeName === 'home' ? 'Public/Home' : 'Public/Plans')
        ->has('plans', 2)
        ->where('plans.0.id', $monthly->id)
        ->where('plans.0.interval', 'month')
        ->where('plans.0.amount_minor', 2900)
        ->where('plans.1.id', $yearly->id)
        ->where('plans.1.interval', 'year')
        ->where('plans.1.amount_minor', 24900));
})->with(['plans', 'pricing', 'home']);

it('allows the plans page to render without configured plans', function () {
    $this->get(route('plans'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Public/Plans')->has('plans', 0)->missing('stores')->missing('pages'));
});
