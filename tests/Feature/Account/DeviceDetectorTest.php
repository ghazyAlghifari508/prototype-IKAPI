<?php

use App\Models\BuyerProfile;
use App\Models\User;
use App\Support\DeviceDetector;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

const UA_WINDOWS_CHROME = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';
const UA_WINDOWS_EDGE = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.2903.51';
const UA_ANDROID_CLASSIC = 'Mozilla/5.0 (Linux; Android 14; Infinix X6871 Build/UP1A.231005.007) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36';
const UA_ANDROID_REDUCED = 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36';
const UA_IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.2 Mobile/15E148 Safari/604.1';
const UA_MAC_SAFARI = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.2 Safari/605.1.15';
const UA_FIREFOX_LINUX = 'Mozilla/5.0 (X11; Linux x86_64; rv:121.0) Gecko/20100101 Firefox/121.0';
const UA_ANDROID_TABLET = 'Mozilla/5.0 (Linux; Android 13; SM-X710 Build/TP1A.220624.014) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

it('describes a Windows desktop browser', function () {
    $d = DeviceDetector::parse(UA_WINDOWS_CHROME);

    expect($d['type'])->toBe('desktop')
        ->and($d['os'])->toBe('Windows 10 / 11')
        ->and($d['browser'])->toBe('Chrome 131')
        ->and($d['model'])->toBeNull()
        ->and($d['name'])->toBe('PC Windows')
        ->and($d['icon'])->toBe('computer');
});

it('tells Edge, Firefox and Safari apart from Chrome', function () {
    expect(DeviceDetector::parse(UA_WINDOWS_EDGE)['browser'])->toBe('Microsoft Edge 131')
        ->and(DeviceDetector::parse(UA_FIREFOX_LINUX)['browser'])->toBe('Firefox 121')
        ->and(DeviceDetector::parse(UA_MAC_SAFARI)['browser'])->toBe('Safari 17')
        ->and(DeviceDetector::parse(UA_MAC_SAFARI)['os'])->toBe('macOS')
        ->and(DeviceDetector::parse(UA_FIREFOX_LINUX)['os'])->toBe('Linux');
});

it('reads the phone model from a classic Android user agent', function () {
    $d = DeviceDetector::parse(UA_ANDROID_CLASSIC);

    expect($d['type'])->toBe('mobile')
        ->and($d['model'])->toBe('Infinix X6871')
        ->and($d['name'])->toBe('Infinix X6871')
        ->and($d['os'])->toBe('Android 14')
        ->and($d['icon'])->toBe('smartphone');
});

it('does not invent a model when Chrome hides it behind the reduced user agent', function () {
    $d = DeviceDetector::parse(UA_ANDROID_REDUCED);

    expect($d['type'])->toBe('mobile')
        ->and($d['model'])->toBeNull()
        ->and($d['name'])->toBe('Perangkat Android');
});

it('recognises iPhone, tablets and unknown agents', function () {
    $iphone = DeviceDetector::parse(UA_IPHONE);

    expect($iphone['name'])->toBe('iPhone')
        ->and($iphone['os'])->toBe('iOS 17.2')
        ->and($iphone['browser'])->toBe('Safari 17')
        ->and(DeviceDetector::parse(UA_ANDROID_TABLET)['type'])->toBe('tablet')
        ->and(DeviceDetector::parse(null)['type'])->toBe('unknown')
        ->and(DeviceDetector::parse('')['name'])->toBe('Perangkat tidak dikenal');
});

it('shows the detected device in the account settings instead of a made-up one', function () {
    $user = User::factory()->create();
    BuyerProfile::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->withHeaders(['User-Agent' => UA_ANDROID_CLASSIC])
        ->get(route('profile.settings'))
        ->assertOk()
        ->assertSee('Perangkat yang sedang digunakan')
        ->assertSee('Infinix X6871')
        ->assertSee('Android 14')
        ->assertSee('Chrome 131')
        ->assertDontSee('Bandung, Indonesia');

    $this->actingAs($user)
        ->withHeaders(['User-Agent' => UA_WINDOWS_CHROME])
        ->get(route('profile.settings'))
        ->assertOk()
        ->assertSee('PC Windows')
        ->assertSee('Windows 10 / 11');
});

it('escapes a hostile user agent on the settings page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Linux; Android 14; <script>alert(1)</script> Build/X) Chrome/1.0 Mobile Safari/1.0'])
        ->get(route('profile.settings'))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('requires a signed-in user for the settings page', function () {
    $this->get(route('profile.settings'))->assertRedirect(route('login'));
});
