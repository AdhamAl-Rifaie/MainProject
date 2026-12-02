import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:mobilefrontend/account_security.dart';
import 'package:mobilefrontend/auth_api.dart';

void main() {
  testWidgets(
    'Phone enrollment appears after email verification and accepts an SMS code',
    (tester) async {
      var emailVerified = false;
      final api = AuthApi(
        MockClient((request) async {
          switch (request.url.path) {
            case '/api/v1/user':
              return http.Response(
                emailVerified
                    ? '{"user":{"email_verified_at":"2026-12-02"}}'
                    : '{"user":{}}',
                200,
              );
            case '/api/v1/email/verification-notification':
            case '/api/v1/phone/verification':
              return http.Response('', 204);
            case '/api/v1/phone/verification/check':
              expect(request.body, contains('"code":"000001"'));
              return http.Response('', 204);
          }
          throw StateError('Unexpected request path');
        }),
        baseUrl: 'https://example.test/api/v1',
      );

      await tester.pumpWidget(
        MaterialApp(
          home: AccountSecurity(
            api: api,
            token: 'test-token',
            enablePhone: true,
          ),
        ),
      );
      await tester.pumpAndSettle();
      expect(find.text('تأكيد رقم الهاتف'), findsNothing);
      await tester.tap(find.text('إرسال رابط التأكيد'));
      await tester.pumpAndSettle();
      emailVerified = true;
      await tester.tap(find.text('تحديث الحالة'));
      await tester.pumpAndSettle();

      await tester.enterText(
        find.widgetWithText(TextField, 'رقم الهاتف'),
        '01000000000',
      );
      await tester.enterText(
        find.widgetWithText(TextField, 'كلمة المرور الحالية'),
        'password',
      );
      await tester.tap(find.text('إرسال رمز التأكيد'));
      await tester.pumpAndSettle();
      await tester.enterText(
        find.widgetWithText(TextField, 'رمز التأكيد'),
        '000001',
      );
      await tester.tap(find.text('تأكيد الهاتف'));
      await tester.pumpAndSettle();
      expect(find.textContaining('تم تأكيد الهاتف'), findsOneWidget);
    },
  );
}
