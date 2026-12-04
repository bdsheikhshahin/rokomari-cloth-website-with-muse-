# RLA — v2.3 (Android)

Consent-based live audio between two phones. Phone A (Sender) approves pairing
and every session; Phone B (Receiver) requests and listens. Audio streams over
WebRTC (Opus, DTLS-SRTP) with Firestore signalling. No secret mic, no hidden
indicator, no recording — see [PRIVACY.md](PRIVACY.md).

> Source of truth for this build: `../SPEC.md` (from the 65-page Bengali handbook).

## What is in this folder

| Path | What it is |
|---|---|
| `settings.gradle.kts`, `build.gradle.kts`, `gradle.properties` | Gradle setup — AGP 8.7.3, Kotlin 2.0.21, Google Services 4.5.0 declared **once** in the root build file |
| `gradlew`, `gradlew.bat`, `gradle/wrapper/` | Gradle 8.9 wrapper (JDK 17 required) |
| `app/build.gradle.kts` | App module — Firebase BoM 33.7.0, `io.getstream:stream-webrtc-android:1.3.10` (Maven Central; same org.webrtc.* package) |
| `app/src/main/AndroidManifest.xml` | `INTERNET`, `RECORD_AUDIO`, foreground-service + microphone + notification permissions |
| `app/src/main/java/com/example/remoteliveaudio/` | Kotlin sources (see below) |
| `app/src/test/java/com/example/remoteliveaudio/` | Pure-JVM unit tests (state machines, UID validation, Firestore paths) |
| `app/google-services.json.TEMPLATE` | Template only — copy to `app/google-services.json` and fill in your own values (see Firebase setup). The real file is git-ignored and **never** shipped. |
| `firestore.rules` | UID-based security rules (deny-all by default). Publish in the Firebase Console. |
| `README.md`, `PRIVACY.md`, `CHANGELOG.md`, `LICENSE`, `BUILD-NOTES.md` | Docs |

### Kotlin sources

| File | Responsibility |
|---|---|
| `MainActivity.kt` | Compose UI — v1.3 labels/buttons verbatim + v2.0 (role tabs, incoming lists, LIVE indicator, session timer, Unpair, quality line, TURN settings) and all call wiring |
| `ConsentScreen.kt` | Consent screen shown on Phone A after approval, before any mic capture |
| `AuthManager.kt` | Anonymous Firebase sign-in, UID |
| `PairingRepository.kt` | `pairRequests/{senderUid}/incoming/{receiverUid}`, 6-digit challenge code, accept/reject/unpair |
| `SessionRepository.kt` | `audioSessions/{senderUid}/requests/{receiverUid}`, request/approve/stop/revoke, 30-min expiry |
| `SignalingRepository.kt` | `.../signals/{signalId}` — offer/answer/ice only |
| `WebRtcManager.kt` | PeerConnection, mic audio track (A), remote playback (B), STUN + TURN from settings, quality stats |
| `AudioForegroundService.kt` | Foreground mic service + persistent "🔴 Live audio — tap to stop" notification with Stop action |
| `Models.kt` | Firestore paths, `PairingState` / `SessionState` machines, UID validation, TURN settings |

## Firebase setup (do once, in the Firebase Console)

1. Open your existing Firebase project **RemoteLiveAudio** (Spark plan).
2. **Authentication → Sign-in method → Anonymous → Enable.**
3. **Firestore Database → Create database → Production mode.** Region: Singapore
   (`asia-southeast1`) is suggested for Bangladesh; the location cannot be changed later.
4. **Firestore Database → Rules → paste `firestore.rules` → Publish.**
5. **Project settings → Your apps → Android app** with package name
   `com.example.remoteliveaudio` (must match exactly). Download
   `google-services.json`.
6. Copy the downloaded file to `app/google-services.json` — in the `app/`
   folder, **never** the project root, exact filename (no `(1)` / `.txt` suffix).
   The template `app/google-services.json.TEMPLATE` shows the shape only.
7. Never commit `google-services.json`, any Service Account key, or any keystore
   (`.gitignore` already excludes them).

