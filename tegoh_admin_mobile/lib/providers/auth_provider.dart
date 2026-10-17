import 'package:flutter/material.dart';
import '../core/network/api_client.dart';
import '../core/storage/token_storage.dart';
import '../models/admin_user.dart';

class AuthProvider with ChangeNotifier {
  final ApiClient _apiClient = ApiClient();

  bool _isAuthenticated = false;
  bool _isLoading = false;
  String? _token;
  AdminUser? _currentUser;
  String? _error;

  bool get isAuthenticated => _isAuthenticated;
  bool get isLoading => _isLoading;
  String? get token => _token;
  AdminUser? get currentUser => _currentUser;
  String? get errorMessage => _error;

  AuthProvider() {
    checkAuth();
  }

  Future<void> checkAuth() async {
    _isLoading = true;
    notifyListeners();

    try {
      _token = await TokenStorage.getToken();
      _currentUser = await TokenStorage.getUser();

      if (_token != null && _token!.isNotEmpty) {
        try {
          final response = await _apiClient.dio.get('/auth/me');
          if (response.statusCode == 200 && response.data != null) {
            final payload =
                (response.data['data'] as Map?) ?? response.data;
            _currentUser = AdminUser.fromJson(
              Map<String, dynamic>.from(payload as Map),
            );
            await TokenStorage.saveUser(_currentUser!);
          }
          _isAuthenticated = true;
        } catch (_) {
          // Token invalid / expired -> force re-login
          await TokenStorage.clearToken();
          _token = null;
          _currentUser = null;
          _isAuthenticated = false;
        }
      } else {
        _isAuthenticated = false;
        _currentUser = null;
      }
    } catch (e) {
      _error = e.toString();
      _isAuthenticated = false;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<bool> login(String email, String password) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiClient.dio.post('/auth/login', data: {
        'email': email,
        'password': password,
      });

      // Backend shape: { success: true, data: { token, user: {...} } }
      if (response.statusCode == 200 && response.data != null) {
        final payload = (response.data['data'] as Map?) ?? response.data;
        final rawToken = payload['token'] ?? payload['access_token'];

        if (rawToken == null || rawToken.toString().isEmpty) {
          _error = 'Token tidak valid dari server.';
          _isLoading = false;
          notifyListeners();
          return false;
        }

        _token = rawToken.toString();
        final userJson = payload['user'];
        _currentUser = userJson != null
            ? AdminUser.fromJson(Map<String, dynamic>.from(userJson as Map))
            : AdminUser(
                id: '',
                name: 'Admin TEGOH',
                email: email,
                role: 'ADMIN',
              );

        await TokenStorage.saveToken(_token!);
        await TokenStorage.saveUser(_currentUser!);

        _isAuthenticated = true;
        _isLoading = false;
        notifyListeners();
        return true;
      }

      _error = 'Login gagal. Periksa kembali kredensial Anda.';
      _isLoading = false;
      notifyListeners();
      return false;
    } catch (e) {
      // Dio error 401/403 dari server punya pesan dari Laravel
      final dioResponse = (e as dynamic).response;
      if (dioResponse?.data != null &&
          dioResponse.data is Map &&
          dioResponse.data['message'] != null) {
        _error = dioResponse.data['message'].toString();
        _isLoading = false;
        notifyListeners();
        return false;
      }
      _error = 'Terjadi kesalahan koneksi ke server: $e';
      _isLoading = false;
      notifyListeners();
      return false;
    }
  }

  Future<void> logout() async {
    _isLoading = true;
    notifyListeners();

    try {
      await _apiClient.dio.post('/auth/logout');
    } catch (_) {}

    await TokenStorage.clearToken();
    _token = null;
    _currentUser = null;
    _isAuthenticated = false;
    _isLoading = false;
    notifyListeners();
  }
}
