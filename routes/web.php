<?php

/*
|--------------------------------------------------------------------------
| Web routes
|--------------------------------------------------------------------------
|
| Central registration only. Each file owns one domain (B3 / 04-routing-architecture) so eight PICs
| do not edit the same route list. URLs, route names, middleware and route parameter binding are
| unchanged from the pre-B9 single file; see
| docs/backend/frontend-integration/02-route-separation-and-compatibility.md.
|
| Include order mirrors the previous file order so route matching precedence is identical.
|
*/

require __DIR__.'/web/catalog.php';
require __DIR__.'/web/auth.php';
require __DIR__.'/web/account.php';
require __DIR__.'/web/cart.php';
require __DIR__.'/web/checkout-payment.php';
require __DIR__.'/web/orders.php';
require __DIR__.'/web/library.php';
require __DIR__.'/web/reader.php';
require __DIR__.'/web/reviews.php';
require __DIR__.'/web/content.php';
require __DIR__.'/web/community.php';
require __DIR__.'/web/publisher.php';
require __DIR__.'/web/admin.php';
require __DIR__.'/web/proof.php';
