import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mobilefrontend/support.dart';

void main() {
  testWidgets('Support opens an email draft with the order number', (
    tester,
  ) async {
    Uri? opened;
    await tester.pumpWidget(
      MaterialApp(
        home: SupportScreen(
          orderId: 12,
          email: 'support@example.test',
          openEmail: (uri) async {
            opened = uri;
            return false;
          },
        ),
      ),
    );
    await tester.tap(find.text('إرسال بريد للدعم'));
    await tester.pumpAndSettle();
    expect(opened?.scheme, 'mailto');
    expect(opened?.path, 'support@example.test');
    expect(opened?.queryParameters['subject'], contains('#12'));
    expect(find.text('نسخ بريد الدعم'), findsOneWidget);
  });

  testWidgets(
    'Support shows the order reference when contact is unconfigured',
    (tester) async {
      await tester.pumpWidget(
        const MaterialApp(home: SupportScreen(orderId: 34, email: '')),
      );
      expect(find.text('طلب #34'), findsOneWidget);
      expect(find.text('نسخ رقم الطلب'), findsOneWidget);
      expect(find.text('إرسال بريد للدعم'), findsNothing);
    },
  );
}
