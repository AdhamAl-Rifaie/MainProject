import 'dart:async';
import 'dart:convert';

import 'package:file_selector_platform_interface/file_selector_platform_interface.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:mobilefrontend/auth_api.dart';
import 'package:mobilefrontend/prescription_requests.dart';
import 'package:mobilefrontend/public_pharmacy.dart';

void main() {
  testWidgets('Customer selects a prescription image and sends it', (
    tester,
  ) async {
    final previousSelector = FileSelectorPlatform.instance;
    FileSelectorPlatform.instance = _SyntheticFileSelector();
    addTearDown(() => FileSelectorPlatform.instance = previousSelector);

    final uploads = <http.Request>[];
    final api = AuthApi(
      MockClient((request) async {
        uploads.add(request);
        return http.Response('{"data":{"id":42}}', 201);
      }),
      baseUrl: 'https://example.test/api/v1',
    );
    final navigator = GlobalKey<NavigatorState>();
    await tester.pumpWidget(
      MaterialApp(navigatorKey: navigator, home: const Scaffold()),
    );
    bool? submitted;
    unawaited(
      navigator.currentState!
          .push<bool>(
            MaterialPageRoute(
              builder: (_) => SubmitPrescriptionScreen(
                api: api,
                token: 'test-token',
                pharmacy: const PublicPharmacy(
                  id: 4,
                  name: 'Pharmacy',
                  address: '',
                ),
              ),
            ),
          )
          .then<void>((value) => submitted = value),
    );
    await tester.pumpAndSettle();

    await tester.tap(find.text('اختر صورة الروشتة'));
    await tester.pumpAndSettle();
    expect(find.byType(Image), findsOneWidget);
    await tester.tap(find.text('إرسال للصيدلية'));
    await tester.pumpAndSettle();
    expect(uploads, hasLength(1));
    expect(uploads.single.url.path, '/api/v1/prescription-requests');
    expect(
      latin1.decode(uploads.single.bodyBytes),
      contains('filename="synthetic.png"'),
    );
    expect(submitted, isTrue);
  });
}

class _SyntheticFileSelector extends FileSelectorPlatform {
  @override
  Future<XFile?> openFile({
    List<XTypeGroup>? acceptedTypeGroups,
    String? initialDirectory,
    String? confirmButtonText,
  }) async => XFile.fromData(
    base64Decode(
      'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFAAH/iZk9HQAAAABJRU5ErkJggg==',
    ),
    path: 'synthetic.png',
    name: 'synthetic.png',
  );
}
