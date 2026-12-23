# RTX Buddy

Tracks desktop RTX 5090 prices in Sweden. In-stock listings come first, sorted by price in SEK. Incoming cards follow by restock date. Comparison sites can list the same offer as a shop.

![RTX Buddy showing RTX 5090 prices in SEK and upcoming restock dates](docs/preview.png)

## Run locally

Install Node.js with npm and PHP 8.4 or newer with DOM and cURL enabled. Put PHP on your PATH or use `.tools/php/php.exe` on Windows.

```sh
npm ci
npm run build
npm start
```

Open [localhost](http://127.0.0.1:8080). Use `npm run dev` for live reload. To deploy, serve `public/` with PHP after building.

## Update a shop

[shops.php](public/php/shops.php) pairs each request with a parser in [source/](public/php/source). [Cards](public/php/lib/cards.php) filters, deduplicates and sorts the results. Requests run in parallel and share a 30-second cache.

Listings marked "via SweClockers" link to its price comparison page. On Windows, CDON, Compu-mail and CS Megastore use the system `curl.exe` when available. These sites may reject PHP cURL on some hosts.

Run `npm run validate` for Svelte and `php tests/shops.php` for offline parser checks. With portable PHP on Windows, use `.\.tools\php\php.exe tests/shops.php`.
