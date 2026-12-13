import 'package:dio/dio.dart';

bool isOfflineException(Object error) {
  if (error is DioException) {
    if (error.type == DioExceptionType.connectionError ||
        error.type == DioExceptionType.connectionTimeout ||
        error.type == DioExceptionType.receiveTimeout ||
        error.type == DioExceptionType.sendTimeout) {
      return true;
    }
    final inner = error.error?.toString().toLowerCase() ?? '';
    if (inner.contains('socketexception') ||
        inner.contains('failed host lookup') ||
        inner.contains('network is unreachable')) {
      return true;
    }
    final msg = (error.message ?? '').toLowerCase();
    return msg.contains('failed host lookup') ||
        msg.contains('socketexception') ||
        msg.contains('connection errored') ||
        msg.contains('network is unreachable');
  }

  final raw = error.toString().toLowerCase();
  return raw.contains('socketexception') ||
      raw.contains('failed host lookup') ||
      raw.contains('connection errored') ||
      raw.contains('network is unreachable');
}

String formatProviderError(Object error, String fallback) {
  if (isOfflineException(error)) {
    return 'Anda sedang offline';
  }
  if (error is DioException) {
    final data = error.response?.data;
    if (data is Map && data['message'] != null) {
      return data['message'].toString();
    }
  }
  return fallback;
}
