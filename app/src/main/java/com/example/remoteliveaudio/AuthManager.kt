package com.example.remoteliveaudio

import com.google.firebase.auth.FirebaseAuth
import com.google.firebase.auth.FirebaseUser
import kotlinx.coroutines.tasks.await

/**
 * Anonymous Firebase Auth (SPEC section 1).
 *
 * First sign-in creates a Firebase UID per app install. The UID is an
 * identifier, NOT a password — knowing a UID alone is NOT approval
 * (SPEC section 3). Pairing still needs Phone A's explicit Accept, and every
 * session still needs fresh approval + consent.
 */
class AuthManager(
    private val auth: FirebaseAuth = FirebaseAuth.getInstance(),
) {
    val currentUser: FirebaseUser? get() = auth.currentUser

    /** The UID this phone shows as "This phone ID". Null until signed in. */
    val uid: String? get() = auth.currentUser?.uid

    val isSignedIn: Boolean get() = auth.currentUser != null

    /** Signs in anonymously if needed. Safe to call on every launch. */
    suspend fun ensureSignedIn(): Result<FirebaseUser> = runCatching {
        auth.currentUser ?: auth.signInAnonymously().await().user
            ?: error("Anonymous sign-in returned no user")
    }

    fun addAuthStateListener(listener: FirebaseAuth.AuthStateListener) {
        auth.addAuthStateListener(listener)
    }

    fun removeAuthStateListener(listener: FirebaseAuth.AuthStateListener) {
        auth.removeAuthStateListener(listener)
    }
}
