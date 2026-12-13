import 'dart:typed_data';
import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import '../core/network/api_client.dart';
import '../core/network/api_error.dart';
import '../core/network/api_parser.dart';
import '../models/material_item.dart';

class MaterialProvider with ChangeNotifier {
  final ApiClient _apiClient = ApiClient();

  List<MaterialItem> _materials = [];
  bool _isLoading = false;
  bool _isOffline = false;
  String? _error;

  List<MaterialItem> get materials => _materials;
  bool get isLoading => _isLoading;
  bool get isOffline => _isOffline;
  String? get error => _error;

  Future<void> fetchMaterials({String? category, String? subject, String? query}) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final Map<String, dynamic> params = {'per_page': 50};
      if (category != null && category.isNotEmpty && category != 'SEMUA') {
        params['category'] = category;
      }
      if (subject != null && subject.isNotEmpty && subject != 'Semua Mapel') {
        params['subject_name'] = subject;
      }
      if (query != null && query.isNotEmpty) {
        params['q'] = query;
      }

      final response = await _apiClient.dio.get(
        '/materials',
        queryParameters: params,
      );

      if (response.statusCode == 200 && response.data != null) {
        final list = extractListFromPaginated(response.data);
        _materials = list
            .map((e) => MaterialItem.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList();
        _isOffline = false;
      } else {
        _error = 'Gagal memuat daftar modul & bank soal';
      }
    } catch (e) {
      if (isOfflineException(e)) {
        _isOffline = true;
        _error = _materials.isEmpty ? 'Anda sedang offline' : null;
      } else {
        _error = formatProviderError(e, 'Gagal memuat daftar materi.');
      }
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<bool> uploadMaterial({
    required String title,
    required String subjectName,
    required String category,
    String? educationLevel,
    String? description,
    String? filePath,
    Uint8List? fileBytes,
    String? fileName,
    String? externalUrl,
  }) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final Map<String, dynamic> dataMap = {
        'title': title,
        'subject_name': subjectName,
        'category': category,
        'education_level': educationLevel ?? 'SMA',
        'description': description ?? '',
      };

      if (externalUrl != null && externalUrl.trim().isNotEmpty) {
        dataMap['external_url'] = externalUrl.trim();
      }

      final resolvedFileName = fileName ??
          (filePath != null ? filePath.split(RegExp(r'[/\\]')).last : 'dokumen.pdf');

      if (fileBytes != null && fileBytes.isNotEmpty) {
        dataMap['file'] = MultipartFile.fromBytes(
          fileBytes,
          filename: resolvedFileName,
        );
      } else if (filePath != null && filePath.isNotEmpty && !kIsWeb) {
        dataMap['file'] = await MultipartFile.fromFile(
          filePath,
          filename: resolvedFileName,
        );
      }

      final formData = FormData.fromMap(dataMap);

      final response = await _apiClient.dio.post(
        '/materials',
        data: formData,
      );

      if (response.statusCode == 201 && response.data != null) {
        final newMaterial = MaterialItem.fromJson(
          Map<String, dynamic>.from(response.data['data'] as Map),
        );
        _materials.insert(0, newMaterial);
        _isLoading = false;
        notifyListeners();
        return true;
      }

      _error = 'Server menolak pengunggahan materi.';
      _isLoading = false;
      notifyListeners();
      return false;
    } catch (e) {
      _error = _extractServerMessage(e) ??
          formatProviderError(e, 'Gagal mengunggah materi.');
      _isLoading = false;
      notifyListeners();
      return false;
    }
  }

  Future<bool> deleteMaterial(String id) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiClient.dio.delete('/materials/$id');
      if (response.statusCode == 200) {
        _materials.removeWhere((item) => item.id == id);
        _isLoading = false;
        notifyListeners();
        return true;
      }

      _error = 'Gagal menghapus materi.';
      _isLoading = false;
      notifyListeners();
      return false;
    } catch (e) {
      _error = _extractServerMessage(e) ??
          formatProviderError(e, 'Gagal menghapus materi.');
      _isLoading = false;
      notifyListeners();
      return false;
    }
  }

  String? _extractServerMessage(dynamic e) {
    try {
      final resp = (e as dynamic).response;
      if (resp?.data is Map && resp.data['message'] != null) {
        return resp.data['message'].toString();
      }
    } catch (_) {}
    return null;
  }
}
