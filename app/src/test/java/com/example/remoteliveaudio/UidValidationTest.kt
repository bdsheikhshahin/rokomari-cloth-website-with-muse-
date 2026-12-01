package com.example.remoteliveaudio

import org.junit.Assert.assertFalse
import org.junit.Assert.assertNotNull
import org.junit.Assert.assertNull
import org.junit.Assert.assertTrue
import org.junit.Test

/**
 * UID validation tests (SPEC section 3).
 * Pairing uses the FULL Firebase UID. NEVER a self-made 5-digit code.
 */
class UidValidationTest {

    // A realistic Firebase UID: 28 alphanumeric characters.
    private val realUid = "aB3dEf6hIjKlMnOpQrStUvWxYz12"

    @Test
    fun `full 28-char UID is valid`() {
        assertTrue(UidValidation.isValidUid(realUid))
        assertNull(UidValidation.errorMessage(realUid))
    }

    @Test
    fun `UID with surrounding whitespace is trimmed and valid`() {
        assertTrue(UidValidation.isValidUid("  $realUid\n"))
        assertNull(UidValidation.errorMessage("  $realUid\n"))
    }

    @Test
    fun `5-digit code is rejected`() {
        assertFalse(UidValidation.isValidUid("12345"))
        assertNotNull(UidValidation.errorMessage("12345"))
        assertTrue(UidValidation.errorMessage("12345")!!.contains("5-digit"))
    }

    @Test
    fun `short codes of any length under 20 are rejected`() {
        listOf("1", "12", "123456", "987654321", "abcdefghij").forEach { code ->
            assertFalse("'$code' must be rejected", UidValidation.isValidUid(code))
            assertNotNull(UidValidation.errorMessage(code))
        }
    }

    @Test
    fun `empty input is rejected`() {
        assertFalse(UidValidation.isValidUid(""))
        assertFalse(UidValidation.isValidUid("   "))
        assertNotNull(UidValidation.errorMessage(""))
    }

    @Test
    fun `UID with illegal characters is rejected`() {
        assertFalse(UidValidation.isValidUid("$realUid!"))
        assertFalse(UidValidation.isValidUid("uid with spaces inside it 123"))
        assertFalse(UidValidation.isValidUid("abc-def-ghi-jkl-mno-pqr"))
    }

    @Test
    fun `error message tells the user to copy the full UID`() {
        val message = UidValidation.errorMessage("12345")!!
        assertTrue(message.contains("FULL Firebase UID"))
    }
}
