<?php

use App\Models\User;
use Livewire\Volt\Volt;

test('la página de perfil se muestra sin opción de borrar la cuenta', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/perfil')
        ->assertOk()
        ->assertSeeVolt('profile.update-profile-information-form')
        ->assertSeeVolt('profile.update-password-form')
        ->assertDontSeeVolt('profile.delete-user-form');
});

test('se pueden actualizar los datos de la cuenta', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Volt::test('profile.update-profile-information-form')
        ->set('name', 'Nombre Ficticio')
        ->set('email', 'ficticio@example.com')
        ->call('updateProfileInformation')
        ->assertHasNoErrors()
        ->assertNoRedirect();

    $user->refresh();

    expect($user->name)->toBe('Nombre Ficticio')
        ->and($user->email)->toBe('ficticio@example.com')
        ->and($user->email_verified_at)->toBeNull();
});

test('la verificación se mantiene si el correo no cambia', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Volt::test('profile.update-profile-information-form')
        ->set('name', 'Nombre Ficticio')
        ->set('email', $user->email)
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});
