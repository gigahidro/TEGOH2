import 'package:flutter/material.dart';
import '../core/network/api_client.dart';
import '../core/network/api_error.dart';
import '../core/network/api_parser.dart';
import '../core/storage/local_database.dart';
import '../models/wallet_transaction_item.dart';

class WalletProvider with ChangeNotifier {
  final ApiClient _apiClient = ApiClient();

  List<WalletTransactionItem> _transactions = [];
  bool _isLoading = false;
  String? _error;

  List<WalletTransactionItem> get transactions => _transactions;
  bool get isLoading => _isLoading;
  String? get error => _error;

  List<WalletTransactionItem> get pendingTopUps =>
      _transactions.where((t) => t.isTopUp && t.isPending).toList();

  List<WalletTransactionItem> get pendingWithdrawals =>
      _transactions.where((t) => t.isWithdrawal && t.isPending).toList();

  Future<void> fetchTransactions({String? type, String? status}) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final queryParams = <String, dynamic>{'per_page': 50};
      if (type != null) queryParams['type'] = type;
      if (status != null) queryParams['status'] = status;

      final response = await _apiClient.dio.get(
        '/wallet-transactions',
        queryParameters: queryParams,
      );

      if (response.statusCode == 200 && response.data != null) {
        final list = extractListFromPaginated(response.data);
        _transactions = list
            .map((e) => WalletTransactionItem.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList();
      } else {
        _error = 'Gagal memuat daftar transaksi dompet';
      }
    } catch (e) {
      _error = formatProviderError(e, 'Gagal memuat transaksi dompet.');
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<bool> processTransaction(String id, String action, {String? rejectionNote}) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiClient.dio.post(
        '/wallet-transactions/$id/action',
        data: {
          'action': action,
          if (rejectionNote != null) 'rejection_note': rejectionNote,
        },
      );

      if (response.statusCode == 200) {
        final target = _transactions.where((t) => t.id == id).firstOrNull;
        await LocalDatabase.instance.insertAuditLog(
          actionType: 'WALLET_${action.toUpperCase()}',
          targetType: 'wallet',
          targetId: id,
          summary:
              'Memproses transaksi dompet ${target?.userName ?? id} ($action)',
          note: rejectionNote,
        );
        _transactions.removeWhere((t) => t.id == id);
        _isLoading = false;
        notifyListeners();
        return true;
      }

      _error = response.data?['message'] ?? 'Server menolak pemrosesan transaksi.';
      _isLoading = false;
      notifyListeners();
      return false;
    } catch (e) {
      _error = 'Gagal memproses transaksi: $e';
      _isLoading = false;
      notifyListeners();
      return false;
    }
  }
}
