<?php

use App\Models\NaijaKitchenUser;
use App\Services\NaijaKitchen\GoogleIdTokenVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;

if (getenv('DB_CONNECTION') !== 'sqlite' || getenv('DB_DATABASE') !== ':memory:') {
    throw new RuntimeException('Naija Kitchen tests require sqlite :memory: before Laravel boots.');
}

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.naija_kitchen.google_client_ids' => ['web-client.apps.googleusercontent.com'],
        'services.naija_kitchen.publisher' => 'Ashlab Tech',
        'services.naija_kitchen.support_email' => 'help@example.com',
    ]);
});

/**
 * Google confirms this sign-in as the given person, or as no one.
 */
function googleSays(?array $profile): void
{
    test()->mock(GoogleIdTokenVerifier::class)->shouldReceive('verify')->andReturn($profile);
}

it('shows the privacy policy, terms and deletion page at their own addresses', function () {
    $this->get('/naija-kitchen/privacy')->assertSuccessful()
        ->assertSee('Privacy policy')->assertSee('Ashlab Tech')->assertSee('help@example.com')
        ->assertSee('Google AdMob')->assertSee('/naija-kitchen/delete-account');
    $this->get('/naija-kitchen/terms')->assertSuccessful()->assertSee('Terms of use')->assertSee('never renews by itself');
    $this->get('/naija-kitchen/delete-account')->assertSuccessful()
        ->assertSee('Delete my account')->assertSee('web-client.apps.googleusercontent.com')->assertSee('accounts.google.com/gsi/client');
});

it('points to feedback in the app when no support email is set, and hides web deletion without a client ID', function () {
    config(['services.naija_kitchen.support_email' => null, 'services.naija_kitchen.google_client_ids' => []]);

    $this->get('/naija-kitchen/privacy')->assertSuccessful()->assertSee('Send feedback')->assertDontSee('mailto:');
    $this->get('/naija-kitchen/delete-account')->assertSuccessful()->assertSee("isn't available right now", false)->assertDontSee('gsi/client');
});

it('deletes an account on the web only after Google sign-in and a confirmation', function () {
    $user = NaijaKitchenUser::factory()->create(['google_id' => 'g-123', 'email' => 'ada@example.com', 'name' => 'Ada']);
    googleSays(['google_id' => 'g-123', 'email' => 'ada@example.com', 'name' => 'Ada', 'avatar_url' => null]);

    $this->postJson('/naija-kitchen/delete-account', ['id_token' => 'token'])->assertSuccessful()
        ->assertJsonPath('data.found', true)->assertJsonPath('data.email', 'ada@example.com');
    expect($user->fresh())->not->toBeNull();

    $this->postJson('/naija-kitchen/delete-account', ['id_token' => 'token', 'confirm' => true])->assertSuccessful()->assertJsonPath('data.deleted', true);
    expect($user->fresh())->toBeNull();
});

it('says when there is no account, and refuses sign-ins Google does not confirm', function () {
    googleSays(['google_id' => 'g-999', 'email' => 'new@example.com', 'name' => 'New', 'avatar_url' => null]);
    $this->postJson('/naija-kitchen/delete-account', ['id_token' => 'token', 'confirm' => true])->assertSuccessful()
        ->assertJsonPath('data.found', false)->assertJsonPath('data.email', 'new@example.com');

    $this->app->forgetInstance(GoogleIdTokenVerifier::class);
    googleSays(null);
    $other = NaijaKitchenUser::factory()->create();
    $this->postJson('/naija-kitchen/delete-account', ['id_token' => 'forged', 'confirm' => true])->assertStatus(401);
    $this->postJson('/naija-kitchen/delete-account', [])->assertStatus(422);
    expect($other->fresh())->not->toBeNull();
});
