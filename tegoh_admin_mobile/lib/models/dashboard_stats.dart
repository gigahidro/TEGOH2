class WeeklyRevenue {
  final String day;
  final String date;
  final double amount;

  WeeklyRevenue({required this.day, required this.date, required this.amount});

  factory WeeklyRevenue.fromJson(Map<String, dynamic> json) {
    return WeeklyRevenue(
      day: json['day'] ?? '',
      date: json['date'] ?? '',
      amount: (json['amount'] as num?)?.toDouble() ?? 0.0,
    );
  }

  Map<String, dynamic> toJson() => {'day': day, 'date': date, 'amount': amount};
}

/// Mirror dari response GET /api/admin/dashboard/stats
class DashboardStats {
  final int totalTutors;
  final int pendingTutors;
  final int totalStudents;
  final int totalBookings;
  final int completedBookings;
  final double totalRevenue;
  final int pendingPayoutsCount;
  final double pendingPayoutsAmount;
  final double escrowHeldAmount;
  final int activeSessionsCount;
  final List<WeeklyRevenue> weeklyRevenue;

  DashboardStats({
    required this.totalTutors,
    required this.pendingTutors,
    required this.totalStudents,
    required this.totalBookings,
    required this.completedBookings,
    required this.totalRevenue,
    required this.pendingPayoutsCount,
    required this.pendingPayoutsAmount,
    required this.escrowHeldAmount,
    required this.activeSessionsCount,
    required this.weeklyRevenue,
  });

  factory DashboardStats.fromJson(Map<String, dynamic> json) {
    var revenueList = (json['weekly_revenue'] as List?)
            ?.map(
                (e) => WeeklyRevenue.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList() ??
        [];

    return DashboardStats(
      totalTutors: (json['total_tutors'] as num?)?.toInt() ?? 0,
      pendingTutors: (json['pending_tutors'] as num?)?.toInt() ?? 0,
      totalStudents: (json['total_students'] as num?)?.toInt() ?? 0,
      totalBookings: (json['total_bookings'] as num?)?.toInt() ?? 0,
      completedBookings: (json['completed_bookings'] as num?)?.toInt() ?? 0,
      totalRevenue: (json['total_revenue'] as num?)?.toDouble() ?? 0.0,
      pendingPayoutsCount: (json['pending_payouts_count'] as num?)?.toInt() ?? 0,
      pendingPayoutsAmount:
          (json['pending_payouts_amount'] as num?)?.toDouble() ?? 0.0,
      escrowHeldAmount:
          (json['escrow_held_amount'] as num?)?.toDouble() ?? 0.0,
      activeSessionsCount:
          (json['active_sessions_count'] as num?)?.toInt() ?? 0,
      weeklyRevenue: revenueList,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'total_tutors': totalTutors,
      'pending_tutors': pendingTutors,
      'total_students': totalStudents,
      'total_bookings': totalBookings,
      'completed_bookings': completedBookings,
      'total_revenue': totalRevenue,
      'pending_payouts_count': pendingPayoutsCount,
      'pending_payouts_amount': pendingPayoutsAmount,
      'escrow_held_amount': escrowHeldAmount,
      'active_sessions_count': activeSessionsCount,
      'weekly_revenue': weeklyRevenue.map((e) => e.toJson()).toList(),
    };
  }
}
