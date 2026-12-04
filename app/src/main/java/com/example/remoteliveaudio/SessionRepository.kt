package com.example.remoteliveaudio

import com.google.firebase.Timestamp
import com.google.firebase.firestore.FieldValue
import com.google.firebase.firestore.FirebaseFirestore
import com.google.firebase.firestore.ListenerRegistration
import kotlinx.coroutines.tasks.await

/**
 * Audio session (SPEC sections 3-4).
 *
 * Path: audioSessions/{senderUid}/requests/{receiverUid}
 * Fields: senderUid, receiverUid, status, expiresAt, createdAt, updatedAt.
 * Status: requested -> approved | stopped | revoked
 *         approved  -> stopped  | revoked   (stopped/revoked are terminal)
 *
 * Rules enforced here (and mirrored in firestore.rules):
 *  - A session request is only possible AFTER pairing is `accepted`.
 *  - Every new session needs fresh explicit approval, even after pairing.
 *  - Approved-but-not-started sessions expire after [SESSION_TIMEOUT_MINUTES]
 *    (30 min default, SPEC section 4); a re-request is then required.
 *  - Stop / revoke must immediately tear down the PeerConnection on both sides
 *    (the UI observes the status and calls WebRtcManager.close()).
 */
class SessionRepository(
    private val db: FirebaseFirestore = FirebaseFirestore.getInstance(),
) {
    companion object {
        /** Approved sessions expire if audio never starts (SPEC section 4). */
        const val SESSION_TIMEOUT_MINUTES: Long = 30
    }

    private fun doc(senderUid: String, receiverUid: String) =
        db.document(FirestorePaths.sessionDoc(senderUid, receiverUid))

    private fun requestsCollection(senderUid: String) =
        db.collection(FirestorePaths.sessionCollection(senderUid))

    private fun currentStatus(request: AudioSessionRequest): SessionStatus =
        SessionStatus.fromValue(request.status) ?: SessionStatus.REQUESTED

    /**
     * Phone B: request an audio session. Caller must have verified pairing is
     * `accepted` first (PairingRepository.isPaired) and pass Phone A's
     * `acceptingRequests` flag (v2.1 switch): when Phone A turned new
     * requests off, the request is refused here BEFORE any Firestore write.
     * firestore.rules enforces the same check server-side.
     */
    suspend fun requestSession(
        senderUid: String,
        receiverUid: String,
        pairingAccepted: Boolean,
        acceptingRequests: Boolean,
    ): Result<Unit> = runCatching {
        require(pairingAccepted) {
            "Pairing is not accepted yet. Send a pairing request and wait for Phone A to accept it first."
        }
        require(acceptingRequests) {
            "Phone A is not accepting new session requests right now."
        }
        val data = mapOf(
            "senderUid" to senderUid,
            "receiverUid" to receiverUid,
            "status" to SessionStatus.REQUESTED.value,
            "expiresAt" to null,
            "createdAt" to FieldValue.serverTimestamp(),
            "updatedAt" to FieldValue.serverTimestamp(),
        )
        doc(senderUid, receiverUid).set(data).await()
    }

    /** Phone A: approve. Sets the 30-minute expiry clock. */
    suspend fun approveSession(
        senderUid: String,
        receiverUid: String,
        current: AudioSessionRequest,
    ): Result<Unit> = runCatching {
        SessionState.requireTransition(currentStatus(current), SessionStatus.APPROVED)
        val expiresAt = Timestamp(
            java.util.Date(System.currentTimeMillis() + SESSION_TIMEOUT_MINUTES * 60_000),
        )
        doc(senderUid, receiverUid).update(
            mapOf(
                "status" to SessionStatus.APPROVED.value,
                "expiresAt" to expiresAt,
                "updatedAt" to FieldValue.serverTimestamp(),
            ),
        ).await()
    }

    /** Phone B: stop its own session request. */
    suspend fun stopSession(
        senderUid: String,
        receiverUid: String,
        current: AudioSessionRequest,
    ): Result<Unit> = runCatching {
        SessionState.requireTransition(currentStatus(current), SessionStatus.STOPPED)
        doc(senderUid, receiverUid).update(
            mapOf(
                "status" to SessionStatus.STOPPED.value,
                "updatedAt" to FieldValue.serverTimestamp(),
            ),
        ).await()
    }

    /**
     * Phone A: Emergency Stop / Revoke — any time, even mid-session.
     * Also used when unpairing, so a revoked pairing can never leave a live session.
     */
    suspend fun revokeSession(
        senderUid: String,
        receiverUid: String,
        current: AudioSessionRequest?,
    ): Result<Unit> = runCatching {
        val from = current?.let { currentStatus(it) }
        if (from != null) {
            SessionState.requireTransition(from, SessionStatus.REVOKED)
        }
        doc(senderUid, receiverUid).update(
            mapOf(
                "status" to SessionStatus.REVOKED.value,
                "updatedAt" to FieldValue.serverTimestamp(),
            ),
        ).await()
    }

    /** Phone A: live list of incoming session requests (the v2.0 incoming list). */
    fun listenIncoming(
        senderUid: String,
        onChange: (List<AudioSessionRequest>) -> Unit,
        onError: (Exception) -> Unit,
    ): ListenerRegistration =
        requestsCollection(senderUid)
            .orderBy("createdAt")
            .addSnapshotListener { snapshot, error ->
                if (error != null) {
                    onError(error)
                    return@addSnapshotListener
                }
                onChange(snapshot?.toObjects(AudioSessionRequest::class.java).orEmpty())
            }

    /** Phone B: live status of the session request this phone sent. */
    fun listenOutgoing(
        senderUid: String,
        receiverUid: String,
        onChange: (AudioSessionRequest?) -> Unit,
        onError: (Exception) -> Unit,
    ): ListenerRegistration =
        doc(senderUid, receiverUid)
            .addSnapshotListener { snapshot, error ->
                if (error != null) {
                    onError(error)
                    return@addSnapshotListener
                }
                onChange(snapshot?.toObject(AudioSessionRequest::class.java))
            }

    suspend fun getSession(senderUid: String, receiverUid: String): AudioSessionRequest? =
        doc(senderUid, receiverUid).get().await().toObject(AudioSessionRequest::class.java)
}
