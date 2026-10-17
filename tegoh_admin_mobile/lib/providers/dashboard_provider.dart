import 'package:flutter/material.dart';
import '../core/network/api_client.dart';
import '../models/dashboard_stats.dart';

class DashboardProvider with ChangeNotifier {
  final ApiClient _apiClient = ApiClient();

  DashboardStats? _stats;
  bool _isLoading = false;
  String? _error;

  DashboardStats? get stats => _stats;
  bool get isLoading => _isLoading;
  String? get error => _error;

  Future<void> fetchStats() async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiClient.dio.get('/dashboard/stats');
      if (response.statusCode == 200 && response.data?['success'] == true) {
        _stats = DashboardStats.fromJson(
          Map<String, dynamic>.from(response.data['data'] as Map),
        );
      } else {
        _error = 'Gagal memuat statistik dashboard';
      }
    } catch (e) {
      _error = 'Gagal memuat statistik: $e';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }
}
