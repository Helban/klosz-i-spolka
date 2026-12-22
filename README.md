# Klosz i Spółka

Website of a fictional lamp maker: a block theme and a plugin with a catalogue the owner runs from
the dashboard. A portfolio piece by [helban.dev](https://helban.dev); the company does not exist.

Status: runs locally; the public deployment is still to come.

## Run it locally

Needs Docker, Node 22.22.2+ or 24.15+, and Composer.

    npm ci
    composer install
    npm run build
    npm run env:start          # http://localhost:8894, admin / password
    npm run i18n:compile       # Polish interface
    npx wp-env run cli wp language core install pl_PL --activate
    npx wp-env run cli wp rewrite structure '/%postname%/' --hard
    npx wp-env run cli wp eval-file wp-content/site-content/seed.php --user=admin

## Directories

| Path | What lives there |
|---|---|
| `wp-content/themes/klosz` | presentation: `theme.json`, templates, patterns, one CSS file per block |
| `wp-content/themes/klosz/src/lit-room` | the room on the front page: WebGL that adds up light layers |
| `wp-content/plugins/klosz-katalog/includes` | lamps, projects, their fields, the catalogue query |
| `wp-content/plugins/klosz-katalog/includes/enquiries` | the enquiry form: receiving, keeping, mailing, deleting |
| `wp-content/plugins/klosz-katalog/src` | blocks and the editor panels; `build/` is generated |
| `content` | seed content: texts in `content.json`, photos, import script |
| `design` | the rendered pictures and the scripts that make them |
| `tests/integration` | PHPUnit tests inside WordPress |
| `tests/browser` | Playwright tests: a visitor's and the owner's way through the site |
| `checks` | opens every page in fourteen window sizes and reports broken layout |

## Check it

    npm run lint && composer lint
    npm run env:test && composer test
    npm run test:js
    npm run test:browser       # on the env:test site; first time: npx playwright install chromium-headless-shell
    python3 checks/layout_sweep.py http://localhost:8894 /tmp/sweep      # needs playwright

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
- Each kind has an indexable page (`/rodzaj-lamp/wiszace/`) with the same catalogue. The kind's
  description is that page's heading ("Lampy wiszące"); its name is the short label in the filters.
- Filters that would find nothing are disabled, so a visitor cannot click into an empty list. The form
  decides that in PHP (`Lamp_Filters::accept()`), the list in SQL; a test compares the two.
- Account names are kept out of the sitemap, author pages and the public REST API (`Account_Names`).
- The room on the front page shows six particular lamps. `inc/room-lamps.php` ties them to the
  catalogue by slug; a lamp the owner deletes keeps a plain description there and loses its link.
- An enquiry is saved first and mailed second, so a broken mail server loses nothing; the list in the
  dashboard says which e-mails failed. The visitor gets no copy: a form that mails any address typed
  into it is a tool for spammers.
- The form works without scripts and redirects after sending. A robot that fills the hidden field is
  thanked and ignored. One connection can send ten enquiries an hour; it is recognised by
  `REMOTE_ADDR`, so behind a proxy the server has to restore the visitor's address there.
- The form has no nonce: visitors without an account all get the same one, so it proves nothing and
  fails on cached pages.
- An enquiry stays exactly as typed ("ceiling <3 m") and is escaped wherever it is printed. Do not
  pass it through `sanitize_text_field()` or `wp_trim_words()`: they cut out what looks like a tag.
- What the visitor sees after sending is written inside the form block, in the editor.
- Deleting the plugin deletes the enquiries. Lamps and projects stay.
- Where the e-mails go and after how many days enquiries are deleted: Settings > General. The seed sets
  7 days, because the demo is open to everybody and its privacy page promises that.
- A lamp's button gets its address from the block binding `klosz/enquiry-address`: the page that
  holds the form, with the lamp chosen.
- The menu is an ordinary navigation the owner edits; the header shows the newest one.
- Description, canonical address, link preview and product data come from `Page_Meta`. It stays quiet
  when Yoast or Rank Math is active.
- Power and sizes keep one decimal; ranges in the filters meet without a gap (10 W is "up to 10").
- Numbers are printed by `Lamp_Data`, not `number_format_i18n()`: the Polish pack would print 1,290.
- Interface strings are English in the code, Polish in `languages/`. After changing one:
  `npm run build`, `npm run i18n:extract`, edit the `.po`, `npm run i18n:compile`. A test extracts the
  strings from the code again and compares them with the `.po` both ways.

## The room on the front page

`design/render/interior.py` renders the room seven times, each time with one light on. The block adds
the layers up in linear light on a WebGL canvas, so a switch is a weight and a colour of light is a
tint. Without a graphics card the visitor gets a picture of the lit room and painting starts with the
first click; without WebGL or scripts the picture stays.

The layers are AVIF files stored as RGB, not YUV: browsers round YUV differently and dark walls
turned pink in steps. Each holds the cube root of light divided by its peak (`room.json`).

## Deploy

    npm ci && npm run build && npm run i18n:compile

Upload `wp-content/themes/klosz` and `wp-content/plugins/klosz-katalog` without their `src`
directories, activate both, then save Settings > Permalinks once. The server has to send `.avif` as
`image/avif` (Apache: `AddType image/avif .avif`). A theme uploaded without `build/` says so in the
dashboard.
