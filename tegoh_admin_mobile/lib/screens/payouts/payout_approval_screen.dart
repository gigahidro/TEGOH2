import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

class PayoutApprovalScreen extends StatefulWidget {
  const PayoutApprovalScreen({Key? key}) : super(key: key);

  @override
  State<PayoutApprovalScreen> createState() => _PayoutApprovalScreenState();
}

class PayoutRequestItem {
  final String id;
  final String tutorName;
  final String bankName;
  final String accountNumber;
  final String accountHolder;
  final double amount;
  final String requestDate;

  PayoutRequestItem({
    required this.id,
    required this.tutorName,
    required this.bankName,
    required this.accountNumber,
    required this.accountHolder,
    required this.amount,
    required this.requestDate,
  });
}

class _PayoutApprovalScreenState extends State<PayoutApprovalScreen> {
  final List<PayoutRequestItem> _payouts = [
    PayoutRequestItem(
      id: 'PAY-001',
      tutorName: 'Dr. Ahmad Fauzi, M.Sc.',
      bankName: 'BCA',
      accountNumber: '8830129382',
      accountHolder: 'Ahmad Fauzi',
      amount: 2500000,
      requestDate: '08 Okt 2026',
    ),
    PayoutRequestItem(
      id: 'PAY-002',
      tutorName: 'Siti Rahmawati, S.Pd.',
      bankName: 'Mandiri',
      accountNumber: '1370008829102',
      accountHolder: 'Siti Rahmawati',
      amount: 1850000,
      requestDate: '08 Okt 2026',
    ),
    PayoutRequestItem(
      id: 'PAY-003',
      tutorName: 'Rizky Pratama, S.Kom.',
      bankName: 'BRI',
      accountNumber: '034101002938501',
      accountHolder: 'Rizky Pratama',
      amount: 3200000,
      requestDate: '07 Okt 2026',
    ),
    PayoutRequestItem(
      id: 'PAY-004',
      tutorName: 'Dewi Lestari, M.Hum.',
      bankName: 'BNI',
      accountNumber: '0928172635',
      accountHolder: 'Dewi Lestari',
      amount: 1400000,
      requestDate: '07 Okt 2026',
    ),
    PayoutRequestItem(
      id: 'PAY-005',
      tutorName: 'Budi Santoso, S.T.',
      bankName: 'BCA',
      accountNumber: '5270192834',
      accountHolder: 'Budi Santoso',
      amount: 2100000,
      requestDate: '06 Okt 2026',
    ),
    PayoutRequestItem(
      id: 'PAY-006',
      tutorName: 'Maya Puspita, S.Psi.',
      bankName: 'Mandiri',
      accountNumber: '1280004918231',
      accountHolder: 'Maya Puspita',
      amount: 950000,
      requestDate: '06 Okt 2026',
    ),
  ];

