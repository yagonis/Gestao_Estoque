<?php

test('the dashboard requires login', function () {
    $this->get('/')->assertRedirect(route('login'));
});
