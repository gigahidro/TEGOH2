import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import '../core/network/api_client.dart';
import '../core/network/api_error.dart';
import '../core/network/api_parser.dart';
import '../core/storage/local_database.dart';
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
      // Backend: GET /payouts?status=PENDING (paginated)
      final response = await _apiClient.dio.get(
        '/payouts',
        queryParameters: {'status': 'PENDING', 'per_page': 50},
      );
      if (response.statusCode == 200 && response.data != null) {
        final list = extractListFromPaginated(response.data);
        _payouts = list
            .map(
              (e) => PayoutRequest.fromJson(Map<String, dynamic>.from(e as Map)),
            )
            .toList();
      } else {
        _error = 'Gagal memuat permintaan payout';
      }
    } catch (e) {
      _error = formatProviderError(e, 'Gagal memuat permintaan payout.');
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<bool> approvePayout(
    String id, {
    String? referenceNumber,
    List<int>? proofBytes,
    String? proofFileName,
  }) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      dynamic postData;
      if (proofBytes != null && proofBytes.isNotEmpty) {
        postData = FormData.fromMap({
          'action': 'APPROVE',
          if (referenceNumber != null && referenceNumber.isNotEmpty)
            'reference_number': referenceNumber,
          'proof_file': MultipartFile.fromBytes(
            proofBytes,
            filename: proofFileName ?? 'bukti_transfer.jpg',
          ),
        });
      } else {
        postData = {
          'action': 'APPROVE',
          if (referenceNumber != null && referenceNumber.isNotEmpty)
            'reference_number': referenceNumber,
        };
      }

      final response = await _apiClient.dio.post(
        '/payouts/$id/action',
        data: postData,
      );
      if (response.statusCode == 200) {
        final target = _payouts.where((p) => p.id == id).firstOrNull;
        await LocalDatabase.instance.insertAuditLog(
          actionType: 'PAYOUT_APPROVE',
          targetType: 'payout',
          targetId: id,
          summary: 'Menyetujui pencairan dana ${target?.tutorName ?? id}',
          note: referenceNumber,
        );
        _payouts.removeWhere((p) => p.id == id);
        _isLoading = false;
        notifyListeners();
        return true;
      }
      _error = 'Server menolak persetujuan payout.';
      _isLoading = false;
      notifyListeners();
      return false;
    } catch (e) {
      _error = _extractServerMessage(e) ?? 'Gagal menyetujui payout: $e';
      _isLoading = false;
      notifyListeners();
      return false;
    }
  }

  Future<bool> rejectPayout(String id, {String? reason}) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      // Backend: POST /payouts/{id}/action { action: 'REJECT', rejection_note }
      final response = await _apiClient.dio.post(
        '/payouts/$id/action',
        data: {
          'action': 'REJECT',
          'rejection_note':
              reason ?? 'Nomor rekening atau nama pemilik tidak sesuai',
        },
      );
      if (response.statusCode == 200) {
        final target = _payouts.where((p) => p.id == id).firstOrNull;
        final note = reason ?? 'Nomor rekening atau nama pemilik tidak sesuai';
        await LocalDatabase.instance.insertAuditLog(
          actionType: 'PAYOUT_REJECT',
          targetType: 'payout',
          targetId: id,
          summary: 'Menolak pencairan dana ${target?.tutorName ?? id}',
          note: note,
        );
        _payouts.removeWhere((p) => p.id == id);
        _isLoading = false;
        notifyListeners();
        return true;
      }
      _error = 'Server menolak penolakan payout.';
      _isLoading = false;
      notifyListeners();
      return false;
    } catch (e) {
      _error = _extractServerMessage(e) ?? 'Gagal menolak payout: $e';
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
