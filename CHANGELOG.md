# Changelog — Remote Live Audio (Android)

## v2.0 — 30 November 2026

Complete A-Z build. Everything v1.3 did, plus everything the handbook's
chapter 17 listed as "not yet built".

### Added

- **WebRTC live audio** (`WebRtcManager`): mic capture → Opus audio track on
  Phone A, remote-track playback on Phone B, DTLS-SRTP by default.
- **Firestore signalling** (`SignalingRepository`):
  `audioSessions/{senderUid}/requests/{receiverUid}/signals/{signalId}` —
  offer / answer / ICE only, never audio.
- **Foreground mic service** (`AudioForegroundService`): persistent
  "🔴 Live audio — tap to stop" notification with a Stop action that revokes
  the session in Firestore, so the other phone is told at once.
- **Consent screen** (`ConsentScreen`): shown on Phone A after approval and
  before any mic capture; mic permission is requested only after consent.
- **Incoming session LIST** (v1.3 had none — typed UID only) and incoming
  pairing list with per-request Accept / Reject.
- **6-digit pairing challenge code** (handbook hardening): shown on Phone B;
  Phone A must type it before Accept enables.
- **Unpair** on both phones; unpairing revokes any live session.
- **LIVE mic indicator, session timer, connection quality line**
  (setup time, packet loss, jitter, RTT) and session phases
  (Request → Connecting → Listening → Stop).
- **Session expiry**: approved-but-not-started sessions expire after
  30 minutes; Phone B re-requests.
- **Role tabs**: Phone A — Sender / Phone B — Receiver (same APK, one screen).
- **TURN settings** (optional, stored on-device only — never hard-coded).
- **Firestore Security Rules** (`firestore.rules`): UID-based access +
  status-transition enforcement; default deny-all, never `allow if true`.
- **Unit tests**: pairing/session transition legality (every legal + illegal
  move), UID validation (full UID vs 5-digit code), Firestore path builders.
- `README.md`, `PRIVACY.md`, `BUILD-NOTES.md`, `google-services.json.TEMPLATE`,
  `.gitignore` (excludes `google-services.json` and keystores), MIT `LICENSE`.

### Changed

- Footer: "Live audio starts only after Phone A approves and consents.
  Either phone can stop it instantly."
- Title: "Remote Live Audio — v2.0".
- All v1.3 labels and buttons kept verbatim (see SPEC section 6).

## v1.3 — (handbook version)

Session-control signalling only — no microphone, no WebRTC audio.
Pairing + audio session request/approve/stop over Firestore, one screen with
PHONE A and PHONE B button groups.