## Build & run in Android Studio

1. Open **Android Studio → Open** and select the `android/` folder
   (the one containing `settings.gradle.kts` — opening any other folder shows
   an `Add Configuration` error).
2. Set the Gradle JDK to **17**: Settings → Build, Execution, Deployment →
   Build Tools → Gradle → Gradle JDK → 17.
3. Let Gradle sync finish (needs internet on first sync). If sync fails, read
   the **first** error in the Build Output panel.
4. Connect a phone (USB debugging on) or start an emulator, then **Run ▶**.
5. On first launch the app signs in anonymously and shows **This phone ID**.
6. Tests: `./gradlew testDebugUnitTest` (or Run → test in Android Studio).

## Two-phone test (the real check)

1. Install the same APK on both phones. Phone A shows its ID — tap
   **COPY THIS PHONE'S ID** and send it privately to Phone B.
2. Phone B: paste the full ID → **PHONE B: SEND PAIRING REQUEST**. A 6-digit
   code appears on Phone B — tell it to Phone A.
3. Phone A: in **Incoming / paired devices**, type the 6-digit code → **Accept**.
4. Phone B: **PHONE B: REQUEST AUDIO SESSION**.
5. Phone A: **PHONE A: APPROVE INCOMING SESSION** → read the consent screen →
   **I consent — start live audio** → allow the microphone permission.
6. Phone B should hear Phone A's microphone live (🔴 LIVE + session timer on
   both phones). Either phone can stop instantly; Phone A can also use
   **EMERGENCY STOP / REVOKE SESSION** or the notification's Stop action.
7. Try the network matrix: Wi-Fi↔Wi-Fi, Wi-Fi↔4G, 4G↔4G, network switch,
   screen lock. If audio never connects on a strict network, add a TURN server
   in **Connection settings** (optional; credentials stay on the phone).

## Troubleshooting

| Problem | Fix |
|---|---|
| `Add Configuration` in Android Studio | You opened the wrong folder. Open the folder containing `settings.gradle.kts`. |
| Gradle Sync Failed | Internet, JDK 17, SDK installed; read the FIRST error in Build Output. |
| Duplicate google-services plugin error | The plugin version (4.5.0) is declared once in root `build.gradle.kts` and applied without version in `app/build.gradle.kts`. Do not add a second declaration. |
| `No Devices` | USB data cable (not charge-only), Developer Options → USB debugging on, accept the Allow prompt, install the Windows driver if needed. |
| AndroidX error | `gradle.properties` must contain `android.useAndroidX=true` (it does). |
| `Listener error: PERMISSION_DENIED: Missing or insufficient permissions.` | Check: Anonymous sign-in worked (UID visible?), `firestore.rules` published, and the document path in the app matches the rules. |
| `No users yet` in Firebase Console | The app has not signed in yet — run it once. |
| `No requests yet` | Not an error by itself — no request has arrived yet. |
| Wrong Device ID | Copy the FULL Firebase UID with the Copy button — never a 5-digit code, never another project's UID. |
| Pairing Accept stays disabled | The 6-digit code typed on Phone A must match the code shown on Phone B exactly. |
| Audio never connects | Check Logcat for the WebRTC error; confirm INTERNET permission and Firestore rules; try another network; add a TURN server in Connection settings. |
| App builds but nothing works | Logcat exception; check Firebase Project ID, `google-services.json` in `app/`, INTERNET permission, Firestore rules. |

## Release

Build a **signed release APK** (Build → Generate Signed App Bundle / APK),
keep the signing key safe, and bump `versionCode` / `versionName` in
`app/build.gradle.kts` for each release. Do not ship a debug APK as the release.


## Remote Live Audio — Always Allow (v2.5)
Phone A can enable **Always Allow microphone access** independently for each accepted Phone B pairing. It is OFF by default, skips the in-app consent tap only for that device, and can be disabled at any time. Disabling it stops that device's active stream. Unpairing removes the authorization. Android's runtime microphone permission, privacy indicator, and foreground-service notification remain mandatory and visible.
