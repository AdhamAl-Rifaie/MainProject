import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;

import 'app_theme.dart';
import 'account_security.dart';
import 'auth_api.dart';
import 'onboarding.dart';
import 'shop.dart';

void main() => runApp(const MyApp());

class MyApp extends StatelessWidget {
  const MyApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'أجزخانة',
      debugShowCheckedModeBanner: false,
      locale: const Locale('ar', 'EG'),
      supportedLocales: const [Locale('ar', 'EG')],
      localizationsDelegates: GlobalMaterialLocalizations.delegates,
      theme: appTheme,
      home: const AccountScreen(),
    );
  }
}

class AccountScreen extends StatefulWidget {
  const AccountScreen({super.key});

  @override
  State<AccountScreen> createState() => _AccountScreenState();
}

class _AccountScreenState extends State<AccountScreen> {
  static final _apiBase = const bool.hasEnvironment('API_BASE_URL')
      ? const String.fromEnvironment('API_BASE_URL')
      : kDebugMode
      ? (!kIsWeb && defaultTargetPlatform == TargetPlatform.android
            ? 'http://10.0.2.2:8000/api/v1'
            : 'http://127.0.0.1:8000/api/v1')
      : '';
  static final _storageKey = 'pharmacy-marketplace.token.$_apiBase';
  static const _storage = FlutterSecureStorage();
  static const _phoneEnabled = bool.fromEnvironment(
    'ENABLE_PHONE_VERIFICATION',
  );

  final _client = http.Client();
  final _form = GlobalKey<FormState>();
  final _name = TextEditingController();
  final _email = TextEditingController();
  final _password = TextEditingController();
  final _phone = TextEditingController();
  late final _api = AuthApi(_client, baseUrl: _apiBase);
  late final AppLifecycleListener _lifecycle;
  Timer? _heartbeat;
  String? _token;
  String? _userName;
  String? _role;
  String? _error;
  bool _registering = false;
  bool _recovering = false;
  bool _phoneLogin = false;
  bool _resetSent = false;
  bool _busy = true;
  bool _checking = false;
  bool _showAuth = false;
  bool _demo = false;
  bool _browsing = false;

  @override
  void initState() {
    super.initState();
    _lifecycle = AppLifecycleListener(
      onResume: _startHeartbeat,
      onHide: () => _heartbeat?.cancel(),
      onPause: () => _heartbeat?.cancel(),
    );
    unawaited(_restore());
  }

  @override
  void dispose() {
    _heartbeat?.cancel();
    _lifecycle.dispose();
    _client.close();
    _name.dispose();
    _email.dispose();
    _password.dispose();
    _phone.dispose();
    super.dispose();
  }

  Future<void> _restore() => _run(() async {
    _token = await _storage.read(key: _storageKey);
    await _checkSession(showNetworkError: true);
    _startHeartbeat(checkNow: false);
  });

  void _startHeartbeat({bool checkNow = true}) {
    _heartbeat?.cancel();
    if (!mounted || _token == null || _userName == null) return;
    if (checkNow) unawaited(_checkSession());
    _heartbeat = Timer.periodic(
      const Duration(minutes: 2),
      (_) => unawaited(_checkSession()),
    );
  }

  Future<void> _checkSession({bool showNetworkError = false}) async {
    final token = _token;
    if (token == null || _checking) return;
    _checking = true;
    try {
      final result = await _api.currentUser(token);
      if (mounted && _token == token) {
        setState(() {
          _userName = result['user']['name'] as String;
          _role = result['user']['role'] as String?;
        });
      }
    } on AuthFailure catch (error) {
      if (_token == token && error.sessionEnded) {
        await _clearSession();
        if (mounted) setState(() => _error = _localizedError(error));
      } else if (showNetworkError) {
        rethrow;
      }
    } catch (_) {
      if (showNetworkError) rethrow;
    } finally {
      _checking = false;
    }
  }

  Future<void> _submit() async {
    if (!_form.currentState!.validate()) return;
    await _run(() async {
      final email = _email.text.trim();
      final password = _password.text;
      if (_recovering) {
        await _api.requestPasswordReset(email);
        if (mounted) setState(() => _resetSent = true);
        return;
      }
      final result = _registering
          ? await _api.register(_name.text.trim(), email, password)
          : _phoneLogin
          ? await _api.signInWithPhone(_phone.text.trim(), password)
          : await _api.signIn(email, password);
      final token = result['token'] as String;
      await _storage.write(key: _storageKey, value: token);
      if (!mounted) return;
      _password.clear();
      setState(() {
        _token = token;
        _userName = result['user']['name'] as String;
        _role = result['user']['role'] as String?;
      });
      _startHeartbeat(checkNow: false);
    });
  }

