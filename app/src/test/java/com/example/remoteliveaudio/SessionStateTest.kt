package com.example.remoteliveaudio

import com.google.firebase.Timestamp
import org.junit.Assert.assertFalse
import org.junit.Assert.assertThrows
import org.junit.Assert.assertTrue
import org.junit.Test
import java.util.Date

/**
 * Audio session state machine tests (SPEC section 4).
 * Legal: requested -> approved | stopped | revoked
 *        approved  -> stopped  | revoked
 * stopped / revoked are terminal. No other status exists.
 */
class SessionStateTest {

    @Test
    fun `requested can be approved`() {
        assertTrue(SessionState.canTransition(SessionStatus.REQUESTED, SessionStatus.APPROVED))
    }

    @Test
    fun `requested can be stopped`() {
        assertTrue(SessionState.canTransition(SessionStatus.REQUESTED, SessionStatus.STOPPED))
    }

    @Test
    fun `requested can be revoked`() {
        assertTrue(SessionState.canTransition(SessionStatus.REQUESTED, SessionStatus.REVOKED))
    }

    @Test
    fun `requested cannot stay requested`() {
        assertFalse(SessionState.canTransition(SessionStatus.REQUESTED, SessionStatus.REQUESTED))
    }

    @Test
    fun `approved can be stopped`() {
        assertTrue(SessionState.canTransition(SessionStatus.APPROVED, SessionStatus.STOPPED))
    }

    @Test
    fun `approved can be revoked`() {
        assertTrue(SessionState.canTransition(SessionStatus.APPROVED, SessionStatus.REVOKED))
    }

    @Test
    fun `approved cannot go back to requested`() {
        assertFalse(SessionState.canTransition(SessionStatus.APPROVED, SessionStatus.REQUESTED))
        assertFalse(SessionState.canTransition(SessionStatus.APPROVED, SessionStatus.APPROVED))
    }

    @Test
    fun `stopped is terminal`() {
        SessionStatus.entries.forEach { to ->
            assertFalse(
                "stopped -> ${to.value} must be illegal",
                SessionState.canTransition(SessionStatus.STOPPED, to),
            )
        }
    }

    @Test
    fun `revoked is terminal`() {
        SessionStatus.entries.forEach { to ->
            assertFalse(
                "revoked -> ${to.value} must be illegal",
                SessionState.canTransition(SessionStatus.REVOKED, to),
            )
        }
    }

    @Test
    fun `requireTransition throws on every illegal move`() {
        val illegal = listOf(
            SessionStatus.APPROVED to SessionStatus.REQUESTED,
            SessionStatus.STOPPED to SessionStatus.APPROVED,
            SessionStatus.STOPPED to SessionStatus.REQUESTED,
            SessionStatus.REVOKED to SessionStatus.APPROVED,
            SessionStatus.REVOKED to SessionStatus.STOPPED,
            SessionStatus.REQUESTED to SessionStatus.REQUESTED,
        )
        illegal.forEach { (from, to) ->
            assertThrows(IllegalArgumentException::class.java) {
                SessionState.requireTransition(from, to)
            }
        }
    }

    @Test
    fun `status values are exactly the spec strings`() {
        assertTrue(SessionStatus.REQUESTED.value == "requested")
        assertTrue(SessionStatus.APPROVED.value == "approved")
        assertTrue(SessionStatus.STOPPED.value == "stopped")
        assertTrue(SessionStatus.REVOKED.value == "revoked")
        assertTrue(SessionStatus.fromValue("requested") == SessionStatus.REQUESTED)
        assertTrue(SessionStatus.fromValue("pending") == null)
        assertTrue(SessionStatus.fromValue(null) == null)
    }

    @Test
    fun `approved session with no expiry is live`() {
        assertTrue(SessionState.isLive(SessionStatus.APPROVED, null, System.currentTimeMillis()))
    }

    @Test
    fun `approved session before expiry is live`() {
        val future = Timestamp(Date(System.currentTimeMillis() + 30 * 60 * 1000))
        assertTrue(SessionState.isLive(SessionStatus.APPROVED, future, System.currentTimeMillis()))
    }

    @Test
    fun `approved session after expiry is not live`() {
        val past = Timestamp(Date(System.currentTimeMillis() - 1000))
        assertFalse(SessionState.isLive(SessionStatus.APPROVED, past, System.currentTimeMillis()))
    }

    @Test
    fun `non-approved session is never live`() {
        val future = Timestamp(Date(System.currentTimeMillis() + 30 * 60 * 1000))
        assertFalse(SessionState.isLive(SessionStatus.REQUESTED, future, System.currentTimeMillis()))
        assertFalse(SessionState.isLive(SessionStatus.STOPPED, future, System.currentTimeMillis()))
        assertFalse(SessionState.isLive(SessionStatus.REVOKED, future, System.currentTimeMillis()))
    }
}
