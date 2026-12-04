# BUILD NOTES — RLA v2.3 (Android)

Project: `RemoteLiveAudioStarter-v2` · package `com.example.remoteliveaudio` ·
version 2.3 (versionCode 3) · AGP 8.7.3 · Kotlin 2.0.21 · JDK 17 ·
Firebase BoM 33.7.0 · WebRTC `io.getstream:stream-webrtc-android:1.3.10` (Maven Central).

Source of truth: `../SPEC.md` (from the 65-page Bengali handbook). All Firestore
paths, statuses and v1.3 UI strings follow SPEC sections 1–6 exactly.

## File list (33 files)

### Gradle / wrapper

| File | Notes |
|---|---|
| `settings.gradle.kts` | `rootProject.name = "RemoteLiveAudioStarter-v2"`, `include(":app")` |
| `build.gradle.kts` (root) | AGP 8.7.3, Kotlin 2.0.21, google-services **4.5.0 declared here and ONLY here** |
| `app/build.gradle.kts` | Applies google-services **without** version; BoM 33.7.0, firebase-auth, firebase-firestore, stream-webrtc-android 1.3.10, Compose BOM 2024.09.00, coroutines 1.8.1; compileSdk 34, minSdk 26, targetSdk 34 |
| `gradle.properties` | `android.useAndroidX=true`, JDK 17 note |
| `gradle/wrapper/gradle-wrapper.properties` | Gradle 8.9 distribution |
| `gradle/wrapper/gradle-wrapper.jar` | Real wrapper jar (43,504 bytes, downloaded from gradle/gradle v8.9.0) |
| `gradlew` / `gradlew.bat` | Standard Gradle 8.9 wrapper scripts (`gradlew` is executable) |
| `app/proguard-rules.pro` | Keeps for `org.webrtc.**` and the app package |
| `.gitignore` | Excludes `app/google-services.json`, `google-services.json`, `*.jks`, `*.keystore`, `keystore.properties`, `.gradle/`, `build/`, `local.properties` |

### Android app

| File | Notes |
|---|---|
| `app/src/main/AndroidManifest.xml` | Package `com.example.remoteliveaudio`; `INTERNET`, `RECORD_AUDIO`, `FOREGROUND_SERVICE`, `FOREGROUND_SERVICE_MICROPHONE`, `POST_NOTIFICATIONS`, `ACCESS_NETWORK_STATE`; `MainActivity` (launcher) + `AudioForegroundService` (`foregroundServiceType="microphone"`) |
| `app/src/main/java/com/example/remoteliveaudio/MainActivity.kt` | Compose UI + all call wiring (see below) |
| `.../ConsentScreen.kt` | Consent screen (Phone A, after approval, before mic capture) |
| `.../AuthManager.kt` | Anonymous sign-in, UID |
| `.../PairingRepository.kt` | `pairRequests/{senderUid}/incoming/{receiverUid}`; 6-digit challenge code; accept/reject/unpair |
| `.../SessionRepository.kt` | `audioSessions/{senderUid}/requests/{receiverUid}`; request/approve/stop/revoke; 30-min expiry |
| `.../SignalingRepository.kt` | `.../signals/{signalId}` — offer/answer/ice only |
| `.../WebRtcManager.kt` | PeerConnectionFactory, Opus mic track (A), remote playback (B), STUN `stun:stun.l.google.com:19302`, TURN from settings only, stats callback |
| `.../AudioForegroundService.kt` | Foreground mic service; persistent "🔴 Live audio — tap to stop" notification; Stop action opens MainActivity and revokes/stops the session in Firestore |
| `.../Models.kt` | `FirestorePaths`, `PairingState` / `SessionState` machines, `UidValidation`, `TurnSettings` |
| `app/src/main/res/values/strings.xml` | App name + notification strings |
| `app/src/main/res/values/themes.xml` | `Theme.RemoteLiveAudio` |
| `app/google-services.json.TEMPLATE` | Valid JSON, pretty-printed; every secret field is a `YOUR_…` placeholder. **Copy to `app/google-services.json` and fill from your Firebase project — the real file is NOT in this project and is git-ignored.** |

### Tests

| File | Covers |
|---|---|
| `app/src/test/java/com/example/remoteliveaudio/PairingStateTest.kt` | Every legal + illegal pairing transition |
| `.../SessionStateTest.kt` | Every legal + illegal session transition + expiry (`isLive`) |
| `.../UidValidationTest.kt` | Full UID accepted; 5-digit/short codes rejected |
| `.../FirestorePathsTest.kt` | Exact path builders + signal types |

### Docs / rules / legal

| File | Notes |
|---|---|
| `firestore.rules` | UID-based rules + status-transition enforcement; pairing-accepted check on session create; default deny-all; **never** `allow if true` |
| `README.md` | Android Studio steps, Firebase setup (from SPEC), two-phone test, troubleshooting table |
| `PRIVACY.md` | Consent-based policy: no recording, no location, no ads/analytics SDKs |
| `CHANGELOG.md` | v2.0 vs v1.3 |
| `LICENSE` | MIT |
| `BUILD-NOTES.md` | This file |

