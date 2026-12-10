<?php

use App\Models\Project;
use App\Models\User;
use App\Support\Site;
use Livewire\Livewire;

test('projects are hidden from visitors until the admin shows them', function () {
    $project = Project::factory()->create(['title' => 'Lake House', 'show_on_home' => true]);

    $home = $this->withSession(['locale' => 'en'])->get(route('home'))->assertOk();
    $home->assertDontSee('Selected projects')
        ->assertDontSee('Lake House')
        ->assertDontSee('href="'.route('projects.index').'"', false);

    $this->withSession(['locale' => 'en'])->get(route('about'))
        ->assertOk()
        ->assertDontSee('href="'.route('projects.index').'"', false);

    $this->get(route('projects.index'))->assertNotFound();
    $this->get(route('projects.show', $project))->assertNotFound();
});

test('people who manage projects can still open the project pages while they are hidden', function () {
    $project = Project::factory()->create();

    $this->actingAs(User::factory()->editor()->create())
        ->get(route('projects.show', $project))
        ->assertOk();

    $this->actingAs(User::factory()->create())
        ->get(route('projects.index'))
        ->assertNotFound();
});

test('the admin shows projects on the website from the projects page', function () {
    Project::factory()->create(['title' => 'Lake House', 'show_on_home' => true]);
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)->test('pages::manage.projects.index')
        ->assertSet('showOnSite', false)
        ->set('showOnSite', true);

    expect(Site::showsProjects())->toBeTrue();

    $this->withSession(['locale' => 'en'])->get(route('home'))
        ->assertSee('Selected projects')
        ->assertSee('Lake House')
        ->assertSee('href="'.route('projects.index').'"', false);
    $this->get(route('projects.index'))->assertOk();
});

test('only the admin can switch projects on or off', function () {
    $editor = User::factory()->editor()->create();

    Livewire::actingAs($editor)->test('pages::manage.projects.index')
        ->assertDontSee(__('Projects on the website'))
        ->set('showOnSite', true)
        ->assertForbidden();

    expect(Site::showsProjects())->toBeFalse();
});
