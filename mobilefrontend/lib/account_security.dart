import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import 'auth_api.dart';

class AccountSecurity extends StatefulWidget {
  const AccountSecurity({
    super.key,
    required this.api,
    required this.token,
    required this.enablePhone,
  });

  final AuthApi api;
  final String token;
  final bool enablePhone;

  @override
  State<AccountSecurity> createState() => _AccountSecurityState();
}

class _AccountSecurityState extends State<AccountSecurity> {
  final _phone = TextEditingController();
  final _password = TextEditingController();
  final _code = TextEditingController();
  bool _working = false;
  bool _verifiedEmail = false;
  bool _verificationSent = false;
  String? _status;

  @override
  void initState() {
    super.initState();
    _run(_refresh);
  }

  @override
  void dispose() {
    _phone.dispose();
    _password.dispose();
    _code.dispose();
    super.dispose();
  }

  Future<void> _refresh() async {
    final result = await widget.api.currentUser(widget.token);
    if (mounted) {
      setState(
        () => _verifiedEmail = result['user']['email_verified_at'] != null,
      );
    }
  }

  Future<void> _run(Future<void> Function() action) async {
    setState(() {
      _working = true;
      _status = null;
    });
    try {
      await action();
    } on AuthFailure catch (error) {
      if (!mounted) return;
      setState(
        () => _status = switch (error.statusCode) {
          422 => error.message,
          429 => 'محاولات كثيرة. جرّب مرة أخرى بعد قليل.',
          503 => 'الخدمة غير متاحة حاليًا.',
          _ => 'تعذّر إتمام الطلب.',
        },
      );
    } catch (_) {
      if (mounted) setState(() => _status = 'تعذّر إتمام الطلب.');
    } finally {
      if (mounted) setState(() => _working = false);
    }
  }

  Future<void> _sendEmail() => _run(() async {
    await widget.api.sendEmailVerification(widget.token);
    if (mounted) {
      setState(
        () => _status = 'افتح رابط التأكيد في بريدك الإلكتروني ثم حدّث الحالة.',
      );
    }
  });

  Future<void> _sendPhone() => _run(() async {
    await widget.api.sendPhoneVerification(
      widget.token,
      _phone.text.trim(),
      _password.text,
    );
    if (mounted) {
      _password.clear();
      setState(() => _verificationSent = true);
    }
  });

  Future<void> _verifyPhone() => _run(() async {
    await widget.api.verifyPhone(widget.token, _code.text.trim());
    if (mounted) {
      _phone.clear();
      _code.clear();
      setState(() {
        _verificationSent = false;
        _status =
            'تم تأكيد الهاتف. يمكنك تسجيل الدخول باستخدام رقمك وكلمة المرور.';
      });
    }
  });

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('أمان الحساب')),
    body: ListView(
      padding: const EdgeInsets.all(20),
      children: [
        if (_working) const LinearProgressIndicator(),
        ListTile(
          title: const Text('البريد الإلكتروني'),
          subtitle: Text(_verifiedEmail ? 'تم التأكيد' : 'بانتظار التأكيد'),
        ),
        if (!_verifiedEmail) ...[
          FilledButton(
            onPressed: _working ? null : _sendEmail,
            child: const Text('إرسال رابط التأكيد'),
          ),
          TextButton(
            onPressed: _working ? null : () => _run(_refresh),
            child: const Text('تحديث الحالة'),
          ),
        ],
        if (widget.enablePhone && _verifiedEmail) ...[
          const SizedBox(height: 20),
          const Text('تأكيد رقم الهاتف'),
          if (_verificationSent) ...[
            TextField(
              controller: _code,
              keyboardType: TextInputType.number,
              autofillHints: const [AutofillHints.oneTimeCode],
              inputFormatters: [FilteringTextInputFormatter.digitsOnly],
              maxLength: 10,
              decoration: const InputDecoration(labelText: 'رمز التأكيد'),
            ),
            FilledButton(
              onPressed: _working ? null : _verifyPhone,
              child: const Text('تأكيد الهاتف'),
            ),
            TextButton(
              onPressed: _working
                  ? null
                  : () => setState(() => _verificationSent = false),
              child: const Text('العودة إلى رقم الهاتف'),
            ),
          ] else ...[
            TextField(
              controller: _phone,
              textDirection: TextDirection.ltr,
              keyboardType: TextInputType.phone,
              decoration: const InputDecoration(labelText: 'رقم الهاتف'),
            ),
            TextField(
              controller: _password,
              obscureText: true,
              decoration: const InputDecoration(
                labelText: 'كلمة المرور الحالية',
              ),
            ),
            FilledButton(
              onPressed: _working ? null : _sendPhone,
              child: const Text('إرسال رمز التأكيد'),
            ),
          ],
        ],
        if (_status != null) Text(_status!, semanticsLabel: _status),
      ],
    ),
  );
}
