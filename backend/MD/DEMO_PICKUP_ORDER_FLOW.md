# Local demo and pickup order flow

The local seeder provides the five existing account roles, published sample products, approved El Mahalla pharmacies, and active listings. It adds sample orders for order-history testing. Existing staged imports remain in place.

Flutter uses the public pharmacy directory and catalog offers. Customers build a cart for one pharmacy and submit a pickup request. Laravel verifies current eligibility and prices, saves item and price snapshots, and returns the order to the authenticated customer. The same checkout key safely retries one submission.

Assigned owners, managers and staff use their web dashboard to accept or reject requests, record preparation and complete pickup orders. When a courier collects a ready order, staff can mark it out for delivery and then delivered. Pending requests expire after 24 hours. Customer tracking reads the saved order and history from Laravel on refresh.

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
3. In the dashboard, sign in as an assigned owner, manager or staff member. Open **طلبات الصيدلية** and advance an order through **قبول الطلب** and **بدء التجهيز**, then choose **تم التجهيز**. Record **خرج للتوصيل** at courier handoff and **تم التوصيل** when it arrives. The **تأكيد استلام العميل من الفرع** action completes an in-person pickup.
4. In Flutter, open **طلباتي** and use **تحديث الحالة** in the order details. The order remains available after signing out and back in.

## Separate pharmacy accounts

After preparing the demo database, run `php artisan db:seed --class=LocalPharmacyAccountsSeeder` from `backend` to add a separate owner, branch manager, and staff account for each branch. Open the React dashboard at `http://127.0.0.1:3000/` to sign in. Each account has one pharmacy membership. Branch managers use the local `admin` role and have no platform administration access.

The branch names used in the sign-in emails are `delta`, `station`, `palms`, and `safwa`. The role names are `owner`, `admin`, and `staff`. The email is `<branch>.<role>@example.test` and the password is `Demo-<Branch>-<Role>-26!`, with the branch and role capitalized. For example, the Delta manager uses `delta.admin@example.test` and `Demo-Delta-Admin-26!`.

The seeder runs only in local and test environments. It provisions accounts and memberships, preserves existing credentials, and leaves branch activation and approval to the existing workflow.

## Verification

The original local SQLite demo contained five shared role accounts, four demo pharmacies, six published sample variants, and 21 pharmacy listings. The seeder added two starter orders. A live HTTP check created and retried order #3, advanced it in the staff dashboard, and retrieved its saved status from the customer API. The 27,617 staged medicine records were preserved.

Laravel passed 38 tests on SQLite and PostgreSQL 18 at the pickup demo milestone. Flutter passed 14 tests and analysis. The current workflow records manual pickup and delivery status changes on the existing checkout orders. Courier assignment, delivery address capture, payment processing and notifications remain outside this workflow.
