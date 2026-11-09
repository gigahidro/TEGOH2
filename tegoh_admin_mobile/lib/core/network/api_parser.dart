/// Helper untuk mengekstrak daftar item dari response paginasi Laravel
/// (LengthAwarePaginator diserialisasi Laravel JSON: `data` berisi object pagination
/// dengan daftar item di dalam key `data` bertingkat).
List<dynamic> extractListFromPaginated(Map<String, dynamic> body) {
  final data = body['data'];
  if (data is List) return data;
  if (data is Map && data['data'] is List) return data['data'] as List;
  if (body['data'] == null) return const [];
  return const [];
}

/// Helper parsing double yang kebal terhadap tipe num, String ("135000.00"), atau null.
double parseDouble(dynamic value, [double defaultValue = 0.0]) {
  if (value == null) return defaultValue;
  if (value is num) return value.toDouble();
  if (value is String) {
    final cleaned = value.trim();
    if (cleaned.isEmpty) return defaultValue;
    return double.tryParse(cleaned) ?? defaultValue;
  }
  return defaultValue;
}

/// Helper parsing int yang kebal terhadap tipe num, String ("2450"), atau null.
int parseInt(dynamic value, [int defaultValue = 0]) {
  if (value == null) return defaultValue;
  if (value is num) return value.toInt();
  if (value is String) {
    final cleaned = value.trim();
    if (cleaned.isEmpty) return defaultValue;
    final parsedInt = int.tryParse(cleaned);
    if (parsedInt != null) return parsedInt;
    final parsedDouble = double.tryParse(cleaned);
    if (parsedDouble != null) return parsedDouble.toInt();
  }
  return defaultValue;
}
