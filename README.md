# Klosz i Spółka

Website of a fictional lamp maker: a block theme and a plugin with a catalogue the owner runs from
the dashboard. A portfolio piece by [helban.dev](https://helban.dev); the company does not exist.

Live in [Polish](https://klosz.helban.dev) and [English](https://klosz.helban.dev/en/). The visitor can switch the lamps in the room on
the front page and change the colour of their light. Send an enquiry and the page after it shows a picture
of the dashboard where it lands; it disappears after seven days.

![Front page: a room at dusk in which the visitor switches lamps on and off](wp-content/themes/klosz/screenshot.png)

PageSpeed Insights, 22 December 2026: 100 in all four categories, measured cold on six pages for phones
and four for desktops, in each language. One reservation about the front page: Google's machine has no graphics card, so it
was measured with a still picture of the lit room. A real phone also loads 175 kB for the switchable lamps,
after that picture is on the screen.

## Run it locally

Needs Docker, Node 22.22.2+ or 24.15+, and Composer. On a server: PHP 8.1+ with mbstring, WordPress 7.0+ and, for
more than one language, the free [Polylang](https://wordpress.org/plugins/polylang/) (tested with 3.9.3; the local
environment brings it along).

    npm ci
    composer install
    npm run build
    npm run env:start          # http://localhost:8894, admin / password
    npm run i18n:compile       # Polish translations of the plugin and the theme
    npx wp-env run cli wp language core install en_GB
    npx wp-env run cli wp language core install pl_PL --activate
    npx wp-env run cli wp language plugin install polylang pl_PL
    npx wp-env run cli wp rewrite structure '/%postname%/' --hard
    npx wp-env run cli wp eval-file wp-content/site-content/languages.php --user=admin
    npx wp-env run cli wp eval-file wp-content/site-content/seed.php --user=admin

The last two commands turn on both languages and fill the site with the demo's lamps, projects and pages. Inside the containers the
`content` directory is mounted as `wp-content/site-content`.

## Directories

| Path | What lives there |
|---|---|
| `wp-content/themes/klosz` | presentation: `theme.json`, templates, patterns, one CSS file per block |
| `wp-content/themes/klosz/src/lit-room` | the room on the front page: WebGL that adds up light layers |
| `wp-content/plugins/klosz-katalog/includes` | lamps, projects, their fields, the catalogue query |
| `wp-content/plugins/klosz-katalog/includes/enquiries` | the enquiry form: receiving, keeping, mailing, deleting |
| `wp-content/plugins/klosz-katalog/src` | blocks and the editor panels; `build/` is generated |
| `content` | seed content: texts in `content.json` (English under `en`), photos, scripts that set up languages and import it all |
| `wp-content/mu-plugins` | only for the public demo: mail to the made-up company never leaves, browsers load nothing from other servers |
| `tests/integration` | PHPUnit tests inside WordPress |
| `tests/browser` | Playwright tests: a visitor's and the owner's way through the site, and every page in sixteen window sizes |

## Check it

    npm run lint && composer lint
    npm run env:test && composer test
    npm run test:js
    npm run test:browser       # first time: npx playwright install chromium-headless-shell
    npm run test:layout        # looks for squeezed, cut and overlapping texts

`env:test` starts a second site, http://localhost:8895, so the tests never touch the one you work on. The
PHP and browser tests share its database, and the PHP ones empty it: run them one after another.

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
- Filters that would find nothing are disabled, so a visitor cannot click into an empty list. The rule
  exists twice: in PHP for the form (`Lamp_Filters::accept()`) and in SQL for the list. A test compares
  the answers.
- Account names are kept out of the sitemap, author pages, feeds, link previews and the public REST API
  (`Account_Names`). Fields of a lamp behind a password are kept out of that API too (`Protected_Entries`).
- The room on the front page shows six particular lamps. `inc/room-lamps.php` ties them to the
  catalogue by slug; a lamp the owner deletes keeps a plain description there and loses its link. Phones
  get a narrower picture of the room, and a squarish window cuts its edges; only the lamps that are in
  the picture can be switched.
- An enquiry is saved first and mailed second, so a broken mail server loses nothing; the list in the
  dashboard says which e-mails failed. The visitor gets no copy: a form that mails any address typed
  into it is a tool for spammers.
- The form works without scripts and redirects after sending. A robot that fills the hidden field is
  thanked and ignored. One connection can send ten enquiries an hour, everybody together a hundred. A
  connection is recognised by `REMOTE_ADDR`, so behind a proxy the server has to restore the visitor's address there.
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
- Strings of the plugin and the theme are English in the code, Polish in their `languages/`. After changing
  one: `npm run build`, `npm run i18n:extract`, edit the `.po`, `npm run i18n:compile`. A test extracts the
  strings from the code again and compares them with the `.po` both ways.

## Two languages

Polylang keeps a separate entry for each language and ties them together. The free version leaves a few
things out; the plugin and the theme add those this site needs.

- The owner clicks the plus in the EN column of the list of lamps. The English lamp opens with a copy of
  every field, and only the texts need translating. A lamp without a translation is not in the English catalogue.
- Numbers, the photo, the kind, the position and the lamps used in a project are shared: change them in one
  language and the other follows. Material, light source, lead time and place are texts, so they do not.
  The list of shared fields is `Languages::SHARED`; the position and the date follow because of Polylang's own
  setting (Languages > Settings > Synchronization), which `content/languages.php` ticks.
- Polish addresses have no prefix, English ones start with `/en/`. The words in them ("lampy" and "lamps",
  "moc" and "power") are pairs in `Addresses::WORDS`; the code knows the Polish ones. After changing a pair save
  Settings > Permalinks once. Names and ranges of the other language after the question mark are ignored.
- `parts/footer-en.html` replaces `parts/footer.html` on English pages, and the same goes for any part with a
  language code at the end of its name. The owner edits each separately in the Site Editor.
- Other texts in templates sit in patterns (`patterns/`), because a template is plain HTML and cannot be
  translated. Whoever rewrites such a text in the Site Editor fixes it in one language for both versions.
- The header shows the newest menu in the language of the page.
- The e-mail about an enquiry is in the site's own language, whichever version the visitor wrote from.
- Polylang's cookie is switched off (`PLL_COOKIE`): the address says which language a page is in, and the
  privacy page promises no cookies.
- Prices stay in zlotys in both languages.
- A photo added in one language appears in the other with the same description until somebody translates it: the plus
  in the EN column of Media.
- The plugin and the theme also work without Polylang, on a site with one language (the seed does need it).
  Switching Polylang off
  here would put both versions of every lamp into one catalogue.

## The room on the front page

The room was rendered in Blender seven times, each time with one light on: the six lamps, and dusk
behind the window. The block adds these layers up in linear light on a WebGL canvas, so a switch is a
weight and a colour of light is a tint.

- Without a graphics card the visitor first gets a picture of the lit room; painting starts with the first
  click.
- Without WebGL or scripts the picture stays.

The layers are AVIF files stored as RGB, not YUV: browsers round YUV differently and dark walls
turn pink in steps. Each holds the cube root of light divided by its peak (`room.json`).

## Deploy

On your computer build the blocks and compile the translations. The compiler is WP-CLI, which lives in the
local environment, so that has to run:

    npm ci && npm run build
    npm run env:start && npm run i18n:compile

Then on the server:

1. Install WordPress under its final `https` address: the script that fills the demo writes full addresses of photos.
2. `wp language core install en_GB`, `wp language core install pl_PL --activate`,
   `wp plugin install polylang --version=3.9.3 --activate`, `wp language plugin install polylang pl_PL` and
   `wp rewrite structure '/%postname%/'`. On Apache add WordPress's standard `.htaccess`.
3. Upload `wp-content/themes/klosz` and `wp-content/plugins/klosz-katalog` without their `src`
   directories, then activate both. A theme or plugin uploaded without `build/` says so in the dashboard.
4. For a demo upload `wp-content/mu-plugins` too, and fill the site: copy `content` outside the public
   directory and run `wp eval-file <path>/languages.php --user=<administrator>`, then the same with `seed.php`.
   The second one overwrites its own pages, lamps and projects every time.
5. Old enquiries are deleted by an hourly WordPress job, which waits for a visitor. Run it from the server's cron:
   `wp cron event run --due-now`.
6. The server has to send `.avif` as `image/avif` (Apache: `AddType image/avif .avif`).

Raise `Version` in the theme's `style.css` with every change of styles or room pictures: browsers keep the
old files until it changes.

## Licence

GPL-2.0-or-later, see `LICENSE`. The fonts, the furniture in the pictures and the curve that turns light into screen colours come from others:
`wp-content/themes/klosz/THIRD-PARTY.md`.
