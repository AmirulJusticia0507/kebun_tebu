<?php

use Inertia\Testing\AssertableInertia as Assert;

it('redirects guests from protected pages to login', function () {
    foreach (['/map', '/reports', '/reports/create', '/notifications'] as $path) {
        $this->get($path)->assertRedirect('/login');
    }

    $this->get('/api/blocks/geojson')->assertUnauthorized();
});

it('shows Keycloak as the only browser login provider', function () {
    config([
        'services.keycloak.issuer_url' => 'https://identity.example.test/realms/kebun-tebu',
        'services.keycloak.backchannel_url' => 'http://keycloak:8080/realms/kebun-tebu',
        'services.keycloak.client_id' => 'kebun-tebu',
    ]);

    $this->get('/login')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Login', shouldExist: false)
            ->where('keycloakConfigured', true));
});

it('does not accept local password login', function () {
    $user = makeFieldOfficer();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertMethodNotAllowed();

    $this->assertGuest();
});

it('sends registration to Keycloak and prevents local account registration', function () {
    $this->get('/register')->assertRedirect('/login');

    $this->post('/register', [
        'name' => 'Local User',
        'email' => 'local-user@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertMethodNotAllowed();

    $this->assertDatabaseMissing('users', ['email' => 'local-user@example.com']);
});

it('delegates password recovery to Keycloak', function () {
    $this->get('/forgot-password')->assertRedirect('/login');

    $this->post('/forgot-password', ['email' => 'user@example.com'])
        ->assertMethodNotAllowed();
});

it('does not issue API tokens from a local password', function () {
    $user = makeFieldOfficer();

    $this->postJson('/api/v1/auth/token', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertStatus(410);
});

it('user can logout and session is invalidated', function () {
    $user = makeFieldOfficer();

    $this->actingAs($user)
        ->post('/logout')
        ->assertRedirect('/');

    $this->assertGuest();
    $this->get('/map')->assertRedirect('/login');
});
