<?php

use App\Models\User;

beforeEach(fn () => config(['chareharch.private' => true]));

test('visitors only get the sign-in pages while the site is private', function () {
    foreach (['home', 'about', 'contact', 'projects.index', 'competitions.index', 'register'] as $page) {
        $this->get(route($page))->assertRedirect(route('login'));
    }

    $this->post(route('register.store'), [
        'name' => 'Someone',
        'email' => 'someone@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('login'));
    $this->assertDatabaseMissing('users', ['email' => 'someone@example.com']);

    $this->get(route('login'))->assertOk()->assertDontSee(route('register'));
    $this->get(route('password.request'))->assertOk();
    $this->get('/up')->assertOk();
});

test('the admin signs in, lands where they were going and sees the whole site', function () {
    $admin = User::factory()->admin()->create();

    $this->get(route('about'))->assertRedirect(route('login'));
    $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirect(route('about'));

    $this->get(route('home'))->assertOk();
    $this->get(route('about'))->assertOk();
    $this->get(route('dashboard'))->assertOk();
});

test('anyone else who signs in is signed out again', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $this->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', __('Only the site admin can sign in for now.'));
    $this->assertGuest();
});

test('the site is open to everyone when it is not private', function () {
    config(['chareharch.private' => false]);

    $this->get(route('home'))->assertOk();
    $this->get(route('login'))->assertOk()->assertSee(route('register'));
});
