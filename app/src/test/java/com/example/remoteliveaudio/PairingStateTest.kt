package com.example.remoteliveaudio

import org.junit.Assert.assertFalse
import org.junit.Assert.assertThrows
import org.junit.Assert.assertTrue
import org.junit.Test

/**
 * Pairing state machine tests (SPEC section 4).
 * Legal: pending -> accepted | rejected. Everything else is illegal.
 * Unpair is a document DELETE, not a status — there is no status for it.
 */
class PairingStateTest {

    @Test
    fun `pending can be accepted`() {
        assertTrue(PairingState.canTransition(PairingStatus.PENDING, PairingStatus.ACCEPTED))
    }

    @Test
    fun `pending can be rejected`() {
        assertTrue(PairingState.canTransition(PairingStatus.PENDING, PairingStatus.REJECTED))
    }

    @Test
    fun `pending cannot stay pending`() {
        assertFalse(PairingState.canTransition(PairingStatus.PENDING, PairingStatus.PENDING))
    }

    @Test
    fun `accepted is terminal`() {
        assertFalse(PairingState.canTransition(PairingStatus.ACCEPTED, PairingStatus.PENDING))
        assertFalse(PairingState.canTransition(PairingStatus.ACCEPTED, PairingStatus.REJECTED))
        assertFalse(PairingState.canTransition(PairingStatus.ACCEPTED, PairingStatus.ACCEPTED))
    }

    @Test
    fun `rejected is terminal`() {
        assertFalse(PairingState.canTransition(PairingStatus.REJECTED, PairingStatus.PENDING))
        assertFalse(PairingState.canTransition(PairingStatus.REJECTED, PairingStatus.ACCEPTED))
        assertFalse(PairingState.canTransition(PairingStatus.REJECTED, PairingStatus.REJECTED))
    }

    @Test
    fun `requireTransition throws on illegal move`() {
        assertThrows(IllegalArgumentException::class.java) {
            PairingState.requireTransition(PairingStatus.ACCEPTED, PairingStatus.REJECTED)
        }
        assertThrows(IllegalArgumentException::class.java) {
            PairingState.requireTransition(PairingStatus.REJECTED, PairingStatus.ACCEPTED)
        }
    }

    @Test
    fun `requireTransition allows legal moves`() {
        PairingState.requireTransition(PairingStatus.PENDING, PairingStatus.ACCEPTED)
        PairingState.requireTransition(PairingStatus.PENDING, PairingStatus.REJECTED)
    }

    @Test
    fun `status values are exactly the spec strings`() {
        assertTrue(PairingStatus.PENDING.value == "pending")
        assertTrue(PairingStatus.ACCEPTED.value == "accepted")
        assertTrue(PairingStatus.REJECTED.value == "rejected")
        assertTrue(PairingStatus.fromValue("pending") == PairingStatus.PENDING)
        assertTrue(PairingStatus.fromValue("accepted") == PairingStatus.ACCEPTED)
        assertTrue(PairingStatus.fromValue("rejected") == PairingStatus.REJECTED)
        assertTrue(PairingStatus.fromValue("approved") == null)
        assertTrue(PairingStatus.fromValue(null) == null)
    }
}
