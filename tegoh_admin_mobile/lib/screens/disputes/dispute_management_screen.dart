import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:intl/intl.dart';
import '../../providers/dispute_provider.dart';
import '../../models/dispute_item.dart';

class DisputeManagementScreen extends StatefulWidget {
  const DisputeManagementScreen({Key? key}) : super(key: key);

  @override
  State<DisputeManagementScreen> createState() => _DisputeManagementScreenState();
}

class _DisputeManagementScreenState extends State<DisputeManagementScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      Provider.of<DisputeProvider>(context, listen: false).fetchDisputes();
    });
  }

  Color _getStatusColor(String status) {
    switch (status) {
      case 'OPEN':
        return Colors.amber.shade800;
      case 'RESOLVED_REFUND':
        return Colors.blue.shade700;
      case 'RESOLVED_RELEASE':
        return Colors.green.shade700;
      case 'REJECTED':
        return Colors.red.shade700;
      default:
        return Colors.grey.shade700;
    }
  }

  String _getStatusLabel(String status) {
    switch (status) {
      case 'OPEN':
        return 'Menunggu Mediasi (OPEN)';
      case 'RESOLVED_REFUND':
        return 'Selesai - Refund ke Murid';
      case 'RESOLVED_RELEASE':
        return 'Selesai - Release ke Tentor';
      case 'REJECTED':
        return 'Ditolak';
      default:
        return status;
    }
  }

  void _showResolutionDialog(BuildContext context, DisputeItem dispute, String decision) {
    final TextEditingController noteController = TextEditingController();
    final currencyFormat = NumberFormat.currency(locale: 'id_ID', symbol: 'Rp ', decimalDigits: 0);
    final isRefund = decision == 'REFUND';

    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(
          isRefund ? 'Konfirmasi Refund ke Murid' : 'Konfirmasi Release ke Tentor',
          style: TextStyle(
            color: isRefund ? Colors.blue.shade800 : Colors.green.shade800,
            fontWeight: FontWeight.bold,
          ),
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Keputusan Mediasi Sengketa untuk ${dispute.bookingCode} (${dispute.subjectName}):',
              style: const TextStyle(fontSize: 13),
            ),
            const SizedBox(height: 8),
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: Colors.grey.shade100,
                borderRadius: BorderRadius.circular(8),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('Nominal Escrow: ${currencyFormat.format(dispute.amount)}', style: const TextStyle(fontWeight: FontWeight.bold)),
                  const SizedBox(height: 4),
                  Text('Pelapor: ${dispute.raiserName} (${dispute.raiserRole})'),
                ],
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: noteController,
              maxLines: 3,
              decoration: InputDecoration(
                labelText: 'Catatan Keputusan Mediasi (Wajib)',
                hintText: isRefund 
                    ? 'Contoh: Sengketa terbukti tentor terlambat hadir. Dana direfund penuh ke murid.'
                    : 'Contoh: Sengketa tidak valid, murid telah menerima materi sesuai durasi. Dana dirilis ke tentor.',
                border: const OutlineInputBorder(),
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: isRefund ? Colors.blue.shade700 : Colors.green.shade700,
              foregroundColor: Colors.white,
            ),
            onPressed: () async {
              if (noteController.text.trim().isEmpty) {
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(content: Text('Catatan mediasi wajib diisi!'), backgroundColor: Colors.red),
                );
                return;
              }

              Navigator.pop(ctx);
              
              final provider = Provider.of<DisputeProvider>(context, listen: false);
              final success = await provider.resolveDispute(
                dispute.id,
                decision: decision,
                note: noteController.text.trim(),
              );

              if (success && mounted) {
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(
                    content: Text(isRefund 
                        ? 'Berhasil: Dana direfund ke murid (${dispute.bookingCode})'
                        : 'Berhasil: Dana dirilis ke tentor (${dispute.bookingCode})'),
                    backgroundColor: Colors.green,
                  ),
                );
              }
            },
            child: Text(isRefund ? 'Konfirmasi Refund' : 'Konfirmasi Release'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final currencyFormat = NumberFormat.currency(locale: 'id_ID', symbol: 'Rp ', decimalDigits: 0);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Mediasi Sengketa (Escrow Dispute)'),
        backgroundColor: const Color(0xFF1E3A8A),
        foregroundColor: Colors.white,
      ),
      body: Consumer<DisputeProvider>(
        builder: (context, provider, child) {
          if (provider.isLoading && provider.disputes.isEmpty) {
            return const Center(child: CircularProgressIndicator());
          }

          return RefreshIndicator(
            onRefresh: () => provider.fetchDisputes(),
            child: Column(
              children: [
                // Filter Chips Bar
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                  color: Colors.white,
                  child: SingleChildScrollView(
                    scrollDirection: Axis.horizontal,
                    child: Row(
                      children: [
                        _buildFilterChip(provider, 'Semua', 'ALL'),
                        const SizedBox(width: 8),
                        _buildFilterChip(provider, 'Menunggu Mediasi (OPEN)', 'OPEN'),
                        const SizedBox(width: 8),
                        _buildFilterChip(provider, 'Selesai (RESOLVED)', 'RESOLVED'),
                      ],
                    ),
                  ),
                ),
                const Divider(height: 1, thickness: 1),

                // Dispute List
                Expanded(
                  child: provider.disputes.isEmpty
                      ? const Center(
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Icon(Icons.check_circle_outline, size: 64, color: Colors.grey),
                              SizedBox(height: 12),
                              Text(
                                'Tidak ada sengketa pada kategori ini.',
                                style: TextStyle(color: Color(0xFF64748B), fontSize: 15),
                              ),
                            ],
                          ),
                        )
                      : ListView.builder(
                          padding: const EdgeInsets.all(16),
                          itemCount: provider.disputes.length,
                          itemBuilder: (context, index) {
                            final dispute = provider.disputes[index];
                            final statusColor = _getStatusColor(dispute.status);
                            final isOpen = dispute.status == 'OPEN';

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
                                    // Header: Booking Code & Status Badge
                                    Row(
                                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                      children: [
                                        Row(
                                          children: [
                                            const Icon(Icons.bookmark, size: 16, color: Color(0xFF1E3A8A)),
                                            const SizedBox(width: 6),
                                            Text(
                                              dispute.bookingCode,
                                              style: const TextStyle(
                                                fontWeight: FontWeight.bold,
                                                fontSize: 14,
                                                color: Color(0xFF1E3A8A),
                                              ),
                                            ),
                                          ],
                                        ),
                                        Container(
                                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                          decoration: BoxDecoration(
                                            color: statusColor.withOpacity(0.1),
                                            borderRadius: BorderRadius.circular(6),
                                            border: Border.all(color: statusColor.withOpacity(0.4)),
                                          ),
                                          child: Text(
                                            _getStatusLabel(dispute.status),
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
                                      dispute.subjectName,
                                      style: const TextStyle(
                                        fontSize: 16,
                                        fontWeight: FontWeight.bold,
                                        color: Color(0xFF1E3A8A),
                                      ),
                                    ),
                                    const SizedBox(height: 8),

                                    // Pelapor & Participants info
                                    Container(
                                      padding: const EdgeInsets.all(10),
                                      decoration: BoxDecoration(
                                        color: const Color(0xFFF1F5F9),
                                        borderRadius: BorderRadius.circular(8),
                                      ),
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Row(
                                            children: [
                                              const Icon(Icons.person_alert, size: 16, color: Colors.orange),
                                              const SizedBox(width: 8),
                                              Text(
                                                'Pelapor: ${dispute.raiserName} (${dispute.raiserRole})',
                                                style: const TextStyle(
                                                  fontWeight: FontWeight.bold,
                                                  fontSize: 13,
                                                ),
                                              ),
                                            ],
                                          ),
                                          const SizedBox(height: 4),
                                          Text(
                                            'Murid: ${dispute.studentName} | Tentor: ${dispute.tutorName}',
                                            style: const TextStyle(
                                              fontSize: 12,
                                              color: Color(0xFF64748B),
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                    const SizedBox(height: 12),

                                    // Amount
                                    Row(
                                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                      children: [
                                        const Text(
                                          'Total Dana Ditahan (Escrow):',
                                          style: TextStyle(fontSize: 13, color: Color(0xFF64748B)),
                                        ),
                                        Text(
                                          currencyFormat.format(dispute.amount),
                                          style: TextStyle(
                                            fontSize: 16,
                                            fontWeight: FontWeight.bold,
                                            color: Colors.amber.shade900,
                                          ),
                                        ),
                                      ],
                                    ),
                                    const SizedBox(height: 8),

                                    // Reason
                                    const Text(
                                      'Alasan Komplain / Masalah:',
                                      style: TextStyle(
                                        fontSize: 12,
                                        fontWeight: FontWeight.bold,
                                        color: Color(0xFF64748B),
                                      ),
                                    ),
                                    const SizedBox(height: 4),
                                    Text(
                                      dispute.reason,
                                      style: const TextStyle(
                                        fontSize: 13,
                                        fontStyle: FontStyle.italic,
                                        color: Color(0xFF334155),
                                      ),
                                    ),

                                    // Resolution Note if resolved
                                    if (!isOpen && dispute.resolutionNote != null) ...[
                                      const SizedBox(height: 12),
                                      Container(
                                        padding: const EdgeInsets.all(10),
                                        decoration: BoxDecoration(
                                          color: statusColor.withOpacity(0.05),
                                          borderRadius: BorderRadius.circular(8),
                                          border: Border.all(color: statusColor.withOpacity(0.2)),
                                        ),
                                        child: Column(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          children: [
                                            Text(
                                              'Catatan Resolusi Admin:',
                                              style: TextStyle(
                                                fontWeight: FontWeight.bold,
                                                fontSize: 12,
                                                color: statusColor,
                                              ),
                                            ),
                                            const SizedBox(height: 2),
                                            Text(
                                              dispute.resolutionNote!,
                                              style: const TextStyle(fontSize: 12),
                                            ),
                                          ],
                                        ),
                                      ),
                                    ],

                                    // Action buttons for OPEN disputes
                                    if (isOpen) ...[
                                      const Divider(height: 24),
                                      Row(
                                        mainAxisAlignment: MainAxisAlignment.end,
                                        children: [
                                          OutlinedButton.icon(
                                            onPressed: () => _showResolutionDialog(context, dispute, 'REFUND'),
                                            icon: const Icon(Icons.keyboard_return, size: 16),
                                            label: const Text('Refund ke Murid'),
                                            style: OutlinedButton.styleFrom(
                                              foregroundColor: Colors.blue.shade700,
                                              side: BorderSide(color: Colors.blue.shade700),
                                            ),
                                          ),
                                          const SizedBox(width: 12),
                                          ElevatedButton.icon(
                                            onPressed: () => _showResolutionDialog(context, dispute, 'RELEASE'),
                                            icon: const Icon(Icons.check_circle, size: 16),
                                            label: const Text('Release ke Tentor'),
                                            style: ElevatedButton.styleFrom(
                                              backgroundColor: Colors.green.shade700,
                                              foregroundColor: Colors.white,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ],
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
        },
      ),
    );
  }

  Widget _buildFilterChip(DisputeProvider provider, String label, String value) {
    final isSelected = provider.statusFilter == value;
    return ChoiceChip(
      label: Text(
        label,
        style: TextStyle(
          color: isSelected ? Colors.white : const Color(0xFF1E3A8A),
          fontSize: 12,
          fontWeight: FontWeight.bold,
        ),
      ),
      selected: isSelected,
      selectedColor: const Color(0xFF1E3A8A),
      backgroundColor: Colors.grey.shade200,
      onSelected: (selected) {
        if (selected) {
          provider.setStatusFilter(value);
        }
      },
    );
  }
}
