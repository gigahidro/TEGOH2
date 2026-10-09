class PayoutRequest {
  final String id;
  final String tutorName;
  final String bankName;
  final String accountNumber;
  final String accountHolderName;
  final double amount;
  final String status; // 'pending', 'approved', 'rejected'
  final DateTime requestedAt;

  PayoutRequest({
    required this.id,
    required this.tutorName,
    required this.bankName,
    required this.accountNumber,
    required this.accountHolderName,
    required this.amount,
    required this.status,
    required this.requestedAt,
  });

  factory PayoutRequest.fromJson(Map<String, dynamic> json) {
    return PayoutRequest(
      id: json['id']?.toString() ?? '',
      tutorName: json['tutor_name'] ?? '',
      bankName: json['bank_name'] ?? '',
      accountNumber: json['account_number'] ?? '',
      accountHolderName: json['account_holder_name'] ?? '',
      amount: (json['amount'] as num?)?.toDouble() ?? 0.0,
      status: json['status'] ?? 'pending',
      requestedAt: json['requested_at'] != null
          ? DateTime.parse(json['requested_at'])
          : DateTime.now(),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'tutor_name': tutorName,
      'bank_name': bankName,
      'account_number': accountNumber,
      'account_holder_name': accountHolderName,
      'amount': amount,
      'status': status,
      'requested_at': requestedAt.toIso8601String(),
    };
  }
}
