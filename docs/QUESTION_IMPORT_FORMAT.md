# Question and flashcard import format

## Questions

YAML:

```yaml
source:
  name: "My Ceph pool"
  license: "personal-use"
  url: "https://example.test/ceph"
questions:
  - topic: storage/ceph
    difficulty: 3
    type: open
    language: en
    prompt: "How does CRUSH place an object?"
    reference_answer: "It hashes the key into placement groups and maps them to OSDs through the CRUSH map."
    key_points: ["placement groups", "CRUSH map", "failure domains"]
    tags: [ceph, storage]
```

JSON: an object with a `questions` array using the same keys.

CSV/TSV: header columns `topic,difficulty,type,language,prompt,reference_answer,key_points,options,correct,tags`.
`key_points` and `tags` may be comma-separated; `correct` is a comma-separated list of indexes or accepted commands.

Markdown: separate blocks with `Q:`/`A:` or `Pregunta:`/`Respuesta:`.

Types: `open`, `scenario`, `multiple_choice`, `multi_select`, `true_false`, `command`, `ordering`, `design`.
Difficulty: 1–4. Language: `en` or `es`.

## Flashcards (Fase 8C)

```yaml
flashcards:
  decks:
    - name: "GitOps"
      topic: gitops
      language: en
      cards:
        - type: term
          front: "Desired state"
          back: "The versioned declaration of how the system should look."
          extra: "Why it matters in an interview: reconciliation and drift."
          tags: [gitops, fundamentals]
```

Card types: `basic`, `basic_reversed`, `cloze`, `type_in`, `term`.
`basic_reversed` creates two cards; `cloze` creates one card per `{{cN::…}}`.

## Licenses and security

- Record `license`, `license_url`, attribution, URL and import date.
- Third-party material is `redistributable=false` by default and excluded from exports.
- Do not modify content from `allows_derivatives=false` sources.
- URLs must be public `http`/`https`; private, loopback, link-local and cloud metadata addresses are rejected, including after redirects.
- Imported content is sanitized; no executable HTML/JS.