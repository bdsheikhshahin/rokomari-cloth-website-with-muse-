package com.example.remoteliveaudio

import org.junit.Assert.assertEquals
import org.junit.Assert.assertTrue
import org.junit.Test

/**
 * Firestore path builder tests (SPEC section 3).
 * The app, the rules and these tests must all agree on the exact paths.
 * No other Firestore paths exist in this project.
 */
class FirestorePathsTest {

    private val sender = "senderUidAAAAAAAAAAAAAAAA"
    private val receiver = "receiverUidBBBBBBBBBBBBBB"

    @Test
    fun `pairing doc path is exact`() {
        assertEquals(
            "pairRequests/$sender/incoming/$receiver",
            FirestorePaths.pairingDoc(sender, receiver),
        )
    }

    @Test
    fun `pairing collection path is exact`() {
        assertEquals(
            "pairRequests/$sender/incoming",
            FirestorePaths.pairingCollection(sender),
        )
    }

    @Test
    fun `session doc path is exact`() {
        assertEquals(
            "audioSessions/$sender/requests/$receiver",
            FirestorePaths.sessionDoc(sender, receiver),
        )
    }

    @Test
    fun `session collection path is exact`() {
        assertEquals(
            "audioSessions/$sender/requests",
            FirestorePaths.sessionCollection(sender),
        )
    }

    @Test
    fun `signals collection path is exact`() {
        assertEquals(
            "audioSessions/$sender/requests/$receiver/signals",
            FirestorePaths.signalsCollection(sender, receiver),
        )
    }

    @Test
    fun `signal doc path is exact`() {
        assertEquals(
            "audioSessions/$sender/requests/$receiver/signals/sig123",
            FirestorePaths.signalDoc(sender, receiver, "sig123"),
        )
    }

    @Test
    fun `paths never contain a 5-digit code or invented segment`() {
        val docPaths = listOf(
            FirestorePaths.pairingDoc(sender, receiver),
            FirestorePaths.sessionDoc(sender, receiver),
            FirestorePaths.signalDoc(sender, receiver, "sig123"),
        )
        docPaths.forEach { path ->
            assertTrue(path.split("/").size % 2 == 0) // doc paths have even segments
            assertTrue(path.contains(sender))
            assertTrue(path.contains(receiver))
        }
        val collectionPaths = listOf(
            FirestorePaths.pairingCollection(sender),
            FirestorePaths.sessionCollection(sender),
            FirestorePaths.signalsCollection(sender, receiver),
        )
        collectionPaths.forEach { path ->
            assertTrue(path.split("/").size % 2 == 1) // collection paths have odd segments
            assertTrue(path.contains(sender))
        }
    }

    @Test
    fun `signal types are exactly offer answer ice`() {
        assertEquals("offer", SignalType.OFFER.value)
        assertEquals("answer", SignalType.ANSWER.value)
        assertEquals("ice", SignalType.ICE.value)
        assertEquals(null, SignalType.fromValue("video"))
        assertEquals(null, SignalType.fromValue("audio"))
    }
}
