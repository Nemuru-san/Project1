<?php

use App\Models\User;
use App\Services\QzTraySigner;

beforeEach(function () {
    $this->dir = sys_get_temp_dir().'/qz-test-'.uniqid();
    config([
        'services.qz.certificate' => $this->dir.'/digital-certificate.txt',
        'services.qz.private_key' => $this->dir.'/private-key.pem',
    ]);
    $this->actingAs(User::factory()->create());
});

afterEach(function () {
    foreach (glob($this->dir.'/*') ?: [] as $file) {
        unlink($file);
    }
    @rmdir($this->dir);
});

it('returns 404 while no certificate has been generated', function () {
    $this->get(route('qz.certificate'))->assertNotFound();
    $this->post(route('qz.sign'), ['request' => 'abc'])->assertNotFound();
});

it('generates a certificate and signs requests verifiable with it', function () {
    $this->artisan('qz:generate-certificate')->assertSuccessful();

    $certificate = $this->get(route('qz.certificate'))->assertOk()->getContent();
    expect($certificate)->toContain('BEGIN CERTIFICATE');

    $signature = $this->post(route('qz.sign'), ['request' => 'payload-to-sign'])->assertOk()->getContent();

    expect(openssl_verify('payload-to-sign', base64_decode($signature), openssl_pkey_get_public($certificate), OPENSSL_ALGO_SHA512))->toBe(1);
});

it('refuses to overwrite an existing certificate without --force', function () {
    $this->artisan('qz:generate-certificate')->assertSuccessful();
    $before = app(QzTraySigner::class)->certificate();

    $this->artisan('qz:generate-certificate')->assertFailed();
    expect(app(QzTraySigner::class)->certificate())->toBe($before);

    $this->artisan('qz:generate-certificate --force')->assertSuccessful();
    expect(app(QzTraySigner::class)->certificate())->not->toBe($before);
});

it('requires login', function () {
    auth()->logout();

    $this->get(route('qz.certificate'))->assertRedirect(route('login'));
});
