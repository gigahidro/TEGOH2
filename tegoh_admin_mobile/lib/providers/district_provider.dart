import 'package:flutter/material.dart';
import 'package:dio/dio.dart';
import '../core/network/api_client.dart';
import '../core/network/api_error.dart';
import '../core/network/api_parser.dart';
import '../models/admin_district_item.dart';

class DistrictProvider with ChangeNotifier {
  final ApiClient _apiClient = ApiClient();

  List<AdminDistrictItem> _districts = [];
  bool _isLoading = false;
  String? _error;

  List<AdminDistrictItem> get districts => _districts;
  bool get isLoading => _isLoading;
  String? get error => _error;

  Future<void> fetchDistricts({String? search, String? city, String? status}) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final queryParams = <String, dynamic>{};
      if (search != null && search.trim().isNotEmpty) {
        queryParams['search'] = search.trim();
      }
      if (city != null && city != 'ALL') {
        queryParams['city'] = city;
      }
      if (status != null && status != 'ALL') {
        queryParams['status'] = status;
      }

      final response = await _apiClient.dio.get('/districts', queryParameters: queryParams);
      if (response.statusCode == 200) {
        final listData = extractListFromPaginated(response.data);
        _districts = listData.map((item) => AdminDistrictItem.fromJson(item)).toList();
      } else {
        _error = 'Gagal memuat zona wilayah';
      }
    } catch (e) {
      if (isOfflineException(e) && _districts.isNotEmpty) {
        _error = 'Anda sedang offline';
      } else {
        _error = formatProviderError(e, 'Gagal memuat zona wilayah.');
      }
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<String?> createDistrict({
    required String districtName,
    required String city,
    String province = 'Jawa Timur',
    bool isActive = true,
  }) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiClient.dio.post('/districts', data: {
        'district_name': districtName,
        'city': city,
        'province': province,
        'is_active': isActive,
      });

      if (response.statusCode == 200 || response.statusCode == 201) {
        await fetchDistricts();
        return null;
      }
      return 'Gagal menambahkan zona wilayah';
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

  Future<String?> updateDistrict({
    required int id,
    required String districtName,
    required String city,
    String province = 'Jawa Timur',
    required bool isActive,
  }) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiClient.dio.put('/districts/$id', data: {
        'district_name': districtName,
        'city': city,
        'province': province,
        'is_active': isActive,
      });

      if (response.statusCode == 200) {
        await fetchDistricts();
        return null;
      }
      return 'Gagal memperbarui zona wilayah';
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

  Future<String?> deleteDistrict(int id) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiClient.dio.delete('/districts/$id');
      if (response.statusCode == 200) {
        _districts.removeWhere((d) => d.id == id);
        notifyListeners();
        return null;
      }
      return 'Gagal menghapus zona wilayah';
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
