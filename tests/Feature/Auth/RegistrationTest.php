<?php

use App\Models\User;

test('there is no public registration page', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', [
        'name' => 'Intrus',
        'email' => 'intrus@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    $this->assertDatabaseMissing('users', ['email' => 'intrus@example.com']);
});

test('the login page does not offer to sign up', function () {
    $this->get(route('login'))->assertDontSee('/register');
});

test('a family account is created from the command line', function () {
    $this->artisan('user:create', ['--name' => 'Papa', '--email' => 'papa@example.com'])
        ->expectsQuestion('Mot de passe', 'un-mot-de-passe-solide')
        ->expectsQuestion('Encore une fois', 'un-mot-de-passe-solide')
        ->assertSuccessful();

    expect(User::sole())->name->toBe('Papa')->email->toBe('papa@example.com');
});

test('the command refuses an account whose passwords do not match', function () {
    $this->artisan('user:create', ['--name' => 'Papa', '--email' => 'papa@example.com'])
        ->expectsQuestion('Mot de passe', 'un-mot-de-passe-solide')
        ->expectsQuestion('Encore une fois', 'autre-chose')
        ->assertFailed();

    $this->assertDatabaseEmpty('users');
});
