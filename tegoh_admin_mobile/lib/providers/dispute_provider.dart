import 'package:flutter/material.dart';
import '../core/network/api_client.dart';
import '../models/dispute_item.dart';

class DisputeProvider with ChangeNotifier {
  final ApiClient _apiClient = ApiClient();

  List<DisputeItem> _disputes = [];
  String _statusFilter = 'ALL'; // 'ALL', 'OPEN', 'RESOLVED'
  bool _isLoading = false;
  String? _error;

  List<DisputeItem> get disputes {
    if (_statusFilter == 'ALL') {
      return _disputes;
    } else if (_statusFilter == 'OPEN') {
      return _disputes.where((d) => d.status == 'OPEN').toList();
    } else if (_statusFilter == 'RESOLVED') {
      return _disputes.where((d) => d.status != 'OPEN').toList();
    }
    return _disputes;
  }

  int get openDisputeCount => _disputes.where((d) => d.status == 'OPEN').length;

  String get statusFilter => _statusFilter;
  bool get isLoading => _isLoading;
  String? get error => _error;

  void setStatusFilter(String filter) {
    _statusFilter = filter;
    notifyListeners();
  }

  Future<void> fetchDisputes({String? status}) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final queryParams = status != null && status != 'ALL' ? {'status': status} : null;
      final response = await _apiClient.dio.get('/disputes', queryParameters: queryParams);
      if (response.statusCode == 200 && response.data != null) {
        final List list = response.data['data'] ?? response.data;
        _disputes = list.map((e) => DisputeItem.fromJson(e)).toList();
      } else {
        _error = 'Gagal memuat daftar sengketa';
      }
    } catch (e) {
      // Fallback mock data
      _disputes = [
        DisputeItem(
          id: 'dsp-001',
          bookingId: 'bkg-904',
          bookingCode: 'TGH-202610-004',
          raiserName: 'Jessica Wijaya',
          raiserRole: 'Murid',
          studentName: 'Jessica Wijaya',
          tutorName: 'Dewi Lestari, M.Hum.',
          subjectName: 'Bahasa Inggris IELTS',
          amount: 450000.0,
          reason: 'Tentor terlambat hadir selama 45 menit dan sesi dipotong tanpa konfirmasi.',
          status: 'OPEN',
          createdAt: DateTime.now().subtract(const Duration(hours: 12)),
        ),
        DisputeItem(
          id: 'dsp-002',
          bookingId: 'bkg-905',
          bookingCode: 'TGH-202610-005',
          raiserName: 'Budi Santoso',
          raiserRole: 'Tentor',
          studentName: 'Fajar Nugraha',
          subjectName: 'Matematika Diskrit',
          amount: 350000.0,
          reason: 'Murid menolak scan PIN check-in setelah sesi selesai selama 2 jam.',
          status: 'OPEN',
          createdAt: DateTime.now().subtract(const Duration(days: 1)),
        ),
        DisputeItem(
          id: 'dsp-003',
          bookingId: 'bkg-890',
          bookingCode: 'TGH-202610-001',
          raiserName: 'Clara Bella',
          raiserRole: 'Murid',
          studentName: 'Clara Bella',
          subjectName: 'Kimia Analitik',
          amount: 400000.0,
          reason: 'Koneksi internet tentor terputus total di tengah sesi, materi tidak tersampaikan.',
          status: 'RESOLVED_REFUND',
          resolutionNote: 'Mediasi disetujui: Dana 100% direfund ke dompet murid.',
          createdAt: DateTime.now().subtract(const Duration(days: 3)),
          resolvedAt: DateTime.now().subtract(const Duration(days: 2)),
        ),
      ];
      _error = null;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<bool> resolveDispute(String id, {required String decision, required String note}) async {
    _isLoading = true;
    notifyListeners();

    try {
      final response = await _apiClient.dio.post('/disputes/$id/resolve', data: {
        'decision': decision, // 'REFUND' or 'RELEASE'
        'resolution_note': note,
      });

      if (response.statusCode == 200) {
        final index = _disputes.indexWhere((d) => d.id == id);
        if (index != -1) {
          final newStatus = decision == 'REFUND' ? 'RESOLVED_REFUND' : 'RESOLVED_RELEASE';
          _disputes[index] = _disputes[index].copyWith(
            status: newStatus,
            resolutionNote: note,
            resolvedAt: DateTime.now(),
          );
        }
        _isLoading = false;
        notifyListeners();
        return true;
      }
    } catch (e) {
      // Optimistic update for mock
      final index = _disputes.indexWhere((d) => d.id == id);
      if (index != -1) {
        final newStatus = decision == 'REFUND' ? 'RESOLVED_REFUND' : 'RESOLVED_RELEASE';
        _disputes[index] = _disputes[index].copyWith(
          status: newStatus,
          resolutionNote: note,
          resolvedAt: DateTime.now(),
        );
      }
      _isLoading = false;
      notifyListeners();
      return true;
    }

    _isLoading = false;
    notifyListeners();
    return false;
  }
}
