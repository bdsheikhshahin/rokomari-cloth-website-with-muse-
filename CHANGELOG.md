# Changelog — Remote Live Audio (Android)

## v2.5 — 4 December 2026

### Added

- **"Always Allow microphone access" — per receiver, Phone A only**
  (`PairingRequest.alwaysAllow`, default OFF; `AlwaysAllowGate`;
  `PairingRepository.setAlwaysAllow`; third switch in the SenderView
  accepted-pairing card; `firestore.rules` toggle branch). When ON for a
  receiver, that receiver's session requests are approved automatically
  AND the in-app consent screen is skipped — the mic starts without
  another tap from Phone A. Only enable it for a paired device the
  Phone A owner fully trusts. Turning it OFF stops that receiver's live
  session at once; unpairing removes the authorization. Android's mic
  permission, privacy indicator, and the sender's stop control still
  apply. Rules change required: publish the updated `firestore.rules`
  or the switch write is denied.

## v2.4 — 4 December 2026

### Added

- **Auto-approve session requests — per receiver, Phone A only**
  (`PairingRequest.autoApprove`, default OFF; `SessionAutoApproveGate`;
  `PairingRepository.setAutoApprove`; second switch in the SenderView
  accepted-pairing card; `firestore.rules` toggle branch). When ON for a
  receiver, that receiver's session requests are approved automatically —
  only the manual APPROVE tap is skipped. The consent screen still appears
  on Phone A before any mic capture, and Phone A can stop the session at
  any time. When OFF (default), every session needs a manual approve.
  Rules change required: publish the updated `firestore.rules` (same
  overwrite-and-Publish flow as v2.1) or the switch write is denied.

- **Store home screen (user, 4 Dec 2026):** the app now opens on a
  ROKOMARI store landing (New Collection, categories, featured picks);
  the RLA button opens the RLA screen, ← Home goes back. Notification
  title/text blanked (strings + service now "").

## v2.3 — 4 December 2026

### Changed

- **Renamed to RLA everywhere the user sees it**: launcher name (`app_name`),
  in-app title ("RLA — v2.3"), README title. Package name stays
  `com.example.remoteliveaudio` (Firebase config is tied to it).
  versionCode 3, versionName "2.3".

## v2.2 — 4 December 2026

### Changed

- **No notification card in the shade while live** (`AudioForegroundService`):
  the notification channel is now `IMPORTANCE_NONE` (new channel ID
  `live_audio_session_v2`, so the change applies even when the APK is
  installed over the old one — Android never changes an existing channel's
  importance). The notification is still posted (a foreground service must
  post one); it is just not displayed. The Android mic Privacy Indicator
  (green dot) still shows while the mic is live, and the in-app LIVE banner
  with STOP LIVE SESSION stays — stopping is via the app (Phone A) or
  Phone B's STOP SESSION REQUEST button; the shade's Stop action is gone
  together with the card.

## v2.1 — 4 December 2026

### Added

- **"Accept new session requests" switch on Phone A** (`PairingRequest.acceptingRequests`,
  Firestore field on the pairing document, default ON): while ON, Phone B may
  request as often as it likes — every session still needs Phone A's approval.
  While OFF, Phone B's REQUEST button is disabled and new requests are refused
  before any write; `firestore.rules` enforces the same server-side
  (`pairAcceptsRequests` — pairing `accepted` AND switch ON; pairings made
  before v2.1 have no field and count as ON). Only the sender may flip it.
- **Unit tests**: `SessionRequestGateTest` (6 tests) — total 44 tests.

### Fixed

- **Session re-request after Stop** (found on real phones 4 Dec 2026):
  the session document stayed `stopped` and the rules had no
  `stopped`/`revoked` → `requested` transition, so every request after the
  first failed with PERMISSION_DENIED. Rules now allow a fresh request
  from `stopped`/`revoked` (same document, full `set()`), validated as a
  fresh request with pairing still accepted.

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
