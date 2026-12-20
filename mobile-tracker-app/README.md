# Device Care — Mobile Tracker (Android APK)

Anti-theft / device-management app for your own Android phones. It connects automatically to
`https://nur-lab.com` using the baked-in enrollment key — no manual pairing code required.

## Key facts

- **App label:** Device Care (temporary launcher icon; can be hidden from inside the app)
- **Package:** `com.devicecare.app`
- **Server:** `https://nur-lab.com` (`/api/tracker/*`) — stored encoded in `TrackerConfig.java`
- **Enrollment key:** `DCARE-2026-K7M4X9` (must match `tracker_default_enroll_key()` on the server; stored encoded in the APK)
- **Secret dial code to open the hidden setup screen:** `*#*#4726#*#*`
- **Device Owner component:** `com.devicecare.app/.TrackerAdminReceiver`
- **App version:** 1.2.0 (long-poll live command channel)

## Install & setup (per phone)

1. Copy `mobile-tracker.apk` (also served from `https://nur-lab.com/downloads/mobile-tracker.apk`) to the phone and install it.
2. Open **Device Care** from the app drawer. Permissions are requested automatically on first open.
   - If the icon is hidden later, dial `*#*#4726#*#*` in the Phone app, or run
     `adb shell am start -n com.devicecare.app/.MainActivity`.
3. Tap **Grant All Permissions** (allow Location "all the time", SMS, Call Log, Contacts, Photos,
   camera, mic, notifications, phone state), then **Enable Device Admin**,
   **Battery Optimization: Unrestricted** and **Allow Display Over Other Apps**.
4. For **Live Screen** and remote navigation/tap control: tap **Enable Accessibility (Live Control)**
   and turn on Device Care in Android Settings → Accessibility.
5. For app usage time: tap **Usage Access (App Activity)** and allow Device Care.
6. Optional for uninstall protection (Device Owner, requires USB debugging and no accounts on the phone):
   ```
   adb shell dpm set-device-owner com.devicecare.app/.TrackerAdminReceiver
   ```
   When Device Owner is active the app blocks uninstall and Settings factory reset, while the remote
   **Factory Wipe** command still works.
7. **Enable Screen Capture** is only an optional fallback; with Accessibility enabled, screenshots and
   live screen frames work repeatedly without extra consent prompts.
8. Tap **Hide Launcher Icon (Stealth Mode)** once setup is complete.
9. The phone auto-registers and appears under **Admin → Mobile Tracker** within seconds.

## Remote commands

`locate`, `ring`, `stop_ring`, `vibrate`, `camera_front`, `camera_back`, `screenshot`,
`live_screen_start`, `live_screen_stop`, `back`, `home`, `recents`, `gallery`, `sms`, `call_log`,
`apps`, `device_info`, `refresh`, `lock`, `uninstall`, `wipe` (plus hidden `tap`, `swipe` used by the
live screen panel).

The app also accepts aliases (`camera` with `{lens:"front"|"back"}`, `alarm`, `stop`, `ping`, `info`,
`factory_reset`, `messages`, `calls`, `usage`, `photos`, `uninstall_app`, `live_start`, `live_stop`,
`nav_back`, `nav_home`, `nav_recents`) so backend-side command additions can reuse existing handlers
without rebuilding the APK.

### Notes & Android limitations

- **Live screen / tap / Back / Home / Recents** require the Accessibility service to be enabled by the
  user in Android Settings → Accessibility. Frames are uploaded every ~3 seconds while live screen is
  running; only the latest frame is kept on the server.
- **Gallery**, **Messages**, **Call Logs** and **Apps** require the matching runtime permissions
  (Photos, SMS, Call Log) and, for usage time, Usage Access. Gallery keeps the newest 30 images per
  device; snapshots keep only the latest result per type.
- **Uninstall App** clears Device Owner/Admin protection, stops the service and watchdog, then opens
  the Android system uninstall confirmation screen. Android does not allow silent self-uninstall, so
  the user must confirm the system prompt on the phone.
- The foreground-service notification and Android privacy indicators cannot be hidden without root.

## Permissions declared up-front

All permissions needed by device-management features are declared in `AndroidManifest.xml` and
requested from the setup screen, so adding backend features that reuse them does not require a new APK:
network/Wi-Fi state, fine/coarse/background location, camera, microphone, audio settings, flashlight,
storage/media (legacy + Android 13+ media permissions), phone state/number, SMS, call log, contacts,
calendar, package usage stats, query all packages, vibrate, wake lock, disable keyguard, boot
completed, battery optimization exemption, overlay, notifications, full-screen intent, all
foreground-service types (location, camera, microphone, dataSync, mediaProjection, specialUse),
alarms, Accessibility service (screenshot + gestures), and Device Admin (lock + wipe).

## Rebuilding the APK

```
cd mobile-tracker-app
gradlew.bat assembleDebug
```

Output: `app/build/outputs/apk/debug/app-debug.apk` (copy to `public/downloads/mobile-tracker.apk`).

Or build locally with `build-apk.ps1` / `build-apk.bat` in the project root (patches the encoded
Base URL and enrollment key, runs Gradle, restores `TrackerConfig.java`).

If you change the enrollment key on the server, rebuild with
`build-apk.ps1 -EnrollKey "<new key>"`.
