<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';

$t = Jwt::encode(['sub' => '1', 'purpose' => 'password_reset', 'jti' => 'abc',
    'iss' => Config::get('JWT_ISSUER'), 'aud' => Config::get('JWT_AUDIENCE'),
    'iat' => time(), 'nbf' => time(), 'exp' => time() + 300]);
var_dump(Jwt::decode($t, 'password_reset') !== null);   // true
var_dump(Jwt::decode($t, 'other_purpose') === null);    // true
$expired = Jwt::encode(['sub' => '1', 'purpose' => 'password_reset', 'jti' => 'x',
    'iss' => Config::get('JWT_ISSUER'), 'aud' => Config::get('JWT_AUDIENCE'),
    'iat' => time() - 400, 'nbf' => time() - 400, 'exp' => time() - 100]);
var_dump(Jwt::decode($expired, 'password_reset') === null); // true
var_dump(Jwt::decode($t . 'x', 'password_reset') === null); // true (tampered)

var_dump(slugify('Suvastu Akter Center, Dhanmondi!'));
var_dump(Validators::mapLocation('23.7461, 90.3742'));
var_dump(Validators::mapLocation('https://maps.google.com/?q=23.7,90.3'));
var_dump(Validators::mapLocation('not a url'));
var_dump(Validators::phone('+880 1712-345678'));
var_dump(Validators::email('Test@Example.COM '));
var_dump(Validators::password('short'));
var_dump(Validators::password('a-very-long-password-123'));

// Rate limiter smoke test
var_dump(RateLimiter::hit('test:' . uniqid(), 2, 60)); // true
var_dump(RateLimiter::hit('testkey-fixed', 1, 60));    // true
var_dump(RateLimiter::hit('testkey-fixed', 1, 60));    // false
RateLimiter::clear('testkey-fixed');
echo "DONE\n";
