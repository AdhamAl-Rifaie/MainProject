# mobilefrontend

## Arabic Ajzakhana app

The sign-in form can request a password reset link. Open **حسابي → أمان الحساب** to send an email verification link or link a verified phone when SMS is enabled. The [Identity and Access guide](../docs/domains/identity.md) describes the backend and Flutter configuration.

The app uses Arabic (Egypt), a right-to-left layout, and the blue palette from the supplied Ajzakhana design reference. Tap **تصفح النسخة التجريبية** to preview the screens without an account. The phone preview uses the code `123456` locally. Sample pharmacy offers, prescriptions, checkout, and tracking stay in demo mode.

Connected Home shows the closest eligible pharmacies with active published offers and a row of published catalog products. Tap the search button to open the dedicated medicine search screen. Pharmacy photos appear on Home, in the directory, on the pharmacy's product page, and in comparisons. Distances are measured from a fixed point in central El Mahalla.

The offline demo keeps its sample pharmacy and comparison flow. The four local backend demo pharmacies each have a different illustrative stock photo. Run `php artisan migrate` and `php artisan db:seed --class=LocalPharmacyPhotosSeeder` from `backend` to add the photos to an existing local demo database.

In a connected local build, sign in as a customer and tap **إرسال روشتة للصيدلية** to select a pharmacy and attach a JPEG or PNG up to 2 MiB. Use **الطلبات → طلبات الروشتة** to see the pharmacy's written review. Profile previews need `--dart-define=ENABLE_PRESCRIPTION_REQUESTS=true`.

Every product detail has a **قارن الأسعار** button. Published products use Laravel pharmacy listings. The debug preview can show labeled sample offers for imported results.

To test search across published products and all imported medicines, start the local Laravel server on port 8000 and run this from `mobilefrontend`.

```sh
flutter run -d chrome --web-port=8091 --dart-define=ENABLE_STAGED_CATALOG_PREVIEW=true
```

The debug preview searches the database after 500 ms without typing. It labels imported matches as awaiting review and keeps published variants linked to live offers and checkout.

When connected to Laravel, the medicine search screen also sends queries of two or more characters to Drug Eye and shows its live results and displayed prices under **Drug Eye**. Tap a result to see its Drug Eye price on the product details screen. The offline demo uses its bundled catalog.

The pharmacy cards use illustrative Pexels photos under the [Pexels license](https://www.pexels.com/license/). Sources include [Masar by cottonbro studio](https://www.pexels.com/photo/women-looking-at-the-medicine-bottles-at-the-shelves-8657370/), [Al Manara by World Sikh Organization of Canada](https://www.pexels.com/photo/man-working-in-a-pharmacy-14797854/), [Al Senabel by cottonbro studio](https://www.pexels.com/photo/interior-of-a-vintage-pharmacy-8667531/), and [Al Ward by Abdul batin](https://www.pexels.com/photo/professional-pharmacist-in-modern-drugstore-space-for-text-13119976/). The reference point is based on [GeoNames](https://www.geonames.org/360829/).

The local Laravel photos reuse those same assets. Delta uses Masar's photo, Station uses Al Ward's, Palms uses Al Senabel's, and Safwa uses Al Manara's.

Debug builds connect to Laravel on port 8000 by default, using `127.0.0.1` on the web and desktop or `10.0.2.2` on the Android emulator. For a physical device or a different backend, pass its API URL with `--dart-define=API_BASE_URL=...`. Release builds require an explicit HTTPS API URL. The welcome illustration comes from the supplied reference. The placeholder product photo by Etatics Inc. is from [Pexels](https://www.pexels.com/photo/a-close-up-shot-of-pills-13105348/). The bundled Cairo font includes its [OFL license](assets/fonts/Cairo-OFL.txt).

A new Flutter project.

## Getting Started

This project is a starting point for a Flutter application.

A few resources to get you started if this is your first Flutter project:

- [Learn Flutter](https://docs.flutter.dev/get-started/learn-flutter)
- [Write your first Flutter app](https://docs.flutter.dev/get-started/codelab)
- [Flutter learning resources](https://docs.flutter.dev/reference/learning-resources)

For help getting started with Flutter development, view the
[online documentation](https://docs.flutter.dev/), which offers tutorials,
samples, guidance on mobile development, and a full API reference.
