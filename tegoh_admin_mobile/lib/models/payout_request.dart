class PayoutRequest {
  final String id;
  final String tutorName;
  final String bankName;
  final String accountNumber;
  final String accountHolderName;
  final double amount;
  final String status; // 'PENDING', 'PROCESSING', 'COMPLETED', 'REJECTED'
  final String? rejectionNote;
  final DateTime requestedAt;

  PayoutRequest({
    required this.id,
    required this.tutorName,
    required this.bankName,
    required this.accountNumber,
    required this.accountHolderName,
    required this.amount,
    required this.status,
    this.rejectionNote,
    required this.requestedAt,
  });

  factory PayoutRequest.fromJson(Map<String, dynamic> json) {
    // Backend payload: Payout { tutor: { user: {name} }, amount, bank_name,
    // bank_account_number, bank_account_name, status, rejection_note, requested_at }
    final tutor = json['tutor'] as Map? ?? {};
    final tutorUser = tutor['user'] as Map? ?? {};

    return PayoutRequest(
      id: json['id']?.toString() ?? '',
      tutorName: tutorUser['name']?.toString() ??
          tutor['name']?.toString() ??
          json['tutor_name']?.toString() ??
          '',
      bankName: json['bank_name']?.toString() ?? '',
      accountNumber: json['bank_account_number']?.toString() ??
          json['account_number']?.toString() ??
          '',
      accountHolderName: json['bank_account_name']?.toString() ??
          json['account_holder_name']?.toString() ??
          '',
      amount: (json['amount'] as num?)?.toDouble() ?? 0.0,
      status: json['status']?.toString() ?? 'PENDING',
      rejectionNote: json['rejection_note']?.toString(),
      requestedAt: json['requested_at'] != null
          ? (DateTime.tryParse(json['requested_at'].toString()) ??
              DateTime.now())
          : DateTime.now(),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'tutor_name': tutorName,
      'bank_name': bankName,
      'bank_account_number': accountNumber,
      'bank_account_name': accountHolderName,
      'amount': amount,
      'status': status,
      'rejection_note': rejectionNote,
      'requested_at': requestedAt.toIso8601String(),
    };
  }
}
