import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../models/booking_item.dart';
import '../../providers/booking_provider.dart';
import '../disputes/dispute_management_screen.dart';

class BookingMonitorScreen extends StatefulWidget {
  const BookingMonitorScreen({Key? key}) : super(key: key);

  @override
  State<BookingMonitorScreen> createState() => _BookingMonitorScreenState();
}

class _BookingMonitorScreenState extends State<BookingMonitorScreen> {
  String _selectedFilter = 'SEMUA';
  bool _initialLoaded = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _loadBookings();
    });
  }

  Future<void> _loadBookings() async {
    final bookingProvider = Provider.of<BookingProvider>(context, listen: false);
    await bookingProvider.fetchBookings();
    if (mounted) setState(() => _initialLoaded = true);
  }

  Color _getStatusColor(String status) {
    switch (status.toUpperCase()) {
      case 'PAID':
        return Colors.blue;
      case 'IN_PROGRESS':
        return Colors.orange;
      case 'COMPLETED':
        return Colors.green;
      case 'DISPUTE':
        return Colors.red;
      default:
        return Colors.grey;
    }
  }

  String _getStatusLabel(String status) {
    switch (status.toUpperCase()) {
      case 'PAID':
        return 'Terkonfirmasi (Paid)';
      case 'IN_PROGRESS':
        return 'Sedang Berjalan';
      case 'COMPLETED':
        return 'Selesai';
      case 'DISPUTE':
        return 'Dalam Sengketa';
      default:
        return status;
    }
  }

  Future<void> _openGoogleMaps(BuildContext context, double lat, double lng) async {
    final Uri googleMapsUrl = Uri.parse('https://www.google.com/maps/search/?api=1&query=$lat,$lng');
    try {
      final launched = await launchUrl(
        googleMapsUrl,
        mode: LaunchMode.externalApplication,
      );
      if (!launched && context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Tidak dapat membuka peta untuk koordinat ($lat, $lng)'),
            backgroundColor: Colors.red.shade700,
          ),
        );
      }
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Gagal membuka Google Maps: $e'),
            backgroundColor: Colors.red.shade700,
          ),
        );
      }
    }
  }

  void _showBookingDetailDialog(BuildContext context, BookingItem booking) {
    final statusColor = _getStatusColor(booking.status);

    showDialog(
      context: context,
      builder: (ctx) {
        return AlertDialog(
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(16),
          ),
          title: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                booking.bookingCode.isNotEmpty ? booking.bookingCode : booking.id,
                style: const TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: Color(0xFF355982),
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                decoration: BoxDecoration(
                  color: statusColor.withOpacity(0.1),
                  borderRadius: BorderRadius.circular(6),
                  border: Border.all(color: statusColor.withOpacity(0.4)),
                ),
                child: Text(
                  _getStatusLabel(booking.status),
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: statusColor,
                  ),
                ),
              ),
            ],
          ),
          content: SingleChildScrollView(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  booking.subjectName,
                  style: const TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF0F172A),
                  ),
                ),
                const SizedBox(height: 8),
                _buildDetailRow(Icons.calendar_today_outlined, 'Jadwal', booking.dateTime),
                const SizedBox(height: 6),
                _buildDetailRow(Icons.school_outlined, 'Tentor', booking.tutorName),
                const SizedBox(height: 6),
                _buildDetailRow(Icons.person_outline, 'Siswa', booking.studentName),
                const SizedBox(height: 6),
                _buildDetailRow(
                  Icons.payments_outlined,
                  'Tarif Sesi',
                  'Rp ${booking.hourlyRate.toInt().toString().replaceAllMapped(RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'), (m) => '${m[1]}.')}',
                ),
                const SizedBox(height: 6),
                _buildDetailRow(
                  booking.pinCheckedIn ? Icons.verified : Icons.hourglass_empty,
                  'Status Check-in',
                  booking.pinCheckedIn ? 'PIN Terverifikasi' : 'Belum Check-in PIN',
                  valueColor: booking.pinCheckedIn ? Colors.green.shade700 : Colors.orange.shade800,
                ),
                const Divider(height: 24),

                // Geolocation & Interactive Map Booking CPMK Criteria
                const Text(
                  'Lokasi Bimbingan & Geolocation',
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF355982),
                  ),
                ),
                const SizedBox(height: 8),
                if (booking.latitude != null && booking.longitude != null) ...[
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF1F5F9),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: const Color(0xFFCBD5E1)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: const [
                            Icon(Icons.location_on, size: 16, color: Colors.redAccent),
                            SizedBox(width: 6),
                            Text(
                              'Titik Koordinat GPS',
                              style: TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.w600,
                                color: Color(0xFF475569),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 6),
                        SelectableText(
                          '${booking.latitude}, ${booking.longitude}',
                          style: const TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.bold,
                            fontFamily: 'monospace',
                            color: Color(0xFF0F172A),
                          ),
                        ),
                        const SizedBox(height: 10),
                        SizedBox(
                          width: double.infinity,
                          child: ElevatedButton.icon(
                            onPressed: () {
                              Navigator.pop(ctx);
                              _openGoogleMaps(context, booking.latitude!, booking.longitude!);
                            },
                            icon: const Icon(Icons.map_outlined, size: 16),
                            label: const Text(
                              'Buka Titik Peta (Google Maps)',
                              style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold),
                            ),
                            style: ElevatedButton.styleFrom(
                              backgroundColor: const Color(0xFF355982),
                              foregroundColor: Colors.white,
                              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(8),
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ] else ...[
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF8FAFC),
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(color: const Color(0xFFE2E8F0)),
                    ),
                    child: Row(
                      children: const [
                        Icon(Icons.location_off_outlined, size: 16, color: Color(0xFF94A3B8)),
                        SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            'Titik koordinat GPS tidak tersedia untuk sesi ini.',
                            style: TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(ctx),
              child: const Text('Tutup'),
            ),
          ],
        );
      },
    );
  }

  Widget _buildDetailRow(IconData icon, String label, String value, {Color? valueColor}) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Icon(icon, size: 15, color: const Color(0xFF64748B)),
        const SizedBox(width: 8),
        SizedBox(
          width: 90,
          child: Text(
            label,
            style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
          ),
        ),
        const Text(': ', style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
        Expanded(
          child: Text(
            value,
            style: TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w600,
              color: valueColor ?? const Color(0xFF1E293B),
            ),
          ),
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final bookingProvider = Provider.of<BookingProvider>(context);
    final allSessions = bookingProvider.bookings;
    final filteredSessions = _selectedFilter == 'SEMUA'
        ? allSessions
        : allSessions.where((s) => s.status.toUpperCase() == _selectedFilter).toList();

    return Padding(
      padding: const EdgeInsets.all(16.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                'Monitor Sesi Les & Escrow',
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: Color(0xFF355982),
                ),
              ),
              IconButton(
                icon: const Icon(Icons.refresh, color: Color(0xFF355982), size: 20),
                tooltip: 'Muat ulang',
                onPressed: _loadBookings,
              ),
            ],
          ),
          if (bookingProvider.isFromCache && allSessions.isNotEmpty)
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              margin: const EdgeInsets.only(bottom: 10),
              decoration: BoxDecoration(
                color: Colors.amber.shade50,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: Colors.amber.shade300),
              ),
              child: Row(
                children: [
                  Icon(Icons.offline_pin_outlined, color: Colors.amber.shade900, size: 16),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      bookingProvider.lastSyncedAt != null
                          ? 'Menampilkan data cache SQLite (${DateFormat('dd/MM HH:mm').format(bookingProvider.lastSyncedAt!)})'
                          : 'Menampilkan data cache lokal SQLite.',
                      style: TextStyle(color: Colors.amber.shade900, fontSize: 11, fontWeight: FontWeight.w600),
                    ),
                  ),
                ],
              ),
            ),
          if (bookingProvider.error != null)
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(12),
              margin: const EdgeInsets.only(bottom: 12),
              decoration: BoxDecoration(
                color: Colors.red.shade50,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: Colors.red.shade200),
              ),
              child: Row(
                children: [
                  Icon(Icons.error_outline, color: Colors.red.shade700, size: 18),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      bookingProvider.error!,
                      style: TextStyle(color: Colors.red.shade800, fontSize: 12),
                    ),
                  ),
                ],
              ),
            ),
          const SizedBox(height: 12),
          // Filter Chips
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: ['SEMUA', 'PAID', 'IN_PROGRESS', 'COMPLETED', 'DISPUTE'].map((filter) {
                final isSelected = _selectedFilter == filter;
                return Padding(
                  padding: const EdgeInsets.only(right: 8.0),
                  child: ChoiceChip(
                    label: Text(
                      filter == 'SEMUA' ? 'Semua' : _getStatusLabel(filter),
                      style: TextStyle(
                        color: isSelected ? Colors.white : const Color(0xFF355982),
                        fontSize: 12,
                      ),
                    ),
                    selected: isSelected,
                    selectedColor: const Color(0xFF355982),
                    backgroundColor: Colors.white,
                    onSelected: (selected) {
                      setState(() => _selectedFilter = filter);
                    },
                  ),
                );
              }).toList(),
            ),
          ),
          const SizedBox(height: 16),

          // Sessions List
          Expanded(
            child: bookingProvider.isLoading && !_initialLoaded && allSessions.isEmpty
                ? const Center(child: CircularProgressIndicator())
                : filteredSessions.isEmpty
                    ? Center(
                        child: Text(
                          bookingProvider.error != null
                              ? 'Tidak dapat memuat data sesi.'
                              : 'Tidak ada sesi dengan status ini.',
                          style: const TextStyle(color: Color(0xFF64748B)),
                        ),
                      )
                    : RefreshIndicator(
                        onRefresh: _loadBookings,
                        child: ListView.builder(
                          itemCount: filteredSessions.length,
                          itemBuilder: (context, index) {
                      final session = filteredSessions[index];
                      final statusColor = _getStatusColor(session.status);

                      return Card(
                        margin: const EdgeInsets.only(bottom: 16),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14),
                        ),
                        elevation: 2,
                        child: InkWell(
                          borderRadius: BorderRadius.circular(14),
                          onTap: () => _showBookingDetailDialog(context, session),
                          child: Padding(
                            padding: const EdgeInsets.all(16.0),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                  children: [
                                    Text(
                                      session.bookingCode.isNotEmpty ? session.bookingCode : session.id,
                                      style: const TextStyle(
                                        fontWeight: FontWeight.bold,
                                        color: Color(0xFF64748B),
                                      ),
                                    ),
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                      decoration: BoxDecoration(
                                        color: statusColor.withOpacity(0.1),
                                        borderRadius: BorderRadius.circular(6),
                                        border: Border.all(color: statusColor.withOpacity(0.4)),
                                      ),
                                      child: Text(
                                        _getStatusLabel(session.status),
                                        style: TextStyle(
                                          fontSize: 11,
                                          fontWeight: FontWeight.bold,
                                          color: statusColor,
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 8),
                                Text(
                                  session.subjectName,
                                  style: const TextStyle(
                                    fontSize: 16,
                                    fontWeight: FontWeight.bold,
                                    color: Color(0xFF355982),
                                  ),
                                ),
                                const SizedBox(height: 4),
                                Row(
                                  children: [
                                    const Icon(Icons.access_time, size: 14, color: Color(0xFF64748B)),
                                    const SizedBox(width: 6),
                                    Text(
                                      session.dateTime,
                                      style: const TextStyle(
                                        fontSize: 12,
                                        color: Color(0xFF64748B),
                                      ),
                                    ),
                                  ],
                                ),
                                const Divider(height: 20),
                                Row(
                                  children: [
                                    const Icon(Icons.school_outlined, size: 16, color: Color(0xFF355982)),
                                    const SizedBox(width: 8),
                                    Text(
                                      'Tentor: ${session.tutorName}',
                                      style: const TextStyle(fontSize: 13),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 4),
                                Row(
                                  children: [
                                    const Icon(Icons.person_outline, size: 16, color: Color(0xFF3B82F6)),
                                    const SizedBox(width: 8),
                                    Text(
                                      'Siswa: ${session.studentName}',
                                      style: const TextStyle(fontSize: 13),
                                    ),
                                  ],
                                ),

                                // GPS Coordinates & Map Button Section
                                if (session.latitude != null && session.longitude != null) ...[
                                  const SizedBox(height: 12),
                                  Container(
                                    width: double.infinity,
                                    padding: const EdgeInsets.all(10),
                                    decoration: BoxDecoration(
                                      color: const Color(0xFFF8FAFC),
                                      borderRadius: BorderRadius.circular(10),
                                      border: Border.all(color: const Color(0xFFE2E8F0)),
                                    ),
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Row(
                                          children: [
                                            const Icon(Icons.location_on, size: 15, color: Colors.redAccent),
                                            const SizedBox(width: 6),
                                            const Text(
                                              'Titik Koordinat GPS: ',
                                              style: TextStyle(
                                                fontSize: 11,
                                                fontWeight: FontWeight.w600,
                                                color: Color(0xFF64748B),
                                              ),
                                            ),
                                            Expanded(
                                              child: Text(
                                                '${session.latitude}, ${session.longitude}',
                                                style: const TextStyle(
                                                  fontSize: 11,
                                                  fontWeight: FontWeight.bold,
                                                  color: Color(0xFF0F172A),
                                                ),
                                                overflow: TextOverflow.ellipsis,
                                              ),
                                            ),
                                          ],
                                        ),
                                        const SizedBox(height: 8),
                                        SizedBox(
                                          width: double.infinity,
                                          child: ElevatedButton.icon(
                                            onPressed: () => _openGoogleMaps(
                                              context,
                                              session.latitude!,
                                              session.longitude!,
                                            ),
                                            icon: const Icon(Icons.map_outlined, size: 15),
                                            label: const Text(
                                              'Buka Titik Peta (Google Maps)',
                                              style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold),
                                            ),
                                            style: ElevatedButton.styleFrom(
                                              backgroundColor: const Color(0xFF355982),
                                              foregroundColor: Colors.white,
                                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                                              shape: RoundedRectangleBorder(
                                                borderRadius: BorderRadius.circular(8),
                                              ),
                                            ),
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ],

                                const SizedBox(height: 12),
                                Row(
                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                  children: [
                                    Row(
                                      children: [
                                        Icon(
                                          session.pinCheckedIn ? Icons.verified : Icons.hourglass_empty,
                                          size: 16,
                                          color: session.pinCheckedIn ? Colors.green : Colors.orange,
                                        ),
                                        const SizedBox(width: 6),
                                        Text(
                                          session.pinCheckedIn ? 'PIN Check-in Terverifikasi' : 'Belum Check-in PIN',
                                          style: TextStyle(
                                            fontSize: 12,
                                            fontWeight: FontWeight.w500,
                                            color: session.pinCheckedIn ? Colors.green.shade700 : Colors.orange.shade800,
                                          ),
                                        ),
                                      ],
                                    ),
                                    if (session.status.toUpperCase() == 'DISPUTE')
                                      ElevatedButton(
                                        onPressed: () {
                                          Navigator.push(
                                            context,
                                            MaterialPageRoute(
                                              builder: (context) => const DisputeManagementScreen(),
                                            ),
                                          );
                                        },
                                        style: ElevatedButton.styleFrom(
                                          backgroundColor: Colors.red.shade700,
                                          foregroundColor: Colors.white,
                                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                                        ),
                                        child: const Text('Resolusi', style: TextStyle(fontSize: 12)),
                                      ),
                                  ],
                                ),
                              ],
                            ),
                          ),
                        ),
                      );
                    },
                          ),
                      ),
          ),
        ],
      ),
    );
  }
}

