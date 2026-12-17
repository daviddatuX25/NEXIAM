<?php

use Inertia\Testing\AssertableInertia as Assert;

test('public /nexiam capstone showcase page renders successfully with institutional shell props', function (): void {
    seedE2Foundation();

    $response = $this->get('/nexiam');

    $response->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('AboutNexiam')
            ->has('institution')
            ->has('alerts')
        );
});
