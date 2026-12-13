import 'package:cloud_firestore/cloud_firestore.dart';
import 'package:firebase_auth/firebase_auth.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:google_sign_in/google_sign_in.dart';
import '../../models/admin_audit_log.dart';

@pragma('vm:entry-point')
Future<void> firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  try {
    await Firebase.initializeApp();
  } catch (_) {}
}

/// Layanan terpusat untuk Firebase (Auth Google, Cloud Firestore, dan FCM).
class FirebaseService {
  FirebaseService._();

  static final FirebaseService instance = FirebaseService._();

  static const MethodChannel _notifyChannel =
      MethodChannel('id.tegoh.admin/notifications');

  static const FirebaseOptions _webFirebaseOptions = FirebaseOptions(
    apiKey: 'AIzaSyC5qX9wGANURJYB4Lc-Fs2WuNQvaQ_7uY8',
    authDomain: 'tegoh.id',
    projectId: 'tegoh-admin',
    storageBucket: 'tegoh-admin.firebasestorage.app',
    messagingSenderId: '438027187869',
    appId: '1:438027187869:web:2ee0a34972714ff7b84674',
    measurementId: 'G-C1PMKJ00NX',
  );

  bool _initialized = false;
  String? _fcmToken;
  DateTime? _lastCloudSyncAt;

  bool get isInitialized => _initialized;
  bool get isPushActive => !kIsWeb && _initialized && _fcmToken != null;
  String? get fcmToken => _fcmToken;
  DateTime? get lastCloudSyncAt => _lastCloudSyncAt;

  Stream<RemoteMessage> get onForegroundMessage => _initialized
      ? FirebaseMessaging.onMessage
      : const Stream<RemoteMessage>.empty();

  Future<void> initialize() async {
    if (_initialized) return;

    try {
      await Firebase.initializeApp(
        options: kIsWeb ? _webFirebaseOptions : null,
      );
      _initialized = true;
      await _setupMessaging();
    } catch (e) {
      // Aman saat dijalankan di environment test tanpa layanan Google Play / native channel.
      debugPrint('FirebaseService init dilewati: $e');
    }
  }

  Future<void> _setupMessaging() async {
    if (kIsWeb) return;

    try {
      final messaging = FirebaseMessaging.instance;
      await messaging.requestPermission(
        alert: true,
        badge: true,
        sound: true,
      );
      await messaging.setForegroundNotificationPresentationOptions(
        alert: true,
        badge: true,
        sound: true,
      );

      _fcmToken = await messaging.getToken();
      messaging.onTokenRefresh.listen((token) {
        _fcmToken = token;
      });

      await messaging.subscribeToTopic('tegoh_admin_alerts');
    } catch (e) {
      debugPrint('FCM setup dilewati: $e');
    }
  }

  /// Menampilkan popup banner heads-up & lockscreen notification native di Android.
  Future<bool> showHeadsUpNotification({
    required String title,
    required String body,
    int? id,
    String? dedupKey,
  }) async {
    if (kIsWeb) return false;

    try {
      final resolvedId = id ??
          (dedupKey != null && dedupKey.isNotEmpty
              ? (dedupKey.hashCode & 0x7FFFFFFF)
              : (DateTime.now().millisecondsSinceEpoch % 100000));
      final result = await _notifyChannel.invokeMethod<bool>(
        'showHeadsUp',
        <String, dynamic>{
          'id': resolvedId,
          'title': title.trim().isNotEmpty ? title.trim() : 'TEGOH Admin',
          'body': body.trim(),
        },
      );
      return result ?? false;
    } catch (e) {
      debugPrint('Gagal menampilkan heads-up notification: $e');
      return false;
    }
  }

  /// Melakukan sign-in Google via Firebase Auth lalu mengembalikan Firebase ID Token.
  Future<String?> signInWithGoogleForIdToken() async {
    if (!_initialized) {
      await initialize();
    }
    if (!_initialized) {
      throw Exception('Layanan Firebase belum siap pada perangkat ini.');
    }

    if (kIsWeb) {
      final provider = GoogleAuthProvider()
        ..setCustomParameters({'prompt': 'select_account'});
      final userCredential =
          await FirebaseAuth.instance.signInWithPopup(provider);
      return await userCredential.user?.getIdToken(true);
    }

    final googleSignIn = GoogleSignIn(scopes: ['email', 'profile']);
    final googleUser = await googleSignIn.signIn();
    if (googleUser == null) {
      return null;
    }

    final googleAuth = await googleUser.authentication;
    final credential = GoogleAuthProvider.credential(
      accessToken: googleAuth.accessToken,
      idToken: googleAuth.idToken,
    );

    final userCredential =
        await FirebaseAuth.instance.signInWithCredential(credential);
    return await userCredential.user?.getIdToken(true);
  }

  Future<void> signOut() async {
    try {
      if (_initialized) {
        await FirebaseAuth.instance.signOut();
      }
      if (!kIsWeb) {
        await GoogleSignIn().signOut();
      }
    } catch (_) {}
  }

  /// Menyinkronkan catatan keputusan admin dari SQLite lokal ke Cloud Firestore.
  Future<bool> syncAuditLog(AdminAuditLog log) async {
    if (!_initialized) return false;

    try {
      await FirebaseFirestore.instance.collection('admin_audit_logs').add({
        'action_type': log.actionType,
        'target_type': log.targetType,
        'target_id': log.targetId,
        'summary': log.summary,
        'note': log.note,
        'created_at': log.createdAt.toIso8601String(),
        'synced_at': FieldValue.serverTimestamp(),
      });
      _lastCloudSyncAt = DateTime.now();
      return true;
    } catch (e) {
      debugPrint('Gagal sinkronisasi audit log ke Firestore: $e');
      return false;
    }
  }
}