  Future<void> _signOut() => _run(() async {
    final token = _token;
    if (token != null) {
      try {
        await _api.signOut(token);
      } on AuthFailure catch (error) {
        if (!error.sessionEnded) rethrow;
      }
    }
    await _clearSession();
  });

  Future<void> _clearSession() async {
    await _storage.delete(key: _storageKey);
    _heartbeat?.cancel();
    if (!mounted) return;
    setState(() {
      _token = null;
      _userName = null;
      _role = null;
    });
  }

  Future<void> _run(Future<void> Function() operation) async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await operation();
    } on AuthFailure catch (error) {
      if (mounted) _setError(_localizedError(error));
    } catch (_) {
      if (mounted) {
        _setError('تعذّر الاتصال. حاول مرة أخرى.');
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  void _setError(String message) {
    setState(() => _error = message);
    if (_userName != null) {
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(message)));
    }
  }

  String _localizedError(AuthFailure error) {
    if (error.sessionEnded) return 'انتهت الجلسة. سجّل الدخول مرة أخرى.';
    return switch (error.statusCode) {
      429 => 'محاولات كثيرة. جرّب مرة أخرى بعد دقيقة.',
      422 when _recovering => 'تحقّق من عنوان البريد الإلكتروني.',
      422 when _phoneLogin => 'رقم الهاتف أو كلمة المرور غير صحيحة.',
      422 when _registering =>
        'تعذّر إنشاء الحساب. تأكّد من البيانات أو سجّل الدخول.',
      422 => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.',
      null => 'عنوان خادم التطبيق غير مهيأ.',
      _ => 'تعذّر إتمام الطلب. حاول مرة أخرى.',
    };
  }

  @override
  Widget build(BuildContext context) {
    if (_demo || _browsing || _userName != null) {
      return ShopScreen(
        key: ValueKey((_demo, _browsing)),
        userName: _userName ?? 'زائر أجزخانة',
        api: _demo ? null : _api,
        includeImportedSearch:
            kDebugMode &&
            const bool.fromEnvironment('ENABLE_STAGED_CATALOG_PREVIEW'),
        token: !_demo && _role == 'customer' ? _token : null,
        enablePrescriptions:
            kDebugMode ||
            const bool.fromEnvironment('ENABLE_PRESCRIPTION_REQUESTS'),
        isGuest: _browsing,
        onAccountSecurity: _token == null || _demo || _browsing
            ? null
            : () {
                Navigator.of(context).push(
                  MaterialPageRoute<void>(
                    builder: (_) => AccountSecurity(
                      api: _api,
                      token: _token!,
                      enablePhone: _phoneEnabled,
                    ),
                  ),
                );
              },
        onExit: _demo || _browsing
            ? () => setState(() {
                _demo = false;
                _browsing = false;
              })
            : () {
                if (!_busy) unawaited(_signOut());
              },
      );
    }

    if (!_showAuth && _token == null) {
      return WelcomeScreen(
        onRegister: _apiBase.isEmpty
            ? null
            : () => setState(() {
                _showAuth = true;
                _registering = true;
                _error = null;
              }),
        showPhoneDemo: kDebugMode,
        onBrowse: _apiBase.isEmpty
            ? null
            : () => setState(() => _browsing = true),
        onDemo: () => setState(() => _demo = true),
        onSignIn: () => setState(() {
          _showAuth = true;
          _registering = false;
          _error = null;
        }),
      );
    }

    return Scaffold(
      appBar: AppBar(
        title: const Text('أجزخانة'),
        leading: IconButton(
          icon: const BackButtonIcon(),
          tooltip: 'الرجوع للرئيسية',
          onPressed: _token != null
              ? null
              : () => setState(() {
                  _showAuth = false;
                  _registering = false;
                  _recovering = false;
                  _phoneLogin = false;
                  _password.clear();
                }),
        ),
      ),
      body: Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(24),
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 400),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                if (_busy) const LinearProgressIndicator(),
                if (_error case final error?)
                  Padding(
                    padding: const EdgeInsets.symmetric(vertical: 12),
                    child: Text(
                      error,
                      style: TextStyle(
                        color: Theme.of(context).colorScheme.error,
                      ),
                    ),
                  ),
                if (_token != null) ...[
                  const Text('أعد الاتصال للتحقق من جلستك.', style: bodyMuted),
                  FilledButton(
                    onPressed: _busy ? null : _restore,
                    child: const Text('حاول مرة أخرى'),
                  ),
                  TextButton(
                    onPressed: _busy ? null : _signOut,
                    child: const Text('تسجيل الخروج'),
                  ),
                ] else
                  _credentials(context),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _credentials(BuildContext context) {
    return Form(
      key: _form,
      child: AutofillGroup(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              _recovering
                  ? 'استعادة كلمة المرور'
                  : _registering
                  ? 'إنشاء حساب بالبريد'
                  : 'تسجيل الدخول',
              style: heading,
            ),
            const SizedBox(height: 8),
            const SizedBox(height: 16),
            if (_registering)
              TextFormField(
                controller: _name,
                autofillHints: const [AutofillHints.name],
                decoration: const InputDecoration(labelText: 'الاسم'),
                validator: (value) =>
                    value!.trim().isEmpty ? 'أدخل اسمك.' : null,
              ),
            if (_registering) const SizedBox(height: 10),
            if (!_phoneLogin)
              TextFormField(
                controller: _email,
                autofillHints: const [AutofillHints.email],
                keyboardType: TextInputType.emailAddress,
                textDirection: TextDirection.ltr,
                decoration: const InputDecoration(
                  labelText: 'البريد الإلكتروني',
                ),
                validator: (value) =>
                    value!.trim().isEmpty ? 'أدخل بريدك الإلكتروني.' : null,
              ),
            if (_phoneLogin)
              TextFormField(
                controller: _phone,
                autofillHints: const [AutofillHints.telephoneNumber],
                keyboardType: TextInputType.phone,
                textDirection: TextDirection.ltr,
                decoration: const InputDecoration(labelText: 'رقم الهاتف'),
                validator: (value) =>
                    value!.trim().isEmpty ? 'أدخل رقم الهاتف.' : null,
              ),
            const SizedBox(height: 10),
            if (!_recovering)
              TextFormField(
                controller: _password,
                autofillHints: [
                  _registering
                      ? AutofillHints.newPassword
                      : AutofillHints.password,
                ],
                obscureText: true,
                decoration: const InputDecoration(labelText: 'كلمة المرور'),
                validator: (value) {
                  if (value!.isEmpty) return 'أدخل كلمة المرور.';
                  if (_registering && value.length < 8) {
                    return 'استخدم ٨ أحرف على الأقل.';
                  }
                  return null;
                },
              ),
            if (_recovering && _resetSent)
              const Text(
                'إذا كان بريدك مرتبطًا بحساب نشط، فسيصلك رابط الاستعادة.',
              ),
            const SizedBox(height: 16),
            FilledButton(
              onPressed: _busy ? null : _submit,
              child: Text(
                _recovering
                    ? 'إرسال رابط الاستعادة'
                    : _registering
                    ? 'إنشاء الحساب'
                    : 'دخول',
              ),
            ),
            if (!_registering && !_recovering && !_phoneLogin)
              TextButton(
                onPressed: _busy
                    ? null
                    : () => setState(() {
                        _recovering = true;
                        _resetSent = false;
                        _error = null;
                      }),
                child: const Text('نسيت كلمة المرور؟'),
              ),
            if (_phoneEnabled && !_registering && !_recovering)
              TextButton(
                onPressed: _busy
                    ? null
                    : () => setState(() {
                        _phoneLogin = !_phoneLogin;
                        _error = null;
                      }),
                child: Text(
                  _phoneLogin
                      ? 'تسجيل الدخول بالبريد'
                      : 'تسجيل الدخول برقم الهاتف',
                ),
              ),
            TextButton(
              onPressed: _busy
                  ? null
                  : () => setState(() {
                      _registering = !_registering && !_recovering;
                      _recovering = false;
                      _phoneLogin = false;
                      _error = null;
                      _password.clear();
                    }),
              child: Text(
                _registering || _recovering
                    ? 'العودة لتسجيل الدخول'
                    : 'إنشاء حساب بالبريد',
              ),
            ),
          ],
        ),
      ),
    );
  }
}
