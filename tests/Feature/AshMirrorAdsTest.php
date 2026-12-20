<?php

use App\Models\User;
use App\Services\AshMirror\MirrorAds;
use App\Services\NaijaKitchen\KitchenSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

if (getenv('DB_CONNECTION') !== 'sqlite' || getenv('DB_DATABASE') !== ':memory:') {
    throw new RuntimeException('AshMirror tests require sqlite :memory: before Laravel boots.');
}

uses(RefreshDatabase::class);

const MIRROR_CONFIG = '/api/ash-mirror/v1/config';
const MIRROR_ADS = '/admin/ash-mirror/ads';

beforeEach(function () {
    $this->withoutVite();
    Cache::flush();
    Role::findOrCreate('admin');
    $this->admin = tap(User::factory()->create())->assignRole('admin');
    $this->form = ['enabled' => true, 'test_mode' => true, 'app_id' => null, 'banner_id' => null, 'interstitial_id' => null, 'every' => 3, 'gap_minutes' => 10];
    $this->real = [...$this->form, 'test_mode' => false, 'app_id' => 'ca-app-pub-1111111111111111~2222222222', 'banner_id' => 'ca-app-pub-1111111111111111/3333333333', 'interstitial_id' => 'ca-app-pub-1111111111111111/4444444444'];
});

it('shows no adverts until an admin switches them on, and stops when they are switched off', function () {
    $this->getJson(MIRROR_CONFIG)->assertSuccessful()->assertExactJson(['success' => true, 'data' => ['ads' => null]]);

    $this->actingAs($this->admin)->put(MIRROR_ADS, $this->form)->assertSessionHasNoErrors()->assertSessionHas('success');
    $this->getJson(MIRROR_CONFIG)->assertExactJson(['success' => true, 'data' => ['ads' => [
        'app_id' => 'ca-app-pub-3940256099942544~3347511713',
        'banner' => 'ca-app-pub-3940256099942544/9214589741',
        'interstitial' => 'ca-app-pub-3940256099942544/1033173712',
        'every' => 3,
        'gap' => 10,
    ]]]);

    $this->put(MIRROR_ADS, [...$this->form, 'enabled' => false])->assertSessionHasNoErrors();
    $this->getJson(MIRROR_CONFIG)->assertJsonPath('data.ads', null);
});

it('sends the real ad units once test adverts are off', function () {
    $this->actingAs($this->admin)->put(MIRROR_ADS, $this->real)->assertSessionHasNoErrors();
    $this->getJson(MIRROR_CONFIG)->assertJsonPath('data.ads.app_id', $this->real['app_id'])
        ->assertJsonPath('data.ads.banner', $this->real['banner_id'])->assertJsonPath('data.ads.interstitial', $this->real['interstitial_id']);

    $this->put(MIRROR_ADS, [...$this->real, 'every' => 0])->assertSessionHasNoErrors();
    $this->getJson(MIRROR_CONFIG)->assertJsonPath('data.ads.banner', $this->real['banner_id'])->assertJsonPath('data.ads.interstitial', null);
});

it('refuses settings that could not show an advert', function (array $values, array $errors) {
    $this->actingAs($this->admin)->put(MIRROR_ADS, [...$this->real, ...$values])->assertSessionHasErrors($errors);
    $this->getJson(MIRROR_CONFIG)->assertJsonPath('data.ads', null);
})->with([
    'no IDs' => [['app_id' => null, 'banner_id' => null, 'interstitial_id' => null], ['app_id', 'banner_id']],
    'only a full-screen unit that is switched off' => [['banner_id' => null, 'every' => 0], ['banner_id']],
    'app ID and ad unit mixed up' => [['app_id' => 'ca-app-pub-1111111111111111/2222222222', 'banner_id' => 'ca-app-pub-1111111111111111~3333333333'], ['app_id', 'banner_id']],
    'numbers out of range' => [['every' => 51, 'gap_minutes' => 0], ['every', 'gap_minutes']],
]);

it('keeps its adverts apart from Naija Kitchen', function () {
    app(KitchenSettings::class)->save(KitchenSettings::ADS, ['enabled' => true]);
    $this->getJson(MIRROR_CONFIG)->assertJsonPath('data.ads', null);

    app(MirrorAds::class)->save($this->real);
    expect(app(KitchenSettings::class)->get(KitchenSettings::ADS)['app_id'])->toBeNull();
});

it('lets only an admin see or change the adverts', function () {
    $this->put(MIRROR_ADS, $this->form)->assertRedirect('/login');

    $customer = User::factory()->create();
    $this->actingAs($customer)->put(MIRROR_ADS, $this->form)->assertForbidden();
    $this->actingAs($customer)->get('/admin/ash-mirror')->assertForbidden();
    $this->getJson(MIRROR_CONFIG)->assertJsonPath('data.ads', null);

    $this->actingAs($this->admin)->get('/admin/ash-mirror')->assertInertia(fn (Assert $page) => $page->component('Admin/AshMirror/Index')->where('ads.enabled', false)->where('ads.test_mode', true));
});

it('publishes a privacy policy without signing in, with a way to ask questions', function () {
    config(['services.ash_mirror.publisher' => 'Ashlab Tech', 'services.ash_mirror.support_email' => 'help@example.com']);
    $this->get('/ash-mirror/privacy')->assertSuccessful()->assertSee('Ashlab Tech')->assertSee('mailto:help@example.com', false)->assertSee('Google AdMob')->assertSee('It is not encrypted');

    config(['services.ash_mirror.support_email' => null]);
    $this->get('/ash-mirror/privacy')->assertSuccessful()->assertDontSee('mailto:', false)->assertSee('Google Play page');
});
