import '../core/network/api_parser.dart';

class WeeklyRevenue {
  final String day;
  final String date;
  final double amount;

  WeeklyRevenue({required this.day, required this.date, required this.amount});

  factory WeeklyRevenue.fromJson(Map<String, dynamic> json) {
    return WeeklyRevenue(
      day: json['day'] ?? '',
      date: json['date'] ?? '',
      amount: parseDouble(json['amount']),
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
  final int pendingTopupsCount;
  final int pendingWithdrawalsCount;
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
    this.pendingTopupsCount = 0,
    this.pendingWithdrawalsCount = 0,
    required this.weeklyRevenue,
  });

  factory DashboardStats.fromJson(Map<String, dynamic> json) {
    var revenueList = (json['weekly_revenue'] as List?)
            ?.map(
                (e) => WeeklyRevenue.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList() ??
        [];

    return DashboardStats(
      totalTutors: parseInt(json['total_tutors']),
      pendingTutors: parseInt(json['pending_tutors']),
      totalStudents: parseInt(json['total_students']),
      totalBookings: parseInt(json['total_bookings']),
      completedBookings: parseInt(json['completed_bookings']),
      totalRevenue: parseDouble(json['total_revenue']),
      pendingPayoutsCount: parseInt(json['pending_payouts_count']),
      pendingPayoutsAmount: parseDouble(json['pending_payouts_amount']),
      escrowHeldAmount: parseDouble(json['escrow_held_amount']),
      activeSessionsCount: parseInt(json['active_sessions_count']),
      pendingTopupsCount: parseInt(json['pending_topups_count']),
      pendingWithdrawalsCount: parseInt(json['pending_withdrawals_count']),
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
