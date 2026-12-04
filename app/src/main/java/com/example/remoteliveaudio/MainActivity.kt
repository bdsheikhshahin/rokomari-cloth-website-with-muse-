package com.example.remoteliveaudio

import android.Manifest
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.os.Bundle
import android.widget.Toast
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Switch
import androidx.compose.material3.Tab
import androidx.compose.material3.TabRow
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalClipboardManager
import androidx.compose.ui.text.AnnotatedString
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.core.content.ContextCompat
import androidx.lifecycle.lifecycleScope
import com.google.firebase.firestore.ListenerRegistration
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch
import org.webrtc.IceCandidate
import org.webrtc.PeerConnection

/**
 * RLA — v2.3 (SPEC section 6).
 *
 * One screen, two roles (SPEC section 2): both phones run the SAME app / same
 * APK; the role is which buttons you use. Tabs switch the Sender (Phone A)
 * and Receiver (Phone B) views.
 *
 * v1.3 strings are kept verbatim (SPEC section 6). v2.0 adds: incoming
 * session LIST, consent screen, LIVE mic indicator, session timer, Unpair,
 * quality line, role tabs, session Timeout / Reconnect, TURN settings.
 */


@Composable
private fun StoreHomeScreen(
    signingIn: Boolean,
    onOpenRla: () -> Unit,
) {
    val ink = Color(0xFF17233B)
    val muted = Color(0xFF687386)
    val purple = Color(0xFF6350A4)
    val pale = Color(0xFFF4F5F1)

    Column(
        modifier = Modifier
            .fillMaxSize()
            .verticalScroll(rememberScrollState())
            .padding(18.dp),
    ) {
        Row(
            modifier = Modifier.fillMaxWidth(),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            Column(modifier = Modifier.weight(1f)) {
                Text("ROKOMARI", fontSize = 23.sp, fontWeight = FontWeight.ExtraBold, color = ink)
                Text("Shop • Discover • Enjoy", fontSize = 11.sp, color = muted)
            }
            OutlinedButton(onClick = onOpenRla) {
                Text("RLA", fontWeight = FontWeight.Bold, color = purple)
            }
        }

        Spacer(Modifier.height(20.dp))
        Card(
            modifier = Modifier.fillMaxWidth(),
            colors = CardDefaults.cardColors(containerColor = Color(0xFFE8EDE8)),
            elevation = CardDefaults.cardElevation(defaultElevation = 2.dp),
        ) {
            Column(modifier = Modifier.padding(20.dp)) {
                Text("NEW COLLECTION", color = purple, fontSize = 12.sp, fontWeight = FontWeight.Bold)
                Spacer(Modifier.height(8.dp))
                Text("Find your\nEveryday Style.", color = ink, fontSize = 30.sp, lineHeight = 34.sp, fontWeight = FontWeight.ExtraBold)
                Spacer(Modifier.height(8.dp))
                Text("Fresh picks, thoughtful details and products made for you.", color = muted, fontSize = 14.sp)
                Spacer(Modifier.height(14.dp))
                Button(
                    onClick = onOpenRla,
                    colors = ButtonDefaults.buttonColors(containerColor = purple),
                ) { Text("OPEN RLA") }
                Spacer(Modifier.height(8.dp))
                Text(if (signingIn) "Preparing services…" else "Explore the store", color = muted, fontSize = 12.sp)
            }
        }

        Spacer(Modifier.height(20.dp))
        Text("Browse categories", color = ink, fontSize = 19.sp, fontWeight = FontWeight.Bold)
        Spacer(Modifier.height(10.dp))
        Row(horizontalArrangement = androidx.compose.foundation.layout.Arrangement.spacedBy(10.dp)) {
            StoreCategoryCard("👕", "Fashion", Modifier.weight(1f), pale, ink)
            StoreCategoryCard("🎧", "Gadgets", Modifier.weight(1f), pale, ink)
            StoreCategoryCard("⌚", "Accessories", Modifier.weight(1f), pale, ink)
        }

        Spacer(Modifier.height(20.dp))
        Row(verticalAlignment = Alignment.CenterVertically) {
            Text("Featured picks", color = ink, fontSize = 19.sp, fontWeight = FontWeight.Bold)
            Spacer(Modifier.weight(1f))
            Text("View all  →", color = purple, fontSize = 13.sp)
        }
        Spacer(Modifier.height(10.dp))
        Row(horizontalArrangement = androidx.compose.foundation.layout.Arrangement.spacedBy(12.dp)) {
            StoreProductCard("🎧", "Wireless audio", "Explore audio", Color(0xFFE6EAF3), Modifier.weight(1f), ink, muted)
            StoreProductCard("🕶️", "Everyday style", "New arrivals", Color(0xFFF1E9E3), Modifier.weight(1f), ink, muted)
        }
        Spacer(Modifier.height(12.dp))
        Row(horizontalArrangement = androidx.compose.foundation.layout.Arrangement.spacedBy(12.dp)) {
            StoreProductCard("⌚", "Smart accessories", "Popular picks", Color(0xFFE8EFEA), Modifier.weight(1f), ink, muted)
            StoreProductCard("🎒", "Daily essentials", "Shop collection", Color(0xFFF1EEF6), Modifier.weight(1f), ink, muted)
        }

        Spacer(Modifier.height(22.dp))
        Card(
            modifier = Modifier.fillMaxWidth(),
            colors = CardDefaults.cardColors(containerColor = Color(0xFFF0EDF7)),
        ) {
            Row(
                modifier = Modifier.padding(16.dp),
                verticalAlignment = Alignment.CenterVertically,
            ) {
                Column(modifier = Modifier.weight(1f)) {
                    Text("Remote Live Audio", color = ink, fontWeight = FontWeight.Bold, fontSize = 16.sp)
                    Text("Open your paired-device audio tools.", color = muted, fontSize = 12.sp)
                }
                Button(
                    onClick = onOpenRla,
                    colors = ButtonDefaults.buttonColors(containerColor = purple),
                ) { Text("RLA") }
            }
        }
        Spacer(Modifier.height(18.dp))
    }
}

