import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';
import 'package:provider/provider.dart';
import 'package:intl/intl.dart';
import '../../providers/payout_provider.dart';
import '../../models/payout_request.dart';

class PayoutApprovalScreen extends StatefulWidget {
  const PayoutApprovalScreen({Key? key}) : super(key: key);

  @override
  State<PayoutApprovalScreen> createState() => _PayoutApprovalScreenState();
}

class _PayoutApprovalScreenState extends State<PayoutApprovalScreen> {
  bool _initialLoaded = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _loadPayouts();
    });
  }

  Future<void> _loadPayouts() async {
    final payoutProvider = Provider.of<PayoutProvider>(context, listen: false);
    await payoutProvider.fetchPayouts();
    if (mounted) setState(() => _initialLoaded = true);
  }

  void _confirmTransfer(PayoutRequest payout) {
    final TextEditingController refController = TextEditingController();
    final currencyFormat = NumberFormat.currency(locale: 'id_ID', symbol: 'Rp ', decimalDigits: 0);
    Uint8List? proofBytes;
    String? proofFileName;

    showDialog(
      context: context,
      builder: (context) => StatefulBuilder(
        builder: (ctx, setDialogState) {
          return AlertDialog(
            title: const Text('Konfirmasi & Unggah Bukti Transfer', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
            content: SingleChildScrollView(
              child: SizedBox(
                width: 440,
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Pencairan dana sebesar ${currencyFormat.format(payout.amount)} ke rekening ${payout.tutorName} (${payout.bankName} - ${payout.accountNumber} a.n ${payout.accountHolderName}).',
                      style: const TextStyle(fontSize: 13, color: Color(0xFF475569)),
                    ),
                    const SizedBox(height: 14),
                    TextField(
                      controller: refController,
                      decoration: const InputDecoration(
                        labelText: 'Nomor Referensi / ID Transaksi Bank',
                        hintText: 'Contoh: TRF-20261114-8891',
                        border: OutlineInputBorder(),
                        isDense: true,
                      ),
                    ),
                    const SizedBox(height: 14),
                    const Text(
                      'Foto Bukti Transfer (Struk m-Banking / ATM) *',
                      style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Color(0xFF334155)),
                    ),
                    const SizedBox(height: 6),
                    if (proofBytes != null) ...[
                      Container(
                        width: double.infinity,
                        height: 160,
                        decoration: BoxDecoration(
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(color: Colors.green.shade300),
                        ),
                        child: ClipRRect(
                          borderRadius: BorderRadius.circular(8),
                          child: Image.memory(
                            proofBytes!,
                            fit: BoxFit.contain,
                          ),
                        ),
                      ),
                      const SizedBox(height: 6),
                      Row(
                        children: [
                          Expanded(
                            child: Text(
                              proofFileName ?? 'struk_transfer.jpg',
                              style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                          TextButton.icon(
                            onPressed: () async {
                              final picker = ImagePicker();
                              final file = await picker.pickImage(source: ImageSource.gallery, imageQuality: 80);
                              if (file != null) {
                                final bytes = await file.readAsBytes();
                                setDialogState(() {
                                  proofBytes = bytes;
                                  proofFileName = file.name;
                                });
                              }
                            },
                            icon: const Icon(Icons.refresh, size: 14),
                            label: const Text('Ganti', style: TextStyle(fontSize: 12)),
                          ),
                        ],
                      ),
                    ] else ...[
                      InkWell(
                        onTap: () async {
                          final picker = ImagePicker();
                          final file = await picker.pickImage(source: ImageSource.gallery, imageQuality: 80);
                          if (file != null) {
                            final bytes = await file.readAsBytes();
                            setDialogState(() {
                              proofBytes = bytes;
                              proofFileName = file.name;
                            });
                          }
                        },
                        borderRadius: BorderRadius.circular(8),
                        child: Container(
                          width: double.infinity,
                          padding: const EdgeInsets.symmetric(vertical: 24, horizontal: 16),
                          decoration: BoxDecoration(
                            color: const Color(0xFFF8FAFC),
                            borderRadius: BorderRadius.circular(8),
                            border: Border.all(color: const Color(0xFFCBD5E1), style: BorderStyle.solid),
                          ),
                          child: Column(
                            children: [
                              Icon(Icons.add_photo_alternate_outlined, size: 36, color: Colors.blue.shade700),
                              const SizedBox(height: 8),
                              const Text(
                                'Klik untuk pilih foto struk / bukti transfer',
                                style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Color(0xFF355982)),
                              ),
                              const SizedBox(height: 2),
                              const Text(
                                'Mendukung format JPG, PNG, atau WEBP',
                                style: TextStyle(fontSize: 10, color: Color(0xFF94A3B8)),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(context),
                child: const Text('Batal'),
              ),
              ElevatedButton(
                style: ElevatedButton.styleFrom(backgroundColor: Colors.green.shade700, foregroundColor: Colors.white),
                onPressed: () async {
                  Navigator.pop(context);
                  final payoutProvider = Provider.of<PayoutProvider>(context, listen: false);
                  final success = await payoutProvider.approvePayout(
                    payout.id,
                    referenceNumber: refController.text.trim(),
                    proofBytes: proofBytes,
                    proofFileName: proofFileName,
                  );
                  if (mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                        content: Text(success
                            ? 'Pencairan untuk ${payout.tutorName} dikonfirmasi berhasil!'
                            : (payoutProvider.error ?? 'Gagal mengonfirmasi transfer.')),
                        backgroundColor: success ? Colors.green : Colors.red,
                      ),
                    );
                  }
                },
                child: const Text('Konfirmasi & Selesaikan Payout'),
              ),
            ],
          );
        },
      ),
    );
  }

  void _rejectPayout(PayoutRequest payout) {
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
            onPressed: () async {
              if (reasonController.text.trim().isEmpty) {
                return;
              }
              Navigator.pop(context);
              final payoutProvider = Provider.of<PayoutProvider>(context, listen: false);
              final success = await payoutProvider.rejectPayout(payout.id, reason: reasonController.text.trim());
              if (mounted) {
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(
                    content: Text(success
                        ? 'Pencairan untuk ${payout.tutorName} ditolak.'
                        : (payoutProvider.error ?? 'Gagal menolak pencairan.')),
                    backgroundColor: success ? Colors.red : Colors.red.shade900,
                  ),
                );
              }
            },
            child: const Text('Tolak'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final payoutProvider = Provider.of<PayoutProvider>(context);
    final payouts = payoutProvider.payouts;
    final currencyFormat = NumberFormat.currency(locale: 'id_ID', symbol: 'Rp ', decimalDigits: 0);
    final dateFormat = DateFormat('dd MMM yyyy', 'id_ID');

    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      appBar: AppBar(
        title: const Text('Pencairan Dana (Payout) Tentor'),
      ),
      body: SafeArea(
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 960),
            child: Padding(
              padding: const EdgeInsets.all(16.0),
              child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'Antrean Pencairan Dana (${payouts.length})',
                style: const TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: Color(0xFF355982),
                ),
              ),
              const Icon(Icons.account_balance, color: Color(0xFF355982)),
            ],
          ),
          const SizedBox(height: 12),
          if (payoutProvider.error != null)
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
                      payoutProvider.error!,
                      style: TextStyle(color: Colors.red.shade800, fontSize: 12),
                    ),
                  ),
                  TextButton(
                    onPressed: _loadPayouts,
                    child: const Text('Coba lagi'),
                  ),
                ],
              ),
            ),
          Expanded(
            child: payoutProvider.isLoading && !_initialLoaded
                ? const Center(child: CircularProgressIndicator())
                : payouts.isEmpty
                    ? Center(
                        child: Text(
                          payoutProvider.error != null
                              ? 'Tidak dapat memuat data pencairan.'
                              : 'Tidak ada permintaan pencairan dana yang pending.',
                          style: const TextStyle(color: Color(0xFF64748B)),
                        ),
                      )
                    : RefreshIndicator(
                        onRefresh: _loadPayouts,
                        child: ListView.builder(
                          itemCount: payouts.length,
                          itemBuilder: (context, index) {
                            final payout = payouts[index];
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
                                          payout.id.substring(0, payout.id.length > 8 ? 8 : payout.id.length).toUpperCase(),
                                          style: const TextStyle(
                                            fontSize: 12,
                                            fontWeight: FontWeight.bold,
                                            color: Color(0xFF64748B),
                                          ),
                                        ),
                                        Text(
                                          dateFormat.format(payout.requestedAt),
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
                                        color: Color(0xFF355982),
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
                                          const Icon(Icons.account_balance_wallet_outlined, size: 20, color: Color(0xFF355982)),
                                          const SizedBox(width: 10),
                                          Expanded(
                                            child: Column(
                                              crossAxisAlignment: CrossAxisAlignment.start,
                                              children: [
                                                Wrap(
                                                  crossAxisAlignment: WrapCrossAlignment.center,
                                                  spacing: 6,
                                                  children: [
                                                    Text(
                                                      '${payout.bankName} - ${payout.accountNumber}',
                                                      style: const TextStyle(
                                                        fontWeight: FontWeight.bold,
                                                        fontSize: 13,
                                                      ),
                                                    ),
                                                    InkWell(
                                                      onTap: () {
                                                        Clipboard.setData(ClipboardData(text: payout.accountNumber));
                                                        ScaffoldMessenger.of(context).showSnackBar(
                                                          SnackBar(
                                                            content: Text('Nomor rekening ${payout.accountNumber} disalin!'),
                                                            duration: const Duration(seconds: 2),
                                                          ),
                                                        );
                                                      },
                                                      child: Container(
                                                        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                                        decoration: BoxDecoration(
                                                          color: Colors.white,
                                                          borderRadius: BorderRadius.circular(4),
                                                          border: Border.all(color: const Color(0xFFCBD5E1)),
                                                        ),
                                                        child: const Row(
                                                          mainAxisSize: MainAxisSize.min,
                                                          children: [
                                                            Icon(Icons.copy, size: 12, color: Color(0xFF355982)),
                                                            SizedBox(width: 4),
                                                            Text('Salin', style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: Color(0xFF355982))),
                                                          ],
                                                        ),
                                                      ),
                                                    ),
                                                  ],
                                                ),
                                                Text(
                                                  'A.n. ${payout.accountHolderName}',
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
          ),
        ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

