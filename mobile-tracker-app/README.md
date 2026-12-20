# Device Care — Mobile Tracker (Android APK)

Hidden anti-theft / device-management app for your own Android phones. It connects automatically to
`https://nur-lab.com` using the baked-in enrollment key — no manual pairing code required.

## Key facts

- **App label:** Device Care (no launcher icon)
- **Package:** `com.nurlab.devicecare`
- **Server:** `https://nur-lab.com` (`/api/tracker/*`)
- **Enrollment key:** `NURLAB-TRACKER-2026` (must match `tracker_default_enroll_key()` on the server)
- **Secret dial code to open the hidden setup screen:** `*#*#4726#*#*`
- **Device Owner component:** `com.nurlab.devicecare/.TrackerAdminReceiver`

## Install & setup (per phone)

1. Copy `mobile-tracker.apk` (also served from `https://nur-lab.com/downloads/mobile-tracker.apk`) to the phone and install it.
2. Open the hidden setup screen:
   - First launch after install (if the dial code does not open it yet):
     `adb shell am start -n com.nurlab.devicecare/.MainActivity`
   - After the app has been opened once: dial `*#*#4726#*#*` in the Phone app.
3. In the app tap **Grant All Permissions** (foreground + background location, camera, mic, notifications, media, phone state), then **Enable Device Admin**, **Battery Optimization: Unrestricted** and **Allow Display Over Other Apps**.
4. Optional but recommended for uninstall protection (Device Owner, requires USB debugging and no accounts on the phone):
   ```
   adb shell dpm set-device-owner com.nurlab.devicecare/.TrackerAdminReceiver
   ```
   When Device Owner is active the app blocks uninstall and Settings factory reset, while the remote **Factory Wipe** command still works.
5. Tap **Enable Screen Capture** once if you want remote screenshots (Android requires one-time user consent per MediaProjection session).
6. The phone auto-registers and appears under **Admin → Mobile Tracker** within seconds.

## Remote commands

`locate`, `ring`, `stop_ring`, `vibrate`, `camera_front`, `camera_back`, `screenshot`, `lock`,
`device_info`, `refresh`, `wipe`.

The app also accepts aliases (`camera` with `{lens:"front"|"back"}`, `alarm`, `stop`, `ping`, `info`,
`factory_reset`) so backend-side command additions can reuse existing handlers without rebuilding the APK.

## Permissions declared up-front

All permissions needed by device-management features are declared in `AndroidManifest.xml` and
requested from the setup screen, so adding backend features that reuse them does not require a new APK:
network/Wi-Fi state, fine/coarse/background location, camera, microphone, audio settings, flashlight,
storage/media (legacy + Android 13+ media permissions), phone state/number, vibrate, wake lock,
disable keyguard, boot completed, battery optimization exemption, overlay, notifications, full-screen
intent, all foreground-service types (location, camera, microphone, dataSync, mediaProjection, specialUse),
alarms, and Device Admin (lock + wipe).

## Rebuilding the APK

```
cd mobile-tracker-app
gradlew.bat assembleDebug
```

Output: `app/build/outputs/apk/debug/app-debug.apk` (copy to `public/downloads/mobile-tracker.apk`).

If you change the enrollment key on the server, update `TrackerConfig.ENROLL_KEY` and rebuild.
