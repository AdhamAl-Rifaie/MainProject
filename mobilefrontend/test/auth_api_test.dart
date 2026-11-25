import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:mobilefrontend/auth_api.dart';
import 'package:mobilefrontend/catalog_item.dart';

void main() {
  test('Reads a page of published catalog variants', () async {
    final api = AuthApi(
      MockClient((request) async {
        expect(request.url.path, '/api/v1/catalog/products');
        expect(request.url.queryParameters, {'per_page': '24', 'page': '2'});
        return http.Response(
          '{"data":[{"name":"منتج","product_type":"medicine","package_quantity":"10.000000","package_unit":"قطعة"}],"links":{"next":null}}',
          200,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      }),
      baseUrl: 'https://example.test/api/v1',
    );
    final response = await api.catalogPage(2);
    final item = CatalogItem.fromJson(
      (response['data'] as List).first as Map<String, dynamic>,
    );
    expect(item.name, 'منتج');
    expect(item.subtitle, '10 قطعة');
  });

  test(
    'Authenticated requests send the bearer token without redirects',
    () async {
      final api = AuthApi(
        MockClient((request) async {
          expect(request.url.toString(), 'https://example.test/api/user');
          expect(request.headers['authorization'], 'Bearer test-token');
          expect(request.followRedirects, isFalse);
          return http.Response('{"user":{"name":"Customer"}}', 200);
        }),
        baseUrl: 'https://example.test/api',
      );

      final result = await api.currentUser('test-token');
      expect(result['user']['name'], 'Customer');
    },
  );

  test(
    'Revoked sessions and rate-limited login return actionable errors',
    () async {
      final api = AuthApi(
        MockClient((request) async {
          if (request.url.path.endsWith('/user')) {
            return http.Response('{}', 401);
          }
          expect(request.body, contains('"email":"customer@example.test"'));
          return http.Response('{}', 429);
        }),
        baseUrl: 'https://example.test/api',
      );

      await expectLater(
        api.currentUser('revoked'),
        throwsA(
          isA<AuthFailure>().having(
            (error) => error.sessionEnded,
            'session ended',
            isTrue,
          ),
        ),
      );
      await expectLater(
        api.signIn('customer@example.test', 'example'),
        throwsA(
          isA<AuthFailure>().having((error) => error.statusCode, 'status', 429),
        ),
      );
    },
  );
}
