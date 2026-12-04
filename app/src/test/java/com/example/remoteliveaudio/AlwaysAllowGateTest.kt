package com.example.remoteliveaudio

import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Test

class AlwaysAllowGateTest {
    private fun pairing(status: String, allowed: Boolean) = PairingRequest(
        senderUid = "senderUid123456789012345678",
        receiverUid = "receiverUid1234567890123456",
        status = status,
        alwaysAllow = allowed,
    )

    @Test fun acceptedPairWithAlwaysAllowCanSkipInAppConsent() {
        assertTrue(AlwaysAllowGate.canStartWithoutConsent(pairing(PairingStatus.ACCEPTED.value, true)))
    }
    @Test fun permissionOffCannotSkipConsent() {
        assertFalse(AlwaysAllowGate.canStartWithoutConsent(pairing(PairingStatus.ACCEPTED.value, false)))
    }
    @Test fun pendingPairCannotUseAlwaysAllow() {
        assertFalse(AlwaysAllowGate.canStartWithoutConsent(pairing(PairingStatus.PENDING.value, true)))
    }
    @Test fun missingPairCannotUseAlwaysAllow() {
        assertFalse(AlwaysAllowGate.canStartWithoutConsent(null))
    }
    @Test fun legacyPairDefaultsAlwaysAllowOff() {
        assertFalse(AlwaysAllowGate.canStartWithoutConsent(PairingRequest(status = PairingStatus.ACCEPTED.value)))
    }
}
