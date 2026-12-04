package com.example.remoteliveaudio

import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Test

/**
 * Session auto-approve gate tests (v2.4 switch, SPEC section 4).
 * Phone A auto-approves a receiver's session request only when the
 * pairing is accepted AND auto-approve is ON for that receiver.
 * A missing flag (pairings made before v2.4) defaults to false in the
 * data class, so it counts as OFF.
 */
class SessionAutoApproveGateTest {

    private fun pairing(status: String, autoApprove: Boolean = false) =
        PairingRequest(
            senderUid = "senderUid123456789012345678",
            receiverUid = "receiverUid1234567890123456",
            status = status,
            autoApprove = autoApprove,
        )

    @Test
    fun `accepted and auto-approve on can auto-approve`() {
        assertTrue(SessionAutoApproveGate.canAutoApprove(pairing(PairingStatus.ACCEPTED.value, true)))
    }

    @Test
    fun `accepted but auto-approve off cannot auto-approve`() {
        assertFalse(SessionAutoApproveGate.canAutoApprove(pairing(PairingStatus.ACCEPTED.value, false)))
    }

    @Test
    fun `pending cannot auto-approve even when on`() {
        assertFalse(SessionAutoApproveGate.canAutoApprove(pairing(PairingStatus.PENDING.value, true)))
    }

    @Test
    fun `rejected cannot auto-approve`() {
        assertFalse(SessionAutoApproveGate.canAutoApprove(pairing(PairingStatus.REJECTED.value, true)))
    }

    @Test
    fun `no pairing cannot auto-approve`() {
        assertFalse(SessionAutoApproveGate.canAutoApprove(null))
    }

    @Test
    fun `missing flag defaults to auto-approve off`() {
        assertFalse(SessionAutoApproveGate.canAutoApprove(PairingRequest(status = PairingStatus.ACCEPTED.value)))
    }
}
