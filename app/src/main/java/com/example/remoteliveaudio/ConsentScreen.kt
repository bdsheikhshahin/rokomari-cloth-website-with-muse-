package com.example.remoteliveaudio

import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.Button
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp

/**
 * Consent screen (SPEC sections 4-5, ch. 14, 16 — hard rules).
 *
 * Shown on Phone A AFTER it approves a session and BEFORE any mic capture
 * starts. The user must see: consent, mic-active indicator, local Stop,
 * clear Privacy Policy note, data-retention note. The runtime mic permission
 * is requested only after the user taps "I consent" here — never silently
 * at launch.
 */
@Composable
fun ConsentScreen(
    requesterUidShort: String,
    onConsent: () -> Unit,
    onCancel: () -> Unit,
) {
    Column(
        modifier = Modifier
            .fillMaxSize()
            .verticalScroll(rememberScrollState())
            .padding(20.dp),
    ) {
        Text(
            text = "Before live audio starts",
            fontSize = 22.sp,
            fontWeight = FontWeight.Bold,
        )
        Spacer(modifier = Modifier.height(12.dp))
        Text(
            text = "Phone B ($requesterUidShort) asked to listen live. " +
                "If you continue, this phone's microphone will stream audio " +
                "to Phone B until either phone stops the session.",
            fontSize = 16.sp,
        )
        Spacer(modifier = Modifier.height(16.dp))
        Text(text = "Please confirm you understand:", fontWeight = FontWeight.Bold)
        Spacer(modifier = Modifier.height(8.dp))
        Text(text = "• Your microphone will be ON. Android shows a mic indicator while it is active — it is never hidden.")
        Spacer(modifier = Modifier.height(6.dp))
        Text(text = "• A persistent notification (\"🔴 Live audio — tap to stop\") stays visible the whole time, with a Stop action.")
        Spacer(modifier = Modifier.height(6.dp))
        Text(text = "• You can stop instantly from this phone (Emergency Stop) or from Phone B. Stopping ends the stream on both phones at once.")
        Spacer(modifier = Modifier.height(6.dp))
        Text(text = "• Audio is streamed live only. This app does not record or store audio on this phone or on any server.")
        Spacer(modifier = Modifier.height(6.dp))
        Text(text = "• Only the paired phone can listen. Pairing does not give lifetime permission — every new session needs your fresh approval here.")
        Spacer(modifier = Modifier.height(16.dp))
        Text(
            text = "Privacy Policy: see PRIVACY.md in the project. No audio is recorded, " +
                "no location is collected, and Firestore stores only pairing/session " +
                "control messages (UIDs, statuses, SDP/ICE signalling).",
            fontSize = 14.sp,
        )
        Spacer(modifier = Modifier.height(24.dp))
        Button(
            onClick = onConsent,
            modifier = Modifier.fillMaxWidth(),
        ) {
            Text("I consent — start live audio")
        }
        Spacer(modifier = Modifier.height(12.dp))
        OutlinedButton(
            onClick = onCancel,
            modifier = Modifier.fillMaxWidth(),
        ) {
            Text("Not now")
        }
    }
}
