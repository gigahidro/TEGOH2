import { initializeApp, getApps, getApp } from 'firebase/app';
import { getAuth, GoogleAuthProvider, signInWithPopup } from 'firebase/auth';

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

export async function signInWithGooglePopup() {
    const provider = new GoogleAuthProvider();
    provider.setCustomParameters({ prompt: 'select_account' });
    const result = await signInWithPopup(auth, provider);
    const idToken = await result.user.getIdToken();
    return {
        idToken,
        user: result.user,
    };
}
