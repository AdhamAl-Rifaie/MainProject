import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:mobilefrontend/auth_api.dart';
import 'package:mobilefrontend/catalog_item.dart';

void main() {
  test(
    'Account recovery and verification handle empty success responses',
    () async {
      final paths = <String>[];
      final api = AuthApi(
        MockClient((request) async {
          expect(request.method, 'POST');
          paths.add(request.url.path);
          if (request.url.path.endsWith('/forgot-password')) {
            expect(request.body, contains('customer@example.test'));
            expect(request.headers['authorization'], isNull);
          } else {
            expect(request.headers['authorization'], 'Bearer test-token');
          }
          return http.Response('', 204);
        }),
        baseUrl: 'https://example.test/api/v1',
      );

      await api.requestPasswordReset('customer@example.test');
      await api.sendEmailVerification('test-token');
      await api.sendPhoneVerification('test-token', '01000000000', 'password');
      await api.verifyPhone('test-token', '000001');

      expect(paths, [
        '/api/v1/forgot-password',
        '/api/v1/email/verification-notification',
        '/api/v1/phone/verification',
        '/api/v1/phone/verification/check',
      ]);
    },
  );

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

  test('Prescription submission uploads an image and a retry key', () async {
    final api = AuthApi(
      MockClient((request) async {
        expect(request.url.path, '/api/v1/prescription-requests');
        expect(request.method, 'POST');
        expect(request.headers['authorization'], 'Bearer test-token');
        expect(
          request.headers['content-type'],
          startsWith('multipart/form-data;'),
        );
        expect(request.body, contains('name="pharmacy_id"\r\n\r\n4'));
        expect(
          request.body,
          contains('name="submission_key"\r\n\r\nrequest-1'),
        );
        expect(
          request.body,
          contains('name="image"; filename="synthetic.png"'),
        );
        return http.Response('{"data":{"id":42}}', 201);
      }),
      baseUrl: 'https://example.test/api/v1',
    );

    final result = await api.submitPrescription(
      'test-token',
      pharmacyId: 4,
      submissionKey: 'request-1',
      image: [1, 2, 3],
      filename: 'synthetic.png',
    );
    expect(result['data']['id'], 42);
  });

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
