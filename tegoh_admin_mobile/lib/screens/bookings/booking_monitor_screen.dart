import 'package:flutter/material.dart';
import '../disputes/dispute_management_screen.dart';

class BookingMonitorScreen extends StatefulWidget {
  const BookingMonitorScreen({Key? key}) : super(key: key);

  @override
  State<BookingMonitorScreen> createState() => _BookingMonitorScreenState();
}

class BookingSessionItem {
  final String id;
  final String studentName;
  final String tutorName;
  final String subject;
  final String dateTime;
  final String status; // PAID, IN_PROGRESS, COMPLETED, DISPUTE
  final bool pinCheckedIn;

  BookingSessionItem({
    required this.id,
    required this.studentName,
    required this.tutorName,
    required this.subject,
    required this.dateTime,
    required this.status,
    required this.pinCheckedIn,
  });
}

class _BookingMonitorScreenState extends State<BookingMonitorScreen> {
  String _selectedFilter = 'SEMUA';

  final List<BookingSessionItem> _sessions = [
    BookingSessionItem(
      id: 'SES-901',
      studentName: 'Andi Pratama',
      tutorName: 'Dr. Ahmad Fauzi, M.Sc.',
      subject: 'Matematika Lanjut',
      dateTime: '09 Okt 2026, 15:30 - 17:00',
      status: 'IN_PROGRESS',
      pinCheckedIn: true,
    ),
    BookingSessionItem(
      id: 'SES-902',
      studentName: 'Clara Bella',
      tutorName: 'Siti Rahmawati, S.Pd.',
      subject: 'Kimia Analitik',
      dateTime: '09 Okt 2026, 13:00 - 14:30',
      status: 'COMPLETED',
      pinCheckedIn: true,
    ),
    BookingSessionItem(
      id: 'SES-903',
      studentName: 'Dimas Anggara',
      tutorName: 'Rizky Pratama, S.Kom.',
      subject: 'Algoritma Pemrograman',
      dateTime: '09 Okt 2026, 10:00 - 11:30',
      status: 'PAID',
      pinCheckedIn: false,
    ),
    BookingSessionItem(
      id: 'SES-904',
      studentName: 'Jessica Wijaya',
      tutorName: 'Dewi Lestari, M.Hum.',
      subject: 'Bahasa Inggris IELTS',
      dateTime: '08 Okt 2026, 16:00 - 17:30',
      status: 'DISPUTE',
      pinCheckedIn: true,
    ),
    BookingSessionItem(
      id: 'SES-905',
      studentName: 'Fajar Nugraha',
      tutorName: 'Budi Santoso, S.T.',
      subject: 'Matematika Diskrit',
      dateTime: '08 Okt 2026, 14:00 - 15:30',
      status: 'COMPLETED',
      pinCheckedIn: true,
    ),
  ];

  Color _getStatusColor(String status) {
    switch (status) {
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
    switch (status) {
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

  @override
  Widget build(BuildContext context) {
    final filteredSessions = _selectedFilter == 'SEMUA'
        ? _sessions
        : _sessions.where((s) => s.status == _selectedFilter).toList();

    return Padding(
      padding: const EdgeInsets.all(16.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Monitor Sesi Les & Escrow',
            style: TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.bold,
              color: Color(0xFF1E3A8A),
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
                        color: isSelected ? Colors.white : const Color(0xFF1E3A8A),
                        fontSize: 12,
                      ),
                    ),
                    selected: isSelected,
                    selectedColor: const Color(0xFF1E3A8A),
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
            child: filteredSessions.isEmpty
                ? const Center(
                    child: Text(
                      'Tidak ada sesi dengan status ini.',
                      style: TextStyle(color: Color(0xFF64748B)),
                    ),
                  )
                : ListView.builder(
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
                        child: Padding(
                          padding: const EdgeInsets.all(16.0),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                children: [
                                  Text(
                                    session.id,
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
                                session.subject,
                                style: const TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF1E3A8A),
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
                                  const Icon(Icons.school_outlined, size: 16, color: Color(0xFF1E3A8A)),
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
                              const SizedBox(height: 12),
                              Row(
                                mainAxisAlignment: MainAxisAlignment.between,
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
                                  if (session.status == 'DISPUTE')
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
                      );
                    },
                  ),
          ),
        ],
      ),
    );
  }
}