## What was verified on this VM (30 Nov 2026)

1. **Unit tests actually run — 38/38 pass.** No Android SDK exists on this VM,
   so the tests were compiled and run with the real Kotlin 2.0.21 compiler +
   JUnit 4.13.2 downloaded for this check (kept in `/tmp/kotlin-check`, not in
   the project). `Models.kt` was compiled with a minimal JVM stub of
   `com.google.firebase.Timestamp` (constructor + `toDate()` only — the only
   Timestamp API the models use). Command used:
   `kotlinc -jvm-target 17 -cp junit.jar:hamcrest.jar -d classes …`
   then `java -cp classes:junit.jar:hamcrest.jar:kotlin-stdlib.jar
   org.junit.runner.JUnitCore …Test` → `OK (38 tests)`.
   One test bug was found and fixed during this run: the path-segment check
   wrongly expected collection paths to have even segments (they have odd);
   the production code was correct.
2. **Gradle consistency:** google-services version `4.5.0` appears exactly once
   (root `build.gradle.kts`); the app module applies it with no version.
   Package/applicationId/namespace are `com.example.remoteliveaudio`
   everywhere; AGP 8.7.3, Kotlin 2.0.21, BoM 33.7.0, stream-webrtc-android 1.3.10.
3. **All referenced classes/resources exist:** every class `MainActivity`
   references has a file; all four strings the service uses exist in
   `strings.xml`; the manifest declares both components.
4. **All v1.3 strings present verbatim** (grep-checked): title, "This phone
   ID: …", "Share it privately with Phone B.", "Paste Phone A device ID",
   all six PHONE A/B buttons, "Outgoing pairing status",
   "No outgoing request on this device yet", "Incoming / paired devices",
   "No requests yet", "Audio session requests (no microphone streaming yet)",
   "Phone A: Approve session only after reviewing the request.",
   "Listener error: …" pattern, and the v2.0 footer.
5. **No TODO/FIXME placeholders** in production code (grep).
6. **No hard-coded secrets** (grep): the only TURN-looking string is the UI
   hint `turn:your-server:3478`. TURN credentials live in on-device
   SharedPreferences only. No real `google-services.json` in the project.
7. **Rules:** no `allow … if true` anywhere except the comment warning
   against it; all 11 status/type strings used by the rules match the SPEC.
8. **Read-back:** every Kotlin file was read back after writing; two issues
   found and fixed in review (unused import; notification-Stop now revokes
   the session in Firestore instead of only killing the service; service stop
   uses `stopService` so it works from the background).

## What could NOT be verified on this VM

- **No Android SDK, no Android Studio, no Java pre-installed** (a Temurin 17
  JRE was downloaded only to run kotlinc for the unit tests). Therefore:
  - `./gradlew assembleDebug` / `testDebugUnitTest` were **not** run.
  - The **APK was not built**.
  - The Compose UI was **not rendered**; layout was verified by reading the
    code only.
  - Firebase Auth / Firestore / WebRTC were **not run against a real
    project** — the repositories use only documented Firebase/WebRTC APIs,
    but the two-phone flow (pair → approve → consent → live audio → stop)
    still needs a real run.
  - `firestore.rules` was **not** deployed or evaluated in the Firebase
    emulator/console.
- The `google-services.json.TEMPLATE` is valid JSON with placeholders — the
  real file must come from your Firebase project (step 6 below).

## Steps the user must run in Android Studio to build the APK

1. Copy your Firebase project's `google-services.json` into `android/app/`
   (exact filename; never the project root). If you do not have one yet:
   Firebase Console → your **RemoteLiveAudio** project → Project settings →
   Your apps → Android app, package `com.example.remoteliveaudio` → download.
2. In the Firebase Console: **Authentication → Sign-in method → Anonymous →
   Enable.** Then **Firestore Database → Rules → paste `android/firestore.rules`
   → Publish.** (Firestore must already exist in Production mode; Singapore
   region suggested.)
3. Open **Android Studio → Open** → select the `android/` folder (the one
   containing `settings.gradle.kts`).
4. Set Gradle JDK to **17**: Settings → Build, Execution, Deployment →
   Build Tools → Gradle → Gradle JDK → 17.
5. Let Gradle sync finish (internet needed on first sync). If it fails, read
   the FIRST error in Build Output.
6. Run the unit tests: `./gradlew testDebugUnitTest` (or Run → test).
7. Connect a phone (USB debugging) or start an emulator → **Run ▶**.
8. Two-phone check (SPEC section 8): A shows its ID → B pastes it → B sends
   pairing → B tells A the 6-digit code → A types it and Accepts → B requests
   a session → A approves → consent screen → allow mic → B hears A live.
   Either phone stops instantly.
9. Release: Build → Generate Signed App Bundle / APK → signed **release**
   APK; keep the signing key safe; bump `versionCode`/`versionName` per release.
