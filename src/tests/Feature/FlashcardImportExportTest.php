<?php

use App\Enums\FlashcardType;
use App\Models\Deck;
use App\Models\Flashcard;
use App\Models\User;
use App\Services\Questions\AnkiPackageImporter;
use App\Services\Questions\FlashcardExporter;
use App\Services\Questions\FlashcardImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('previews and imports TSV with column mapping', function (): void {
    $user = User::factory()->create();
    $deck = Deck::factory()->create(['user_id' => $user->id]);
    $tsv = "question\tanswer\ttags\nWhat is a pod?\tA scheduling unit\tk8s containers\nWhat is a node?\tA worker machine\tk8s\n";

    $preview = app(FlashcardImportService::class)->preview($tsv, 'tsv', ['front' => 0, 'back' => 1, 'tags' => 2]);

    expect($preview['rows'])->toHaveCount(2)
        ->and($preview['headers'])->toBe(['question', 'answer', 'tags']);

    $created = app(FlashcardImportService::class)->import($tsv, 'tsv', $deck, ['front' => 0, 'back' => 1, 'tags' => 2]);

    expect($created)->toBe(2)
        ->and($deck->cards()->count())->toBe(2)
        ->and($deck->cards()->first()?->tags)->toBe(['k8s', 'containers']);
});

it('imports JSON flashcards and exports an Anki-compatible TSV', function (): void {
    $user = User::factory()->create();
    $deck = Deck::factory()->create(['user_id' => $user->id]);
    $json = json_encode(['flashcards' => [[
        'front' => 'SIGTERM',
        'back' => 'Graceful termination request',
        'extra' => 'First signal to try',
        'tags' => ['linux'],
        'type' => 'term',
    ]]], JSON_THROW_ON_ERROR);

    expect(app(FlashcardImportService::class)->import($json, 'json', $deck))->toBe(1);

    $card = Flashcard::query()->firstOrFail();

    expect($card->type)->toBe(FlashcardType::Term);

    $tsv = app(FlashcardExporter::class)->toTsv($deck);

    expect($tsv)->toStartWith("front\tback\ttags\n")
        ->and($tsv)->toContain('SIGTERM')
        ->and($tsv)->toContain('linux');
});

it('imports a classic Anki package with tags and media', function (): void {
    Storage::fake('local');
    $user = User::factory()->create();
    $path = tempnam(sys_get_temp_dir(), 'gmtj-anki').'.apkg';
    $sqlitePath = tempnam(sys_get_temp_dir(), 'gmtj-collection');

    $pdo = new PDO('sqlite:'.$sqlitePath);
    $pdo->exec('create table col (decks text, models text)');
    $pdo->exec('create table notes (id integer primary key, mid integer, flds text, tags text)');
    $pdo->exec('create table cards (id integer primary key, nid integer, did integer)');
    $decks = json_encode(['42' => ['name' => 'Imported::Linux']], JSON_THROW_ON_ERROR);
    $models = json_encode([], JSON_THROW_ON_ERROR);
    $pdo->prepare('insert into col (decks, models) values (?, ?)')->execute([$decks, $models]);
    $pdo->prepare('insert into notes (id, mid, flds, tags) values (?, ?, ?, ?)')->execute([1, 1, 'What is an inode?'.chr(31).'Filesystem metadata', ' linux fs ']);
    $pdo->prepare('insert into cards (id, nid, did) values (?, ?, ?)')->execute([1, 1, 42]);
    $pdo = null;

    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFile($sqlitePath, 'collection.anki2');
    $zip->addFromString('media', json_encode(['0' => 'diagram.png'], JSON_THROW_ON_ERROR));
    $zip->addFromString('0', 'image-bytes');
    $zip->close();

    $created = app(AnkiPackageImporter::class)->import($path, $user);

    expect($created)->toBe(1);

    $deck = Deck::query()->where('user_id', $user->id)->firstOrFail();
    $card = $deck->cards()->firstOrFail();

    expect($deck->name)->toBe('Imported::Linux')
        ->and($deck->redistributable)->toBeFalse()
        ->and($card->front)->toBe('What is an inode?')
        ->and($card->back)->toBe('Filesystem metadata')
        ->and($card->tags)->toBe(['linux', 'fs'])
        ->and(Storage::disk('local')->exists('flashcards/anki/diagram.png'))->toBeTrue();
});
