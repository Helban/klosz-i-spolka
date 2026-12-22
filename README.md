# Klosz i Spółka

One paragraph: what the site is, for whom, live address.

## Run it locally

    npm ci
    composer install
    npm run build
    npm run env:start      # http://localhost:8894, admin / password

## Directories

| Path | What lives there |
|---|---|
| `wp-content/themes/klosz` | presentation: tokens, templates, patterns, block CSS |
| `wp-content/plugins/klosz-katalog` | content types, fields, blocks, forms |
| `content` | seed content and its import script |
| `tests` | PHPUnit integration tests |

## Check it

    npm run lint && composer lint
    npm run env:test && composer test

## Business rules and traps

## Deploy
