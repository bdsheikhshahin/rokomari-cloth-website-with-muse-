package com.example.remoteliveaudio

import android.content.Context
import android.media.AudioManager
import android.util.Log
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import org.webrtc.AudioSource
import org.webrtc.AudioTrack
import org.webrtc.IceCandidate
import org.webrtc.MediaConstraints
import org.webrtc.MediaStream
import org.webrtc.PeerConnection
import org.webrtc.PeerConnectionFactory
import org.webrtc.RtpReceiver
import org.webrtc.SdpObserver
import org.webrtc.SessionDescription
import java.util.concurrent.Executors

/**
 * WebRTC media streaming (SPEC section 4, ch. 13-15).
 *
 * Dev order followed (SPEC section 4): UI + Consent -> audio capture ->
 * PeerConnection -> signalling -> ICE/TURN -> playback -> reconnect/stop.
 *
 * - Phone A (Sender): mic capture -> WebRTC audio track (Opus codec, DTLS-SRTP).
 * - Phone B (Receiver): remote track -> speaker/headphone playback.
 * - ICE: STUN stun:stun.l.google.com:19302 (public, free). TURN comes from
 *   local settings only (TurnSettings) — NEVER hard-coded secrets.
 * - Quality metrics (connection setup time, packet loss, jitter, RTT) are
 *   reported through [onStats] and shown in the UI quality line (SPEC section 4).
 *
 * This class owns no Firestore access: the caller (MainActivity) passes SDP/ICE
 * to/from SignalingRepository.
 */
