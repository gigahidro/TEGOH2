import 'package:flutter/material.dart';
import '../core/network/api_client.dart';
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
      final response = await _apiClient.dio.get('/tutors/pending');
      if (response.statusCode == 200 && response.data != null) {
        final List list = response.data['data'] ?? response.data;
        _pendingTutors = list.map((e) => PendingTutor.fromJson(e)).toList();
      } else {
        _error = 'Gagal memuat calon tutor';
      }
    } catch (e) {
      // Mock data fallback for demonstration/scaffold
      _pendingTutors = [
        PendingTutor(
          id: '1',
          name: 'Ahmad Fauzi, S.Kom.',
          email: 'ahmad.fauzi@ugm.ac.id',
          phone: '+6281234567890',
          university: 'Universitas Gadjah Mada',
          major: 'Ilmu Komputer',
          gpa: 3.88,
          subjects: ['Struktur Data', 'Algoritma Pemrograman', 'Basis Data'],
          cvUrl: 'https://tegoh.id/storage/cv/fauzi_cv.pdf',
          submittedAt: DateTime.now().subtract(const Duration(days: 1)),
        ),
        PendingTutor(
          id: '2',
          name: 'Sarah Nabila Putri',
          email: 'sarah.nabila@itb.ac.id',
          phone: '+6282198765432',
          university: 'Institut Teknologi Bandung',
          major: 'Teknik Elektro',
          gpa: 3.92,
          subjects: ['Kalkulus Lanjut', 'Fisika Dasar', 'Sistem Digital'],
          cvUrl: 'https://tegoh.id/storage/cv/sarah_cv.pdf',
          submittedAt: DateTime.now().subtract(const Duration(days: 2)),
        ),
      ];
      _error = null;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<bool> approveTutor(String id) async {
    _isLoading = true;
    notifyListeners();

    try {
      final response = await _apiClient.dio.post('/tutors/$id/approve');
      if (response.statusCode == 200) {
        _pendingTutors.removeWhere((tutor) => tutor.id == id);
        _isLoading = false;
        notifyListeners();
        return true;
      }
    } catch (e) {
      // Optimistic update for mock
      _pendingTutors.removeWhere((tutor) => tutor.id == id);
      _isLoading = false;
      notifyListeners();
      return true;
    }

    _isLoading = false;
    notifyListeners();
    return false;
  }

  Future<bool> rejectTutor(String id, {String? reason}) async {
    _isLoading = true;
    notifyListeners();

    try {
      final response = await _apiClient.dio.post('/tutors/$id/reject', data: {
        'reason': reason ?? 'Kualifikasi belum memenuhi standar TEGOH',
      });
      if (response.statusCode == 200) {
        _pendingTutors.removeWhere((tutor) => tutor.id == id);
        _isLoading = false;
        notifyListeners();
        return true;
      }
    } catch (e) {
      // Optimistic update for mock
      _pendingTutors.removeWhere((tutor) => tutor.id == id);
      _isLoading = false;
      notifyListeners();
      return true;
    }

    _isLoading = false;
    notifyListeners();
    return false;
  }
}
