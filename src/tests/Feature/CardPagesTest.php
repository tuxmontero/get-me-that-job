<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders the flashcard, study, approach and SRS pages for a user', function (): void {
    $this->actingAs(User::factory()->create());

    foreach (['/approach-topic', '/card-tools', '/srs-stats', '/study', '/decks', '/flashcards'] as $path) {
        $this->get($path)->assertOk();
    }
});
