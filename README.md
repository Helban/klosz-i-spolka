# Klosz i Spółka

Website of a fictional lamp maker: a block theme and a plugin with a catalogue the owner runs from
the dashboard. A portfolio piece by [helban.dev](https://helban.dev); the company does not exist.

Status: the plugin works, the theme holds bare templates.

## Run it locally

Needs Docker, Node 22.22.2+ or 24.15+, and Composer.

    npm ci
    composer install
    npm run build
    npm run env:start          # http://localhost:8894, admin / password
    npm run i18n:compile       # Polish interface
    npx wp-env run cli wp language core install pl_PL --activate
    npx wp-env run cli wp eval-file wp-content/site-content/seed.php --user=admin

## Directories

| Path | What lives there |
|---|---|
| `wp-content/themes/klosz` | presentation: tokens, templates, patterns, block CSS |
| `wp-content/plugins/klosz-katalog/includes` | lamps, projects, their fields, the catalogue query |
| `wp-content/plugins/klosz-katalog/src` | blocks and the editor panels; `build/` is generated |
| `content` | seed content: texts in `content.json`, photos, import script |
| `design` | the rendered pictures and the scripts that make them |
| `tests` | PHPUnit integration tests |

## Check it

    npm run lint && composer lint
    npm run env:test && composer test

## Business rules and traps

- The owner types a lamp's power, size and colours of light in the "Lamp details" panel. Empty
  numbers are stored as 0 and never shown.
- A colour of light and a lamp used in a project are repeated meta rows, one value each, so the
  catalogue can query them. Do not turn them into one serialized field.
- The catalogue address carries the filters (`/lampy/?rodzaj=wiszace&moc=do-10`). Only values the
  form offers count; anything else is ignored. Filtered addresses are `noindex`.
- Filters are a plain GET form. `view.js` only replaces the list without a page load.
- Lamps are ordered by the "Order" field, then by name.
- Interface strings are English in the code, Polish in `languages/`. After changing one:
  `npm run build`, `npm run i18n:extract`, edit the `.po`, `npm run i18n:compile`. A test compares both ways.

## Deploy
