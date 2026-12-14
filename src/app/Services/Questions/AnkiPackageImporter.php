<?php

namespace App\Services\Questions;

use App\Enums\FlashcardType;
use App\Models\Deck;
use App\Models\Flashcard;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use PDO;
use RuntimeException;
use ZipArchive;

class AnkiPackageImporter
{
    public function import(string $path, User $user): int
    {
        if (! is_file($path)) {
            throw new RuntimeException('Anki package not found.');
        }

        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw new RuntimeException('Could not open the Anki package.');
        }

        $collection = null;
        foreach (['collection.anki21', 'collection.anki2'] as $candidate) {
            if ($zip->locateName($candidate) !== false) {
                $collection = $candidate;
                break;
            }
        }

        if ($collection === null) {
            $zip->close();

            throw new RuntimeException('This package uses collection.anki21b (zstd), which is not supported yet. Export from Anki with compatibility for older versions or use TSV.');
        }

        $tmp = sys_get_temp_dir().'/gmtj-anki-'.bin2hex(random_bytes(4));
        mkdir($tmp, 0755, true);
        $mediaJson = json_decode((string) $zip->getFromName('media'), true);
        $mediaFiles = is_array($mediaJson) ? array_values(array_filter(array_map('strval', array_keys($mediaJson)), 'ctype_digit')) : [];
        $zip->extractTo($tmp, array_merge([$collection, 'media'], $mediaFiles));
        $zip->close();

        $pdo = new PDO('sqlite:'.$tmp.'/'.$collection);
        $col = $pdo->query('select decks, models from col limit 1')->fetch(PDO::FETCH_ASSOC) ?: [];
        $decks = json_decode((string) ($col['decks'] ?? '{}'), true) ?: [];
        $models = json_decode((string) ($col['models'] ?? '{}'), true) ?: [];

        $cards = $pdo->query('select nid, did from cards order by id')->fetchAll(PDO::FETCH_ASSOC);
        $notes = [];
        foreach ($pdo->query('select id, mid, flds, tags from notes order by id') as $note) {
            $notes[(int) $note['id']] = $note;
        }

        $deckMap = [];
        $created = 0;

        foreach ($cards as $cardRow) {
            $note = $notes[(int) $cardRow['nid']] ?? null;
            if ($note === null) {
                continue;
            }

            $ankiDeckId = (string) $cardRow['did'];
            $deckName = $decks[$ankiDeckId]['name'] ?? 'Anki import';

            $deck = $deckMap[$ankiDeckId] ??= Deck::query()->firstOrCreate(
                ['user_id' => $user->id, 'name' => $deckName],
                [
                    'description' => 'Imported from Anki.',
                    'source' => 'anki_import',
                    'license' => 'unknown',
                    'redistributable' => false,
                ],
            );

            $fields = explode("\x1f", (string) $note['flds']);
            $front = trim(strip_tags((string) ($fields[0] ?? '')));
            $back = trim(strip_tags(implode("\n", array_slice($fields, 1))));
            $tags = array_values(array_filter(preg_split('/\s+/', trim((string) $note['tags'])) ?: []));

            if ($front === '') {
                continue;
            }

            Flashcard::query()->firstOrCreate(
                ['deck_id' => $deck->id, 'front' => $front, 'cloze_key' => null],
                [
                    'type' => FlashcardType::Basic,
                    'back' => $back,
                    'language' => 'en',
                    'origin' => 'imported',
                    'status' => 'active',
                    'tags' => $tags,
                ],
            );
            $created++;
        }

        $mediaJson = is_array($mediaJson) ? $mediaJson : [];
        if ($mediaJson !== []) {
            foreach ($mediaJson as $storedName => $originalName) {
                $source = $tmp.'/'.$storedName;
                if (is_file($source)) {
                    Storage::disk('local')->put('flashcards/anki/'.basename($originalName), (string) file_get_contents($source));
                }
            }
        }

        $pdo = null;
        array_map('unlink', glob($tmp.'/*') ?: []);
        @rmdir($tmp);

        return $created;
    }
}
