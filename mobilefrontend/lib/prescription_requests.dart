import 'dart:math';
import 'dart:typed_data';

import 'package:file_selector/file_selector.dart';
import 'package:flutter/material.dart';

import 'app_theme.dart';
import 'auth_api.dart';
import 'paged_results.dart';
import 'public_pharmacy.dart';

class SubmitPrescriptionScreen extends StatefulWidget {
  const SubmitPrescriptionScreen({
    super.key,
    required this.api,
    required this.token,
    required this.pharmacy,
  });

  final AuthApi api;
  final String token;
  final PublicPharmacy pharmacy;

  @override
  State<SubmitPrescriptionScreen> createState() =>
      _SubmitPrescriptionScreenState();
}

class _SubmitPrescriptionScreenState extends State<SubmitPrescriptionScreen> {
  static const _imageTypes = XTypeGroup(
    label: 'Prescription images',
    extensions: ['jpg', 'jpeg', 'png'],
    mimeTypes: ['image/jpeg', 'image/png'],
    uniformTypeIdentifiers: ['public.jpeg', 'public.png'],
  );
  static const _maxBytes = 2 * 1024 * 1024;

  Uint8List? _image;
  String? _filename;
  String? _submissionKey;
  String? _error;
  bool _busy = false;

  Future<void> _pick() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final file = await openFile(acceptedTypeGroups: [_imageTypes]);
      if (file == null || !mounted) return;
      if (await file.length() > _maxBytes) {
        if (mounted) setState(() => _error = 'الحد الأقصى للصورة ٢ ميجابايت.');
        return;
      }
      final bytes = await file.readAsBytes();
      if (!mounted) return;
      final random = Random.secure();
      final key = List.generate(
        16,
        (_) => random.nextInt(256),
      ).map((byte) => byte.toRadixString(16).padLeft(2, '0')).join();
      setState(() {
        _image = bytes;
        _filename = file.name;
        _submissionKey = key;
      });
    } catch (_) {
      if (mounted) setState(() => _error = 'تعذّر فتح الصورة.');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _submit() async {
    final image = _image;
    if (_busy || image == null) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await widget.api.submitPrescription(
        widget.token,
        pharmacyId: widget.pharmacy.id,
        submissionKey: _submissionKey!,
        image: image,
        filename: _filename!,
      );
      if (mounted) Navigator.of(context).pop(true);
    } on AuthFailure catch (error) {
      if (!mounted) return;
      setState(
        () => _error = switch (error.statusCode) {
          409 => 'الصيدلية لا تستقبل طلبات الآن. اختر صيدلية أخرى.',
          422 => 'اختر صورة JPEG أو PNG واضحة بحجم لا يزيد عن ٢ ميجابايت.',
          429 => 'محاولات كثيرة. حاول بعد دقيقة.',
          _ => 'تعذّر إرسال الروشتة. حاول مرة أخرى.',
        },
      );
    } catch (_) {
      if (mounted)
        setState(() => _error = 'تعذّر إرسال الروشتة. حاول مرة أخرى.');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('إرسال روشتة')),
    body: ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Text(widget.pharmacy.name, style: heading),
        const Text('أرسل صورة روشتة الطبيب لهذه الصيدلية لمراجعتها.'),
        const SizedBox(height: 16),
        if (_image case final image?)
          Image.memory(
            image,
            height: 260,
            fit: BoxFit.contain,
            errorBuilder: (_, _, _) => const Text('تعذّرت معاينة الصورة.'),
          ),
        OutlinedButton.icon(
          onPressed: _busy ? null : _pick,
          icon: const Icon(Icons.photo_outlined),
          label: Text(_image == null ? 'اختر صورة الروشتة' : 'تغيير الصورة'),
        ),
        if (_error case final error?)
          Text(
            error,
            style: TextStyle(color: Theme.of(context).colorScheme.error),
          ),
        FilledButton(
          onPressed: _image == null || _busy ? null : _submit,
          child: Text(_busy ? 'جارٍ المعالجة…' : 'إرسال للصيدلية'),
        ),
      ],
    ),
  );
}

class PrescriptionRequestsScreen extends StatefulWidget {
  const PrescriptionRequestsScreen({
    super.key,
    required this.api,
    required this.token,
  });

  final AuthApi api;
  final String token;

  @override
  State<PrescriptionRequestsScreen> createState() =>
      _PrescriptionRequestsScreenState();
}

class _PrescriptionRequestsScreenState
    extends State<PrescriptionRequestsScreen> {
  int _revision = 0;

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: const Text('طلبات الروشتة'),
      actions: [
        IconButton(
          onPressed: () => setState(() => _revision++),
          tooltip: 'تحديث الطلبات',
          icon: const Icon(Icons.refresh),
        ),
      ],
    ),
    body: PagedResults(
      key: ValueKey(_revision),
      load: (page) => widget.api.prescriptionRequests(widget.token, page),
      emptyLabel: 'لا توجد طلبات روشتة بعد.',
      buildRow: (request) => Panel(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              '#${request['id']} · ${request['pharmacy_name']}',
              style: subheading,
            ),
            if (request['review'] case final String review) ...[
              const Text('مراجعة الصيدلية', style: bodyMuted),
              SelectableText(review),
            ] else
              const Text('في انتظار مراجعة الصيدلية', style: bodyMuted),
          ],
        ),
      ),
    ),
  );
}
