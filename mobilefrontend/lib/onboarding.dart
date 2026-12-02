import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import 'app_theme.dart';

class WelcomeScreen extends StatelessWidget {
  const WelcomeScreen({
    super.key,
    required this.onDemo,
    required this.onSignIn,
    this.onRegister,
    this.onBrowse,
    this.showPhoneDemo = false,
  });
  final VoidCallback onDemo;
  final VoidCallback onSignIn;
  final VoidCallback? onRegister;
  final VoidCallback? onBrowse;
  final bool showPhoneDemo;

  Future<void> _previewPhone(BuildContext context) async {
    final completed = await Navigator.of(context)
        .push<bool>(MaterialPageRoute(builder: (_) => const PhonePreview()));
    if (completed == true && context.mounted) onDemo();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: const BrandBar(),
    body: Center(
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(24),
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 430),
          child: Column(
            children: [
              Image.asset(
                'assets/images/welcome.png',
                excludeFromSemantics: true,
              ),
              const SizedBox(height: 12),
              const Text(
                'كل احتياجاتك الصحية\nفي مكان واحد',
                style: heading,
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 10),
              const Text(
                'اطلب من صيدليات قريبة منك، وقارن الأسعار بسهولة.',
                style: bodyMuted,
                textAlign: TextAlign.center,
              ),
            ],
          ),
        ),
      ),
    ),
    bottomNavigationBar: PageAction(
      label: onRegister == null ? 'تصفح النسخة التجريبية' : 'إنشاء حساب جديد',
      onPressed: onRegister ?? onDemo,
      secondary: Column(
        children: [
          if (onBrowse != null)
            TextButton(onPressed: onBrowse, child: const Text('تصفح الكتالوج')),
          TextButton(
            onPressed: onSignIn,
            child: const Text('عندك حساب بالفعل؟ تسجيل الدخول'),
          ),
          if (onRegister != null)
            TextButton(
              onPressed: onDemo,
              child: const Text('تصفح النسخة التجريبية'),
            ),
          if (showPhoneDemo)
            TextButton(
              onPressed: () => _previewPhone(context),
              child: const Text('تجربة تأكيد الهاتف'),
            ),
        ],
      ),
    ),
  );
}

class BrandBar extends StatelessWidget implements PreferredSizeWidget {
  const BrandBar({super.key, this.back = false});
  final bool back;

  @override
  Size get preferredSize => const Size.fromHeight(kToolbarHeight);

  @override
  Widget build(BuildContext context) => AppBar(
    automaticallyImplyLeading: back,
    centerTitle: false,
    title: const Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Text('أجزخانة'),
        SizedBox(width: 7),
        Icon(Icons.medication_rounded, color: blue, size: 21),
      ],
    ),
  );
}

class PhonePreview extends StatefulWidget {
  const PhonePreview({super.key});

  @override
  State<PhonePreview> createState() => _PhonePreviewState();
}

class _PhonePreviewState extends State<PhonePreview> {
  final _phone = TextEditingController();
  final _code = TextEditingController();
  bool _verify = false;
  bool _error = false;

  @override
  void dispose() {
    _phone.dispose();
    _code.dispose();
    super.dispose();
  }

  String _digits(String input) {
    const arabic = '٠١٢٣٤٥٦٧٨٩';
    return input.replaceAllMapped(
      RegExp('[٠-٩]'),
      (match) => arabic.indexOf(match[0]!).toString(),
    );
  }

  void _advance() {
    if (_verify && _digits(_code.text) == '123456') {
      Navigator.of(context).pop(true);
      return;
    }
    setState(() {
      _error =
          _verify || !RegExp(r'^1[0-9]{9}$').hasMatch(_digits(_phone.text));
      if (!_error) _verify = true;
    });
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: const BrandBar(back: true),
    body: Center(
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(20),
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 430),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (_verify)
                const Icon(Icons.verified_user_outlined, color: blue, size: 42),
              const SizedBox(height: 18),
              Text(
                _verify ? 'تأكيد الموبايل' : 'إنشاء حساب جديد',
                style: heading,
                textAlign: _verify ? TextAlign.center : TextAlign.start,
              ),
              const SizedBox(height: 8),
              Text(
                _verify
                    ? 'استخدم كود التجربة 123456. لم تُرسل رسالة.'
                    : 'أهلًا بيك في أجزخانة. جرّب الشاشة برقم تجريبي.',
                style: bodyMuted,
                textAlign: _verify ? TextAlign.center : TextAlign.start,
              ),
              const SizedBox(height: 20),
              if (_verify) ...[
                _codeInput(),
                if (_error)
                  const Padding(
                    padding: EdgeInsets.only(top: 8),
                    child: Text(
                      'الكود غلط، حاول تاني',
                      textAlign: TextAlign.center,
                      style: TextStyle(color: Colors.red),
                    ),
                  ),
              ] else
                TextField(
                  controller: _phone,
                  textDirection: TextDirection.ltr,
                  keyboardType: TextInputType.phone,
                  maxLength: 10,
                  inputFormatters: [
                    FilteringTextInputFormatter.allow(RegExp('[0-9٠-٩]')),
                  ],
                  decoration: InputDecoration(
                    labelText: 'رقم الموبايل',
                    hintText: '10XXXXXXXX',
                    prefix: const Text(
                      '+20 ',
                      textDirection: TextDirection.ltr,
                    ),
                    counterText: '',
                    errorText: _error ? 'اكتب ١٠ أرقام تبدأ بـ١.' : null,
                  ),
                  onChanged: (_) {
                    if (_error) setState(() => _error = false);
                  },
                ),
              if (_verify)
                TextButton(
                  onPressed: () => setState(() {
                    _verify = false;
                    _error = false;
                    _code.clear();
                  }),
                  child: const Text('تغيير رقم الموبايل'),
                ),
            ],
          ),
        ),
      ),
    ),
    bottomNavigationBar: PageAction(
      label: _verify ? 'تأكيد الكود' : 'إرسال كود التحقق',
      onPressed: _advance,
    ),
  );

  Widget _codeInput() => Directionality(
    textDirection: TextDirection.ltr,
    child: SizedBox(
      height: 52,
      child: Stack(
        fit: StackFit.expand,
        children: [
          Row(
            children: [
              for (int index = 0; index < 6; index++)
                Expanded(
                  child: Container(
                    margin: const EdgeInsets.symmetric(horizontal: 3),
                    alignment: Alignment.center,
                    decoration: BoxDecoration(
                      color: _error ? const Color(0xfffff2f2) : Colors.white,
                      border: Border.all(
                        color: _error ? Colors.red.shade300 : border,
                      ),
                      borderRadius: BorderRadius.circular(11),
                    ),
                    child: Text(
                      index < _code.text.length ? _code.text[index] : '',
                      style: subheading,
                    ),
                  ),
                ),
            ],
          ),
          Opacity(
            opacity: 0,
            alwaysIncludeSemantics: true,
            child: TextField(
              controller: _code,
              keyboardType: TextInputType.number,
              maxLength: 6,
              inputFormatters: [
                FilteringTextInputFormatter.allow(RegExp('[0-9٠-٩]')),
              ],
              decoration: const InputDecoration(
                labelText: 'كود التحقق',
                counterText: '',
              ),
              onChanged: (_) => setState(() => _error = false),
            ),
          ),
        ],
      ),
    ),
  );
}
