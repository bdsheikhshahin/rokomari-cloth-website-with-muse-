package com.example.remoteliveaudio

import com.google.firebase.Timestamp

/**
 * Data model + state machines for Remote Live Audio v2.0.
 *
 * Firestore paths (SPEC section 3 — exact, do not change):
 *   Pairing:  pairRequests/{senderUid}/incoming/{receiverUid}
 *   Session:  audioSessions/{senderUid}/requests/{receiverUid}
 *   Signals:  audioSessions/{senderUid}/requests/{receiverUid}/signals/{signalId}
 *
 * Status strings (SPEC sections 3-4 — exact, do not invent others):
 *   Pairing:  pending -> accepted | rejected ; unpair removes/revokes the pairing.
 *   Session:  requested -> approved | stopped | revoked
 *             (approved -> stopped | revoked ; stopped/revoked end a session,
 *             but Phone B may open a FRESH request from that state — re-request,
 *             see firestore.rules — so they are not terminal for new requests.)
 */

// ---------------------------------------------------------------------------
// Firestore paths — single source of truth so the app and the rules can never
// drift apart. Unit-tested in FirestorePathsTest.
// ---------------------------------------------------------------------------

object FirestorePaths {
    fun pairingDoc(senderUid: String, receiverUid: String): String =
        "pairRequests/$senderUid/incoming/$receiverUid"

    fun pairingCollection(senderUid: String): String =
        "pairRequests/$senderUid/incoming"

    fun sessionDoc(senderUid: String, receiverUid: String): String =
        "audioSessions/$senderUid/requests/$receiverUid"

    fun sessionCollection(senderUid: String): String =
        "audioSessions/$senderUid/requests"

    fun signalsCollection(senderUid: String, receiverUid: String): String =
        "audioSessions/$senderUid/requests/$receiverUid/signals"

    fun signalDoc(senderUid: String, receiverUid: String, signalId: String): String =
        "audioSessions/$senderUid/requests/$receiverUid/signals/$signalId"
}

// ---------------------------------------------------------------------------
// Pairing
// ---------------------------------------------------------------------------

enum class PairingStatus(val value: String) {
    PENDING("pending"),
    ACCEPTED("accepted"),
    REJECTED("rejected");

    companion object {
        fun fromValue(value: String?): PairingStatus? =
            entries.firstOrNull { it.value == value }
    }
}

data class PairingRequest(
    val senderUid: String = "",
    val receiverUid: String = "",
    val status: String = PairingStatus.PENDING.value,
    /** 6-digit one-time challenge code (SPEC section 3 hardening). Shown on
     *  Phone B; Phone A must type it before Accept enables. */
    val challengeCode: String = "",
    /** v2.1 switch: Phone A accepts new session requests while true.
     *  Missing in pairings made before v2.1 — defaults to true (ON). */
    val acceptingRequests: Boolean = true,
    /** v2.4 switch: Phone A auto-approves this receiver's session requests
     *  while true. Missing in pairings made before v2.4 — defaults to
     *  false (OFF). Auto-approve skips the manual APPROVE tap; in-app
     *  consent is still required unless Always Allow is enabled separately. */
    val autoApprove: Boolean = false,
    /** v2.5: persistent microphone-session authorization for this receiver only. Defaults OFF. */
    val alwaysAllow: Boolean = false,
    val createdAt: Timestamp? = null,
    val updatedAt: Timestamp? = null,
)

/**
 * Phone B may send a session request only when the pairing is accepted AND
 * Phone A accepts new requests (v2.1 switch). Pure logic — unit-tested in
 * SessionRequestGateTest. The server enforces the same check in
 * firestore.rules (pairAcceptsRequests), so a stale client cannot bypass it.
 */
object SessionRequestGate {
    fun canRequest(pairing: PairingRequest?): Boolean =
        pairing?.status == PairingStatus.ACCEPTED.value && pairing.acceptingRequests
}

/**
 * Phone A auto-approves a receiver's session request only when the pairing
 * is accepted AND the sender turned auto-approve ON for that receiver
 * (v2.4 switch, default OFF). Pure logic — unit-tested in
 * SessionAutoApproveGateTest. Auto-approve skips only the manual APPROVE
 * tap. Always Allow is a separate, explicit per-receiver authorization.
 */
object AlwaysAllowGate {
    /** Persistent authorization is valid only for the exact accepted pairing. */
    fun canStartWithoutConsent(pairing: PairingRequest?): Boolean =
        pairing?.status == PairingStatus.ACCEPTED.value && pairing.alwaysAllow
}

object SessionAutoApproveGate {
    fun canAutoApprove(pairing: PairingRequest?): Boolean =
        pairing?.status == PairingStatus.ACCEPTED.value && pairing.autoApprove
}

/**
 * Legal pairing transitions (SPEC section 4). Enforced client-side in
 * PairingRepository and mirrored in firestore.rules — both must agree.
 * Unpair is a DELETE of the document (or a revoke), not a status value.
 */
