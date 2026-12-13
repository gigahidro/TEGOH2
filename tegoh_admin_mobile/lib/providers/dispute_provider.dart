import 'package:flutter/material.dart';
import '../core/network/api_client.dart';
import '../core/network/api_error.dart';
import '../core/network/api_parser.dart';
import '../core/storage/local_database.dart';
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
      return _disputes.where((d) => isDisputeOpen(d)).toList();
    } else if (_statusFilter == 'RESOLVED') {
      return _disputes.where((d) => !isDisputeOpen(d)).toList();
    }
    return _disputes;
  }

  /// Backend status: OPEN, UNDER_REVIEW, RESOLVED_REFUND, RESOLVED_RELEASE, REJECTED
  static bool isDisputeOpen(DisputeItem d) =>
      d.status == 'OPEN' || d.status == 'UNDER_REVIEW';

  int get openDisputeCount => _disputes.where(isDisputeOpen).length;

  String get statusFilter => _statusFilter;
  bool get isLoading => _isLoading;
  String? get error => _error;

  void setStatusFilter(String filter) {
    _statusFilter = filter;
    notifyListeners();
  }

  Future<void> fetchDisputes() async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      // Backend: GET /disputes (paginated)
      final response = await _apiClient.dio.get(
        '/disputes',
        queryParameters: {'per_page': 50},
      );
      if (response.statusCode == 200 && response.data != null) {
        final list = extractListFromPaginated(response.data);
        _disputes = list
            .map((e) => DisputeItem.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList();
      } else {
        _error = 'Gagal memuat daftar sengketa';
      }
    } catch (e) {
      _error = formatProviderError(e, 'Gagal memuat daftar sengketa.');
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<bool> resolveDispute(
      String id, {required String decision, required String note}) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      // Backend: POST /disputes/{id}/resolve { decision: 'REFUND'|'RELEASE', resolution_note }
      final response = await _apiClient.dio.post(
        '/disputes/$id/resolve',
        data: {
          'decision': decision,
          'resolution_note': note,
        },
      );

      if (response.statusCode == 200) {
        final index = _disputes.indexWhere((d) => d.id == id);
        final bookingCode = index != -1 ? _disputes[index].bookingCode : id;
        await LocalDatabase.instance.insertAuditLog(
          actionType: decision == 'REFUND' ? 'DISPUTE_REFUND' : 'DISPUTE_RELEASE',
          targetType: 'dispute',
          targetId: id,
          summary: 'Menyelesaikan sengketa $bookingCode ($decision)',
          note: note,
        );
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
      _error = 'Server menolak penyelesaian sengketa.';
      _isLoading = false;
      notifyListeners();
      return false;
    } catch (e) {
      _error = _extractServerMessage(e) ?? 'Gagal menyelesaikan sengketa: $e';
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
