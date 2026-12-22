# Klosz i Spółka

Website of a fictional lamp maker: a block theme and a plugin with a catalogue the owner runs from
the dashboard. A portfolio piece by [helban.dev](https://helban.dev); the company does not exist.

Status: runs locally; the enquiry form and the public deployment are still to come.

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
| `wp-content/themes/klosz` | presentation: `theme.json`, templates, patterns, one CSS file per block |
| `wp-content/themes/klosz/src/lit-room` | the room on the front page: WebGL that adds up light layers |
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
- Lamps are ordered by "Position in the catalogue" (WordPress's `menu_order`), then by name. A new lamp
  has 0, so it starts at the top; the seed numbers its lamps 10, 20, 30.
- Each kind has an indexable page (`/rodzaj-lamp/wiszace/`) with the same catalogue.
- Power and sizes keep one decimal; ranges in the filters meet without a gap (10 W is "up to 10").
- Numbers are printed by `Lamp_Data`, not `number_format_i18n()`: the Polish pack would print 1,290.
- Interface strings are English in the code, Polish in `languages/`. After changing one:
  `npm run build`, `npm run i18n:extract`, edit the `.po`, `npm run i18n:compile`. A test extracts the
  strings from the code again and compares them with the `.po` both ways.

## Deploy
