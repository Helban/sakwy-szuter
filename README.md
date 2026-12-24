# Sakwy Szuter

A WooCommerce shop with bicycle bags, in Polish: a block theme and three plugins. A portfolio piece by
[helban.dev](https://helban.dev). The company does not exist and nothing is ever sent.

Live: [sakwy.helban.dev](https://sakwy.helban.dev). You can go through the whole purchase on a phone. In the checkout tap
"Wypełnij za mnie" to fill in the form, choose a parcel locker and type any six digits as the BLIK code. The page
["Panel sklepu od środka"](https://sakwy.helban.dev/jak-dziala-panel/) shows the owner's side with pictures of the dashboard.

![Front page: a packed bicycle with a price on every bag](wp-content/themes/szuter/screenshot.png)

PageSpeed Insights, 24 December 2026, phone, measured cold: performance 100 for the front page, the cart and the
checkout (both with a bag inside), 99 for the list and 98 for a product. The cart and the checkout score lower for SEO on
purpose, because they are hidden from search engines.

## Run it locally

    npm ci
    composer install
    npm run env:start      # http://localhost:8870, admin / password
    npx wp-env run cli wp language core install pl_PL --activate
    npx wp-env run cli wp language plugin install woocommerce pl_PL
    npx wp-env run cli wp eval-file wp-content/site-content/shop-settings.php --user=admin
    npx wp-env run cli wp eval-file wp-content/site-content/seed-products.php --user=admin
    npx wp-env run cli wp eval-file wp-content/site-content/seed-pages.php --user=admin

The scripts in `content` are for a new shop. Run again, they bring back prices, stock, texts, delivery and settings from
the files, over whatever was changed in the dashboard.

BLIK shows up in the checkout once `wp-config.php` has the secret key of a Stripe sandbox:

    define( 'BLIK_SANDBOX_STRIPE_KEY', 'sk_test_...' );

`npm run env:start` writes `wp-config.php` anew, so the key has to be put back after every start. After a change in
`.wp-env.json` it also drops the uploaded photos and the translations: run the steps above again.

Node 24 is needed. Without Composer on the host: `docker run --rm -u "$(id -u):$(id -g)" -v "$PWD":/app composer:2 install`.

## Directories

| Path | What lives there |
|---|---|
| `wp-content/plugins/polish-checkout` | shorter order form, parcel locker and courier delivery |
| `wp-content/plugins/blik-sandbox-gateway` | BLIK through the Stripe sandbox |
| `wp-content/plugins/demo-shop-guard` | order limit, mail trap, deleting data after a day, notices for visitors |
| `wp-content/themes/szuter` | the look: templates, styles for each page, photo sizes |
| `content` | shop settings, products, information pages and photos, to be run with WP-CLI |
| `tests/integration` | PHPUnit |
| `tests/browser` | Playwright, the purchase on a phone |

## Check it

    npm run lint && composer lint
    npm run env:test && composer test
    npx playwright install chromium
    npm run test:browser      # orders in the shop from env:start, needs the Stripe key

## Business rules and traps

- A live Stripe key is refused in `Stripe_Client`, so the shop cannot take real money whatever stands in `wp-config.php`.
- Stripe gets the amount and the order number, nothing about the customer.
- The customer lands on the thank-you page before the bank answers. The page asks for the state every three seconds;
  a scheduled check covers a customer who closed it. The sandbox confirms a payment after about 20 seconds.
- No mail leaves the site. The confirmation is kept with the order and shown on the thank-you page.
- One connection can place 6 orders in a clock hour, everybody together 60, up to 5 pieces of a product. The Store API
  checkout is closed, because it would go around the limit.
- Products go back on the shelf after an hour, orders are deleted after a day together with the customer's row in the
  WooCommerce reports, an abandoned form a day after the last visit. Comments are closed. The IP address and the
  browser are never saved with an order; the limit keeps a hash of the address for up to two hours.
- On a server, call `wp cron event run --due-now` from the system's cron every 15 minutes. Without it orders are deleted
  only when somebody visits, and the privacy policy promises a day.
- Search engines and link previews get no product data with prices, because nobody can buy here. Account names are hidden from visitors.
- The bags on the front page photo are found by SKU, in the colour from the photo.
- The parcel lockers are made up. The InPost map needs a token from an account with company and invoice details.
- Delivery prices are typed with VAT. WooCommerce's own flat rate wants a price without it.
- With a parcel locker the street, postcode and town are neither required nor kept.
- The theme drops WooCommerce's own styles, and jQuery everywhere but in the cart and the checkout.
- The cart and the checkout are the classic shortcodes: ready HTML reaches a phone sooner than the block versions.

## Licence

The code is under GPL-2.0. The font has its own licence and the photos are generated, see
[THIRD-PARTY.md](wp-content/themes/szuter/THIRD-PARTY.md).
