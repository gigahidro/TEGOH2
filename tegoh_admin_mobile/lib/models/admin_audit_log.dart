class AdminAuditLog {
  final int? id;
  final String actionType;
  final String targetType;
  final String targetId;
  final String summary;
  final String? note;
  final DateTime createdAt;

  AdminAuditLog({
    this.id,
    required this.actionType,
    required this.targetType,
    required this.targetId,
    required this.summary,
    this.note,
    required this.createdAt,
  });

  factory AdminAuditLog.fromMap(Map<String, dynamic> map) {
    return AdminAuditLog(
      id: map['id'] as int?,
      actionType: map['action_type']?.toString() ?? '',
      targetType: map['target_type']?.toString() ?? '',
      targetId: map['target_id']?.toString() ?? '',
      summary: map['summary']?.toString() ?? '',
      note: map['note']?.toString(),
      createdAt: DateTime.tryParse(map['created_at']?.toString() ?? '') ??
          DateTime.now(),
    );
  }

  Map<String, dynamic> toMap() {
    return {
      if (id != null) 'id': id,
      'action_type': actionType,
      'target_type': targetType,
      'target_id': targetId,
      'summary': summary,
      'note': note,
      'created_at': createdAt.toIso8601String(),
    };
  }
}
