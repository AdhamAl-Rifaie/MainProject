import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:mobilefrontend/auth_api.dart';
import 'package:mobilefrontend/catalog_item.dart';
import 'package:mobilefrontend/main.dart';
import 'package:mobilefrontend/shop.dart';
import 'package:mobilefrontend/shop_demo.dart';

void main() {
  testWidgets('Home category opens the matching server catalog filter', (
    tester,
  ) async {
    final catalogFilters = <String?>[];
    final api = AuthApi(
      MockClient((request) async {
        if (request.url.path.endsWith('/catalog/products')) {
          catalogFilters.add(request.url.queryParameters['product_type']);
        }
        return http.Response('{"data":[],"links":{"next":null}}', 200);
      }),
      baseUrl: 'https://example.test/api/v1',
    );
    await tester.pumpWidget(
      MaterialApp(
        home: ShopScreen(userName: 'Guest', api: api, onExit: () {}),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.widgetWithText(ActionChip, 'فيتامينات'));
    await tester.pumpAndSettle();
    expect(catalogFilters, [null, 'supplement']);
    expect(
      tester
          .widget<ChoiceChip>(find.widgetWithText(ChoiceChip, 'فيتامينات'))
          .selected,
      isTrue,
    );
    await tester.pageBack();
    await tester.pumpAndSettle();
    expect(find.text('أهلًا بيك'), findsOneWidget);
  });

  testWidgets('Catalog and Drug Eye send the final query after 500 ms', (
    tester,
  ) async {
    final queries = <String>[];
    final drugEyeQueries = <String>[];
    final api = AuthApi(
      MockClient((request) async {
        if (request.url.path.endsWith('/pharmacies/nearby')) {
          return http.Response('{"data":[]}', 200);
        }
        final query = request.url.queryParameters['q'];
        if (request.url.path.endsWith('/catalog/drug-eye-search')) {
          drugEyeQueries.add(query!);
          return http.Response(
            '{"data":[{"name":"Drug Eye match","price_as_listed":"46"}]}',
            200,
          );
        }
        if (query != null) queries.add(query);
        return http.Response(
          '{"data":[{"name":"${query == null ? 'First page' : 'Database result'}","product_type":"medicine"}],"links":{"next":null}}',
          200,
        );
      }),
      baseUrl: 'https://example.test/api/v1',
    );
    await tester.pumpWidget(
      MaterialApp(
        home: ShopScreen(userName: 'Guest', api: api, onExit: () {}),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text('أقرب الصيدليات بعروض نشطة'), findsOneWidget);
    expect(find.byType(TextField), findsNothing);
    await _openMedicineSearch(tester);
    await tester.enterText(find.byType(TextField), 'pan');
    await tester.pump(const Duration(milliseconds: 300));
    expect(queries, isEmpty);
    await tester.enterText(find.byType(TextField), 'panadol');
    await tester.pump(const Duration(milliseconds: 499));
    expect(queries, isEmpty);
    expect(find.text('First page'), findsOneWidget);
    expect(find.byType(CircularProgressIndicator), findsNothing);
    await tester.pump(const Duration(milliseconds: 1));
    await tester.pumpAndSettle();
    expect(queries, ['panadol']);
    expect(drugEyeQueries, ['panadol']);
    expect(find.text('Database result'), findsOneWidget);
    expect(find.text('Drug Eye match'), findsOneWidget);
    expect(find.text('السعر المعروض: 46'), findsOneWidget);
    expect(find.text('First page'), findsNothing);

    await tester.tap(find.widgetWithText(TextButton, 'عرض السعر'));
    await tester.pumpAndSettle();
    expect(find.byType(ProductScreen), findsOneWidget);
    expect(find.text('Drug Eye match'), findsOneWidget);
    expect(find.text('السعر المعروض في Drug Eye'), findsOneWidget);
    expect(find.text('46'), findsOneWidget);
    expect(find.text('قارن الأسعار'), findsNothing);

    await tester.pageBack();
    await tester.pumpAndSettle();
    await tester.tap(find.text('Drug Eye match'));
    await tester.pumpAndSettle();
    expect(find.byType(ProductScreen), findsOneWidget);
    expect(find.text('46'), findsOneWidget);
  });

  testWidgets(
    'Local medicine search debounces one request and includes imported pages',
    (tester) async {
      final searches = <Uri>[];
      final api = AuthApi(
        MockClient((request) async {
          if (request.url.path.endsWith('/pharmacies/nearby')) {
            return http.Response('{"data":[]}', 200);
          }
          if (request.url.path == '/api/v1/catalog/products') {
            return http.Response(
              '{"data":[{"id":42,"name":"Pilot sample","product_type":"medicine"}],"links":{"next":null}}',
              200,
            );
          }
          if (request.url.path == '/api/v1/catalog/drug-eye-search') {
            return http.Response('{"data":[]}', 200);
          }
          searches.add(request.url);
          return http.Response(
            request.url.queryParameters['page'] == '1'
                ? '{"data":[{"source":"published","product":{"id":42,"name":"Published Panadol","product_type":"medicine"}},{"source":"imported","product":{"id":42,"name":"Imported Panadol","arabic_name":"","company":"Imported manufacturer","image_url":"https://example.test/placeholder.jpg"}}],"links":{"next":"page2"}}'
                : '{"data":[{"source":"imported","product":{"id":99,"name":"Later result","arabic_name":"","company":"Other manufacturer","image_url":"https://example.test/placeholder.jpg"}}],"links":{"next":null}}',
            200,
          );
        }),
        baseUrl: 'https://example.test/api/v1',
      );
      await tester.pumpWidget(
        MaterialApp(
          home: ShopScreen(
            userName: 'Guest',
            api: api,
            includeImportedSearch: true,
            onExit: () {},
          ),
        ),
      );
      await tester.pumpAndSettle();
      await _openMedicineSearch(tester);
      await tester.enterText(find.byType(TextField), 'pa');
      await tester.pump(const Duration(milliseconds: 300));
      await tester.enterText(find.byType(TextField), 'panadol');
      await tester.pump(const Duration(milliseconds: 499));
      expect(searches, isEmpty);
      expect(find.text('Pilot sample'), findsOneWidget);
      await tester.pump(const Duration(milliseconds: 1));
      await tester.pumpAndSettle();
      expect(searches.single.path, '/api/v1/catalog/local-search');
      expect(searches.single.queryParameters['q'], 'panadol');
      expect(find.text('Published Panadol'), findsOneWidget);
      expect(find.text('Imported Panadol'), findsOneWidget);
      expect(find.textContaining('مستورد · قيد المراجعة'), findsOneWidget);
      await tester.tap(find.text('عرض المزيد'));
      await tester.pumpAndSettle();
      expect(searches, hasLength(2));
      expect(searches.last.queryParameters['page'], '2');
      expect(searches.last.queryParameters['q'], 'panadol');
      expect(find.text('Later result'), findsOneWidget);
    },
  );

  testWidgets('Catalog product opens a sortable comparison preview', (
    tester,
  ) async {
    final api = AuthApi(
      MockClient(
        (_) async => http.Response(
          '{"data":[{"name":"Catalog product","product_type":"medicine"}],"links":{"next":null}}',
          200,
        ),
      ),
      baseUrl: 'https://example.test/api/v1',
    );
    await tester.pumpWidget(
      MaterialApp(
        home: ShopScreen(userName: 'Guest', api: api, onExit: () {}),
      ),
    );
    await tester.pumpAndSettle();
    await tester.scrollUntilVisible(
      find.text('Catalog product'),
      180,
      scrollable: find.byType(Scrollable).first,
    );
    await tester.tap(find.text('Catalog product'));
    await tester.pumpAndSettle();
    await tester.tap(find.widgetWithText(FilledButton, 'قارن الأسعار'));
    await tester.pumpAndSettle();
    expect(find.text('Catalog product'), findsOneWidget);
    expect(
      find.text('عروض تجريبية · الصيدليات والأسعار افتراضية'),
      findsOneWidget,
    );
    expect(find.text('أضف للسلة'), findsNothing);
    expect(find.byType(CountControl), findsNothing);

    final nearer = find.text('صيدلية مسار');
    final cheaper = find.text('صيدلية المنارة');
    expect(
      tester.getTopLeft(cheaper).dy,
      lessThan(tester.getTopLeft(nearer).dy),
    );
    expect(find.text('شكري القوتلي · 0.4 كم'), findsOneWidget);
    await tester.tap(find.text('الأقرب'));
    await tester.pumpAndSettle();
    expect(
      tester.getTopLeft(nearer).dy,
      lessThan(tester.getTopLeft(cheaper).dy),
    );
  });

  testWidgets('Comparison with no offers shows an empty state', (tester) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: CompareScreen(
          item: CatalogItem('Unlisted product', '', 'medicine'),
          offers: [],
          quantity: 1,
        ),
      ),
    );
    expect(find.text('Unlisted product'), findsOneWidget);
    expect(find.text('لا توجد عروض متاحة لهذا المنتج حاليًا.'), findsOneWidget);
    expect(find.byType(ChoiceChip), findsNothing);
    expect(find.text('عرض السلة'), findsNothing);
  });

  testWidgets('Published product compares live offers and retries pagination', (
    tester,
  ) async {
    final priceResponse = Completer<http.Response>();
    final requests = <Uri>[];
    var pageTwoAttempts = 0;
    final api = AuthApi(
      MockClient((request) async {
        if (!request.url.path.endsWith('/offers')) {
          return http.Response(
            '{"data":[{"id":42,"name":"Published package","product_type":"medicine"}],"links":{"next":null}}',
            200,
          );
        }
        requests.add(request.url);
        if (request.url.queryParameters['sort'] == 'price') {
          return priceResponse.future;
        }
        if (request.url.queryParameters['page'] == '1') {
          return http.Response(
            '{"data":[{"id":1,"price":"70.25","distance_km":0.4,"pharmacy":{"id":1,"name":"Nearby pharmacy","address":"Test address","city":null}}],"links":{"next":"page2"}}',
            200,
          );
        }
        if (pageTwoAttempts++ == 0) return http.Response('{}', 500);
        return http.Response(
          '{"data":[{"id":2,"price":"55.00","distance_km":null,"pharmacy":{"id":2,"name":"Second pharmacy","address":"Other address","city":null}}],"links":{"next":null}}',
          200,
        );
      }),
      baseUrl: 'https://example.test/api/v1',
    );
    await tester.pumpWidget(
      MaterialApp(
        home: ShopScreen(userName: 'Guest', api: api, onExit: () {}),
      ),
    );
    await tester.pumpAndSettle();
    final product = find.text('Published package');
    await tester.scrollUntilVisible(
      product,
      180,
      scrollable: find.byType(Scrollable).first,
    );
    await tester.tap(product);
    await tester.pumpAndSettle();
    await tester.tap(find.widgetWithText(FilledButton, 'قارن الأسعار'));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 400));
    expect(find.byType(LinearProgressIndicator), findsOneWidget);
    expect(requests.single.path, '/api/v1/catalog/products/42/offers');
    expect(requests.single.queryParameters, containsPair('sort', 'price'));
    expect(
      requests.single.queryParameters,
      containsPair('latitude', '30.970632'),
    );
    expect(
      requests.single.queryParameters,
      containsPair('longitude', '31.166902'),
    );

    await tester.tap(find.text('الأقرب'));
    await tester.pumpAndSettle();
    expect(requests.last.queryParameters, containsPair('sort', 'distance'));
    expect(find.text('Nearby pharmacy'), findsOneWidget);
    expect(find.text('70.25 ج.م'), findsOneWidget);
    expect(find.text('Test address · 0.4 كم'), findsOneWidget);
    expect(find.text('أضف للسلة'), findsNothing);
    priceResponse.complete(
      http.Response('{"data":[],"links":{"next":null}}', 200),
    );
    await tester.pumpAndSettle();
    expect(find.text('Nearby pharmacy'), findsOneWidget);

    await tester.tap(find.text('عرض المزيد'));
    await tester.pumpAndSettle();
    expect(find.text('Nearby pharmacy'), findsOneWidget);
    await tester.tap(find.text('تعذّر تحميل العروض. حاول مرة أخرى'));
    await tester.pumpAndSettle();
    expect(requests.last.queryParameters, containsPair('page', '2'));
    expect(find.text('Second pharmacy'), findsOneWidget);
    expect(find.text('Other address · المسافة غير متاحة'), findsOneWidget);
    expect(find.text('عرض المزيد'), findsNothing);
  });

  testWidgets(
    'Slow search keeps the previous results beside a delayed spinner',
    (tester) async {
      final pending = Completer<http.Response>();
      final api = AuthApi(
        MockClient((request) async {
          if (request.url.queryParameters.containsKey('q')) {
            return pending.future;
          }
          return http.Response(
            '{"data":[{"name":"Previous result","product_type":"medicine"}],"links":{"next":null}}',
            200,
          );
        }),
        baseUrl: 'https://example.test/api/v1',
      );
      await tester.pumpWidget(
        MaterialApp(
          home: ShopScreen(userName: 'Guest', api: api, onExit: () {}),
        ),
      );
      await tester.pumpAndSettle();

      await _openMedicineSearch(tester);
      await tester.enterText(find.byType(TextField), 'missing');
      await tester.pump(const Duration(milliseconds: 500));
      await tester.pump(const Duration(milliseconds: 999));
      expect(find.text('Previous result'), findsOneWidget);
      expect(find.byType(CircularProgressIndicator), findsNothing);

      await tester.pump(const Duration(milliseconds: 1));
      expect(find.text('Previous result'), findsOneWidget);
      expect(find.byType(CircularProgressIndicator), findsOneWidget);

      pending.complete(http.Response('{"data":[],"links":{"next":null}}', 200));
      await tester.pumpAndSettle();
      expect(find.text('Previous result'), findsNothing);
      expect(find.byType(CircularProgressIndicator), findsNothing);
      expect(find.text('لم نجد نتيجة للبحث.'), findsOneWidget);
    },
  );

  testWidgets(
    'Search back restores Home and ignores a pending search response',
    (tester) async {
      final pending = Completer<http.Response>();
      final api = AuthApi(
        MockClient((request) async {
          if (request.url.queryParameters.containsKey('q')) {
            return pending.future;
          }
          return http.Response(
            '{"data":[{"name":"Home item","product_type":"medicine"}],"links":{"next":null}}',
            200,
          );
        }),
        baseUrl: 'https://example.test/api/v1',
      );
      await tester.pumpWidget(
        MaterialApp(
          home: ShopScreen(userName: 'Guest', api: api, onExit: () {}),
        ),
      );
      await tester.pumpAndSettle();
      expect(find.byType(BackButton), findsNothing);

      await _openMedicineSearch(tester);
      await tester.enterText(find.byType(TextField), 'panadol');
      await tester.pump(const Duration(milliseconds: 500));
      expect(find.text('البحث'), findsOneWidget);
      await tester.tap(find.byType(BackButton));
      await tester.pumpAndSettle();
      expect(find.text('أهلًا بيك'), findsOneWidget);
      expect(find.byType(TextField), findsNothing);
      await tester.scrollUntilVisible(
        find.text('Home item'),
        180,
        scrollable: find.byType(Scrollable).first,
      );
      expect(find.text('Home item'), findsOneWidget);
      expect(find.byType(BackButton), findsNothing);

      pending.complete(
        http.Response(
          '{"data":[{"name":"Stale result","product_type":"medicine"}],"links":{"next":null}}',
          200,
        ),
      );
      await tester.pumpAndSettle();
      expect(find.text('Home item'), findsOneWidget);
      expect(find.text('Stale result'), findsNothing);
      await _openMedicineSearch(tester);
      expect(
        tester.widget<TextField>(find.byType(TextField)).controller!.text,
        isEmpty,
      );
    },
  );

  testWidgets('Welcomes in Arabic and supports email registration', (
    tester,
  ) async {
    FlutterSecureStorage.setMockInitialValues({});
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    await tester.pumpWidget(const MyApp());
    await tester.pumpAndSettle();

    expect(
      Directionality.of(tester.element(find.text('أجزخانة'))),
      TextDirection.rtl,
    );
    await tester.tap(find.text('عندك حساب بالفعل؟ تسجيل الدخول'));
    await tester.pumpAndSettle();
    expect(find.widgetWithText(FilledButton, 'دخول'), findsOneWidget);
    await tester.tap(find.widgetWithText(TextButton, 'إنشاء حساب بالبريد'));
    await tester.pumpAndSettle();

    expect(find.widgetWithText(TextFormField, 'الاسم'), findsOneWidget);
    expect(find.widgetWithText(FilledButton, 'إنشاء الحساب'), findsOneWidget);
  });

  testWidgets('Demo verification shows errors and enters the RTL shop', (
    tester,
  ) async {
    FlutterSecureStorage.setMockInitialValues({});
    await tester.pumpWidget(const MyApp());
    await tester.pumpAndSettle();
    await tester.tap(find.text('تجربة تأكيد الهاتف'));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextField), '١٠٠٠٠٠٠٠٠٠');
    await tester.tap(find.text('إرسال كود التحقق'));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextField), '000000');
    await tester.tap(find.text('تأكيد الكود'));
    await tester.pumpAndSettle();
    expect(find.text('الكود غلط، حاول تاني'), findsOneWidget);
    await tester.enterText(find.byType(TextField), '123456');
    await tester.tap(find.text('تأكيد الكود'));
    await tester.pumpAndSettle();
    expect(find.text('أهلًا بيك'), findsOneWidget);
    expect(find.text('نسخة تجريبية'), findsOneWidget);
  });

  testWidgets('Demo supports cart, price comparison, checkout and tracking', (
    tester,
  ) async {
    FlutterSecureStorage.setMockInitialValues({});
    await tester.pumpWidget(const MyApp());
    await tester.pumpAndSettle();
    await tester.tap(find.text('تصفح النسخة التجريبية'));
    await tester.pumpAndSettle();
    await tester.tap(find.byTooltip('عرض السلة'));
    await tester.pumpAndSettle();
    expect(find.text('السلة فاضية'), findsOneWidget);
    await tester.tap(find.text('ابدأ التسوق'));
    await tester.pumpAndSettle();
    await _openMedicineSearch(tester);
    final item = find.text('دواء تجريبي');
    await tester.ensureVisible(item);
    await tester.tap(item);
    await tester.pumpAndSettle();
    await tester.tap(find.text('قارن الأسعار').last);
    await tester.pumpAndSettle();
    await tester.tap(find.text('أضف للسلة').first);
    await tester.pumpAndSettle();
    await tester.tap(find.text('عرض السلة (1)'));
    await tester.pumpAndSettle();
    await tester.tap(find.textContaining('تأكيد الطلب التجريبي'));
    await tester.pumpAndSettle();
    expect(find.text('تم تأكيد طلبك التجريبي'), findsOneWidget);
    await tester.tap(find.text('تتبّع الطلب'));
    await tester.pumpAndSettle();
    expect(find.text('تم استلام الطلب'), findsOneWidget);
  });

  testWidgets('El Mahalla offers can rank by price or distance', (
    tester,
  ) async {
    FlutterSecureStorage.setMockInitialValues({});
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    await tester.pumpWidget(const MyApp());
    await tester.pumpAndSettle();
    await tester.tap(find.text('تصفح النسخة التجريبية'));
    await tester.pumpAndSettle();

    final closest = find.text('صيدلية مسار');
    final cheapest = find.text('صيدلية المنارة');
    await tester.tap(find.text('ابحث عن صيدلية'));
    await tester.pumpAndSettle();
    await tester.tap(closest);
    await tester.pumpAndSettle();
    expect(find.text('المنتجات المدرجة للتجربة'), findsOneWidget);
    expect(find.text('شراب تجريبي'), findsOneWidget);
    expect(find.text('منتج أطفال تجريبي'), findsNothing);

    await tester.tap(find.text('دواء تجريبي'));
    await tester.pumpAndSettle();
    await tester.tap(find.widgetWithText(FilledButton, 'قارن الأسعار'));
    await tester.pumpAndSettle();
    expect(
      tester.getTopLeft(cheapest).dy,
      lessThan(tester.getTopLeft(closest).dy),
    );
    expect(find.text('55 ج.م'), findsOneWidget);
    expect(find.text('شكري القوتلي · 0.4 كم'), findsOneWidget);
    expect(find.text('صيدلية السنابل'), findsNothing);

    await tester.tap(find.text('الأقرب'));
    await tester.pumpAndSettle();
    expect(
      tester.getTopLeft(closest).dy,
      lessThan(tester.getTopLeft(cheapest).dy),
    );
    await tester.tap(find.text('أضف للسلة').first);
    await tester.pumpAndSettle();

    await tester.tap(find.byType(BackButton));
    await tester.pumpAndSettle();
    await tester.tap(find.byType(BackButton));
    await tester.pumpAndSettle();
    await tester.tap(find.text('شراب تجريبي'));
    await tester.pumpAndSettle();
    await tester.tap(find.widgetWithText(FilledButton, 'قارن الأسعار'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('أضف للسلة').first);
    await tester.pumpAndSettle();
    expect(
      find.text('اختَر نفس صيدلية السلة أو أفرغ السلة أولًا.'),
      findsOneWidget,
    );

    await tester.tap(find.text('الأقرب'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('أضف للسلة').first);
    await tester.pumpAndSettle();
    await tester.tap(find.text('عرض السلة (1)'));
    await tester.pumpAndSettle();
    expect(find.text('62 ج.م للعبوة'), findsOneWidget);
    expect(find.text('84 ج.م للعبوة'), findsOneWidget);
    expect(find.text('تأكيد الطلب التجريبي · 161 ج.م'), findsOneWidget);
  });
}

Future<void> _openMedicineSearch(WidgetTester tester) async {
  await tester.tap(find.text('ابحث عن دواء أو منتج صحي'));
  await tester.pumpAndSettle();
}
