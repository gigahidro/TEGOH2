import 'package:flutter/material.dart';
import '../core/network/api_client.dart';
import '../core/network/api_parser.dart';
import '../models/pending_tutor.dart';

class TutorProvider with ChangeNotifier {
  final ApiClient _apiClient = ApiClient();

  List<PendingTutor> _pendingTutors = [];
  bool _isLoading = false;
  String? _error;

  List<PendingTutor> get pendingTutors => _pendingTutors;
  bool get isLoading => _isLoading;
  String? get error => _error;

  Future<void> fetchPendingTutors() async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiClient.dio.get(
        '/tutors/pending',
        queryParameters: {'per_page': 50},
      );
      if (response.statusCode == 200 && response.data != null) {
        final list = extractListFromPaginated(response.data);
        _pendingTutors = list
            .map((e) => PendingTutor.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList();
      } else {
        _error = 'Gagal memuat calon tentor';
      }
    } catch (e) {
      _error = 'Gagal memuat calon tentor: $e';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<bool> approveTutor(String id) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      // Backend: POST /tutors/{id}/action { action: 'APPROVE' }
      final response = await _apiClient.dio.post(
        '/tutors/$id/action',
        data: {'action': 'APPROVE'},
      );
      if (response.statusCode == 200) {
        _pendingTutors.removeWhere((tutor) => tutor.id == id);
        _isLoading = false;
        notifyListeners();
        return true;
      }
      _error = 'Server menolak persetujuan tentor.';
      _isLoading = false;
      notifyListeners();
      return false;
    } catch (e) {
      _error = _extractServerMessage(e) ?? 'Gagal menyetujui tentor: $e';
      _isLoading = false;
      notifyListeners();
      return false;
    }
  }

  Future<bool> rejectTutor(String id, {String? reason}) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      // Backend: POST /tutors/{id}/action { action: 'REJECT', rejection_note }
      final response = await _apiClient.dio.post(
        '/tutors/$id/action',
        data: {
          'action': 'REJECT',
          'rejection_note': reason ?? 'Kualifikasi belum memenuhi standar TEGOH',
        },
      );
      if (response.statusCode == 200) {
        _pendingTutors.removeWhere((tutor) => tutor.id == id);
        _isLoading = false;
        notifyListeners();
        return true;
      }
      _error = 'Server menolak penolakan tentor.';
      _isLoading = false;
      notifyListeners();
      return false;
    } catch (e) {
      _error = _extractServerMessage(e) ?? 'Gagal menolak tentor: $e';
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
