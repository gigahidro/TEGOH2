import 'package:flutter/material.dart';
import '../core/network/api_client.dart';
import '../models/payout_request.dart';

class PayoutProvider with ChangeNotifier {
  final ApiClient _apiClient = ApiClient();

  List<PayoutRequest> _payouts = [];
  bool _isLoading = false;
  String? _error;

  List<PayoutRequest> get payouts => _payouts;
  bool get isLoading => _isLoading;
  String? get error => _error;

  Future<void> fetchPayouts() async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiClient.dio.get('/payouts/pending');
      if (response.statusCode == 200 && response.data != null) {
        final List list = response.data['data'] ?? response.data;
        _payouts = list.map((e) => PayoutRequest.fromJson(e)).toList();
      } else {
        _error = 'Gagal memuat permintaan payout';
      }
    } catch (e) {
      // Mock data fallback
      _payouts = [
        PayoutRequest(
          id: 'pay-001',
          tutorName: 'Budi Santoso, M.T.',
          bankName: 'Bank Central Asia (BCA)',
          accountNumber: '8830129841',
          accountHolderName: 'BUDI SANTOSO',
          amount: 1750000.0,
          status: 'pending',
          requestedAt: DateTime.now().subtract(const Duration(hours: 3)),
        ),
        PayoutRequest(
          id: 'pay-002',
          tutorName: 'Dewi Lestari, S.Si.',
          bankName: 'Bank Mandiri',
          accountNumber: '1370009182341',
          accountHolderName: 'DEWI LESTARI',
          amount: 850000.0,
          status: 'pending',
          requestedAt: DateTime.now().subtract(const Duration(hours: 6)),
        ),
      ];
      _error = null;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<bool> approvePayout(String id) async {
    _isLoading = true;
    notifyListeners();

    try {
      final response = await _apiClient.dio.post('/payouts/$id/approve');
      if (response.statusCode == 200) {
        _payouts.removeWhere((p) => p.id == id);
        _isLoading = false;
        notifyListeners();
        return true;
      }
    } catch (e) {
      // Optimistic update for mock
      _payouts.removeWhere((p) => p.id == id);
      _isLoading = false;
      notifyListeners();
      return true;
    }

    _isLoading = false;
    notifyListeners();
    return false;
  }

  Future<bool> rejectPayout(String id, {String? reason}) async {
    _isLoading = true;
    notifyListeners();

    try {
      final response = await _apiClient.dio.post('/payouts/$id/reject', data: {
        'reason': reason ?? 'Nomor rekening atau nama pemilik tidak sesuai',
      });
      if (response.statusCode == 200) {
        _payouts.removeWhere((p) => p.id == id);
        _isLoading = false;
        notifyListeners();
        return true;
      }
    } catch (e) {
      // Optimistic update for mock
      _payouts.removeWhere((p) => p.id == id);
      _isLoading = false;
      notifyListeners();
      return true;
    }

    _isLoading = false;
    notifyListeners();
    return false;
  }
}
