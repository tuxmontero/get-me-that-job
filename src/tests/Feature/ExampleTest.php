<?php

it('redirects guests to the login page', function (): void {
    $this->get('/')->assertRedirect('/login');
});
