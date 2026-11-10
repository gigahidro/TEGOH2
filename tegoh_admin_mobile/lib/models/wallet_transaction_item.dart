import '../core/network/api_parser.dart';

class WalletTransactionItem {
  final String id;
  final String userId;
  final String userName;
  final String userRole;
  final String? userEmail;
  final String? userAvatarUrl;
  final String type; // TOP_UP, WITHDRAWAL, BOOKING_PAYMENT, BOOKING_REFUND
  final double amount;
  final String status; // PENDING, COMPLETED, REJECTED, CANCELLED
  final String? paymentMethod;
  final String? proofUrl;
  final String? proofFullUrl;
  final String? bankName;
  final String? bankAccountNumber;
  final String? bankAccountName;
  final String? description;
  final String? adminNotes;
  final DateTime? createdAt;

  WalletTransactionItem({
    required this.id,
    required this.userId,
    required this.userName,
    required this.userRole,
    this.userEmail,
    this.userAvatarUrl,
    required this.type,
    required this.amount,
    required this.status,
    this.paymentMethod,
    this.proofUrl,
    this.proofFullUrl,
    this.bankName,
    this.bankAccountNumber,
    this.bankAccountName,
    this.description,
    this.adminNotes,
    this.createdAt,
  });

  factory WalletTransactionItem.fromJson(Map<String, dynamic> json) {
    final user = json['user'] as Map<String, dynamic>?;

    return WalletTransactionItem(
      id: json['id']?.toString() ?? '',
      userId: json['user_id']?.toString() ?? '',
      userName: user?['name']?.toString() ?? 'Pengguna',
      userRole: user?['role']?.toString() ?? 'STUDENT',
      userEmail: user?['email']?.toString(),
      userAvatarUrl: user?['avatar_full_url']?.toString(),
      type: json['type']?.toString() ?? 'TOP_UP',
      amount: parseDouble(json['amount']),
      status: json['status']?.toString() ?? 'PENDING',
      paymentMethod: json['payment_method']?.toString(),
      proofUrl: json['proof_url']?.toString(),
      proofFullUrl: json['proof_full_url']?.toString(),
      bankName: json['bank_name']?.toString(),
      bankAccountNumber: json['bank_account_number']?.toString(),
      bankAccountName: json['bank_account_name']?.toString(),
      description: json['description']?.toString(),
      adminNotes: json['admin_notes']?.toString(),
      createdAt: json['created_at'] != null ? DateTime.tryParse(json['created_at'].toString()) : null,
    );
  }

  bool get isTopUp => type == 'TOP_UP';
  bool get isWithdrawal => type == 'WITHDRAWAL';
  bool get isPending => status == 'PENDING';
}
