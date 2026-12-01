package com.example.remoteliveaudio

import com.google.firebase.firestore.FieldValue
import com.google.firebase.firestore.FirebaseFirestore
import com.google.firebase.firestore.ListenerRegistration
import kotlinx.coroutines.tasks.await

/**
 * WebRTC signalling over Firestore (SPEC sections 3-4, ch. 13).
 *
 * Path: audioSessions/{senderUid}/requests/{receiverUid}/signals/{signalId}
 * Fields: fromUid, type ("offer" | "answer" | "ice"), sdp / candidate, createdAt.
 *
 * Signalling carries SDP/ICE ONLY — never audio (SPEC section 3).
 * Only the two paired UIDs may read/write signals for their session
 * (enforced in firestore.rules).
 */
class SignalingRepository(
    private val db: FirebaseFirestore = FirebaseFirestore.getInstance(),
) {
    private fun signalsCollection(senderUid: String, receiverUid: String) =
        db.collection(FirestorePaths.signalsCollection(senderUid, receiverUid))

    /** Send an offer/answer SDP. Returns the generated signal document id. */
    suspend fun sendSdp(
        senderUid: String,
        receiverUid: String,
        fromUid: String,
        type: SignalType,
        sdp: String,
    ): Result<String> = runCatching {
        require(type == SignalType.OFFER || type == SignalType.ANSWER) {
            "SDP signals must be offer or answer, not ${type.value}"
        }
        require(sdp.isNotBlank()) { "SDP must not be empty." }
        val data = mapOf(
            "fromUid" to fromUid,
            "type" to type.value,
            "sdp" to sdp,
            "candidate" to "",
            "createdAt" to FieldValue.serverTimestamp(),
        )
        signalsCollection(senderUid, receiverUid).add(data).await().id
    }

    /** Send one ICE candidate. */
    suspend fun sendIceCandidate(
        senderUid: String,
        receiverUid: String,
        fromUid: String,
        candidate: String,
    ): Result<String> = runCatching {
        require(candidate.isNotBlank()) { "ICE candidate must not be empty." }
        val data = mapOf(
            "fromUid" to fromUid,
            "type" to SignalType.ICE.value,
            "sdp" to "",
            "candidate" to candidate,
            "createdAt" to FieldValue.serverTimestamp(),
        )
        signalsCollection(senderUid, receiverUid).add(data).await().id
    }

    /** Listen for signals FROM the other phone (ignores our own messages). */
    fun listenForRemoteSignals(
        senderUid: String,
        receiverUid: String,
        myUid: String,
        onSignal: (SignalMessage) -> Unit,
        onError: (Exception) -> Unit,
    ): ListenerRegistration =
        signalsCollection(senderUid, receiverUid)
            .orderBy("createdAt")
            .addSnapshotListener { snapshot, error ->
                if (error != null) {
                    onError(error)
                    return@addSnapshotListener
                }
                snapshot?.documentChanges?.forEach { change ->
                    if (change.type == com.google.firebase.firestore.DocumentChange.Type.ADDED) {
                        val signal = change.document.toObject(SignalMessage::class.java)
                        if (signal.fromUid != myUid) onSignal(signal)
                    }
                }
            }

    /** Delete all signals for a session (called on stop/revoke so a later
     *  session never replays stale SDP/ICE). */
    suspend fun clearSignals(senderUid: String, receiverUid: String): Result<Unit> =
        runCatching {
            val docs = signalsCollection(senderUid, receiverUid).get().await()
            val batch = db.batch()
            docs.documents.forEach { batch.delete(it.reference) }
            batch.commit().await()
        }
}
