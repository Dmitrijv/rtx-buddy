# RTX Buddy

Tracks desktop RTX 5090 prices in Sweden. In-stock listings come first, sorted by price in SEK. Incoming cards follow by restock date. Comparison sites can list the same offer as a shop.

[View prices on GitHub Pages](https://dmitrijv.github.io/rtx-buddy/)

![RTX Buddy showing RTX 5090 prices in SEK and upcoming restock dates](docs/preview.png)

## Self-hosting (default)

Install Node.js with npm and PHP 8.4 or newer with DOM and cURL enabled. Put PHP on your PATH or use `.tools/php/php.exe` on Windows.

```sh
npm ci
npm run build
npm start
```

Open [localhost](http://127.0.0.1:8080). Use `npm run dev` for live reload. Both commands use [server.js](server.js) to serve `public/` with PHP. To deploy, serve the same directory with PHP after building.

## GitHub Pages

The [Pages workflow](.github/workflows/pages.yml) runs on a [five-minute schedule](https://docs.github.com/en/actions/reference/workflows-and-actions/events-that-trigger-workflows#schedule) and on pushes to `main`. You can also run it manually. GitHub can delay scheduled runs and disables them after 60 days of inactivity in public repositories.

`npm run build:pages` builds the frontend in `_site/build/`. The workflow copies the static assets and runs [snapshot.php](scripts/snapshot.php) to write `_site/cards.json`. If no shop responds, the previous deployment stays online.

The [Pages site](https://dmitrijv.github.io/rtx-buddy/) checks the JSON file every five minutes. Clicking refresh checks for a newer file without contacting the shops. The file includes the scrape time and any unavailable shops.

## How a refresh works

When self-hosted, [App.svelte](src/App.svelte) calls [php/cards.php](public/php/cards.php) on page load, every 30 seconds and when you click the refresh button. PHP shares a 30-second cache across visitors.

Both deployments use [`fetchSnapshot()`](public/php/shops.php). `shopUrls()` lists the requests by shop name. [`getPages()`](public/php/lib/multi_curl.php) fetches them in parallel and keeps those names so `parseCards()` can call the right parser.

Each parser passes offers to [`Cards::add()`](public/php/lib/cards.php), which filters out unrelated products, checks restock dates and removes duplicates within a shop. `Cards::sorted()` sets the row order for [GpuTable.svelte](src/GpuTable.svelte).

The PHP endpoint returns the offers as JSON. App.svelte reads the update time from `Last-Modified` and any unreachable shops from `X-Unavailable-Shops`. If the refresh fails, the previous prices stay on screen.

## Update a shop

Open the shop's file in [source/](public/php/source). For example, [webhallen.php](public/php/source/webhallen.php) has the search URL followed by `addWebhallenCards()`, which checks stock and reads prices. The sample response is in [tests/shops.php](tests/shops.php).

[Primlogic and Multitech](public/php/source/primlogic_multitech.php) share a parser, as do [Komplett and Shark Gaming](public/php/source/komplett_sharkgaming.php).

Listings marked "via SweClockers" link to its price comparison page. CS Megastore uses system curl on Linux (`/usr/bin/curl`) and Windows. CDON and Compu-mail also use it on Windows. PHP cURL handles these requests if system curl is unavailable.

Run `npm run validate` for Svelte and `php tests/shops.php` for offline parser checks. With portable PHP on Windows, use `.\.tools\php\php.exe tests/shops.php`.
