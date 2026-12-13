import 'package:flutter/material.dart';
import 'package:dio/dio.dart';
import '../core/network/api_client.dart';
import '../core/network/api_error.dart';
import '../core/network/api_parser.dart';
import '../core/storage/local_database.dart';
import '../models/admin_subject_item.dart';

class SubjectProvider with ChangeNotifier {
  final ApiClient _apiClient = ApiClient();

  List<AdminSubjectItem> _subjects = [];
  bool _isLoading = false;
  bool _isFromCache = false;
  String? _error;

  List<AdminSubjectItem> get subjects => _subjects;
  bool get isLoading => _isLoading;
  bool get isFromCache => _isFromCache;
  String? get error => _error;

  Future<void> fetchSubjects({String? search, String? status, bool all = true}) async {
    _isLoading = true;
    _error = null;

    final bool isDefaultQuery =
        (search == null || search.trim().isEmpty) &&
        (status == null || status == 'ALL');

    if (isDefaultQuery && _subjects.isEmpty) {
      final cached = await LocalDatabase.instance.getCachedSubjects();
      if (cached.data.isNotEmpty) {
        _subjects = cached.data;
        _isFromCache = true;
      }
    }
    notifyListeners();

    try {
      final queryParams = <String, dynamic>{};
      if (all) {
        queryParams['all'] = 'true';
      }
      if (search != null && search.trim().isNotEmpty) {
        queryParams['search'] = search.trim();
        queryParams.remove('all');
      }
      if (status != null && status != 'ALL') {
        queryParams['status'] = status;
      }

      final response = await _apiClient.dio.get('/subjects', queryParameters: queryParams);
      if (response.statusCode == 200) {
        final listData = extractListFromPaginated(response.data);
        _subjects = listData.map((item) => AdminSubjectItem.fromJson(item)).toList();
        _isFromCache = false;
        if (isDefaultQuery) {
          await LocalDatabase.instance.saveSubjects(_subjects);
        }
      } else {
        await _fallbackToCache(isDefaultQuery, 'Gagal memuat mata pelajaran');
      }
    } catch (e) {
      await _fallbackToCache(
        isDefaultQuery,
        formatProviderError(e, 'Gagal memuat mata pelajaran.'),
      );
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> _fallbackToCache(bool isDefaultQuery, String errorMessage) async {
    if (isDefaultQuery) {
      final cached = await LocalDatabase.instance.getCachedSubjects();
      if (cached.data.isNotEmpty) {
        _subjects = cached.data;
        _isFromCache = true;
        _error = null;
        return;
      }
    }
    _error = errorMessage;
  }

  Future<String?> createSubject({
    required String name,
    String? category,
    bool isActive = true,
  }) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiClient.dio.post('/subjects', data: {
        'name': name,
        'category': category,
        'is_active': isActive,
      });

      if (response.statusCode == 200 || response.statusCode == 201) {
        await fetchSubjects();
        return null;
      }
      return 'Gagal menambahkan mata pelajaran';
    } on DioException catch (e) {
      if (e.response?.data is Map && e.response?.data['message'] != null) {
        return e.response!.data['message'].toString();
      }
      return 'Kendala saat menambahkan: ${e.message}';
    } catch (e) {
      return 'Kendala saat menambahkan: $e';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<String?> updateSubject({
    required int id,
    required String name,
    String? category,
    required bool isActive,
  }) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiClient.dio.put('/subjects/$id', data: {
        'name': name,
        'category': category,
        'is_active': isActive,
      });

      if (response.statusCode == 200) {
        await fetchSubjects();
        return null;
      }
      return 'Gagal memperbarui mata pelajaran';
    } on DioException catch (e) {
      if (e.response?.data is Map && e.response?.data['message'] != null) {
        return e.response!.data['message'].toString();
      }
      return 'Kendala saat memperbarui: ${e.message}';
    } catch (e) {
      return 'Kendala saat memperbarui: $e';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<String?> deleteSubject(int id) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiClient.dio.delete('/subjects/$id');
      if (response.statusCode == 200) {
        _subjects.removeWhere((s) => s.id == id);
        notifyListeners();
        return null;
      }
      return 'Gagal menghapus mata pelajaran';
    } on DioException catch (e) {
      if (e.response?.data is Map && e.response?.data['message'] != null) {
        return e.response!.data['message'].toString();
      }
      return 'Kendala saat menghapus: ${e.message}';
    } catch (e) {
      return 'Kendala saat menghapus: $e';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }
}