class WebRtcManager(
    private val context: Context,
    private val scope: CoroutineScope,
) {
    companion object {
        private const val TAG = "WebRtcManager"
        const val STUN_URL = "stun:stun.l.google.com:19302"
        private const val AUDIO_TRACK_ID = "audioTrack"
        private const val STREAM_ID = "remoteLiveAudioStream"
    }

    /** Connection-quality snapshot shown in the UI quality line (SPEC section 4). */
    data class QualityStats(
        val packetLossPercent: Double? = null,
        val jitterMs: Double? = null,
        val roundTripTimeMs: Double? = null,
        val connectionSetupMs: Long? = null,
        val state: String = "",
    )

    var onStats: ((QualityStats) -> Unit)? = null
    var onConnectionState: ((PeerConnection.PeerConnectionState) -> Unit)? = null
    var onIceCandidate: ((IceCandidate) -> Unit)? = null

    private val executor = Executors.newSingleThreadExecutor()
    private var factory: PeerConnectionFactory? = null
    private var peerConnection: PeerConnection? = null
    private var localAudioSource: AudioSource? = null
    private var localAudioTrack: AudioTrack? = null
    private var audioManager: AudioManager? = null

    private var createOfferStartedAt: Long = 0L
    private var setupTimeReported = false

    val isConnected: Boolean
        get() = peerConnection?.connectionState() == PeerConnection.PeerConnectionState.CONNECTED

    /** Must be called once (e.g. from MainActivity.onCreate). */
    fun initialize() {
        val options = PeerConnectionFactory.InitializationOptions.builder(context)
            .setEnableInternalTracer(true)
            .createInitializationOptions()
        PeerConnectionFactory.initialize(options)
        // Audio-only app: no video encoder/decoder factories are needed.
        factory = PeerConnectionFactory.builder()
            .setAudioDeviceModule(
                org.webrtc.audio.JavaAudioDeviceModule.builder(context).createAudioDeviceModule(),
            )
            .createPeerConnectionFactory()
        audioManager = context.getSystemService(Context.AUDIO_SERVICE) as AudioManager
        Log.d(TAG, "PeerConnectionFactory initialized")
    }

    private fun buildPeerConnection(
        isSender: Boolean,
        turn: TurnSettings,
    ): PeerConnection {
        val iceServers = mutableListOf(
            PeerConnection.IceServer.builder(STUN_URL).createIceServer(),
        )
        if (turn.isConfigured) {
            // TURN comes from the user's own settings — never hard-coded.
            iceServers += PeerConnection.IceServer.builder(turn.url)
                .setUsername(turn.username)
                .setPassword(turn.credential)
                .createIceServer()
        }
        val rtcConfig = PeerConnection.RTCConfiguration(iceServers).apply {
            // Opus is the default audio codec for WebRTC; DTLS-SRTP is on by default.
            sdpSemantics = PeerConnection.SdpSemantics.UNIFIED_PLAN
        }
        val observer = object : PeerConnection.Observer {
            override fun onIceCandidate(candidate: IceCandidate) {
                onIceCandidate?.invoke(candidate)
            }

            override fun onConnectionChange(newState: PeerConnection.PeerConnectionState) {
                Log.d(TAG, "Connection state: $newState")
                if (newState == PeerConnection.PeerConnectionState.CONNECTED &&
                    !setupTimeReported
                ) {
                    setupTimeReported = true
                    val setupMs = System.currentTimeMillis() - createOfferStartedAt
                    onStats?.invoke(
                        QualityStats(connectionSetupMs = setupMs, state = newState.name),
                    )
                }
                onConnectionState?.invoke(newState)
            }

            override fun onAddStream(stream: MediaStream) {
                // Remote audio track arrived (Phone B side).
                stream.audioTracks.firstOrNull()?.let { track ->
                    track.setEnabled(true)
                    Log.d(TAG, "Remote audio track received, enabled playback")
                }
            }

            override fun onAddTrack(receiver: RtpReceiver, streams: Array<out MediaStream>) {
                (receiver.track() as? AudioTrack)?.setEnabled(true)
            }

            override fun onIceConnectionChange(state: PeerConnection.IceConnectionState) {
                Log.d(TAG, "ICE state: $state")
            }

            override fun onSignalingChange(state: PeerConnection.SignalingState) {}
            override fun onIceConnectionReceivingChange(receiving: Boolean) {}
            override fun onIceGatheringChange(state: PeerConnection.IceGatheringState) {}
            override fun onIceCandidatesRemoved(candidates: Array<out IceCandidate>) {}
            override fun onRemoveStream(stream: MediaStream) {}
            override fun onDataChannel(channel: org.webrtc.DataChannel) {}
            override fun onRenegotiationNeeded() {}
            override fun onStandardizedIceConnectionChange(newState: PeerConnection.IceConnectionState) {}
            override fun onSelectedCandidatePairChanged(event: org.webrtc.CandidatePairChangeEvent) {}
        }
        val connection = factory?.createPeerConnection(rtcConfig, observer)
            ?: error("PeerConnectionFactory not initialized — call initialize() first")

        if (isSender) {
            // Phone A: mic capture -> audio track. The mic is only opened here,
            // after consent + runtime permission (SPEC section 5).
            val constraints = MediaConstraints().apply {
                mandatory.add(MediaConstraints.KeyValuePair("googEchoCancellation", "true"))
                mandatory.add(MediaConstraints.KeyValuePair("googNoiseSuppression", "true"))
                mandatory.add(MediaConstraints.KeyValuePair("googAutoGainControl", "true"))
            }
            localAudioSource = factory?.createAudioSource(constraints)
            localAudioTrack = factory?.createAudioTrack(AUDIO_TRACK_ID, localAudioSource)
            localAudioTrack?.setEnabled(true)
            connection.addTrack(localAudioTrack, listOf(STREAM_ID))
            Log.d(TAG, "Local mic audio track added (sender)")
        } else {
            // Phone B: route playback to speaker by default; user can switch to
            // headphones (the system handles headphone routing automatically).
            audioManager?.mode = AudioManager.MODE_IN_COMMUNICATION
            audioManager?.isSpeakerphoneOn = true
        }
        return connection
    }

    /** Phone A: create the offer after approval + consent. */
    fun createOffer(isSender: Boolean, turn: TurnSettings, onOffer: (String) -> Unit, onError: (String) -> Unit) {
        executor.execute {
            try {
                peerConnection = buildPeerConnection(isSender, turn)
                createOfferStartedAt = System.currentTimeMillis()
                setupTimeReported = false
                val constraints = MediaConstraints()
                peerConnection?.createOffer(object : SdpObserver {
                    override fun onCreateSuccess(desc: SessionDescription) {
                        peerConnection?.setLocalDescription(object : SdpObserver {
                            override fun onSetSuccess() = onOffer(desc.description)
                            override fun onSetFailure(error: String) = onError(error)
                            override fun onCreateSuccess(p0: SessionDescription) {}
                            override fun onCreateFailure(p0: String) {}
                        }, desc)
                    }

                    override fun onCreateFailure(error: String) = onError(error)
                    override fun onSetSuccess() {}
                    override fun onSetFailure(error: String) {}
                }, constraints)
            } catch (e: Exception) {
                Log.e(TAG, "createOffer failed", e)
                onError(e.message ?: "Failed to create offer")
            }
        }
    }

    /** Phone B: handle the offer, create the answer. */
    fun handleOffer(
        offerSdp: String,
        turn: TurnSettings,
        onAnswer: (String) -> Unit,
        onError: (String) -> Unit,
    ) {
        executor.execute {
            try {
                peerConnection = buildPeerConnection(isSender = false, turn)
                createOfferStartedAt = System.currentTimeMillis()
                setupTimeReported = false
                val offer = SessionDescription(SessionDescription.Type.OFFER, offerSdp)
                peerConnection?.setRemoteDescription(object : SdpObserver {
                    override fun onSetSuccess() {
                        peerConnection?.createAnswer(object : SdpObserver {
                            override fun onCreateSuccess(desc: SessionDescription) {
                                peerConnection?.setLocalDescription(object : SdpObserver {
                                    override fun onSetSuccess() = onAnswer(desc.description)
                                    override fun onSetFailure(error: String) = onError(error)
                                    override fun onCreateSuccess(p0: SessionDescription) {}
                                    override fun onCreateFailure(p0: String) {}
                                }, desc)
                            }

                            override fun onCreateFailure(error: String) = onError(error)
                            override fun onSetSuccess() {}
                            override fun onSetFailure(error: String) {}
                        }, MediaConstraints())
                    }

                    override fun onSetFailure(error: String) = onError(error)
                    override fun onCreateSuccess(p0: SessionDescription) {}
                    override fun onCreateFailure(p0: String) {}
                }, offer)
            } catch (e: Exception) {
                Log.e(TAG, "handleOffer failed", e)
                onError(e.message ?: "Failed to handle offer")
            }
        }
    }

    /** Phone A: apply the answer from Phone B. */
    fun handleAnswer(answerSdp: String, onError: (String) -> Unit) {
        executor.execute {
            try {
                val answer = SessionDescription(SessionDescription.Type.ANSWER, answerSdp)
                peerConnection?.setRemoteDescription(object : SdpObserver {
                    override fun onSetSuccess() {
                        Log.d(TAG, "Remote answer applied")
                        requestStats()
                    }

                    override fun onSetFailure(error: String) = onError(error)
                    override fun onCreateSuccess(p0: SessionDescription) {}
                    override fun onCreateFailure(p0: String) {}
                }, answer)
            } catch (e: Exception) {
                Log.e(TAG, "handleAnswer failed", e)
                onError(e.message ?: "Failed to handle answer")
            }
        }
    }

    /** Add a remote ICE candidate received over Firestore signalling. */
    fun addIceCandidate(candidate: IceCandidate) {
        executor.execute { peerConnection?.addIceCandidate(candidate) }
    }

    /** Pull WebRTC stats (packet loss / jitter / RTT) for the quality line. */
    fun requestStats() {
        peerConnection?.getStats { report ->
            var loss: Double? = null
            var jitter: Double? = null
            var rtt: Double? = null
            report.statsMap.values.forEach { stats ->
                val map = stats.members
                (map["packetsLost"] as? Number)?.toDouble()?.let { lost ->
                    val received = (map["packetsReceived"] as? Number)?.toDouble() ?: 0.0
                    if (lost + received > 0) loss = lost / (lost + received) * 100.0
                }
                (map["jitter"] as? Number)?.toDouble()?.let { jitter = it * 1000.0 }
                (map["currentRoundTripTime"] as? Number)?.toDouble()?.let { rtt = it * 1000.0 }
            }
            scope.launch(Dispatchers.Main) {
                onStats?.invoke(
                    QualityStats(
                        packetLossPercent = loss,
                        jitterMs = jitter,
                        roundTripTimeMs = rtt,
                        state = peerConnection?.connectionState()?.name ?: "",
                    ),
                )
            }
        }
    }

    /** Tear down the call immediately (stop / revoke / unpair). */
    fun close() {
        executor.execute {
            try {
                localAudioTrack?.setEnabled(false)
                localAudioTrack?.dispose()
                localAudioSource?.dispose()
                peerConnection?.close()
                peerConnection?.dispose()
            } catch (e: Exception) {
                Log.e(TAG, "close failed", e)
            } finally {
                localAudioTrack = null
                localAudioSource = null
                peerConnection = null
                audioManager?.let {
                    it.mode = AudioManager.MODE_NORMAL
                    it.isSpeakerphoneOn = false
                }
            }
            Log.d(TAG, "PeerConnection closed")
        }
    }

    fun dispose() {
        close()
        factory?.dispose()
        factory = null
        executor.shutdown()
    }
}