object PairingState {
    private val legal: Map<PairingStatus, Set<PairingStatus>> = mapOf(
        PairingStatus.PENDING to setOf(PairingStatus.ACCEPTED, PairingStatus.REJECTED),
        PairingStatus.ACCEPTED to emptySet(),
        PairingStatus.REJECTED to emptySet(),
    )

    fun canTransition(from: PairingStatus, to: PairingStatus): Boolean =
        legal[from]?.contains(to) == true

    fun requireTransition(from: PairingStatus, to: PairingStatus) {
        require(canTransition(from, to)) {
            "Illegal pairing transition: ${from.value} -> ${to.value}"
        }
    }
}

// ---------------------------------------------------------------------------
// Audio session
// ---------------------------------------------------------------------------

enum class SessionStatus(val value: String) {
    REQUESTED("requested"),
    APPROVED("approved"),
    STOPPED("stopped"),
    REVOKED("revoked");

    companion object {
        fun fromValue(value: String?): SessionStatus? =
            entries.firstOrNull { it.value == value }
    }
}

/** UI-side connection phase for Phone B (SPEC section 4 step 5). */
enum class ConnectionPhase {
    IDLE, REQUEST, CONNECTING, LISTENING, STOPPED
}

data class AudioSessionRequest(
    val senderUid: String = "",
    val receiverUid: String = "",
    val status: String = SessionStatus.REQUESTED.value,
    /** Approved-but-not-started sessions expire after this (30 min default,
     *  SPEC section 4). A re-request is then required. */
    val expiresAt: Timestamp? = null,
    val createdAt: Timestamp? = null,
    val updatedAt: Timestamp? = null,
)

/**
 * Legal session transitions (SPEC section 4). Enforced client-side in
 * SessionRepository and mirrored in firestore.rules — both must agree.
 * STOPPED and REVOKED end a session; they are terminal for that session,
 * but Phone B may open a FRESH request from that state (re-request).
 */
object SessionState {
    private val legal: Map<SessionStatus, Set<SessionStatus>> = mapOf(
        SessionStatus.REQUESTED to setOf(SessionStatus.APPROVED, SessionStatus.STOPPED, SessionStatus.REVOKED),
        SessionStatus.APPROVED to setOf(SessionStatus.STOPPED, SessionStatus.REVOKED),
        SessionStatus.STOPPED to emptySet(),
        SessionStatus.REVOKED to emptySet(),
    )

    fun canTransition(from: SessionStatus, to: SessionStatus): Boolean =
        legal[from]?.contains(to) == true

    fun requireTransition(from: SessionStatus, to: SessionStatus) {
        require(canTransition(from, to)) {
            "Illegal session transition: ${from.value} -> ${to.value}"
        }
    }

    /** True when the session is live (approved and not yet expired). */
    fun isLive(status: SessionStatus, expiresAt: Timestamp?, nowMillis: Long): Boolean {
        if (status != SessionStatus.APPROVED) return false
        val expiry = expiresAt?.toDate()?.time ?: return true
        return nowMillis < expiry
    }
}

// ---------------------------------------------------------------------------
// Signalling (WebRTC SDP / ICE — SPEC sections 3-4)
// ---------------------------------------------------------------------------

enum class SignalType(val value: String) {
    OFFER("offer"),
    ANSWER("answer"),
    ICE("ice");

    companion object {
        fun fromValue(value: String?): SignalType? =
            entries.firstOrNull { it.value == value }
    }
}

data class SignalMessage(
    val fromUid: String = "",
    /** "offer" | "answer" | "ice" — nothing else. */
    val type: String = "",
    /** SDP text for offer/answer; empty for ICE. */
    val sdp: String = "",
    /** ICE candidate text; empty for offer/answer. */
    val candidate: String = "",
    val createdAt: Timestamp? = null,
)

// ---------------------------------------------------------------------------
// UID validation (SPEC section 3: FULL Firebase UID only — never a self-made
// 5-digit code, never another project's UID).
// ---------------------------------------------------------------------------

object UidValidation {
    /** Firebase UIDs are 28 characters (alphanumeric). A 5-digit code is
     *  always wrong; anything that is not a plausible full UID is rejected. */
    private val uidPattern = Regex("^[A-Za-z0-9]{20,128}$")

    fun isValidUid(uid: String): Boolean = uidPattern.matches(uid.trim())

    /** Human-readable reason, shown next to the paste field. */
    fun errorMessage(uid: String): String? {
        val trimmed = uid.trim()
        return when {
            trimmed.isEmpty() -> "Paste Phone A's device ID first."
            trimmed.length <= 5 -> "That looks like a short code. Paste the FULL Firebase UID " +
                "from Phone A (Copy button) — never a 5-digit code."
            !uidPattern.matches(trimmed) -> "That is not a valid Firebase UID. Copy the full ID " +
                "from Phone A — do not type it by hand."
            else -> null
        }
    }
}

// ---------------------------------------------------------------------------
// TURN settings (SPEC section 4). Stored locally on the device only —
// NEVER hard-coded, NEVER committed, NEVER sent to Firestore.
// ---------------------------------------------------------------------------

data class TurnSettings(
    val url: String = "",
    val username: String = "",
    val credential: String = "",
) {
    val isConfigured: Boolean get() = url.isNotBlank()
}
