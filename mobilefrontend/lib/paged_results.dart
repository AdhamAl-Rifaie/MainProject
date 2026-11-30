import 'package:flutter/material.dart';

import 'app_theme.dart';

class PagedResults extends StatefulWidget {
  const PagedResults({
    super.key,
    required this.load,
    required this.buildRow,
    required this.emptyLabel,
  });

  final Future<Map<String, dynamic>> Function(int page) load;
  final Widget Function(Map<String, dynamic> row) buildRow;
  final String emptyLabel;

  @override
  State<PagedResults> createState() => _PagedResultsState();
}

class _PagedResultsState extends State<PagedResults> {
  int _page = 1;
  late Future<Map<String, dynamic>> _result = widget.load(_page);

  void _load(int page) => setState(() {
    _page = page;
    _result = widget.load(page);
  });

  @override
  Widget build(BuildContext context) => FutureBuilder(
    future: _result,
    builder: (context, snapshot) {
      if (snapshot.connectionState != ConnectionState.done) {
        return const Center(child: CircularProgressIndicator());
      }
      if (snapshot.hasError) {
        return Center(
          child: OutlinedButton(
            onPressed: () => _load(_page),
            child: const Text('تعذّر التحميل · حاول مرة أخرى'),
          ),
        );
      }
      final result = snapshot.requireData;
      final rows = (result['data'] as List).cast<Map<String, dynamic>>();
      final links = result['links'] as Map<String, dynamic>;
      return ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (rows.isEmpty) Panel(child: Text(widget.emptyLabel)),
          for (final row in rows)
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: widget.buildRow(row),
            ),
          if (_page > 1 || links['next'] != null)
            Wrap(
              spacing: 8,
              children: [
                if (_page > 1)
                  OutlinedButton(
                    onPressed: () => _load(_page - 1),
                    child: const Text('السابق'),
                  ),
                if (links['next'] != null)
                  OutlinedButton(
                    onPressed: () => _load(_page + 1),
                    child: const Text('التالي'),
                  ),
              ],
            ),
        ],
      );
    },
  );
}
