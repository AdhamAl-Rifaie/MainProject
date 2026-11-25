import 'package:flutter/material.dart';

const blue = Color(0xff1976d3);
const canvas = Color(0xfff4f7fc);
const ink = Color(0xff153b5e);
const muted = Color(0xff536d85);
const border = Color(0xffe1eaf4);
const pale = Color(0xffe4effc);
const heading = TextStyle(
  color: ink,
  fontSize: 25,
  height: 1.45,
  fontWeight: FontWeight.w800,
);
const subheading = TextStyle(
  color: ink,
  fontSize: 16,
  fontWeight: FontWeight.w800,
);
const bodyMuted = TextStyle(color: muted, fontSize: 13, height: 1.6);

ThemeData get appTheme {
  const shape = RoundedRectangleBorder(
    borderRadius: BorderRadius.all(Radius.circular(14)),
  );
  const inputBorder = OutlineInputBorder(
    borderRadius: BorderRadius.all(Radius.circular(13)),
    borderSide: BorderSide(color: border),
  );
  return ThemeData(
    fontFamily: 'Cairo',
    scaffoldBackgroundColor: canvas,
    colorScheme: ColorScheme.fromSeed(seedColor: blue)
        .copyWith(primary: blue, surface: Colors.white, onSurface: ink),
    appBarTheme: const AppBarTheme(
      backgroundColor: canvas,
      surfaceTintColor: Colors.transparent,
      foregroundColor: ink,
      centerTitle: true,
      titleTextStyle: TextStyle(
        fontFamily: 'Cairo',
        color: ink,
        fontWeight: FontWeight.w800,
        fontSize: 19,
      ),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        minimumSize: const Size(0, 50),
        shape: shape,
        textStyle: const TextStyle(
          fontFamily: 'Cairo',
          fontWeight: FontWeight.w700,
          fontSize: 14,
        ),
      ),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        minimumSize: const Size(0, 48),
        shape: shape,
        side: const BorderSide(color: blue),
      ),
    ),
    inputDecorationTheme: const InputDecorationTheme(
      filled: true,
      fillColor: Colors.white,
      border: inputBorder,
      enabledBorder: inputBorder,
      contentPadding: EdgeInsets.symmetric(horizontal: 14, vertical: 12),
    ),
  );
}

class Panel extends StatelessWidget {
  const Panel({
    super.key,
    required this.child,
    this.color = Colors.white,
    this.padding = const EdgeInsets.all(15),
  });
  final Widget child;
  final Color color;
  final EdgeInsetsGeometry padding;

  @override
  Widget build(BuildContext context) => Material(
    color: color,
    clipBehavior: Clip.antiAlias,
    shape: RoundedRectangleBorder(
      borderRadius: BorderRadius.circular(16),
      side: color == Colors.white
          ? const BorderSide(color: border)
          : BorderSide.none,
    ),
    child: Padding(padding: padding, child: child),
  );
}

class PageAction extends StatelessWidget {
  const PageAction({
    super.key,
    required this.label,
    required this.onPressed,
    this.secondary,
  });
  final String label;
  final VoidCallback? onPressed;
  final Widget? secondary;

  @override
  Widget build(BuildContext context) => SafeArea(
    top: false,
    child: Padding(
      padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          FilledButton(onPressed: onPressed, child: Text(label)),
          if (secondary != null) ...[const SizedBox(height: 8), secondary!],
        ],
      ),
    ),
  );
}
