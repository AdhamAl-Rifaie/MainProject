# Local demo and pickup order flow

The local seeder provides the five existing account roles, published sample products, approved El Mahalla pharmacies, and active listings. It adds sample orders for order-history testing. Existing staged imports remain in place.

Flutter uses the public pharmacy directory and catalog offers. Customers build a cart for one pharmacy and submit a pickup request. Laravel verifies current eligibility and prices, saves item and price snapshots, and returns the order to the authenticated customer. The same checkout key safely retries one submission.

Assigned pharmacy members use their web dashboard to accept, prepare, mark ready and complete pickup orders. They can reject a pending request. Pending requests expire after 24 hours. Customer tracking reads the saved order and history from Laravel. The demo covers pickup and manual refresh.

Verification covers repeatable seeding, real offers, checkout and retry, pharmacy and customer isolation, and dashboard-driven tracking.

## Local sign-in

| Role | Address |
|---|---|
| Customer | `customer@email.com` |
| Admin | `admin@email.com` |
| Developer | `developer@email.com` |
| Owner | `owner@email.com` |
| Pharmacy staff | `staff@email.com` |

The shared demo password is `newpassword123`. The seeder runs only in a local or test environment. It keeps existing orders and does not overwrite an account that uses one of these addresses.

From `backend`, run `php artisan migrate` and `php artisan db:seed --class=LocalMarketplaceDemoSeeder` to prepare another local database.

1. Sign in to Flutter as the customer. Search for **باراسيتامول** and compare the same pack by price or distance. The pharmacy directory also supports searching for **المحطة**.
2. Open a pharmacy's product, compare offers, add the chosen offer to the cart, and send a pickup request.
3. In the Laravel dashboard, sign in as the pharmacy staff account. Open **Pickup orders** beside the selected pharmacy. Advance the new order through **Accepted**, **Preparing**, and **Ready for pickup**.
4. In Flutter, open **طلباتي** and use **تحديث الحالة** in the order details. The order remains available after signing out and back in.

## Verification

The local SQLite database contains five role accounts, four demo pharmacies, six published sample variants, and 21 pharmacy listings. The seeder added two starter orders. A live HTTP check created and retried order #3, advanced it in the staff dashboard, and retrieved its saved status from the customer API. The 27,617 staged medicine records were preserved.

Laravel passed 38 tests on SQLite and PostgreSQL 18. Flutter passed 14 tests and analysis. The pickup demo stores cash-on-pickup requests and supports manual status refresh. Delivery, payment processing and notifications remain outside this local workflow.
