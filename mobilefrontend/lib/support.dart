import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:url_launcher/url_launcher.dart';

import 'app_theme.dart';

class SupportScreen extends StatelessWidget {
  const SupportScreen({
    super.key,
    this.orderId,
    this.email = const String.fromEnvironment('SUPPORT_EMAIL'),
    this.openEmail = launchUrl,
  });

  final int? orderId;
  final String email;
  final Future<bool> Function(Uri) openEmail;

  Future<void> _contact(BuildContext context) async {
    final subject = orderId == null
        ? 'مساعدة من أجزخانة'
        : 'مساعدة بخصوص طلب #$orderId';
    final uri = Uri(
      scheme: 'mailto',
      path: email,
      query: 'subject=${Uri.encodeComponent(subject)}',
    );
    try {
      if (await openEmail(uri)) return;
    } catch (_) {
      // The address is still available to copy when the device has no mail app.
    }
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('تعذّر فتح تطبيق البريد. يمكنك نسخ عنوان الدعم.'),
        ),
      );
    }
  }

  Future<void> _copy(BuildContext context, String value, String message) async {
    await Clipboard.setData(ClipboardData(text: value));
    if (context.mounted) {
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(message)));
    }
  }

  @override
  Widget build(BuildContext context) {
    final hasEmail = RegExp(r'^[^\s@,;]+@[^\s@,;]+\.[^\s@,;]+$')
        .hasMatch(email);
    return Scaffold(
      appBar: AppBar(title: const Text('المساعدة والدعم')),
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 600),
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Panel(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const Text('تواصل مع الدعم', style: subheading),
                    if (orderId case final id?) ...[
                      const SizedBox(height: 6),
                      Text('طلب #$id', style: bodyMuted),
                      const Text(
                        'للمساعدة بشأن طلبك، اذكر رقم الطلب عند التواصل مع الدعم.',
                        style: bodyMuted,
                      ),
                      TextButton.icon(
                        onPressed: () =>
                            _copy(context, '$id', 'تم نسخ رقم الطلب.'),
                        icon: const Icon(Icons.copy_outlined),
                        label: const Text('نسخ رقم الطلب'),
                      ),
                    ],
                    if (hasEmail) ...[
                      const SizedBox(height: 10),
                      SelectableText(email, textDirection: TextDirection.ltr),
                      const SizedBox(height: 10),
                      FilledButton.icon(
                        onPressed: () => _contact(context),
                        icon: const Icon(Icons.email_outlined),
                        label: const Text('إرسال بريد للدعم'),
                      ),
                      TextButton(
                        onPressed: () =>
                            _copy(context, email, 'تم نسخ بريد الدعم.'),
                        child: const Text('نسخ بريد الدعم'),
                      ),
                    ] else
                      const Text(
                        'بريد الدعم غير متاح حاليًا.',
                        style: bodyMuted,
                      ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class OrderSupportButton extends StatelessWidget {
  const OrderSupportButton({super.key, required this.orderId});

  final int orderId;

  @override
  Widget build(BuildContext context) => OutlinedButton.icon(
    onPressed: () => Navigator.of(context).push(
      MaterialPageRoute<void>(builder: (_) => SupportScreen(orderId: orderId)),
    ),
    icon: const Icon(Icons.support_agent_outlined),
    label: const Text('تواصل مع الدعم'),
  );
}