  void _confirmTransfer(PayoutRequestItem payout) {
    final TextEditingController refController = TextEditingController();
    final currencyFormat = NumberFormat.currency(locale: 'id_ID', symbol: 'Rp ', decimalDigits: 0);

    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Konfirmasi Transfer Berhasil'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('Masukkan nomor referensi transfer bank untuk pencairan ${currencyFormat.format(payout.amount)} kepada ${payout.tutorName} (${payout.bankName} - ${payout.accountNumber}):'),
            const SizedBox(height: 12),
            TextField(
              controller: refController,
              decoration: const InputDecoration(
                labelText: 'Nomor Referensi / TRX ID',
                hintText: 'Contoh: TRF202610098812',
                border: OutlineInputBorder(),
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: Colors.green.shade700, foregroundColor: Colors.white),
            onPressed: () {
              if (refController.text.trim().isEmpty) {
                return;
              }
              setState(() {
                _payouts.removeWhere((p) => p.id == payout.id);
              });
              Navigator.pop(context);
              ScaffoldMessenger.of(context).showSnackBar(
                SnackBar(
                  content: Text('Pencairan ${payout.id} dikonfirmasi berhasil! Ref: ${refController.text}'),
                  backgroundColor: Colors.green,
                ),
              );
            },
            child: const Text('Konfirmasi Sukses'),
          ),
        ],
      ),
    );
  }

  void _rejectPayout(PayoutRequestItem payout) {
    final TextEditingController reasonController = TextEditingController();
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Tolak Permintaan Pencairan'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('Berikan alasan penolakan pencairan dana untuk ${payout.tutorName}:'),
            const SizedBox(height: 12),
            TextField(
              controller: reasonController,
              maxLines: 2,
              decoration: const InputDecoration(
                hintText: 'Contoh: Nomor rekening tidak sesuai dengan nama KTP',
                border: OutlineInputBorder(),
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red, foregroundColor: Colors.white),
            onPressed: () {
              if (reasonController.text.trim().isEmpty) {
                return;
              }
              setState(() {
                _payouts.removeWhere((p) => p.id == payout.id);
              });
              Navigator.pop(context);
              ScaffoldMessenger.of(context).showSnackBar(
                SnackBar(content: Text('Pencairan ${payout.id} ditolak.'), backgroundColor: Colors.red),
              );
            },
            child: const Text('Tolak'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final currencyFormat = NumberFormat.currency(locale: 'id_ID', symbol: 'Rp ', decimalDigits: 0);

    return Padding(
      padding: const EdgeInsets.all(16.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'Antrean Pencairan Dana (${_payouts.length})',
                style: const TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: Color(0xFF1E3A8A),
                ),
              ),
              const Icon(Icons.account_balance, color: Color(0xFF1E3A8A)),
            ],
          ),
          const SizedBox(height: 12),
          Expanded(
            child: _payouts.isEmpty
                ? const Center(
                    child: Text(
                      'Tidak ada permintaan pencairan dana yang pending.',
                      style: TextStyle(color: Color(0xFF64748B)),
                    ),
                  )
                : ListView.builder(
                    itemCount: _payouts.length,
                    itemBuilder: (context, index) {
                      final payout = _payouts[index];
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
                                    payout.id,
                                    style: const TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.bold,
                                      color: Color(0xFF64748B),
                                    ),
                                  ),
                                  Text(
                                    payout.requestDate,
                                    style: const TextStyle(
                                      fontSize: 12,
                                      color: Color(0xFF94A3B8),
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 8),
                              Text(
                                payout.tutorName,
                                style: const TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF1E3A8A),
                                ),
                              ),
                              const SizedBox(height: 6),
                              Container(
                                padding: const EdgeInsets.all(10),
                                decoration: BoxDecoration(
                                  color: const Color(0xFFF1F5F9),
                                  borderRadius: BorderRadius.circular(8),
                                ),
                                child: Row(
                                  children: [
                                    const Icon(Icons.account_balance_wallet_outlined, size: 20, color: Color(0xFF1E3A8A)),
                                    const SizedBox(width: 10),
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Text(
                                            '${payout.bankName} - ${payout.accountNumber}',
                                            style: const TextStyle(
                                              fontWeight: FontWeight.bold,
                                              fontSize: 13,
                                            ),
                                          ),
                                          Text(
                                            'A.n. ${payout.accountHolder}',
                                            style: const TextStyle(
                                              fontSize: 12,
                                              color: Color(0xFF64748B),
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(height: 12),
                              Row(
                                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                children: [
                                  const Text(
                                    'Nominal Payout:',
                                    style: TextStyle(
                                      fontSize: 13,
                                      color: Color(0xFF64748B),
                                    ),
                                  ),
                                  Text(
                                    currencyFormat.format(payout.amount),
                                    style: TextStyle(
                                      fontSize: 16,
                                      fontWeight: FontWeight.bold,
                                      color: Colors.green.shade800,
                                    ),
                                  ),
                                ],
                              ),
                              const Divider(height: 24),
                              Row(
                                mainAxisAlignment: MainAxisAlignment.end,
                                children: [
                                  OutlinedButton(
                                    onPressed: () => _rejectPayout(payout),
                                    style: OutlinedButton.styleFrom(
                                      foregroundColor: Colors.red,
                                      side: const BorderSide(color: Colors.red),
                                    ),
                                    child: const Text('Tolak'),
                                  ),
                                  const SizedBox(width: 12),
                                  ElevatedButton(
                                    onPressed: () => _confirmTransfer(payout),
                                    style: ElevatedButton.styleFrom(
                                      backgroundColor: Colors.green.shade700,
                                      foregroundColor: Colors.white,
                                    ),
                                    child: const Text('Konfirmasi Transfer'),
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
