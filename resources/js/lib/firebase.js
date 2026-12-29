import { initializeApp, getApps, getApp } from 'firebase/app';
import {
    getAuth,
    GoogleAuthProvider,
    EmailAuthProvider,
    signInWithPopup,
    createUserWithEmailAndPassword,
    signInWithEmailAndPassword,
    sendEmailVerification,
    sendPasswordResetEmail,
    updateProfile,
    updatePassword,
    linkWithCredential,
    deleteUser,
} from 'firebase/auth';

const resolveAuthDomain = () => {
    if (import.meta.env.VITE_FIREBASE_AUTH_DOMAIN) {
        return import.meta.env.VITE_FIREBASE_AUTH_DOMAIN;
    }
    if (
        typeof window !== 'undefined' &&
        ['tegoh.id', 'www.tegoh.id', 'murid.tegoh.id', 'tentor.tegoh.id'].includes(window.location.hostname)
    ) {
        return 'tegoh.id';
    }
    return 'tegoh-admin.firebaseapp.com';
};

const firebaseConfig = {
    apiKey: import.meta.env.VITE_FIREBASE_API_KEY || 'AIzaSyC5qX9wGANURJYB4Lc-Fs2WuNQvaQ_7uY8',
    authDomain: resolveAuthDomain(),
    projectId: import.meta.env.VITE_FIREBASE_PROJECT_ID || 'tegoh-admin',
    storageBucket: import.meta.env.VITE_FIREBASE_STORAGE_BUCKET || 'tegoh-admin.firebasestorage.app',
    messagingSenderId: import.meta.env.VITE_FIREBASE_MESSAGING_SENDER_ID || '438027187869',
    appId: import.meta.env.VITE_FIREBASE_APP_ID || '1:438027187869:web:2ee0a34972714ff7b84674',
    measurementId: import.meta.env.VITE_FIREBASE_MEASUREMENT_ID || 'G-C1PMKJ00NX',
};

const app = getApps().length > 0 ? getApp() : initializeApp(firebaseConfig);
const auth = getAuth(app);

export async function registerWithEmailVerification({ email, password, name }) {
    auth.languageCode = 'id';
    try {
        const credential = await createUserWithEmailAndPassword(auth, email, password);
        if (name) {
            await updateProfile(credential.user, { displayName: name }).catch(() => {});
        }
        await sendEmailVerification(credential.user);
        const idToken = await credential.user.getIdToken(true);
        return {
            idToken,
            emailVerified: Boolean(credential.user.emailVerified),
            createdNew: true,
            user: credential.user,
        };
    } catch (error) {
        if (error?.code === 'auth/email-already-in-use') {
            try {
                const credential = await signInWithEmailAndPassword(auth, email, password);
                if (!credential.user.emailVerified) {
                    await sendEmailVerification(credential.user);
                }
                const idToken = await credential.user.getIdToken(true);
                return {
                    idToken,
                    emailVerified: Boolean(credential.user.emailVerified),
                    createdNew: false,
                    user: credential.user,
                };
            } catch {
                const conflictError = new Error('Email ini sudah terdaftar. Silakan masuk melalui halaman Login atau reset kata sandi.');
                conflictError.code = 'auth/email-already-in-use';
                throw conflictError;
            }
        }
        throw error;
    }
}

export async function cleanupUncommittedFirebaseUser(firebaseAuthResult) {
    if (firebaseAuthResult?.createdNew && firebaseAuthResult?.user) {
        try {
            await deleteUser(firebaseAuthResult.user);
        } catch {
            // Abaikan kegagalan cleanup jika user sudah tidak aktif di sesi client.
        }
    }
}

export async function signInWithFirebaseEmail({ email, password }) {
    auth.languageCode = 'id';
    const credential = await signInWithEmailAndPassword(auth, email, password);
    const idToken = await credential.user.getIdToken(true);
    return {
        idToken,
        emailVerified: Boolean(credential.user.emailVerified),
    };
}

export async function resendCurrentFirebaseVerification() {
    auth.languageCode = 'id';
    if (!auth.currentUser) {
        throw new Error('Sesi akun tidak ditemukan di browser ini. Silakan keluar lalu masuk kembali dengan email dan kata sandi Anda.');
    }
    await auth.currentUser.reload();
    if (auth.currentUser.emailVerified) {
        return {
            alreadyVerified: true,
            idToken: await auth.currentUser.getIdToken(true),
        };
    }
    await sendEmailVerification(auth.currentUser);
    return { alreadyVerified: false, idToken: null };
}

export async function reloadAndGetVerifiedToken() {
    if (!auth.currentUser) {
        return { hasUser: false, emailVerified: false, idToken: null };
    }
    await auth.currentUser.reload();
    if (auth.currentUser.emailVerified) {
        return {
            hasUser: true,
            emailVerified: true,
            idToken: await auth.currentUser.getIdToken(true),
        };
    }
    return { hasUser: true, emailVerified: false, idToken: null };
}

export async function sendFirebasePasswordReset(email) {
    auth.languageCode = 'id';
    await sendPasswordResetEmail(auth, email);
}

export async function signInWithGooglePopup() {
    const provider = new GoogleAuthProvider();
    provider.setCustomParameters({ prompt: 'select_account' });
    const result = await signInWithPopup(auth, provider);
    const idToken = await result.user.getIdToken();
    return {
        idToken,
        // Token asli Google, bukti kepemilikan email jika Firebase menandainya belum terverifikasi
        googleIdToken: GoogleAuthProvider.credentialFromResult(result)?.idToken || '',
        user: result.user,
    };
}

export async function syncFirebasePassword(newPassword, expectedEmail = '') {
    const currentUser = auth.currentUser;
    if (!currentUser || !currentUser.email || !newPassword) {
        return false;
    }
    if (expectedEmail && currentUser.email.toLowerCase() !== expectedEmail.toLowerCase()) {
        return false;
    }

    const hasPasswordProvider = currentUser.providerData?.some(
        (provider) => provider?.providerId === 'password'
    );

    try {
        if (hasPasswordProvider) {
            await updatePassword(currentUser, newPassword);
        } else {
            const credential = EmailAuthProvider.credential(currentUser.email, newPassword);
            await linkWithCredential(currentUser, credential);
        }
        return true;
    } catch {
        // Abaikan kegagalan sinkronisasi client (mis. auth/requires-recent-login); login fallback Laravel tetap berfungsi.
        return false;
    }
}
