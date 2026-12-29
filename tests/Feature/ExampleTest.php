<?php

test('returns a successful response', function () {
    $response = $this->get(route('home-page'));

    $response->assertOk();
});
