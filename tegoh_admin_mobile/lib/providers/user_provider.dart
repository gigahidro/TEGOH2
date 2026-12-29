import 'package:flutter/material.dart';
import 'package:dio/dio.dart';
import '../core/network/api_client.dart';
import '../core/network/api_error.dart';
import '../core/network/api_parser.dart';
import '../models/admin_user_item.dart';

class UserProvider with ChangeNotifier {
  final ApiClient _apiClient = ApiClient();

  List<AdminUserItem> _users = [];
  bool _isLoading = false;
  String? _error;

  Map<String, int> _stats = {
    'total': 0,
    'students': 0,
    'tutors': 0,
    'admins': 0,
  };

  List<AdminUserItem> get users => _users;
  bool get isLoading => _isLoading;
  String? get error => _error;
  Map<String, int> get stats => _stats;

  Future<void> fetchUsers({String? role, String? status, String? search}) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final queryParams = <String, dynamic>{'per_page': 50};
      if (role != null && role != 'ALL') queryParams['role'] = role;
      if (status != null && status != 'ALL') queryParams['status'] = status;
      if (search != null && search.trim().isNotEmpty) queryParams['search'] = search.trim();

      final response = await _apiClient.dio.get(
        '/users',
        queryParameters: queryParams,
      );

      if (response.statusCode == 200 && response.data != null) {
        if (response.data['stats'] != null) {
          final s = response.data['stats'] as Map<String, dynamic>;
          _stats = {
            'total': int.tryParse(s['total']?.toString() ?? '0') ?? 0,
            'students': int.tryParse(s['students']?.toString() ?? '0') ?? 0,
            'tutors': int.tryParse(s['tutors']?.toString() ?? '0') ?? 0,
            'admins': int.tryParse(s['admins']?.toString() ?? '0') ?? 0,
          };
        }

        final list = extractListFromPaginated(response.data);
        _users = list
            .map((e) => AdminUserItem.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList();
      } else {
        _error = 'Gagal memuat daftar pengguna';
      }
    } catch (e) {
      _error = formatProviderError(e, 'Gagal memuat pengguna.');
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<String?> createUser(Map<String, dynamic> data) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiClient.dio.post('/users', data: data);
      if (response.statusCode == 201) {
        return null; // success
      }
      return 'Gagal menambahkan pengguna';
    } catch (e) {
      return formatProviderError(e, 'Gagal menambahkan pengguna.');
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<String?> updateUser(String id, Map<String, dynamic> data) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiClient.dio.put('/users/$id', data: data);
      if (response.statusCode == 200) {
        return null; // success
      }
      return 'Gagal memperbarui pengguna';
    } catch (e) {
      return formatProviderError(e, 'Gagal memperbarui pengguna.');
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<String?> deleteUser(String id) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiClient.dio.delete('/users/$id');
      if (response.statusCode == 200) {
        _users.removeWhere((u) => u.id == id);
        _stats['total'] = (_stats['total'] ?? 1) - 1;
        notifyListeners();
        return null;
      }
      return 'Gagal menghapus pengguna';
    } on DioException catch (e) {
      if (e.response?.data is Map && e.response?.data['message'] != null) {
        return e.response!.data['message'].toString();
      }
      return 'Terjadi kendala saat menghapus: ${e.message}';
    } catch (e) {
      return 'Terjadi kendala saat menghapus: $e';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }
}
