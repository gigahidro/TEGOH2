class WeeklyRevenue {
  final String day;
  final double amount;

  WeeklyRevenue({required this.day, required this.amount});

  factory WeeklyRevenue.fromJson(Map<String, dynamic> json) {
    return WeeklyRevenue(
      day: json['day'] ?? '',
      amount: (json['amount'] as num?)?.toDouble() ?? 0.0,
    );
  }

  Map<String, dynamic> toJson() => {'day': day, 'amount': amount};
}

class DashboardStats {
  final double totalEscrow;
  final double totalRevenue;
  final int activeSessionsCount;
  final int pendingTutorsCount;
  final int pendingPayoutsCount;
  final List<WeeklyRevenue> weeklyRevenue;

  DashboardStats({
    required this.totalEscrow,
    required this.totalRevenue,
    required this.activeSessionsCount,
    required this.pendingTutorsCount,
    required this.pendingPayoutsCount,
    required this.weeklyRevenue,
  });

  factory DashboardStats.fromJson(Map<String, dynamic> json) {
    var revenueList = (json['weekly_revenue'] as List?)
            ?.map((e) => WeeklyRevenue.fromJson(e))
            .toList() ??
        [];

    return DashboardStats(
      totalEscrow: (json['total_escrow'] as num?)?.toDouble() ?? 0.0,
      totalRevenue: (json['total_revenue'] as num?)?.toDouble() ?? 0.0,
      activeSessionsCount: json['active_sessions_count'] ?? 0,
      pendingTutorsCount: json['pending_tutors_count'] ?? 0,
      pendingPayoutsCount: json['pending_payouts_count'] ?? 0,
      weeklyRevenue: revenueList,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'total_escrow': totalEscrow,
      'total_revenue': totalRevenue,
      'active_sessions_count': activeSessionsCount,
      'pending_tutors_count': pendingTutorsCount,
      'pending_payouts_count': pendingPayoutsCount,
      'weekly_revenue': weeklyRevenue.map((e) => e.toJson()).toList(),
    };
  }
}
