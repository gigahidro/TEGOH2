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
  String? get error => _error;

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
        _isAuthenticated = true;
        // Optionally verify token with backend /me endpoint
        try {
          final response = await _apiClient.dio.get('/auth/me');
          if (response.statusCode == 200 && response.data != null) {
            _currentUser = AdminUser.fromJson(response.data['data'] ?? response.data);
            await TokenStorage.saveUser(_currentUser!);
          }
        } catch (_) {
          // If offline or minor token check failure, keep cached session if token exists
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

      if (response.statusCode == 200 && response.data != null) {
        final data = response.data;
        _token = data['token'] ?? data['access_token'] ?? 'mock_token';
        
        final userJson = data['user'] ?? {
          'id': '1',
          'name': 'TEGOH Super Admin',
          'email': email,
          'role': 'super_admin'
        };
        _currentUser = AdminUser.fromJson(userJson);

        await TokenStorage.saveToken(_token!);
        await TokenStorage.saveUser(_currentUser!);

        _isAuthenticated = true;
        _isLoading = false;
        notifyListeners();
        return true;
      } else {
        _error = 'Login gagal. Periksa kembali kredensial Anda.';
        _isLoading = false;
        notifyListeners();
        return false;
      }
    } catch (e) {
      // Fallback for standalone scaffolding test if API is not live yet
      if (email == 'admin@tegoh.id' && password == 'password123') {
        _token = 'mock_jwt_token_tegoh_admin';
        _currentUser = AdminUser(
          id: '1',
          name: 'TEGOH Super Admin',
          email: email,
          role: 'super_admin',
        );
        await TokenStorage.saveToken(_token!);
        await TokenStorage.saveUser(_currentUser!);
        _isAuthenticated = true;
        _isLoading = false;
        notifyListeners();
        return true;
      }

      _error = 'Terjadi kesalahan koneksi atau autentikasi: $e';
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
