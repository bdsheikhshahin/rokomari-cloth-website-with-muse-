# Combined Rokomari + Remote Live Audio build

This archive combines the ecommerce-style home screen and Remote Live Audio (RLA) launcher with Phone A / Phone B session controls.

## v2.5 Always Allow
- Phone A can enable/disable Always Allow separately for each accepted Phone B pairing.
- It defaults OFF, including for legacy pairings where the field is absent.
- When ON, that exact paired Phone B may start subsequent sessions without another in-app consent tap. The session is still approved by Phone A's persisted per-device authorization.
- Android runtime RECORD_AUDIO permission, OS microphone privacy indicator, and foreground-service notification remain mandatory and visible. Always Allow does not bypass Android permissions or hide system indicators.
- Turning Always Allow OFF stops and revokes that receiver's active stream, if any.
- Unpair deletes the pairing document, which deletes the associated Always Allow setting. A new pairing starts with Always Allow OFF.
- Firestore rules permit only Phone A to change the flag on its own accepted pairing; other paired devices cannot inherit it.

## Existing behavior retained
- Existing auto-approve remains separate: it skips the manual request approval but still requires the in-app consent screen unless Always Allow is enabled.
- Phone A and Phone B can stop a live session; Phone A can revoke it.
- Compact foreground-service notification configuration is retained.

## Build/test status
Source changes and unit tests are included. Build/test execution is attempted in the supplied environment; physical-device behavior still requires verification on Android devices.
