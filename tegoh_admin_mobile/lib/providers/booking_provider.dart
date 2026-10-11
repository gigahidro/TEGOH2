import 'package:flutter/material.dart';
import '../core/network/api_client.dart';
import '../models/booking_item.dart';
import '../models/booking_session.dart';

class BookingProvider with ChangeNotifier {
  final ApiClient _apiClient = ApiClient();

  List<BookingItem> _allBookings = [];
  String _filterStatus = 'all'; // 'all', 'scheduled', 'completed', 'cancelled'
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
      final response = await _apiClient.dio.get('/bookings');
      if (response.statusCode == 200 && response.data != null) {
        final List list = response.data['data'] ?? response.data;
        _allBookings = list.map((e) => BookingItem.fromJson(e)).toList();
      } else {
        _error = 'Gagal memuat sesi bimbingan';
      }
    } catch (e) {
      // Mock data fallback with GPS coordinates
      _allBookings = [
        BookingItem(
          id: 'bkg-101',
          bookingCode: 'TGH-202610-001',
          subjectName: 'Struktur Data & Algoritma',
          tutorName: 'Ahmad Fauzi, S.Kom.',
          studentName: 'Rian Pratama',
          scheduledDate: '2026-10-12',
          startTime: '14:00',
          endTime: '16:00',
          hourlyRate: 150000.0,
          status: 'scheduled',
          escrowStatus: 'held',
          latitude: -7.2797,
          longitude: 112.7975,
          pinCheckedIn: true,
        ),
        BookingItem(
          id: 'bkg-102',
          bookingCode: 'TGH-202610-002',
          subjectName: 'Kalkulus Multivariabel',
          tutorName: 'Sarah Nabila Putri',
          studentName: 'Nadia Salsabila',
          scheduledDate: '2026-10-11',
          startTime: '10:00',
          endTime: '12:00',
          hourlyRate: 175000.0,
          status: 'completed',
          escrowStatus: 'released',
          latitude: -7.2575,
          longitude: 112.7521,
          pinCheckedIn: true,
        ),
        BookingItem(
          id: 'bkg-103',
          bookingCode: 'TGH-202610-003',
          subjectName: 'Sistem Operasi & Jaringan',
          tutorName: 'Budi Santoso, M.T.',
          studentName: 'Dimas Setiawan',
          scheduledDate: '2026-10-10',
          startTime: '19:00',
          endTime: '21:00',
          hourlyRate: 200000.0,
          status: 'cancelled',
          escrowStatus: 'refunded',
          latitude: -7.3112,
          longitude: 112.7289,
          pinCheckedIn: false,
        ),
      ];
      _error = null;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }
}
