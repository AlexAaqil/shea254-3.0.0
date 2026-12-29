<?php

use Laravel\Fortify\Features;

test('two factor authentication is disabled', function () {
    expect(Features::enabled(Features::twoFactorAuthentication()))->toBeFalse();
    expect(Features::enabled(Features::passkeys()))->toBeFalse();
});
