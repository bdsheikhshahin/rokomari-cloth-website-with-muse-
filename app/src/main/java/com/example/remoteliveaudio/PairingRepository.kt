package com.example.remoteliveaudio

import com.google.firebase.Timestamp
import com.google.firebase.firestore.FieldValue
import com.google.firebase.firestore.FirebaseFirestore
import com.google.firebase.firestore.ListenerRegistration
import kotlinx.coroutines.tasks.await
import kotlin.random.Random

/**
 * Pairing (SPEC sections 3-4).
 *
 * Path: pairRequests/{senderUid}/incoming/{receiverUid}
 * Fields: senderUid, receiverUid, status, challengeCode, acceptingRequests
 * (v2.1 switch, default true), createdAt, updatedAt.
 * Status: pending -> accepted | rejected. Unpair deletes the document.
 *
 * Client-side transition enforcement mirrors firestore.rules: a transition the
 * state machine forbids is refused here BEFORE any Firestore write, so the UI
 * can never ask Firestore for an illegal move.
 */
class PairingRepository(
    private val db: FirebaseFirestore = FirebaseFirestore.getInstance(),
) {
    private fun doc(senderUid: String, receiverUid: String) =
        db.document(FirestorePaths.pairingDoc(senderUid, receiverUid))

    private fun incomingCollection(senderUid: String) =
        db.collection(FirestorePaths.pairingCollection(senderUid))

    /** Generates the 6-digit one-time challenge code (SPEC section 3 hardening).
     *  Shown on Phone B; Phone A must type it before Accept enables. */
    fun generateChallengeCode(): String =
        Random.nextInt(100_000, 1_000_000).toString()

    /**
     * Phone B: send a pairing request to Phone A.
     * The full UID is required — a 5-digit code is rejected here (SPEC section 3).
     * Returns the challenge code Phone B must show the user.
     */
    suspend fun sendPairingRequest(senderUid: String, myUid: String): Result<String> =
        runCatching {
            val error = UidValidation.errorMessage(senderUid)
            require(error == null) { error ?: "Invalid Phone A device ID." }
            require(myUid.isNotBlank()) { "Not signed in yet." }
            require(senderUid.trim() != myUid) { "You cannot pair with yourself." }

            val challengeCode = generateChallengeCode()
            val data = mapOf(
                "senderUid" to senderUid.trim(),
                "receiverUid" to myUid,
                "status" to PairingStatus.PENDING.value,
                "challengeCode" to challengeCode,
                // v2.1: new pairings accept session requests (switch ON by default).
                "acceptingRequests" to true,
                // v2.4: auto-approve is OFF by default — Phone A turns it
                // on per receiver, only if it wants to.
                "autoApprove" to false,
                // v2.5: persistent microphone authorization is always opt-in.
                "alwaysAllow" to false,
                "createdAt" to FieldValue.serverTimestamp(),
                "updatedAt" to FieldValue.serverTimestamp(),
            )
            doc(senderUid.trim(), myUid).set(data).await()
            challengeCode
        }

    /** Phone A: accept an incoming request. The typed challenge code must match. */
    suspend fun acceptRequest(
        senderUid: String,
        receiverUid: String,
        typedCode: String,
        current: PairingRequest,
    ): Result<Unit> = runCatching {
        PairingState.requireTransition(
            PairingStatus.fromValue(current.status) ?: PairingStatus.PENDING,
            PairingStatus.ACCEPTED,
        )
        require(current.challengeCode.isNotBlank()) {
            "This pairing request has no challenge code. Ask Phone B to send a new pairing request."
        }
        require(typedCode.trim() == current.challengeCode) {
            "Challenge code does not match. Ask Phone B for the 6-digit code shown on its screen."
        }
        doc(senderUid, receiverUid).update(
            mapOf(
                "status" to PairingStatus.ACCEPTED.value,
                "updatedAt" to FieldValue.serverTimestamp(),
            ),
        ).await()
    }

    /** Phone A: reject an incoming request. */
    suspend fun rejectRequest(
        senderUid: String,
        receiverUid: String,
        current: PairingRequest,
    ): Result<Unit> = runCatching {
        PairingState.requireTransition(
            PairingStatus.fromValue(current.status) ?: PairingStatus.PENDING,
            PairingStatus.REJECTED,
        )
        doc(senderUid, receiverUid).update(
            mapOf(
                "status" to PairingStatus.REJECTED.value,
                "updatedAt" to FieldValue.serverTimestamp(),
            ),
        ).await()
    }

    /**
     * Phone A: turn new session requests on/off for an accepted pairing
     * (v2.1 switch). ON means Phone B may request as often as it likes —
     * every session still needs Phone A's approval. OFF means Phone B
     * cannot send new requests at all. Only the sender may change it;
     * firestore.rules enforces the same (toggle branch on the pair doc).
     */
    suspend fun setAcceptingRequests(
        senderUid: String,
        receiverUid: String,
        accepted: Boolean,
        current: PairingRequest,
    ): Result<Unit> = runCatching {
        require(PairingStatus.fromValue(current.status) == PairingStatus.ACCEPTED) {
            "Only an accepted pairing can change request acceptance."
        }
        doc(senderUid, receiverUid).update(
            mapOf(
                "acceptingRequests" to accepted,
                "updatedAt" to FieldValue.serverTimestamp(),
            ),
        ).await()
    }

    /**
     * Phone A: turn auto-approve on/off for one accepted pairing (v2.4
     * switch). ON means this receiver's session requests are approved
     * automatically — the manual APPROVE tap is skipped. The consent
     * screen still appears on Phone A before any mic capture, and the
     * sender can stop the session at any time. OFF (default) means every
     * session needs a manual approve. Only the sender may change it;
     * firestore.rules enforces the same (toggle branch on the pair doc).
     */
    suspend fun setAutoApprove(
        senderUid: String,
        receiverUid: String,
        approved: Boolean,
        current: PairingRequest,
    ): Result<Unit> = runCatching {
        require(PairingStatus.fromValue(current.status) == PairingStatus.ACCEPTED) {
            "Only an accepted pairing can change auto-approve."
        }
        doc(senderUid, receiverUid).update(
            mapOf(
                "autoApprove" to approved,
                "updatedAt" to FieldValue.serverTimestamp(),
            ),
        ).await()
    }

    /** Phone A: persistently authorize microphone sessions for this one paired receiver. */
    suspend fun setAlwaysAllow(
        senderUid: String,
        receiverUid: String,
        allowed: Boolean,
        current: PairingRequest,
    ): Result<Unit> = runCatching {
        require(PairingStatus.fromValue(current.status) == PairingStatus.ACCEPTED) {
            "Only an accepted pairing can change Always Allow."
        }
        doc(senderUid, receiverUid).update(
            mapOf("alwaysAllow" to allowed, "updatedAt" to FieldValue.serverTimestamp()),
        ).await()
    }

    /**
     * Unpair (SPEC section 4 step 6): either side can end a pairing.
     * Deletes the pairing document; a new pairing is then required.
     * Audio sessions for the pair are revoked at the same time by the caller
     * via SessionRepository.revokeSession.
     */
    suspend fun unpair(senderUid: String, receiverUid: String): Result<Unit> =
        runCatching { doc(senderUid, receiverUid).delete().await() }

    /** Phone A: live list of incoming pairing requests (the v2.0 incoming list). */
    fun listenIncoming(
        senderUid: String,
        onChange: (List<PairingRequest>) -> Unit,
        onError: (Exception) -> Unit,
    ): ListenerRegistration =
        incomingCollection(senderUid)
            .orderBy("createdAt")
            .addSnapshotListener { snapshot, error ->
                if (error != null) {
                    onError(error)
                    return@addSnapshotListener
                }
                onChange(snapshot?.toObjects(PairingRequest::class.java).orEmpty())
            }

    /** Phone B: live status of the pairing request this phone sent. */
    fun listenOutgoing(
        senderUid: String,
        receiverUid: String,
        onChange: (PairingRequest?) -> Unit,
        onError: (Exception) -> Unit,
    ): ListenerRegistration =
        doc(senderUid, receiverUid)
            .addSnapshotListener { snapshot, error ->
                if (error != null) {
                    onError(error)
                    return@addSnapshotListener
                }
                onChange(snapshot?.toObject(PairingRequest::class.java))
            }

    /** One-shot read, used before a session request to confirm pairing is accepted. */
    suspend fun getPairing(senderUid: String, receiverUid: String): PairingRequest? =
        doc(senderUid, receiverUid).get().await().toObject(PairingRequest::class.java)

    suspend fun isPaired(senderUid: String, receiverUid: String): Boolean =
        getPairing(senderUid, receiverUid)?.status == PairingStatus.ACCEPTED.value
}
