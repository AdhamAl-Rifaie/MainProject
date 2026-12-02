import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;

class AuthFailure implements Exception {
  const AuthFailure(this.message, [this.statusCode]);

  final String message;
  final int? statusCode;

  bool get sessionEnded => statusCode == 401 || statusCode == 403;
}

class AuthApi {
  AuthApi(this._client, {required this.baseUrl});

  final http.Client _client;
  final String baseUrl;

  Future<Map<String, dynamic>> signIn(String email, String password) =>
      _request('POST', 'login', data: {'email': email, 'password': password});

  Future<Map<String, dynamic>> register(
    String name,
    String email,
    String password,
  ) => _request(
    'POST',
    'register',
    data: {
      'name': name,
      'email': email,
      'password': password,
      'password_confirmation': password,
    },
  );

  Future<Map<String, dynamic>> currentUser(String token) =>
      _request('GET', 'user', token: token);

  Future<void> requestPasswordReset(String email) async {
    await _request('POST', 'forgot-password', data: {'email': email});
  }

  Future<void> sendEmailVerification(String token) async {
    await _request('POST', 'email/verification-notification', token: token);
  }

  Future<Map<String, dynamic>> signInWithPhone(String phone, String password) =>
      _request(
        'POST',
        'phone/login',
        data: {'phone': phone, 'password': password},
      );

  Future<void> sendPhoneVerification(
    String token,
    String phone,
    String password,
  ) async {
    await _request(
      'POST',
      'phone/verification',
      token: token,
      data: {'phone': phone, 'password': password},
    );
  }

  Future<void> verifyPhone(String token, String code) async {
    await _request(
      'POST',
      'phone/verification/check',
      token: token,
      data: {'code': code},
    );
  }

  Future<Map<String, dynamic>> catalogPage(
    int page, {
    String query = '',
    String? productType,
  }) => _request(
    'GET',
    Uri(
      path: 'catalog/products',
      queryParameters: {
        'per_page': '24',
        'page': '$page',
        if (query.isNotEmpty) 'q': query,
        'product_type': ?productType,
      },
    ).toString(),
  );

  Future<Map<String, dynamic>> stagedCatalogPage(
    int page, {
    String query = '',
  }) => _request(
    'GET',
    'catalog/staged-preview?page=$page${query.isEmpty ? '' : '&q=${Uri.encodeQueryComponent(query)}'}',
  );

  Future<Map<String, dynamic>> localCatalogSearchPage(int page, String query) =>
      _request(
        'GET',
        Uri(
          path: 'catalog/local-search',
          queryParameters: {'per_page': '24', 'page': '$page', 'q': query},
        ).toString(),
      );

  Future<Map<String, dynamic>> drugEyeSearch(String query) => _request(
    'GET',
    Uri(
      path: 'catalog/drug-eye-search',
      queryParameters: {'q': query},
    ).toString(),
  );

  Future<Map<String, dynamic>> productOffers(
    int productId, {
    required int page,
    required String sort,
    required double latitude,
    required double longitude,
  }) => _request(
    'GET',
    Uri(
      path: 'catalog/products/$productId/offers',
      queryParameters: {
        'page': '$page',
        'sort': sort,
        'latitude': '$latitude',
        'longitude': '$longitude',
      },
    ).toString(),
  );

  Future<Map<String, dynamic>> pharmacies(int page, String search) => _request(
    'GET',
    Uri(
      path: 'pharmacies',
      queryParameters: {'page': '$page', if (search.isNotEmpty) 'q': search},
    ).toString(),
  );

  Future<Map<String, dynamic>> nearbyPharmacies(
    double latitude,
    double longitude,
  ) => _request(
    'GET',
    Uri(
      path: 'pharmacies/nearby',
      queryParameters: {'latitude': '$latitude', 'longitude': '$longitude'},
    ).toString(),
  );

  Future<Map<String, dynamic>> pharmacyProducts(int pharmacyId, int page) =>
      _request('GET', 'pharmacies/$pharmacyId/products?page=$page');

  Future<Map<String, dynamic>> pickupOrders(String token, int page) =>
      _request('GET', 'orders?page=$page', token: token);

  Future<Map<String, dynamic>> pickupOrder(String token, int id) =>
      _request('GET', 'orders/$id', token: token);

  Future<Map<String, dynamic>> prescriptionRequests(String token, int page) =>
      _request('GET', 'prescription-requests?page=$page', token: token);

  Future<Map<String, dynamic>> submitPrescription(
    String token, {
    required int pharmacyId,
    required String submissionKey,
    required List<int> image,
    required String filename,
  }) {
    final request = http.MultipartRequest('POST', _uri('prescription-requests'))
      ..fields['pharmacy_id'] = '$pharmacyId'
      ..fields['submission_key'] = submissionKey
      ..files.add(
        http.MultipartFile.fromBytes('image', image, filename: filename),
      );
    return _send(request, token: token);
  }

  Future<Map<String, dynamic>> placePickupOrder(
    String token, {
    required int pharmacyId,
    required String checkoutKey,
    required List<Map<String, int>> items,
  }) => _request(
    'POST',
    'orders',
    token: token,
    data: {
      'pharmacy_id': pharmacyId,
      'checkout_key': checkoutKey,
      'items': items,
    },
  );

  Future<void> signOut(String token) async {
    await _request('POST', 'logout', token: token);
  }

  Uri _uri(String path) {
    final base = Uri.tryParse(baseUrl);
    if (base == null ||
        base.host.isEmpty ||
        base.userInfo.isNotEmpty ||
        base.hasQuery ||
        base.hasFragment ||
        (base.scheme != 'https' && (kReleaseMode || base.scheme != 'http'))) {
      throw const AuthFailure('Configure the API address to connect.');
    }

    return base
        .replace(path: base.path.endsWith('/') ? base.path : '${base.path}/')
        .resolve(path);
  }

  Future<Map<String, dynamic>> _request(
    String method,
    String path, {
    Map<String, Object>? data,
    String? token,
  }) async {
    final request = http.Request(method, _uri(path));
    if (data != null) {
      request.headers['Content-Type'] = 'application/json';
      request.body = jsonEncode(data);
    }
    return _send(request, token: token);
  }

  Future<Map<String, dynamic>> _send(
    http.BaseRequest request, {
    String? token,
  }) async {
    request.headers['Accept'] = 'application/json';
    request.followRedirects = false;
    if (token != null) {
      request.headers['Authorization'] = 'Bearer $token';
    }
    final response = await (() async {
      return http.Response.fromStream(await _client.send(request));
    })().timeout(const Duration(seconds: 12));
    if (response.statusCode == 429) {
      throw const AuthFailure('Too many attempts. Try again in a minute.', 429);
    }
    if (response.statusCode == 401 || response.statusCode == 403) {
      throw AuthFailure(
        'Your session has ended. Sign in again.',
        response.statusCode,
      );
    }
    if (response.statusCode >= 300) {
      if (response.statusCode == 422) {
        final body =
            jsonDecode(utf8.decode(response.bodyBytes)) as Map<String, dynamic>;
        final message = body['message'];
        if (message is String) {
          throw AuthFailure(message, 422);
        }
      }
      throw AuthFailure(
        'The server could not complete this request.',
        response.statusCode,
      );
    }

    if (response.statusCode == 204) return const {};
    return jsonDecode(utf8.decode(response.bodyBytes)) as Map<String, dynamic>;
  }
}
