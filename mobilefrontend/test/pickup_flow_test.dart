import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:mobilefrontend/auth_api.dart';
import 'package:mobilefrontend/public_pharmacy.dart';
import 'package:mobilefrontend/shop.dart';

void main() {
  testWidgets(
    'Customer browses a pharmacy, places an order and refreshes tracking',
    (tester) async {
      tester.view.physicalSize = const Size(390, 844);
      tester.view.devicePixelRatio = 1;
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);
      const product = {
        'id': 4,
        'name': 'Demo medication',
        'product_type': 'medicine',
      };
      const photo = 'https://example.test/station.jpg';
      const pharmacy = {
        'id': 7,
        'name': 'Demo pharmacy',
        'address': 'Station',
        'image_url': photo,
      };
      final orders = <Map<String, dynamic>>[];
      var status = 'pending_confirmation';
      String? pharmacySearch;

      Map<String, Object> page(List<Object> rows) => {
        'data': rows,
        'links': {'next': null},
      };
      final api = AuthApi(
        MockClient((request) async {
          final payload = switch ((request.method, request.url.path)) {
            ('GET', '/api/v1/catalog/products') => page([product]),
            ('GET', '/api/v1/pharmacies/nearby') => page([
              {...pharmacy, 'distance_km': 0.4, 'active_offers_count': 1},
            ]),
            ('GET', '/api/v1/pharmacies') => page([
              if ((pharmacySearch = request.url.queryParameters['q']) == null ||
                  pharmacySearch == 'Station')
                pharmacy,
            ]),
            ('GET', '/api/v1/pharmacies/7/products') => page([
              {'id': 9, 'price': '34.50', 'product': product},
            ]),
            ('GET', '/api/v1/catalog/products/4/offers') => page([
              {
                'id': 9,
                'price': '34.50',
                'distance_km': 0.4,
                'pharmacy': pharmacy,
              },
            ]),
            ('POST', '/api/v1/orders') => _submit(request, orders),
            ('GET', '/api/v1/orders/12') => {
              'data': {
                'id': 12,
                'pharmacy_name': 'Demo pharmacy',
                'status': status,
                'total_minor': 3450,
                'history': [
                  {'status': status, 'at': '2026-11-28T10:00:00Z'},
                ],
                'items': [
                  {
                    'product_name': 'Demo medication',
                    'quantity': 1,
                    'unit_price_minor': 3450,
                  },
                ],
              },
            },
            ('GET', '/api/v1/orders') => page([
              if (orders.isNotEmpty)
                {'id': 12, 'pharmacy_name': 'Demo pharmacy', 'status': status},
            ]),
            _ => throw StateError('Unexpected request ${request.url.path}'),
          };
          return http.Response(jsonEncode(payload), 200);
        }),
        baseUrl: 'https://example.test/api/v1',
      );
      await tester.pumpWidget(
        MaterialApp(
          home: ShopScreen(
            api: api,
            token: 'test-token',
            userName: 'Customer',
            onExit: () {},
          ),
        ),
      );
      await tester.pumpAndSettle();
      expect(find.byType(TextField), findsNothing);
      expect(find.text('34.50 ج.م'), findsOneWidget);
      await tester.scrollUntilVisible(
        find.byType(PharmacyPhoto),
        150,
        scrollable: find.byType(Scrollable).first,
      );
      expect(find.text('العروض النشطة · 1'), findsOneWidget);
      expect(
        tester.widget<PharmacyPhoto>(find.byType(PharmacyPhoto)).url,
        photo,
      );
      await tester.tap(
        find
            .ancestor(
              of: find.byType(PharmacyPhoto),
              matching: find.byType(InkWell),
            )
            .first,
      );
      await tester.pumpAndSettle();
      expect(find.text('المنتجات المدرجة'), findsOneWidget);
      expect(
        tester.widget<PharmacyPhoto>(find.byType(PharmacyPhoto)).url,
        photo,
      );
      await tester.pageBack();
      await tester.pumpAndSettle();
      await tester.ensureVisible(find.text('ابحث عن صيدلية'));
      await tester.tap(find.text('ابحث عن صيدلية'));
      await tester.pumpAndSettle();
      await tester.enterText(find.byType(TextField), 'Station');
      await tester.pump(const Duration(milliseconds: 400));
      await tester.pumpAndSettle();
      expect(pharmacySearch, 'Station');
      await tester.tap(find.text('Demo pharmacy'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Demo medication'));
      await tester.pumpAndSettle();
      await tester.tap(find.widgetWithText(FilledButton, 'قارن الأسعار'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('أضف للسلة'));
      await tester.pumpAndSettle();
      await tester.tap(find.byTooltip('عرض السلة'));
      await tester.pumpAndSettle();
      await tester.tap(find.textContaining('إرسال طلب الاستلام'));
      await tester.pumpAndSettle();
      expect(find.text('تتبّع طلب #12'), findsOneWidget);
      expect(find.text('بانتظار تأكيد الصيدلية'), findsWidgets);
      expect(orders, hasLength(1));

      status = 'ready_for_pickup';
      await tester.tap(find.byTooltip('تحديث الحالة'));
      await tester.pumpAndSettle();
      expect(find.text('جاهز للاستلام'), findsWidgets);
      status = 'out_for_delivery';
      await tester.tap(find.byTooltip('تحديث الحالة'));
      await tester.pumpAndSettle();
      expect(find.text('خرج للتوصيل'), findsWidgets);
      await tester.pageBack();
      await tester.pumpAndSettle();
      expect(find.text('طلب #12 · Demo pharmacy'), findsOneWidget);
      expect(find.text('إلغاء الطلب'), findsNothing);
      await tester.tap(find.text('تواصل مع الدعم'));
      await tester.pumpAndSettle();
      expect(find.text('المساعدة والدعم'), findsOneWidget);
      expect(find.text('طلب #12'), findsOneWidget);
      expect(orders, hasLength(1));
      await tester.pageBack();
      await tester.pumpAndSettle();
      await tester.tap(find.widgetWithText(NavigationDestination, 'الرئيسية'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('طلب #12 · خرج للتوصيل'));
      await tester.pumpAndSettle();
      expect(find.text('تتبّع طلب #12'), findsOneWidget);
      status = 'delivered';
      await tester.tap(find.byTooltip('تحديث الحالة'));
      await tester.pumpAndSettle();
      expect(find.text('تم التوصيل'), findsWidgets);
    },
  );
}

Map<String, Object> _submit(
  http.Request request,
  List<Map<String, dynamic>> orders,
) {
  expect(request.headers['Authorization'], 'Bearer test-token');
  final order = jsonDecode(request.body) as Map<String, dynamic>;
  expect(order['pharmacy_id'], 7);
  expect(order['checkout_key'], matches(RegExp(r'^[0-9a-f-]{36}$')));
  expect(order['items'], [
    {'listing_id': 9, 'quantity': 1, 'unit_price_minor': 3450},
  ]);
  orders.add(order);
  return {
    'data': {'id': 12},
  };
}