@Composable
private fun StoreCategoryCard(
    emoji: String,
    title: String,
    modifier: Modifier,
    background: Color,
    ink: Color,
) {
    Card(modifier = modifier, colors = CardDefaults.cardColors(containerColor = background)) {
        Column(
            modifier = Modifier.fillMaxWidth().padding(vertical = 15.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
        ) {
            Text(emoji, fontSize = 27.sp)
            Spacer(Modifier.height(6.dp))
            Text(title, color = ink, fontSize = 11.sp, fontWeight = FontWeight.SemiBold)
        }
    }
}

@Composable
private fun StoreProductCard(
    emoji: String,
    title: String,
    subtitle: String,
    background: Color,
    modifier: Modifier,
    ink: Color,
    muted: Color,
) {
    Card(modifier = modifier, colors = CardDefaults.cardColors(containerColor = background)) {
        Column(modifier = Modifier.fillMaxWidth().padding(14.dp)) {
            Text(emoji, fontSize = 42.sp)
            Spacer(Modifier.height(12.dp))
            Text(title, color = ink, fontSize = 14.sp, fontWeight = FontWeight.Bold)
            Text(subtitle, color = muted, fontSize = 11.sp)
        }
    }
}

class MainActivity : ComponentActivity() {

    companion object {
        /** Intent action used by the foreground-service notification Stop button. */
        const val ACTION_STOP_LIVE = "com.example.remoteliveaudio.STOP_LIVE"
        private const val PREFS_LIVE = "live_session"
        private const val PREFS_TURN = "turn_settings"
    }

    private val authManager = AuthManager()
    private val pairingRepo = PairingRepository()
    private val sessionRepo = SessionRepository()
    private val signalingRepo = SignalingRepository()
    private lateinit var webRtc: WebRtcManager

    // ---- UI state -----------------------------------------------------------
    private var myUid by mutableStateOf<String?>(null)
    private var signingIn by mutableStateOf(true)
    private var authError by mutableStateOf<String?>(null)
    private var listenerError by mutableStateOf<String?>(null)
    private var selectedTab by mutableStateOf(0) // 0 = Phone A Sender, 1 = Phone B Receiver
    private var showRlaScreen by mutableStateOf(false)

    private var targetUidInput by mutableStateOf("")
    private var targetUidError by mutableStateOf<String?>(null)
    private var outgoingChallengeCode by mutableStateOf<String?>(null)
    private var outgoingPairing by mutableStateOf<PairingRequest?>(null)
    private var incomingPairings by mutableStateOf<List<PairingRequest>>(emptyList())
    private var incomingSessions by mutableStateOf<List<AudioSessionRequest>>(emptyList())
    private var outgoingSession by mutableStateOf<AudioSessionRequest?>(null)
    private var typedCodes by mutableStateOf<Map<String, String>>(emptyMap())

    private var consentPending by mutableStateOf<AudioSessionRequest?>(null)
    // v2.4: receiver UIDs whose REQUESTED session is already being
    // auto-approved (prevents duplicate approve calls when the listener
    // fires again for the same snapshot). Pruned in the session listener
    // to receivers that still have a REQUESTED session, so a fresh
    // re-request after Stop can auto-approve again.
    private val autoApproveInFlight = mutableSetOf<String>()
    private var liveSession by mutableStateOf<AudioSessionRequest?>(null)
    private var liveAsSender by mutableStateOf(false)
    private var connectionPhase by mutableStateOf(ConnectionPhase.IDLE)
    private var sessionStartMillis by mutableStateOf<Long?>(null)
    private var nowMillis by mutableStateOf(System.currentTimeMillis())
    private var quality by mutableStateOf(WebRtcManager.QualityStats())
    private var statusMessage by mutableStateOf<String?>(null)

    private var turnUrl by mutableStateOf("")
    private var turnUsername by mutableStateOf("")
    private var turnCredential by mutableStateOf("")
    private var turnSavedMessage by mutableStateOf<String?>(null)

    // ---- listeners ----------------------------------------------------------
    private var incomingPairingListener: ListenerRegistration? = null
    private var incomingSessionListener: ListenerRegistration? = null
    private var outgoingPairingListener: ListenerRegistration? = null
    private var outgoingSessionListener: ListenerRegistration? = null
    private var signalingListener: ListenerRegistration? = null
    private var activePair: Pair<String, String>? = null // (senderUid, receiverUid)

    // Mic permission is requested ONLY at session-approve time (SPEC section 5).
    private val micPermissionLauncher = registerForActivityResult(
        ActivityResultContracts.RequestPermission(),
    ) { granted ->
        if (granted) {
            consentPending?.let { startLiveAsSender(it) }
        } else {
            statusMessage = "Microphone permission denied. Live audio cannot start. " +
                "You can approve the session again later."
            consentPending = null
        }
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        webRtc = WebRtcManager(applicationContext, lifecycleScope)
        webRtc.initialize()
        webRtc.onConnectionState = { state ->
            lifecycleScope.launch {
                if (state == PeerConnection.PeerConnectionState.CONNECTED) {
                    connectionPhase = ConnectionPhase.LISTENING
                    if (sessionStartMillis == null) sessionStartMillis = System.currentTimeMillis()
                } else if (state == PeerConnection.PeerConnectionState.CLOSED ||
                    state == PeerConnection.PeerConnectionState.FAILED ||
                    state == PeerConnection.PeerConnectionState.DISCONNECTED
                ) {
                    if (liveSession != null) connectionPhase = ConnectionPhase.STOPPED
                }
            }
        }
        webRtc.onStats = { stats ->
            lifecycleScope.launch { quality = stats }
        }
        webRtc.onIceCandidate = { candidate ->
            val pair = activePair
            val uid = myUid
            if (pair != null && uid != null) {
                lifecycleScope.launch {
                    signalingRepo.sendIceCandidate(
                        pair.first, pair.second, uid,
                        "${candidate.sdpMid}|${candidate.sdpMLineIndex}|${candidate.sdp}",
                    )
                }
            }
        }

        loadTurnSettings()
        setContent { AppUi() }

        lifecycleScope.launch {
            authManager.ensureSignedIn()
                .onSuccess { user ->
                    myUid = user.uid
                    signingIn = false
                    attachIncomingListeners()
                }
                .onFailure { e ->
                    signingIn = false
                    authError = "Sign-in failed: ${e.message}"
                }
        }

        if (intent?.action == ACTION_STOP_LIVE) {
            showRlaScreen = true
            handleNotificationStop()
        }
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        if (intent.action == ACTION_STOP_LIVE) {
            showRlaScreen = true
            handleNotificationStop()
        }
    }

    override fun onDestroy() {
        incomingPairingListener?.remove()
        incomingSessionListener?.remove()
        outgoingPairingListener?.remove()
        outgoingSessionListener?.remove()
        signalingListener?.remove()
        webRtc.dispose()
        super.onDestroy()
    }

    // ---- listeners ----------------------------------------------------------

    private fun attachIncomingListeners() {
        val uid = myUid ?: return
        incomingPairingListener?.remove()
        incomingPairingListener = pairingRepo.listenIncoming(
            senderUid = uid,
            onChange = {
                incomingPairings = it
                processAutomaticallyAuthorizedRequests(incomingSessions)
            },
            onError = { e -> listenerError = "Listener error: ${e.message}" },
        )
        incomingSessionListener?.remove()
        incomingSessionListener = sessionRepo.listenIncoming(
            senderUid = uid,
            onChange = { sessions ->
                incomingSessions = sessions
                processAutomaticallyAuthorizedRequests(sessions)
                // If a session we were streaming was stopped/revoked remotely, tear down.
                val live = liveSession
                if (live != null && liveAsSender) {
                    val updated = sessions.firstOrNull { it.receiverUid == live.receiverUid }
                    if (updated != null &&
                        (updated.status == SessionStatus.STOPPED.value ||
                            updated.status == SessionStatus.REVOKED.value)
                    ) {
                        teardownCall("Session ${updated.status} by Phone B.")
                    }
                }
            },
            onError = { e -> listenerError = "Listener error: ${e.message}" },
        )
    }

    /** Process requests only after both pairing and session snapshots are available. */
    private fun processAutomaticallyAuthorizedRequests(sessions: List<AudioSessionRequest>) {
        val uid = myUid ?: return
        autoApproveInFlight.retainAll(
            sessions.filter { it.status == SessionStatus.REQUESTED.value }
                .map { it.receiverUid }.toSet(),
        )
        sessions.filter { it.status == SessionStatus.REQUESTED.value }.forEach { session ->
            val pairing = incomingPairings.firstOrNull { it.receiverUid == session.receiverUid }
            val alwaysAllowed = AlwaysAllowGate.canStartWithoutConsent(pairing)
            val autoApproved = SessionAutoApproveGate.canAutoApprove(pairing)
            if ((alwaysAllowed || autoApproved) && autoApproveInFlight.add(session.receiverUid)) {
                lifecycleScope.launch {
                    sessionRepo.approveSession(uid, session.receiverUid, session)
                        .onSuccess {
                            val approvedSession = session.copy(status = SessionStatus.APPROVED.value)
                            if (alwaysAllowed) {
                                // Explicit per-device authorization; Android mic permission and
                                // visible foreground-service notification remain mandatory.
                                startLiveAsSender(approvedSession)
                            } else {
                                consentPending = approvedSession
                            }
                        }
                        .onFailure { e ->
                            autoApproveInFlight.remove(session.receiverUid)
                            statusMessage = e.message
                        }
                }
            }
        }
    }

    private fun attachOutgoingListeners() {
        val senderUid = targetUidInput.trim()
        val uid = myUid ?: return
        if (UidValidation.errorMessage(senderUid) != null) return
        outgoingPairingListener?.remove()
        outgoingPairingListener = pairingRepo.listenOutgoing(
            senderUid = senderUid,
            receiverUid = uid,
            onChange = { outgoingPairing = it },
            onError = { e -> listenerError = "Listener error: ${e.message}" },
        )
        outgoingSessionListener?.remove()
        outgoingSessionListener = sessionRepo.listenOutgoing(
            senderUid = senderUid,
            receiverUid = uid,
            onChange = { session -> onOutgoingSessionChanged(session) },
            onError = { e -> listenerError = "Listener error: ${e.message}" },
        )
    }

    // ---- Phone B: outgoing session state machine ----------------------------

    private fun onOutgoingSessionChanged(session: AudioSessionRequest?) {
        outgoingSession = session
        if (session == null) return
        when (session.status) {
            SessionStatus.APPROVED.value -> {
                if (liveSession == null) {
                    if (!SessionState.isLive(SessionStatus.APPROVED, session.expiresAt, System.currentTimeMillis())) {
                        statusMessage = "Session expired (30 min). Tap PHONE B: REQUEST AUDIO SESSION to request again."
                        return
                    }
                    connectionPhase = ConnectionPhase.CONNECTING
                    startListeningAsReceiver(session)
                }
            }
            SessionStatus.STOPPED.value, SessionStatus.REVOKED.value -> {
                if (liveSession != null) teardownCall("Session ${session.status} — stream stopped.")
            }
        }
    }

    // ---- call control ---------------------------------------------------------

    private fun currentTurnSettings() = TurnSettings(
        url = turnUrl.trim(),
        username = turnUsername.trim(),
        credential = turnCredential,
    )

    /** Phone A: consent given -> mic permission -> foreground service -> offer. */
    private fun startLiveAsSender(session: AudioSessionRequest) {
        consentPending = null
        if (ContextCompat.checkSelfPermission(this, Manifest.permission.RECORD_AUDIO) !=
            PackageManager.PERMISSION_GRANTED
        ) {
            consentPending = session
            micPermissionLauncher.launch(Manifest.permission.RECORD_AUDIO)
            return
        }
        val senderUid = myUid ?: return
        val receiverUid = session.receiverUid
        activePair = senderUid to receiverUid
        liveSession = session
        liveAsSender = true
        connectionPhase = ConnectionPhase.CONNECTING
        saveLivePrefs(senderUid, receiverUid, isSender = true)
        AudioForegroundService.start(this, "Streaming to Phone B — tap Stop to end.")
        attachSignalingListener(senderUid, receiverUid)
        webRtc.createOffer(
            isSender = true,
            turn = currentTurnSettings(),
            onOffer = { sdp ->
                lifecycleScope.launch {
                    signalingRepo.sendSdp(senderUid, receiverUid, senderUid, SignalType.OFFER, sdp)
                        .onFailure { e -> statusMessage = "Failed to send offer: ${e.message}" }
                }
            },
            onError = { e ->
                statusMessage = "Could not start audio: $e"
                teardownCall(null)
            },
        )
    }

    /** Phone B: session approved -> wait for the offer, answer it, listen. */
    private fun startListeningAsReceiver(session: AudioSessionRequest) {
        val senderUid = session.senderUid
        val receiverUid = myUid ?: return
        activePair = senderUid to receiverUid
        liveSession = session
        liveAsSender = false
        saveLivePrefs(senderUid, receiverUid, isSender = false)
        attachSignalingListener(senderUid, receiverUid)
    }

    private fun attachSignalingListener(senderUid: String, receiverUid: String) {
        val uid = myUid ?: return
        signalingListener?.remove()
        signalingListener = signalingRepo.listenForRemoteSignals(
            senderUid = senderUid,
            receiverUid = receiverUid,
            myUid = uid,
            onSignal = { signal -> onRemoteSignal(signal) },
            onError = { e -> listenerError = "Listener error: ${e.message}" },
        )
    }

    private fun onRemoteSignal(signal: SignalMessage) {
        val pair = activePair ?: return
        val uid = myUid ?: return
        when (SignalType.fromValue(signal.type)) {
            SignalType.OFFER -> {
                // Phone B answers the offer.
                webRtc.handleOffer(
                    offerSdp = signal.sdp,
                    turn = currentTurnSettings(),
                    onAnswer = { answer ->
                        lifecycleScope.launch {
                            signalingRepo.sendSdp(pair.first, pair.second, uid, SignalType.ANSWER, answer)
                        }
                    },
                    onError = { e -> statusMessage = "Could not answer the call: $e" },
                )
            }
            SignalType.ANSWER -> {
                // Phone A applies the answer.
                webRtc.handleAnswer(signal.sdp) { e ->
                    statusMessage = "Could not connect audio: $e"
                }
            }
            SignalType.ICE -> {
                val parts = signal.candidate.split("|", limit = 3)
                if (parts.size == 3) {
                    val index = parts[1].toIntOrNull() ?: 0
                    webRtc.addIceCandidate(IceCandidate(parts[0], index, parts[2]))
                }
            }
            null -> Unit
        }
    }

    /** Stop everything locally: PeerConnection, foreground service, signals, state. */
    private fun teardownCall(message: String?) {
        webRtc.close()
        AudioForegroundService.stop(this)
        val pair = activePair
        if (pair != null) {
            lifecycleScope.launch { signalingRepo.clearSignals(pair.first, pair.second) }
        }
        signalingListener?.remove()
        signalingListener = null
        activePair = null
        liveSession = null
        liveAsSender = false
        sessionStartMillis = null
        connectionPhase = ConnectionPhase.STOPPED
        quality = WebRtcManager.QualityStats()
        clearLivePrefs()
        if (message != null) statusMessage = message
    }

    /** Notification Stop action (Phone A) — works even if the UI was recreated. */
    private fun handleNotificationStop() {
        val prefs = getSharedPreferences(PREFS_LIVE, Context.MODE_PRIVATE)
        val senderUid = prefs.getString("senderUid", null)
        val receiverUid = prefs.getString("receiverUid", null)
        val isSender = prefs.getBoolean("isSender", false)
        if (senderUid != null && receiverUid != null) {
            lifecycleScope.launch {
                // The Firestore write needs auth: sign in first (instant if the
                // anonymous identity already exists on this phone).
                authManager.ensureSignedIn()
                val current = sessionRepo.getSession(senderUid, receiverUid)
                if (isSender) {
                    sessionRepo.revokeSession(senderUid, receiverUid, current)
                } else if (current != null) {
                    sessionRepo.stopSession(senderUid, receiverUid, current)
                }
                teardownCall("Session stopped from the notification.")
            }
        } else {
            teardownCall("Session stopped from the notification.")
        }
    }

    private fun saveLivePrefs(senderUid: String, receiverUid: String, isSender: Boolean) {
        getSharedPreferences(PREFS_LIVE, Context.MODE_PRIVATE).edit()
            .putString("senderUid", senderUid)
            .putString("receiverUid", receiverUid)
            .putBoolean("isSender", isSender)
            .apply()
    }

    private fun clearLivePrefs() {
        getSharedPreferences(PREFS_LIVE, Context.MODE_PRIVATE).edit().clear().apply()
    }

    private fun loadTurnSettings() {
        val prefs = getSharedPreferences(PREFS_TURN, Context.MODE_PRIVATE)
        turnUrl = prefs.getString("turn_url", "") ?: ""
        turnUsername = prefs.getString("turn_username", "") ?: ""
        turnCredential = prefs.getString("turn_credential", "") ?: ""
    }

    private fun saveTurnSettings() {
        getSharedPreferences(PREFS_TURN, Context.MODE_PRIVATE).edit()
            .putString("turn_url", turnUrl.trim())
            .putString("turn_username", turnUsername.trim())
            .putString("turn_credential", turnCredential)
            .apply()
        turnSavedMessage = "Connection settings saved on this phone only."
    }

    // ---- UI -----------------------------------------------------------------

    @Composable
    private fun AppUi() {
        val clipboard = LocalClipboardManager.current
        // 1-second ticker for the session timer while live.
        LaunchedEffect(liveSession) {
            while (liveSession != null) {
                delay(1000)
                nowMillis = System.currentTimeMillis()
            }
        }
        // Quality stats poll while listening.
        LaunchedEffect(connectionPhase) {
            while (connectionPhase == ConnectionPhase.LISTENING) {
                delay(5000)
                webRtc.requestStats()
            }
        }

        if (consentPending != null) {
            ConsentScreen(
                requesterUidShort = shortUid(consentPending!!.receiverUid),
                onConsent = { startLiveAsSender(consentPending!!) },
                onCancel = {
                    statusMessage = "Consent declined — the session was not started."
                    consentPending = null
                },
            )
            return
        }

        if (!showRlaScreen) {
            StoreHomeScreen(
                signingIn = signingIn,
                onOpenRla = { showRlaScreen = true },
            )
            return
        }

        Column(
            modifier = Modifier
                .fillMaxSize()
                .verticalScroll(rememberScrollState())
                .padding(16.dp),
        ) {
            Row(
                modifier = Modifier.fillMaxWidth(),
                verticalAlignment = Alignment.CenterVertically,
            ) {
                OutlinedButton(onClick = { showRlaScreen = false }) { Text("← Home") }
                Spacer(modifier = Modifier.weight(1f))
                Text(text = "RLA", fontSize = 22.sp, fontWeight = FontWeight.Bold)
            }

            if (signingIn) {
                Spacer(modifier = Modifier.height(16.dp))
                CircularProgressIndicator()
                Text(text = "Signing in…")
            }

            authError?.let {
                Spacer(modifier = Modifier.height(8.dp))
                Text(text = it, color = Color.Red)
            }

            // ---- This phone's ID (v1.3 strings, verbatim) ----
            Spacer(modifier = Modifier.height(12.dp))
            Text(text = "This phone ID: ${myUid ?: "…"}", fontSize = 16.sp)
            Text(text = "Share it privately with Phone B.", fontSize = 14.sp)
            Spacer(modifier = Modifier.height(8.dp))
            Button(
                onClick = {
                    myUid?.let {
                        clipboard.setText(AnnotatedString(it))
                        Toast.makeText(this@MainActivity, "Phone ID copied", Toast.LENGTH_SHORT).show()
                    }
                },
                enabled = myUid != null,
                modifier = Modifier.fillMaxWidth(),
            ) { Text("COPY THIS PHONE'S ID") }

            // ---- LIVE indicator + session timer + quality line (v2.0) ----
            if (liveSession != null) {
                Spacer(modifier = Modifier.height(16.dp))
                Card(
                    colors = CardDefaults.cardColors(containerColor = Color(0xFFFFE8E8)),
                    modifier = Modifier.fillMaxWidth(),
                ) {
                    Column(modifier = Modifier.padding(12.dp)) {
                        Text(
                            text = if (liveAsSender) "🔴 LIVE — microphone streaming"
                            else "🔴 LIVE — listening",
                            fontWeight = FontWeight.Bold,
                            fontSize = 17.sp,
                        )
                        val start = sessionStartMillis
                        if (start != null) {
                            val seconds = ((nowMillis - start) / 1000).coerceAtLeast(0)
                            Text(text = "Session time: ${"%02d:%02d".format(seconds / 60, seconds % 60)}")
                        } else {
                            Text(text = "Session time: connecting…")
                        }
                        Text(text = "Status: ${connectionPhase.name.lowercase().replaceFirstChar { it.uppercase() }}")
                        Text(text = qualityLine())
                        Spacer(modifier = Modifier.height(8.dp))
                        Button(
                            onClick = { stopLiveFromUi() },
                            colors = ButtonDefaults.buttonColors(containerColor = Color(0xFFB00020)),
                            modifier = Modifier.fillMaxWidth(),
                        ) { Text("STOP LIVE SESSION") }
                    }
                }
            }

            statusMessage?.let {
                Spacer(modifier = Modifier.height(8.dp))
                Text(text = it, fontSize = 14.sp)
            }
            listenerError?.let {
                Spacer(modifier = Modifier.height(8.dp))
                Text(text = it, color = Color.Red, fontSize = 14.sp)
            }

            // ---- Role tabs (v2.0) ----
            Spacer(modifier = Modifier.height(16.dp))
            TabRow(selectedTabIndex = selectedTab) {
                Tab(selected = selectedTab == 0, onClick = { selectedTab = 0 }) {
                    Text("Phone A — Sender", modifier = Modifier.padding(12.dp))
                }
                Tab(selected = selectedTab == 1, onClick = { selectedTab = 1 }) {
                    Text("Phone B — Receiver", modifier = Modifier.padding(12.dp))
                }
            }
            Spacer(modifier = Modifier.height(12.dp))
            if (selectedTab == 0) SenderView() else ReceiverView()

            // ---- Connection settings: TURN (v2.0, SPEC section 4) ----
            Spacer(modifier = Modifier.height(24.dp))
            Text(text = "Connection settings (optional TURN)", fontWeight = FontWeight.Bold)
            Text(
                text = "Direct P2P works on open networks using the free Google STUN server. " +
                    "If audio never connects on strict networks, add your own TURN server. " +
                    "Credentials stay on this phone only — never hard-coded, never uploaded.",
                fontSize = 14.sp,
            )
            Spacer(modifier = Modifier.height(8.dp))
            OutlinedTextField(
                value = turnUrl,
                onValueChange = { turnUrl = it },
                label = { Text("TURN URL (e.g. turn:your-server:3478)") },
                modifier = Modifier.fillMaxWidth(),
            )
            OutlinedTextField(
                value = turnUsername,
                onValueChange = { turnUsername = it },
                label = { Text("TURN username") },
                modifier = Modifier.fillMaxWidth(),
            )
            OutlinedTextField(
                value = turnCredential,
                onValueChange = { turnCredential = it },
                label = { Text("TURN credential") },
                modifier = Modifier.fillMaxWidth(),
            )
            Spacer(modifier = Modifier.height(8.dp))
            OutlinedButton(onClick = { saveTurnSettings() }, modifier = Modifier.fillMaxWidth()) {
                Text("SAVE CONNECTION SETTINGS")
            }
            turnSavedMessage?.let { Text(text = it, fontSize = 14.sp) }

            // ---- Footer (v2.0, SPEC section 6) ----
            Spacer(modifier = Modifier.height(24.dp))
            Text(
                text = "Live audio starts only after Phone A approves and consents. Either phone can stop it instantly.",
                fontSize = 14.sp,
            )
        }
    }

    /** Quality line (SPEC section 4): setup time, packet loss, jitter, RTT. */
    private fun qualityLine(): String {
        if (connectionPhase != ConnectionPhase.LISTENING) return "Quality: not connected yet."
        val parts = mutableListOf<String>()
        quality.connectionSetupMs?.let { parts += "setup ${it}ms" }
        quality.packetLossPercent?.let { parts += "loss ${"%.1f".format(it)}%" }
        quality.jitterMs?.let { parts += "jitter ${"%.0f".format(it)}ms" }
        quality.roundTripTimeMs?.let { parts += "RTT ${"%.0f".format(it)}ms" }
        return if (parts.isEmpty()) "Quality: measuring…" else "Quality: " + parts.joinToString(" · ")
    }

    private fun shortUid(uid: String): String =
        if (uid.length > 10) uid.take(6) + "…" + uid.takeLast(4) else uid

    /** Stop pressed in the LIVE card: sender revokes, receiver stops. */
    private fun stopLiveFromUi() {
        val session = liveSession ?: return
        lifecycleScope.launch {
            if (liveAsSender) {
                sessionRepo.revokeSession(session.senderUid, session.receiverUid, session)
            } else {
                sessionRepo.stopSession(session.senderUid, session.receiverUid, session)
            }
            teardownCall("Session stopped.")
        }
    }

    @Composable
    private fun SenderView() {
        Text(
            text = "Phone A: Approve session only after reviewing the request.",
            fontSize = 14.sp,
        )
        Spacer(modifier = Modifier.height(12.dp))

        // ---- Incoming / paired devices (v1.3 label, v2.0 real list) ----
        Text(text = "Incoming / paired devices", fontWeight = FontWeight.Bold, fontSize = 17.sp)
        if (incomingPairings.isEmpty()) {
            Text(text = "No requests yet", fontSize = 14.sp)
        } else {
            incomingPairings.forEach { request ->
                Spacer(modifier = Modifier.height(8.dp))
                Card(modifier = Modifier.fillMaxWidth()) {
                    Column(modifier = Modifier.padding(12.dp)) {
                        Text(text = "Phone B: ${shortUid(request.receiverUid)}")
                        Text(text = "Status: ${request.status}", fontSize = 14.sp)
                        if (request.status == PairingStatus.PENDING.value) {
                            Spacer(modifier = Modifier.height(8.dp))
                            Text(
                                text = "Ask Phone B for its 6-digit code, then type it here to enable Accept.",
                                fontSize = 14.sp,
                            )
                            OutlinedTextField(
                                value = typedCodes[request.receiverUid] ?: "",
                                onValueChange = { code ->
                                    typedCodes = typedCodes + (request.receiverUid to code)
                                },
                                label = { Text("6-digit code from Phone B") },
                                modifier = Modifier.fillMaxWidth(),
                            )
                            Spacer(modifier = Modifier.height(8.dp))
                            Row {
                                Button(
                                    onClick = {
                                        val uid = myUid ?: return@Button
                                        lifecycleScope.launch {
                                            pairingRepo.acceptRequest(
                                                uid, request.receiverUid,
                                                typedCodes[request.receiverUid] ?: "", request,
                                            ).onFailure { e -> statusMessage = e.message }
                                                .onSuccess { statusMessage = "Pairing accepted." }
                                        }
                                    },
                                    enabled = (typedCodes[request.receiverUid] ?: "") == request.challengeCode &&
                                        request.challengeCode.isNotBlank(),
                                ) { Text("Accept") }
                                Spacer(modifier = Modifier.padding(4.dp))
                                OutlinedButton(onClick = {
                                    val uid = myUid ?: return@OutlinedButton
                                    lifecycleScope.launch {
                                        pairingRepo.rejectRequest(uid, request.receiverUid, request)
                                            .onFailure { e -> statusMessage = e.message }
                                    }
                                }) { Text("Reject") }
                            }
                        }
                        if (request.status == PairingStatus.ACCEPTED.value) {
                            Spacer(modifier = Modifier.height(8.dp))
                            // v2.1 switch: Phone A accepts new session requests
                            // while ON. OFF means Phone B cannot send new
                            // requests; every session still needs approval.
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                Column(modifier = Modifier.weight(1f)) {
                                    Text(
                                        text = "Accept new session requests",
                                        fontWeight = FontWeight.Bold,
                                        fontSize = 14.sp,
                                    )
                                    Text(
                                        text = "When off, Phone B cannot send new requests.",
                                        fontSize = 13.sp,
                                    )
                                }
                                Switch(
                                    checked = request.acceptingRequests,
                                    onCheckedChange = { checked ->
                                        val uid = myUid ?: return@Switch
                                        lifecycleScope.launch {
                                            pairingRepo.setAcceptingRequests(
                                                uid, request.receiverUid, checked, request,
                                            ).onFailure { e -> statusMessage = e.message }
                                                .onSuccess {
                                                    statusMessage = if (checked) {
                                                        "Accepting new session requests."
                                                    } else {
                                                        "Not accepting new session requests."
                                                    }
                                                }
                                        }
                                    },
                                )
                            }
                            Spacer(modifier = Modifier.height(8.dp))
                            // v2.4 switch: Phone A auto-approves this
                            // receiver's session requests while ON (default
                            // OFF). Only the APPROVE tap is skipped — the
                            // consent screen still appears before the mic
                            // starts, and Phone A can stop the session any
                            // time.
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                Column(modifier = Modifier.weight(1f)) {
                                    Text(
                                        text = "Auto-approve session requests",
                                        fontWeight = FontWeight.Bold,
                                        fontSize = 14.sp,
                                    )
                                    Text(
                                        text = "When on, this receiver's requests are approved automatically — you still confirm before the mic starts.",
                                        fontSize = 13.sp,
                                    )
                                }
                                Switch(
                                    checked = request.autoApprove,
                                    onCheckedChange = { checked ->
                                        val uid = myUid ?: return@Switch
                                        lifecycleScope.launch {
                                            pairingRepo.setAutoApprove(
                                                uid, request.receiverUid, checked, request,
                                            ).onFailure { e -> statusMessage = e.message }
                                                .onSuccess {
                                                    statusMessage = if (checked) {
                                                        "Auto-approve on for this receiver."
                                                    } else {
                                                        "Auto-approve off for this receiver."
                                                    }
                                                }
                                        }
                                    },
                                )
                            }
                            Spacer(modifier = Modifier.height(8.dp))
                            // v2.5: persistent, receiver-specific authorization. OFF by default.
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                Column(modifier = Modifier.weight(1f)) {
                                    Text("Always Allow microphone access", fontWeight = FontWeight.Bold, fontSize = 14.sp)
                                    Text(
                                        "ON: this paired Phone B can start future sessions without another in-app consent tap. Android mic permission and visible system notification still apply.",
                                        fontSize = 13.sp,
                                    )
                                }
                                Switch(
                                    checked = request.alwaysAllow,
                                    onCheckedChange = { checked ->
                                        val uid = myUid ?: return@Switch
                                        lifecycleScope.launch {
                                            pairingRepo.setAlwaysAllow(uid, request.receiverUid, checked, request)
                                                .onFailure { e -> statusMessage = e.message }
                                                .onSuccess {
                                                    if (!checked && liveAsSender && liveSession?.receiverUid == request.receiverUid) {
                                                        val active = liveSession
                                                        if (active != null) sessionRepo.revokeSession(uid, request.receiverUid, active)
                                                        teardownCall("Always Allow disabled — live audio stopped.")
                                                    }
                                                    statusMessage = if (checked) "Always Allow enabled for this Phone B only." else "Always Allow disabled for this Phone B."
                                                }
                                        }
                                    },
                                )
                            }
                            Spacer(modifier = Modifier.height(8.dp))
                            OutlinedButton(onClick = {
                                val uid = myUid ?: return@OutlinedButton
                                lifecycleScope.launch {
                                    val session = sessionRepo.getSession(uid, request.receiverUid)
                                    if (session != null &&
                                        (session.status == SessionStatus.REQUESTED.value ||
                                            session.status == SessionStatus.APPROVED.value)
                                    ) {
                                        sessionRepo.revokeSession(uid, request.receiverUid, session)
                                    }
                                    pairingRepo.unpair(uid, request.receiverUid)
                                        .onSuccess { statusMessage = "Unpaired. A new pairing is required for audio." }
                                        .onFailure { e -> statusMessage = e.message }
                                    if (liveSession?.receiverUid == request.receiverUid) teardownCall(null)
                                }
                            }) { Text("Unpair") }
                        }
                    }
                }
            }
        }

        // ---- Incoming session requests (v1.3 label kept, v2.0 real list) ----
        Spacer(modifier = Modifier.height(16.dp))
        Text(
            text = "Audio session requests (no microphone streaming yet)",
            fontWeight = FontWeight.Bold,
            fontSize = 17.sp,
        )
        val openSessions = incomingSessions.filter {
            it.status == SessionStatus.REQUESTED.value || it.status == SessionStatus.APPROVED.value
        }
        if (openSessions.isEmpty()) {
            Text(text = "No requests yet", fontSize = 14.sp)
        } else {
            openSessions.forEach { session ->
                Spacer(modifier = Modifier.height(8.dp))
                Card(modifier = Modifier.fillMaxWidth()) {
                    Column(modifier = Modifier.padding(12.dp)) {
                        Text(text = "Phone B: ${shortUid(session.receiverUid)}")
                        Text(text = "Status: ${session.status}", fontSize = 14.sp)
                        val expired = session.status == SessionStatus.APPROVED.value &&
                            !SessionState.isLive(SessionStatus.APPROVED, session.expiresAt, System.currentTimeMillis())
                        if (expired) {
                            Text(text = "Expired (30 min) — Phone B must request again.", color = Color.Red, fontSize = 14.sp)
                        }
                        Spacer(modifier = Modifier.height(8.dp))
                        if (session.status == SessionStatus.REQUESTED.value) {
                            Button(
                                onClick = {
                                    val uid = myUid ?: return@Button
                                    lifecycleScope.launch {
                                        sessionRepo.approveSession(uid, session.receiverUid, session)
                                            .onSuccess {
                                                // Consent screen BEFORE any mic capture (SPEC section 5).
                                                consentPending = session.copy(status = SessionStatus.APPROVED.value)
                                            }
                                            .onFailure { e -> statusMessage = e.message }
                                    }
                                },
                                modifier = Modifier.fillMaxWidth(),
                            ) { Text("PHONE A: APPROVE INCOMING SESSION") }
                        }
                        if (session.status == SessionStatus.APPROVED.value) {
                            Button(
                                onClick = {
                                    val uid = myUid ?: return@Button
                                    lifecycleScope.launch {
                                        sessionRepo.revokeSession(uid, session.receiverUid, session)
                                            .onFailure { e -> statusMessage = e.message }
                                        teardownCall("Session revoked.")
                                    }
                                },
                                colors = ButtonDefaults.buttonColors(containerColor = Color(0xFFB00020)),
                                modifier = Modifier.fillMaxWidth(),
                            ) { Text("PHONE A: EMERGENCY STOP / REVOKE SESSION") }
                        }
                    }
                }
            }
        }
    }

    @Composable
    private fun ReceiverView() {
        OutlinedTextField(
            value = targetUidInput,
            onValueChange = { targetUidInput = it; targetUidError = null },
            label = { Text("Paste Phone A device ID") },
            modifier = Modifier.fillMaxWidth(),
        )
        targetUidError?.let { Text(text = it, color = Color.Red, fontSize = 14.sp) }
        Spacer(modifier = Modifier.height(8.dp))
        Button(
            onClick = {
                val uid = myUid
                val target = targetUidInput.trim()
                val error = UidValidation.errorMessage(target)
                if (error != null) {
                    targetUidError = error
                    return@Button
                }
                if (uid == null) {
                    targetUidError = "Not signed in yet — wait a moment and try again."
                    return@Button
                }
                lifecycleScope.launch {
                    pairingRepo.sendPairingRequest(target, uid)
                        .onSuccess { code ->
                            outgoingChallengeCode = code
                            statusMessage = "Pairing request sent."
                            attachOutgoingListeners()
                        }
                        .onFailure { e -> targetUidError = e.message }
                }
            },
            modifier = Modifier.fillMaxWidth(),
        ) { Text("PHONE B: SEND PAIRING REQUEST") }

        outgoingChallengeCode?.let { code ->
            Spacer(modifier = Modifier.height(8.dp))
            Text(
                text = "Tell Phone A this 6-digit code: $code — it must type the code before Accept works.",
                fontWeight = FontWeight.Bold,
                fontSize = 15.sp,
            )
        }

        // ---- Outgoing pairing status (v1.3 label) ----
        Spacer(modifier = Modifier.height(16.dp))
        Text(text = "Outgoing pairing status", fontWeight = FontWeight.Bold, fontSize = 17.sp)
        val pairing = outgoingPairing
        if (pairing == null) {
            Text(text = "No outgoing request on this device yet", fontSize = 14.sp)
        } else {
            Text(text = "Status: ${pairing.status}", fontSize = 14.sp)
            if (pairing.status == PairingStatus.ACCEPTED.value) {
                Spacer(modifier = Modifier.height(8.dp))
                OutlinedButton(onClick = {
                    val senderUid = targetUidInput.trim()
                    val uid = myUid ?: return@OutlinedButton
                    lifecycleScope.launch {
                        val session = sessionRepo.getSession(senderUid, uid)
                        if (session != null &&
                            (session.status == SessionStatus.REQUESTED.value ||
                                session.status == SessionStatus.APPROVED.value)
                        ) {
                            sessionRepo.revokeSession(senderUid, uid, session)
                        }
                        pairingRepo.unpair(senderUid, uid)
                            .onSuccess { statusMessage = "Unpaired. A new pairing is required for audio." }
                            .onFailure { e -> statusMessage = e.message }
                        if (liveSession != null) teardownCall(null)
                        outgoingPairing = null
                    }
                }) { Text("Unpair") }
            }
        }

        // ---- Audio session (Phone B) ----
        Spacer(modifier = Modifier.height(16.dp))
        Text(text = "Audio session", fontWeight = FontWeight.Bold, fontSize = 17.sp)
        val session = outgoingSession
        val phaseText = when {
            session == null -> "No session requested yet."
            session.status == SessionStatus.REQUESTED.value -> "Request — waiting for Phone A to approve."
            session.status == SessionStatus.APPROVED.value && connectionPhase == ConnectionPhase.CONNECTING ->
                "Connecting — setting up live audio…"
            session.status == SessionStatus.APPROVED.value && connectionPhase == ConnectionPhase.LISTENING ->
                "Listening — live audio is playing."
            session.status == SessionStatus.STOPPED.value -> "Stop — session ended. Request again for a new session."
            session.status == SessionStatus.REVOKED.value -> "Revoked by Phone A — session ended. Request again for a new session."
            else -> "Status: ${session.status}"
        }
        Text(text = phaseText, fontSize = 14.sp)
        Spacer(modifier = Modifier.height(8.dp))
        // v2.1: when Phone A turned new requests off, the button stays
        // disabled and Phone B sees why (live from the pairing document).
        if (pairing?.status == PairingStatus.ACCEPTED.value && !pairing.acceptingRequests) {
            Text(
                text = "Phone A is not accepting new session requests right now.",
                color = Color.Red,
                fontSize = 14.sp,
            )
            Spacer(modifier = Modifier.height(8.dp))
        }
        Button(
            onClick = {
                val senderUid = targetUidInput.trim()
                val uid = myUid ?: return@Button
                lifecycleScope.launch {
                    val paired = pairingRepo.isPaired(senderUid, uid)
                    sessionRepo.requestSession(senderUid, uid, paired, pairing?.acceptingRequests ?: true)
                        .onSuccess {
                            statusMessage = "Audio session request sent."
                            attachOutgoingListeners()
                        }
                        .onFailure { e -> statusMessage = e.message }
                }
            },
            enabled = SessionRequestGate.canRequest(pairing),
            modifier = Modifier.fillMaxWidth(),
        ) { Text("PHONE B: REQUEST AUDIO SESSION") }
        Spacer(modifier = Modifier.height(8.dp))
        OutlinedButton(
            onClick = {
                val senderUid = targetUidInput.trim()
                val uid = myUid ?: return@OutlinedButton
                val current = outgoingSession ?: return@OutlinedButton
                lifecycleScope.launch {
                    sessionRepo.stopSession(senderUid, uid, current)
                        .onFailure { e -> statusMessage = e.message }
                    teardownCall("Session stopped.")
                }
            },
            enabled = session != null &&
                (session.status == SessionStatus.REQUESTED.value ||
                    session.status == SessionStatus.APPROVED.value),
            modifier = Modifier.fillMaxWidth(),
        ) { Text("PHONE B: STOP SESSION REQUEST") }
    }
}
