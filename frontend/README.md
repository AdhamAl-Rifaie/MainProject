# Ajzakhana dashboard

The React dashboard uses Tailwind CSS, Arabic RTL layout, and the mobile app's Cairo typeface and blue palette.

Run Laravel from `backend` on port 8000.

```sh
php artisan serve --host=127.0.0.1 --port=8000
```

Run the client from `frontend`.

```sh
npm ci
npm run dev
```

Open [the local dashboard](http://127.0.0.1:3000). The [demo walkthrough](../backend/MD/DEMO_PICKUP_ORDER_FLOW.md) lists the five local accounts and how to seed them.

| Workspace | Actions |
|---|---|
| Pharmacy owner | Register and confirm a branch, manage its profile and license, and hire or remove managers and staff. |
| Branch manager and staff | Manage listings and accept or reject pickup orders for an assigned, eligible branch. |
| Platform admin | Review branch license submissions and record approval, suspension, or reopening. |
| Developer | View platform totals and manage pharmacies, memberships and staff account status. |
| Customer | View saved orders and tracking history. |

The browser uses Laravel web sessions and CSRF protection. The dev and preview servers proxy API calls to Laravel. Set `LARAVEL_PROXY_TARGET` to change the local backend address. For a deployed build, serve the client and Laravel on the same origin, route `/api`, `/sanctum`, and `/dashboard/session` to Laravel, and configure the trusted Sanctum domain and HTTPS session cookies. Build with `npm run build`.

The [Identity and Access guide](../docs/domains/identity.md) covers email links, staff invitations, and the HTTPS route and cookie settings required in production.

The login photo is the same illustrative asset used for the local Palms pharmacy. Credits are recorded in the [mobile README](../mobilefrontend/README.md). Cairo's license is bundled with the font.
