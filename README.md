# Demo WooCommerce shop

A Polish shop on WordPress 7.2 and WooCommerce 11.4 where a stranger can go through the whole purchase on a phone:
choose a parcel locker, pay with a test BLIK code and land on the thank-you page. The company is made up and nothing
is ever sent. The theme and the products are not here yet.

## Run it locally

    npm ci
    composer install
    npm run env:start      # http://localhost:8870, admin / password
    npx wp-env run cli wp language core install pl_PL --activate
    npx wp-env run cli wp language plugin install woocommerce pl_PL
    npx wp-env run cli wp eval-file wp-content/site-content/shop-settings.php --user=admin

BLIK shows up in the checkout once `wp-config.php` has the secret key of a Stripe sandbox:

    define( 'BLIK_SANDBOX_STRIPE_KEY', 'sk_test_...' );

Node 24 is needed. Without Composer on the host: `docker run --rm -u "$(id -u):$(id -g)" -v "$PWD":/app composer:2 install`.

## Directories

| Path | What lives there |
|---|---|
| `wp-content/plugins/polish-checkout` | shorter order form, parcel locker and courier delivery |
| `wp-content/plugins/blik-sandbox-gateway` | BLIK through the Stripe sandbox |
| `wp-content/plugins/demo-shop-guard` | order limit, mail trap, deleting data after a day, notices for visitors |
| `content` | shop settings, to be run with WP-CLI |
| `tests/integration` | PHPUnit |
| `tests/browser` | Playwright, the purchase on a phone |

## Check it

    npm run lint && composer lint
    npm run env:test && composer test
    npm run test:browser      # orders in the shop from env:start, needs the Stripe key

## Business rules and traps

- A live Stripe key is refused in `Stripe_Client`, so the shop cannot take real money whatever stands in `wp-config.php`.
- Stripe gets the amount and the order number, nothing about the customer.
- The customer lands on the thank-you page before the bank answers. The page asks for the state every three seconds;
  a scheduled check covers a customer who closed it. The sandbox confirms a payment after about 20 seconds.
- No mail leaves the site. The confirmation is kept with the order and shown on the thank-you page.
- One connection can place 6 orders in a clock hour, everybody together 60, up to 5 pieces
  of a product. The Store API checkout is closed, because it
  would go around the limit.
- Products go back on the shelf after an hour, orders are deleted after a day together with the customer's row in the
  WooCommerce reports, an abandoned form a day after the last visit. Comments are closed. The IP address and the browser are never saved.
- The parcel lockers are made up. The InPost map needs a token from an account with company and invoice details.
- Delivery prices are typed with VAT. WooCommerce's own flat rate wants a price without it.
- With a parcel locker the street, postcode and town are neither required nor kept.
- The cart and the checkout are the classic shortcodes: ready HTML reaches a phone sooner than the block versions.
