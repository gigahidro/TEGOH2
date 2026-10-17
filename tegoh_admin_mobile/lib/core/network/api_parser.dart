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
