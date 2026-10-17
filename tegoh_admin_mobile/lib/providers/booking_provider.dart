import 'package:flutter/material.dart';
import '../core/network/api_client.dart';
import '../core/network/api_parser.dart';
import '../models/booking_item.dart';

class BookingProvider with ChangeNotifier {
  final ApiClient _apiClient = ApiClient();

  List<BookingItem> _allBookings = [];
  String _filterStatus = 'all'; // 'all', 'scheduled', 'in_progress', 'completed', 'cancelled'
  bool _isLoading = false;
  String? _error;

  String get filterStatus => _filterStatus;
  bool get isLoading => _isLoading;
  String? get error => _error;

  List<BookingItem> get bookings {
    if (_filterStatus == 'all') {
      return _allBookings;
    }
    return _allBookings
        .where((b) => b.status.toLowerCase() == _filterStatus.toLowerCase())
        .toList();
  }

  void setFilterStatus(String status) {
    _filterStatus = status;
    notifyListeners();
  }

  Future<void> fetchBookings() async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      // Backend: GET /bookings (paginated, urut scheduled_date terbaru)
      final response = await _apiClient.dio.get(
        '/bookings',
        queryParameters: {'per_page': 50},
      );
      if (response.statusCode == 200 && response.data != null) {
        final list = extractListFromPaginated(response.data);
        _allBookings = list
            .map((e) => BookingItem.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList();
      } else {
        _error = 'Gagal memuat sesi bimbingan';
      }
    } catch (e) {
      _error = 'Gagal memuat sesi bimbingan: $e';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }
}
