<?php

test('IA-05 former password routes return 404', function (string $method, string $uri): void {
    $response = $this->call($method, $uri);

    $response->assertNotFound();
})->with([
    'registration' => ['GET', '/register'],
    'registration submit' => ['POST', '/register'],
    'forgot password' => ['GET', '/forgot-password'],
    'two-factor challenge' => ['GET', '/two-factor-challenge'],
    'password confirmation' => ['GET', '/user/confirm-password'],
    'email verification' => ['GET', '/email/verify'],
    'security settings' => ['GET', '/settings/security'],
]);
