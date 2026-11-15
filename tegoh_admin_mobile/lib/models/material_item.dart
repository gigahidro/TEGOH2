import '../core/network/api_parser.dart';

class MaterialItem {
  final String id;
  final String title;
  final String subjectName;
  final String category; // 'BANK_SOAL', 'MATERI'
  final String educationLevel;
  final String? description;
  final String? externalUrl;
  final String fileType; // 'PDF', 'SLIDE', 'DOCUMENT', 'GDRIVE', 'LINK'
  final int fileSizeKb;
  final int downloadCount;
  final String? fileUrl;
  final String? uploaderName;
  final DateTime createdAt;

  MaterialItem({
    required this.id,
    required this.title,
    required this.subjectName,
    required this.category,
    required this.educationLevel,
    this.description,
    this.externalUrl,
    required this.fileType,
    required this.fileSizeKb,
    required this.downloadCount,
    this.fileUrl,
    this.uploaderName,
    required this.createdAt,
  });

  factory MaterialItem.fromJson(Map<String, dynamic> json) {
    final uploader = json['uploader'] as Map? ?? {};
    return MaterialItem(
      id: json['id']?.toString() ?? '',
      title: json['title']?.toString() ?? '',
      subjectName: json['subject_name']?.toString() ?? '',
      category: json['category']?.toString() ?? 'BANK_SOAL',
      educationLevel: json['education_level']?.toString() ?? 'SMA',
      description: json['description']?.toString(),
      externalUrl: json['external_url']?.toString(),
      fileType: json['file_type']?.toString() ?? 'PDF',
      fileSizeKb: parseInt(json['file_size_kb']),
      downloadCount: parseInt(json['download_count']),
      fileUrl: json['file_url']?.toString(),
      uploaderName: uploader['name']?.toString() ?? json['uploader_name']?.toString(),
      createdAt: json['created_at'] != null
          ? (DateTime.tryParse(json['created_at'].toString()) ?? DateTime.now())
          : DateTime.now(),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'title': title,
      'subject_name': subjectName,
      'category': category,
      'education_level': educationLevel,
      'description': description,
      'external_url': externalUrl,
      'file_type': fileType,
      'file_size_kb': fileSizeKb,
      'download_count': downloadCount,
      'file_url': fileUrl,
      'created_at': createdAt.toIso8601String(),
    };
  }
}
