package com.example.remoteliveaudio

import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Test

/**
 * Session-request gate tests (v2.1 switch, SPEC section 4).
 * Phone B may request only when the pairing is accepted AND Phone A
 * accepts new requests. A missing flag (pairings made before v2.1)
 * defaults to true in the data class, so it counts as ON.
 */
class SessionRequestGateTest {

    private fun pairing(status: String, accepting: Boolean = true) =
        PairingRequest(
            senderUid = "senderUid123456789012345678",
            receiverUid = "receiverUid1234567890123456",
            status = status,
            acceptingRequests = accepting,
        )

    @Test
    fun `accepted and accepting can request`() {
        assertTrue(SessionRequestGate.canRequest(pairing(PairingStatus.ACCEPTED.value, true)))
    }

    @Test
    fun `accepted but not accepting cannot request`() {
        assertFalse(SessionRequestGate.canRequest(pairing(PairingStatus.ACCEPTED.value, false)))
    }

    @Test
    fun `pending cannot request even when accepting`() {
        assertFalse(SessionRequestGate.canRequest(pairing(PairingStatus.PENDING.value, true)))
    }

    @Test
    fun `rejected cannot request`() {
        assertFalse(SessionRequestGate.canRequest(pairing(PairingStatus.REJECTED.value, true)))
    }

    @Test
    fun `no pairing cannot request`() {
        assertFalse(SessionRequestGate.canRequest(null))
    }

    @Test
    fun `missing flag defaults to accepting`() {
        assertTrue(SessionRequestGate.canRequest(PairingRequest(status = PairingStatus.ACCEPTED.value)))
    }
}
