import 'dart:async';

import 'package:flutter/material.dart';

import 'app_theme.dart';
import 'auth_api.dart';
import 'catalog_item.dart';
import 'demo_catalog.dart';

class MedicineSearchScreen extends StatefulWidget {
  const MedicineSearchScreen({
    super.key,
    required this.api,
    required this.includeImported,
    required this.onProduct,
  });

  final AuthApi? api;
  final bool includeImported;
  final ValueChanged<CatalogItem> onProduct;

  @override
  State<MedicineSearchScreen> createState() => _MedicineSearchScreenState();
}

class _MedicineSearchScreenState extends State<MedicineSearchScreen> {
  static const _categories = [
    ('أدوية', 'medicine'),
    ('فيتامينات', 'supplement'),
    ('عناية', 'cosmetic'),
    ('أطفال', 'children'),
  ];
  final _search = TextEditingController();
  final _results = <CatalogItem>[];
  Timer? _debounce;
  Timer? _spinnerDelay;
  int _requestVersion = 0;
  int _page = 0;
  bool _hasMore = false;
  bool _loading = false;
  bool _showSpinner = false;
  bool _failed = false;
  bool _browseStaged = false;
  String? _category;

  @override
  void initState() {
    super.initState();
    if (widget.api != null) _loadPage();
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _spinnerDelay?.cancel();
    _search.dispose();
    super.dispose();
  }

  Future<void> _loadPage({bool delaySpinner = false}) async {
    final api = widget.api;
    if (api == null || _loading) return;

    final version = _requestVersion;
    final page = _page + 1;
    final query = _search.text.trim();
    final searchImported = widget.includeImported && query.isNotEmpty;
    var staged = _browseStaged && query.isEmpty && _category == null;
    setState(() {
      _loading = true;
      _showSpinner = !delaySpinner;
      _failed = false;
    });
    if (delaySpinner) {
      _spinnerDelay = Timer(const Duration(seconds: 1), () {
        if (mounted && version == _requestVersion && _loading) {
          setState(() => _showSpinner = true);
        }
      });
    }

    try {
      var response = await (searchImported
          ? api.localCatalogSearchPage(page, query)
          : staged
          ? api.stagedCatalogPage(page)
          : api.catalogPage(page, query: query, productType: _category));
      if (!mounted || version != _requestVersion) return;
      if (widget.includeImported &&
          !staged &&
          query.isEmpty &&
          _category == null &&
          page == 1 &&
          (response['data'] as List).isEmpty) {
        response = await api.stagedCatalogPage(page);
        staged = true;
      }
      final items = (response['data'] as List)
          .cast<Map<String, dynamic>>()
          .map(
            searchImported
                ? CatalogItem.fromLocalSearch
                : staged
                ? CatalogItem.fromStaged
                : CatalogItem.fromJson,
          )
          .toList();
      final links = response['links'] as Map<String, dynamic>;
      if (!mounted || version != _requestVersion) return;
      setState(() {
        if (query.isEmpty && _category == null) _browseStaged = staged;
        if (page == 1) _results.clear();
        _results.addAll(items);
        _page = page;
        _hasMore = links['next'] != null;
      });
    } catch (_) {
      if (mounted && version == _requestVersion) setState(() => _failed = true);
    } finally {
      if (mounted && version == _requestVersion) {
        _spinnerDelay?.cancel();
        setState(() {
          _loading = false;
          _showSpinner = false;
        });
      }
    }
  }

  void _restart({required bool debounce}) {
    _debounce?.cancel();
    _spinnerDelay?.cancel();
    _requestVersion++;
    setState(() {
      _page = 0;
      _hasMore = false;
      _loading = debounce && widget.api != null;
      _failed = false;
      _showSpinner = false;
    });
    if (widget.api == null) return;
    if (debounce) {
      _debounce = Timer(const Duration(milliseconds: 500), () {
        _loading = false;
        unawaited(_loadPage(delaySpinner: true));
      });
    } else {
      unawaited(_loadPage());
    }
  }

  @override
  Widget build(BuildContext context) {
    final query = _search.text.trim().toLowerCase();
    final items = widget.api == null
        ? demoItems.where(
            (item) =>
                (_category == null || item.type == _category) &&
                '${item.name} ${item.subtitle}'.toLowerCase().contains(query),
          )
        : _results;
    return Scaffold(
      appBar: AppBar(title: const Text('البحث')),
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 760),
          child: Column(
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
                child: TextField(
                  controller: _search,
                  autofocus: true,
                  maxLength: 100,
                  onChanged: (_) {
                    _category = null;
                    _restart(debounce: true);
                  },
                  decoration: const InputDecoration(
                    prefixIcon: Icon(Icons.search_rounded),
                    hintText: 'ابحث عن دواء أو منتج صحي',
                    counterText: '',
                  ),
                ),
              ),
              Expanded(
                child: ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    if (query.isEmpty && !_browseStaged)
                      Wrap(
                        spacing: 8,
                        children: [
                          for (final (label, type) in _categories)
                            if (widget.api == null || type != 'children')
                              ChoiceChip(
                                label: Text(label),
                                showCheckmark: false,
                                selected: type == _category,
                                onSelected: (selected) {
                                  _category = selected ? type : null;
                                  _restart(debounce: false);
                                },
                              ),
                        ],
                      ),
                    if (_showSpinner)
                      const Center(
                        child: Padding(
                          padding: EdgeInsets.all(10),
                          child: SizedBox.square(
                            dimension: 22,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              semanticsLabel: 'جارٍ تحميل النتائج',
                            ),
                          ),
                        ),
                      ),
                    for (final item in items)
                      Padding(
                        padding: const EdgeInsets.only(bottom: 8),
                        child: Panel(
                          padding: EdgeInsets.zero,
                          child: ListTile(
                            leading: _ProductThumbnail(url: item.imageUrl),
                            title: Text(item.name, style: subheading),
                            subtitle: item.subtitle.isEmpty
                                ? null
                                : Text(item.subtitle, style: bodyMuted),
                            trailing: const Icon(Icons.chevron_right),
                            onTap: () => widget.onProduct(item),
                          ),
                        ),
                      ),
                    if (items.isEmpty && !_loading && !_failed)
                      const Panel(
                        child: Text('لم نجد نتيجة للبحث.', style: bodyMuted),
                      ),
                    if (_failed)
                      TextButton(
                        onPressed: _loadPage,
                        child: const Text(
                          'تعذّر تحميل المنتجات. حاول مرة أخرى',
                        ),
                      ),
                    if (_hasMore && !_loading && !_failed)
                      OutlinedButton(
                        onPressed: _loadPage,
                        child: const Text('عرض المزيد'),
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

class _ProductThumbnail extends StatelessWidget {
  const _ProductThumbnail({this.url});

  final String? url;

  @override
  Widget build(BuildContext context) {
    const fallback = Icon(Icons.medication_outlined, color: blue);
    final image = url;
    if (image == null) return fallback;
    return ClipRRect(
      borderRadius: BorderRadius.circular(8),
      child: Image.network(
        image,
        width: 44,
        height: 44,
        fit: BoxFit.cover,
        webHtmlElementStrategy: WebHtmlElementStrategy.fallback,
        errorBuilder: (_, _, _) => fallback,
      ),
    );
  }
}
