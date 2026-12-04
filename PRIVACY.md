# Privacy Policy — Remote Live Audio v2.0

Last updated: 30 November 2026.

## What this app is

Remote Live Audio is a **consent-based** live audio app between two phones.
Phone A (Sender) shares its microphone live with Phone B (Receiver) only after
explicitly approving the pairing and either approving each session or enabling
Always Allow for that exact paired device. It is not a
surveillance app: there is no secret microphone, no hidden indicator, and no
recording.

## What the app collects

- **Firebase Anonymous UID** — a random identifier created when the app first
  signs in anonymously. It is an identifier, not a password. Knowing a UID
  alone gives no access: pairing still needs Phone A's explicit Accept, and
  every session needs Phone A's approval; in-app consent is required unless Phone A explicitly enables Always Allow for that exact paired device.
- **Pairing and session control messages** (stored in Cloud Firestore):
  sender/receiver UIDs, pairing status (`pending` / `accepted` / `rejected`),
  session status (`requested` / `approved` / `stopped` / `revoked`),
  a 6-digit one-time pairing challenge code, and WebRTC signalling
  (SDP offer/answer and ICE candidates). Signalling carries connection setup
  data only — **never audio**.
- **TURN server settings** (optional, if you enter them): stored in the
  phone's private app storage only. They are never uploaded to Firestore,
  never hard-coded, and never leave the device.

## What the app does NOT collect

- **No audio is recorded or stored** — audio is streamed live only, from
  Phone A's microphone to Phone B's speaker/headphones, and is never saved on
  either phone or on any server.
- **No location, contacts, photos, or other personal data** is collected.
- **No advertising SDKs, no analytics SDKs.**

## Consent and control

- Android microphone permission is requested before microphone capture when needed.
  The in-app consent screen appears for each session unless Phone A has explicitly
  enabled Always Allow for that exact paired device. Permission is never silently
  enabled at launch.
- While audio is live, Android's mic Privacy Indicator is always visible and
  is never hidden, and a persistent notification
  ("🔴 Live audio — tap to stop") stays on screen with a Stop action.
- **Either phone can stop a session instantly.** Phone B's Stop, Phone A's
  Emergency Stop / Revoke, or the notification's Stop action all end the
  stream on both phones at once.
- Pairing does **not** automatically give persistent permission. Always Allow is OFF by default and can be enabled by Phone A for one specific accepted pairing. When enabled, future sessions from that device do not require another in-app consent tap. Phone A can disable it at any time; unpairing deletes it. Android's microphone permission, privacy indicator, and foreground notification remain in force.
- An approved-but-not-started session expires
  after 30 minutes.
- Either side can **Unpair** at any time; unpairing revokes any live session
  and a new pairing is then required.

## Data retention

- Pairing/session control documents stay in Firestore until you Unpair or
  until the session ends (`stopped` / `revoked`); signalling messages are
  deleted when a session stops. To remove all of your data, Unpair from both
  phones and delete the app (which discards the anonymous identity).
- Firebase (Google) processes the data above under Google's own privacy
  terms for Firebase Authentication and Cloud Firestore.

## Contact

Questions about this policy: contact the app provider (Infotech House).
