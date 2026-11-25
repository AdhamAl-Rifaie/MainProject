# mobilefrontend

## Arabic Ajzakhana app

The app uses Arabic (Egypt), a right-to-left layout, and the blue palette from the supplied Ajzakhana design reference. Tap **تصفح النسخة التجريبية** to preview the screens without an account. The phone preview uses the code `123456` locally. Sample pharmacy offers, prescriptions, checkout, and tracking stay in demo mode.

Home shows a pharmacy preview in the demo and in debug builds. The four fictional pharmacies in El Mahalla El Kubra share some sample products, each with a pharmacy-specific price. The comparison ranks offers for the same pack by price or straight-line distance from a fixed point in the city center. Sample offers and orders live in Flutter and are kept separate from the Laravel catalog.

Every product detail has a **قارن الأسعار** button. Debug builds show a labeled simulation for catalog products using sample prices and pharmacy locations. The demo cart uses the built-in demo products only. Release catalog comparisons show an empty state until live pharmacy listings are connected.

The pharmacy cards use illustrative Pexels photos under the [Pexels license](https://www.pexels.com/license/). Sources include [Masar by cottonbro studio](https://www.pexels.com/photo/women-looking-at-the-medicine-bottles-at-the-shelves-8657370/), [Al Manara by World Sikh Organization of Canada](https://www.pexels.com/photo/man-working-in-a-pharmacy-14797854/), [Al Senabel by cottonbro studio](https://www.pexels.com/photo/interior-of-a-vintage-pharmacy-8667531/), and [Al Ward by Abdul batin](https://www.pexels.com/photo/professional-pharmacist-in-modern-drugstore-space-for-text-13119976/). The reference point is based on [GeoNames](https://www.geonames.org/360829/).

To connect email authentication and the published catalog to a Laravel server running on port 8011, run this on the Android emulator:

```sh
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8011/api/v1
```

Use your backend's HTTPS API URL for release builds. The welcome illustration comes from the supplied reference. The placeholder product photo by Etatics Inc. is from [Pexels](https://www.pexels.com/photo/a-close-up-shot-of-pills-13105348/). The bundled Cairo font includes its [OFL license](assets/fonts/Cairo-OFL.txt).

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
