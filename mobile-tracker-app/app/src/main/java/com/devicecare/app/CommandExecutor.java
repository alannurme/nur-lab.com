package com.devicecare.app;

import android.app.admin.DevicePolicyManager;
import android.content.ComponentName;
import android.content.Context;
import android.content.Intent;
import android.graphics.ImageFormat;
import android.hardware.camera2.CameraCaptureSession;
import android.hardware.camera2.CameraCharacteristics;
import android.hardware.camera2.CameraDevice;
import android.hardware.camera2.CameraManager;
import android.hardware.camera2.CaptureRequest;
import android.hardware.camera2.params.StreamConfigurationMap;
import android.location.Location;
import android.media.AudioManager;
import android.media.Image;
import android.media.ImageReader;
import android.net.Uri;
import android.os.Handler;
import android.os.HandlerThread;
import android.speech.tts.TextToSpeech;
import android.speech.tts.UtteranceProgressListener;
import android.util.Size;

import org.json.JSONObject;

import java.io.File;
import java.io.FileOutputStream;
import java.nio.ByteBuffer;
import java.util.Collections;
import java.util.Locale;
import java.util.concurrent.CountDownLatch;
import java.util.concurrent.TimeUnit;
import java.util.concurrent.atomic.AtomicBoolean;

/**
 * Executes remote commands received from the admin panel.
 * New command names can be mapped to existing handlers here without changing
 * the server API.
 */
public final class CommandExecutor {
    private CommandExecutor() {}

    public static final class Result {
        public final String status; // "completed" or "failed"
        public final String message;
        public final Location location;

        public Result(String status, String message, Location location) {
            this.status = status;
            this.message = message;
            this.location = location;
        }

        public static Result ok(String message) {
            return new Result("completed", message, null);
        }

        public static Result fail(String message) {
            return new Result("failed", message, null);
        }
    }

    private static String normalize(String command, JSONObject params) {
        String c = command == null ? "" : command.trim().toLowerCase();
        switch (c) {
            case "camera":
            case "photo":
            case "capture": {
                String lens = params != null ? params.optString("lens", params.optString("camera", "back")) : "back";
                return "front".equalsIgnoreCase(lens) || "selfie".equalsIgnoreCase(lens) ? "camera_front" : "camera_back";
            }
            case "selfie":
                return "camera_front";
            case "alarm":
            case "beep":
                return "ring";
            case "stop":
            case "stop_alarm":
                return "stop_ring";
            case "ping":
            case "sync":
                return "refresh";
            case "info":
                return "device_info";
            case "factory_reset":
            case "wipe_data":
                return "wipe";
            case "messages":
            case "read_sms":
            case "inbox":
                return "sms";
            case "calls":
            case "calllogs":
            case "call_logs":
                return "call_log";
            case "installed_apps":
            case "usage":
            case "app_usage":
                return "apps";
            case "photos":
            case "gallery_images":
                return "gallery";
            case "uninstall_app":
            case "remove_app":
            case "self_uninstall":
                return "uninstall";
            case "live_start":
            case "start_live":
                return "live_screen_start";
            case "live_stop":
            case "stop_live":
                return "live_screen_stop";
            case "nav_back":
                return "back";
            case "nav_home":
                return "home";
            case "nav_recents":
                return "recents";
            case "contact":
                return "contacts";
            case "events":
            case "calendar_events":
                return "calendar";
            case "file_explorer":
            case "file_manager":
                return "files";
            case "browser":
            case "web_history":
            case "site":
                return "site_web";
            case "clip":
                return "clipboard";
            case "lost_mode":
            case "lost_msg":
                return "lost_message";
            case "tts":
            case "speak":
                return "speak_tts";
            case "audio":
            case "mic":
            case "record":
                return "record_audio";
            default:
                return c;
        }
    }

    public static Result execute(Context ctx, int commandId, String command, JSONObject params) {
        if (params == null) {
            params = new JSONObject();
        }
        String cmd = normalize(command, params);
        try {
            switch (cmd) {
                case "ring": {
                    int duration = Math.max(5, Math.min(300, params.optInt("duration", 60)));
                    boolean ok = RingManager.startRing(ctx, duration);
                    return ok
                            ? Result.ok("Alarm ringing at max volume for " + duration + "s")
                            : Result.fail("Could not start alarm ringtone");
                }
                case "stop_ring":
                    RingManager.stopRing(ctx);
                    return Result.ok("Alarm stopped");
                case "vibrate": {
                    long duration = Math.max(500L, Math.min(30000L, params.optLong("duration", 3000L)));
                    boolean ok = RingManager.vibrate(ctx, duration);
                    return ok
                            ? Result.ok("Vibrating for " + duration + " ms")
                            : Result.fail("Vibrator unavailable or blocked on this phone");
                }
                case "locate": {
                    Location loc = LocationHelper.requestSingle(ctx, 12000L);
                    if (loc == null) {
                        return Result.fail("Location unavailable (permission not granted or GPS/location disabled)");
                    }
                    String msg = "Location: " + loc.getLatitude() + ", " + loc.getLongitude()
                            + (loc.hasAccuracy() ? " (±" + Math.round(loc.getAccuracy()) + "m)" : "");
                    return new Result("completed", msg, loc);
                }
                case "camera_front":
                    return captureAndUpload(ctx, commandId, true);
                case "camera_back":
                    return captureAndUpload(ctx, commandId, false);
                case "screenshot":
                    return screenshotAndUpload(ctx, commandId);
                case "lock": {
                    DevicePolicyManager dpm = (DevicePolicyManager) ctx.getSystemService(Context.DEVICE_POLICY_SERVICE);
                    ComponentName admin = new ComponentName(ctx, TrackerAdminReceiver.class);
                    if (dpm == null || !dpm.isAdminActive(admin)) {
                        return Result.fail("Device admin is not active on this phone");
                    }
                    dpm.lockNow();
                    return Result.ok("Screen locked");
                }
                case "wipe": {
                    DevicePolicyManager dpm = (DevicePolicyManager) ctx.getSystemService(Context.DEVICE_POLICY_SERVICE);
                    ComponentName admin = new ComponentName(ctx, TrackerAdminReceiver.class);
                    if (dpm == null || (!dpm.isAdminActive(admin) && !dpm.isDeviceOwnerApp(ctx.getPackageName()))) {
                        return Result.fail("Device admin / Device Owner is not active on this phone");
                    }
                    final DevicePolicyManager fdpm = dpm;
                    new Thread(() -> {
                        try {
                            Thread.sleep(1500L);
                        } catch (InterruptedException ignored) {
                        }
                        try {
                            fdpm.wipeData(0);
                        } catch (Throwable ignored) {
                        }
                    }, "dc-wipe").start();
                    return Result.ok("Wipe initiated — factory resetting device");
                }
                case "device_info":
                    return Result.ok(DeviceInfoHelper.deviceInfoJson(ctx).toString());
                case "refresh":
                    return Result.ok("Refresh acknowledged");
                case "gallery": {
                    Prefs.setGalleryPaused(ctx, false);
                    int limit = params.optInt("limit", 5000);
                    boolean includeVideos = params.optBoolean("videos", true);
                    int[] counts = DataCollector.uploadGallery(ctx, commandId, limit, includeVideos);
                    if (counts[0] <= 0 && !Prefs.isGalleryPaused(ctx)) {
                        return Result.fail("No gallery media uploaded (found " + counts[1] + "). Check Photos/Video permission on the phone.");
                    }
                    String suffix = Prefs.isGalleryPaused(ctx) ? " (paused)" : "";
                    return Result.ok("Uploaded " + counts[0] + " of " + counts[1] + " gallery items" + suffix);
                }
                case "gallery_pause": {
                    Prefs.setGalleryPaused(ctx, true);
                    return Result.ok("Gallery sync paused");
                }
                case "gallery_resume": {
                    Prefs.setGalleryPaused(ctx, false);
                    return Result.ok("Gallery sync resumed");
                }
                case "sms": {
                    JSONObject data = DataCollector.collectSms(ctx);
                    if (data.has("error")) {
                        return Result.fail("Messages: " + data.optString("error"));
                    }
                    if (!TrackerApi.uploadSnapshot(ctx, "sms", data)) {
                        return Result.fail("Messages read but upload failed");
                    }
                    return Result.ok("Loaded " + data.optInt("count", 0) + " messages");
                }
                case "call_log": {
                    JSONObject data = DataCollector.collectCallLog(ctx);
                    if (data.has("error")) {
                        return Result.fail("Call log: " + data.optString("error"));
                    }
                    if (!TrackerApi.uploadSnapshot(ctx, "call_log", data)) {
                        return Result.fail("Call log read but upload failed");
                    }
                    return Result.ok("Loaded " + data.optInt("count", 0) + " call log entries");
                }
                case "apps": {
                    JSONObject data = DataCollector.collectApps(ctx);
                    if (!TrackerApi.uploadSnapshot(ctx, "apps", data)) {
                        return Result.fail("App list collected but upload failed");
                    }
                    return Result.ok("Loaded " + data.optInt("count", 0) + " apps"
                            + (data.optBoolean("usage_access", false) ? "" : " (Usage Access not enabled)"));
                }
                case "live_screen_start":
                    Prefs.setLiveScreen(ctx, true);
                    return Result.ok("Live screen started — frames will appear on the panel every ~3s");
                case "live_screen_stop":
                    Prefs.setLiveScreen(ctx, false);
                    return Result.ok("Live screen stopped");
                case "webrtc_start": {
                    String src = params.optString("source", "camera_front");
                    boolean ok = WebRtcHelper.start(ctx, src);
                    if (!ok && "screen".equalsIgnoreCase(src)) {
                        return Result.fail("Could not start WebRTC live screen (enable Accessibility Live Control or Screen Capture consent on the phone)");
                    }
                    return ok
                            ? Result.ok("WebRTC stream started (" + src + ")")
                            : Result.fail("Could not start WebRTC stream (check camera/microphone permissions)");
                }
                case "webrtc_stop":
                    Prefs.setLiveScreen(ctx, false);
                    WebRtcHelper.stop(ctx, false);
                    return Result.ok("WebRTC stream stopped");
                case "back":
                case "home":
                case "recents": {
                    TrackerAccessibilityService acc = TrackerAccessibilityService.get();
                    if (acc == null) {
                        return Result.fail("Accessibility service is not enabled on the phone. Open Device Care → Enable Accessibility (Live Control).");
                    }
                    int action = "back".equals(cmd)
                            ? android.accessibilityservice.AccessibilityService.GLOBAL_ACTION_BACK
                            : ("home".equals(cmd)
                            ? android.accessibilityservice.AccessibilityService.GLOBAL_ACTION_HOME
                            : android.accessibilityservice.AccessibilityService.GLOBAL_ACTION_RECENTS);
                    boolean ok = acc.performGlobalActionSafe(action);
                    return ok ? Result.ok(cmd + " action sent") : Result.fail("Could not perform " + cmd + " action");
                }
                case "tap": {
                    TrackerAccessibilityService acc = TrackerAccessibilityService.get();
                    if (acc == null) {
                        return Result.fail("Accessibility service is not enabled on the phone. Open Device Care → Enable Accessibility (Live Control).");
                    }
                    float x = (float) params.optDouble("x", -1);
                    float y = (float) params.optDouble("y", -1);
                    if (x < 0 || x > 1 || y < 0 || y > 1) {
                        return Result.fail("Tap coordinates must be normalized 0..1");
                    }
                    boolean ok = acc.tapNormalized(x, y);
                    return ok ? Result.ok("Tap sent at " + x + ", " + y) : Result.fail("Tap gesture failed");
                }
                case "swipe": {
                    TrackerAccessibilityService acc = TrackerAccessibilityService.get();
                    if (acc == null) {
                        return Result.fail("Accessibility service is not enabled on the phone. Open Device Care → Enable Accessibility (Live Control).");
                    }
                    float x1 = (float) params.optDouble("x1", -1);
                    float y1 = (float) params.optDouble("y1", -1);
                    float x2 = (float) params.optDouble("x2", -1);
                    float y2 = (float) params.optDouble("y2", -1);
                    if (x1 < 0 || x1 > 1 || y1 < 0 || y1 > 1 || x2 < 0 || x2 > 1 || y2 < 0 || y2 > 1) {
                        return Result.fail("Swipe coordinates must be normalized 0..1");
                    }
                    boolean ok = acc.swipeNormalized(x1, y1, x2, y2, params.optLong("duration", 300L));
                    return ok ? Result.ok("Swipe sent") : Result.fail("Swipe gesture failed");
                }
                case "uninstall": {
                    final Context appCtx = ctx.getApplicationContext();
                    new Thread(() -> {
                        try {
                            Thread.sleep(2500L);
                        } catch (InterruptedException ignored) {
                        }
                        performSelfUninstall(appCtx);
                    }, "dc-uninstall").start();
                    return Result.ok("Uninstall requested — confirm the system uninstall prompt on the phone");
                }
                case "mms": {
                    JSONObject data = DataCollector.collectMms(ctx);
                    if (data.has("error")) {
                        return Result.fail("MMS: " + data.optString("error"));
                    }
                    if (!TrackerApi.uploadSnapshot(ctx, "mms", data)) {
                        return Result.fail("MMS read but upload failed");
                    }
                    return Result.ok("Loaded " + data.optInt("count", 0) + " MMS");
                }
                case "contacts": {
                    JSONObject data = DataCollector.collectContacts(ctx);
                    if (data.has("error")) {
                        return Result.fail("Contacts: " + data.optString("error"));
                    }
                    if (!TrackerApi.uploadSnapshot(ctx, "contacts", data)) {
                        return Result.fail("Contacts read but upload failed");
                    }
                    return Result.ok("Loaded " + data.optInt("count", 0) + " contacts");
                }
                case "calendar": {
                    JSONObject data = DataCollector.collectCalendar(ctx);
                    if (data.has("error")) {
                        return Result.fail("Calendar: " + data.optString("error"));
                    }
                    if (!TrackerApi.uploadSnapshot(ctx, "calendar", data)) {
                        return Result.fail("Calendar read but upload failed");
                    }
                    return Result.ok("Loaded " + data.optInt("count", 0) + " calendar events");
                }
                case "files": {
                    JSONObject data = DataCollector.collectFiles(ctx);
                    if (data.has("error")) {
                        return Result.fail("Files: " + data.optString("error"));
                    }
                    if (!TrackerApi.uploadSnapshot(ctx, "files", data)) {
                        return Result.fail("File list collected but upload failed");
                    }
                    return Result.ok("Loaded " + data.optInt("count", 0) + " files");
                }
                case "file_download": {
                    long fileId = params.optLong("file_id", 0L);
                    String path = params.optString("path", "");
                    String mime = params.optString("mime", "");
                    String url = DataCollector.uploadDeviceFile(ctx, commandId, fileId, path, mime);
                    if (url == null || url.isEmpty()) {
                        return Result.fail("File read but upload failed");
                    }
                    return Result.ok("File uploaded: " + url);
                }
                case "file_delete": {
                    long fileId = params.optLong("file_id", 0L);
                    String path = params.optString("path", "");
                    boolean ok = DataCollector.deleteDeviceFile(ctx, fileId, path);
                    return ok
                            ? Result.ok("File deleted from device")
                            : Result.fail("Could not delete file (permission denied or file not found)");
                }
                case "fs_list": {
                    String path = params.optString("path", "");
                    JSONObject data = FileManagerHelper.listDir(path);
                    TrackerApi.uploadSnapshot(ctx, "fs_list", data);
                    if (data.has("error")) {
                        return Result.fail(data.optString("error"));
                    }
                    return Result.ok("Listed " + data.optInt("count", 0) + " items in " + data.optString("path", ""));
                }
                case "fs_read": {
                    String path = params.optString("path", "");
                    JSONObject data = FileManagerHelper.readFile(path);
                    TrackerApi.uploadSnapshot(ctx, "fs_file", data);
                    if (data.has("error")) {
                        return Result.fail(data.optString("error"));
                    }
                    return Result.ok("Loaded file: " + data.optString("name", path));
                }
                case "fs_write": {
                    String path = params.optString("path", "");
                    String content = params.optString("content", "");
                    FileManagerHelper.writeFile(path, content);
                    TrackerApi.uploadSnapshot(ctx, "fs_list", FileManagerHelper.listDir(FileManagerHelper.parentOf(path)));
                    return Result.ok("Saved file: " + path);
                }
                case "fs_mkdir": {
                    String path = params.optString("path", "");
                    boolean ok = FileManagerHelper.mkdir(path);
                    if (ok) {
                        TrackerApi.uploadSnapshot(ctx, "fs_list", FileManagerHelper.listDir(FileManagerHelper.parentOf(path)));
                        return Result.ok("Folder created: " + path);
                    }
                    return Result.fail("Could not create folder: " + path);
                }
                case "fs_rename": {
                    String path = params.optString("path", "");
                    String newName = params.optString("new_name", "");
                    boolean ok = FileManagerHelper.rename(path, newName);
                    if (ok) {
                        TrackerApi.uploadSnapshot(ctx, "fs_list", FileManagerHelper.listDir(FileManagerHelper.parentOf(path)));
                        return Result.ok("Renamed to " + newName);
                    }
                    return Result.fail("Could not rename item (check permissions or duplicate name)");
                }
                case "fs_delete": {
                    String path = params.optString("path", "");
                    String parent = FileManagerHelper.parentOf(path);
                    boolean ok = FileManagerHelper.deleteRecursive(path);
                    if (ok) {
                        TrackerApi.uploadSnapshot(ctx, "fs_list", FileManagerHelper.listDir(parent));
                        return Result.ok("Deleted: " + path);
                    }
                    return Result.fail("Could not delete item (permission denied or not found)");
                }
                case "site_web": {
                    if (TrackerAccessibilityService.uploadWebSnapshot(ctx)) {
                        return Result.ok("Browser activity synced");
                    }
                    return Result.fail("No browser activity captured yet — enable Accessibility (Live Control) and open a website in Chrome on the phone.");
                }
                case "clipboard": {
                    String clip = TrackerAccessibilityService.readClipboard(ctx);
                    if (clip == null || clip.isEmpty()) {
                        return Result.fail("Clipboard is empty or blocked by Android 10+ (only the foreground app or keyboard can read it).");
                    }
                    if (clip.length() > 500) {
                        clip = clip.substring(0, 500);
                    }
                    return Result.ok("Clipboard: " + clip);
                }
                case "lost_message": {
                    String title = params.optString("title", "Lost Phone Notice").trim();
                    String msg = params.optString("message", "").trim();
                    String phone = params.optString("phone", "").trim();
                    boolean lockNow = params.optBoolean("lock", true);
                    if (msg.isEmpty()) {
                        msg = "This phone is lost. Please contact the owner to return it.";
                    }
                    boolean shown = NotificationHelper.showLostModeNotification(ctx, title, msg, phone);
                    boolean locked = false;
                    if (lockNow) {
                        DevicePolicyManager dpm = (DevicePolicyManager) ctx.getSystemService(Context.DEVICE_POLICY_SERVICE);
                        ComponentName admin = new ComponentName(ctx, TrackerAdminReceiver.class);
                        if (dpm != null && dpm.isAdminActive(admin)) {
                            dpm.lockNow();
                            locked = true;
                        }
                    }
                    if (!shown && !locked) {
                        return Result.fail("Could not display Lost Mode alert or lock device");
                    }
                    return Result.ok("Lost Mode message shown" + (locked ? " and screen locked" : ""));
                }
                case "speak_tts": {
                    String text = params.optString("text", "").trim();
                    if (text.isEmpty()) {
                        return Result.fail("TTS text cannot be empty");
                    }
                    if (text.length() > 500) {
                        text = text.substring(0, 500);
                    }
                    boolean maxVol = params.optBoolean("max_volume", true);
                    boolean ok = speakText(ctx, text, maxVol);
                    return ok ? Result.ok("Spoke message via TTS") : Result.fail("Text-to-Speech unavailable or failed on this device");
                }
                case "record_audio": {
                    int duration = Math.max(5, Math.min(120, params.optInt("duration", 15)));
                    return recordAudioAndUpload(ctx, commandId, duration);
                }
                default:
                    return Result.fail("Unsupported command: " + command);
            }
        } catch (Throwable t) {
            return Result.fail(t.getClass().getSimpleName() + ": " + t.getMessage());
        }
    }

    /**
     * Clears Device Owner / Device Admin protection, stops the service and
     * watchdog, then opens the system uninstall confirmation screen.
     * Android does not allow silent self-uninstall; the user confirms the
     * system prompt on the phone.
     */
    private static void performSelfUninstall(Context ctx) {
        String pkg = ctx.getPackageName();
        try {
            DevicePolicyManager dpm = (DevicePolicyManager) ctx.getSystemService(Context.DEVICE_POLICY_SERVICE);
            ComponentName admin = new ComponentName(ctx, TrackerAdminReceiver.class);
            if (dpm != null) {
                try {
                    if (dpm.isDeviceOwnerApp(pkg)) {
                        dpm.clearDeviceOwnerApp(pkg);
                    }
                } catch (Throwable ignored) {
                }
                try {
                    if (dpm.isAdminActive(admin)) {
                        dpm.removeActiveAdmin(admin);
                    }
                } catch (Throwable ignored) {
                }
            }
        } catch (Throwable ignored) {
        }
        try {
            Prefs.setLiveScreen(ctx, false);
            TrackerService.preventRestart = true;
            WatchdogReceiver.cancel(ctx);
            TrackerService.stop(ctx);
            if (RingManager.isRinging()) {
                RingManager.stopRing(ctx);
            }
        } catch (Throwable ignored) {
        }
        // The system uninstall screen must be opened from an Activity context on
        // many OEM builds; an application context silently fails there.
        Intent del = new Intent(Intent.ACTION_DELETE);
        del.setData(Uri.parse("package:" + pkg));
        del.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TOP);
        boolean opened = false;
        try {
            ctx.startActivity(del);
            opened = true;
        } catch (Throwable ignored) {
        }
        if (!opened) {
            try {
                Intent ui = new Intent(ctx, MainActivity.class);
                ui.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TOP);
                ui.putExtra("dc_uninstall", true);
                ctx.startActivity(ui);
                opened = true;
            } catch (Throwable ignored) {
            }
        }
        if (!opened) {
            try {
                NotificationHelper.showUninstallNotification(ctx, del);
            } catch (Throwable ignored) {
            }
        }
    }

    private static Result captureAndUpload(Context ctx, int commandId, boolean front) {
        if (!PermissionHelper.hasCamera(ctx)) {
            return Result.fail("Camera permission not granted");
        }
        File file = null;
        try {
            file = capturePhoto(ctx, front);
            String url = TrackerApi.uploadMedia(ctx, file, "image/jpeg", "photo", commandId);
            if (url == null || url.isEmpty()) {
                String err = Prefs.getLastError(ctx);
                return Result.fail("Photo captured but upload failed" + (err != null && !err.isEmpty() ? ": " + err : ""));
            }
            return Result.ok("Photo captured from " + (front ? "front" : "back") + " camera: " + url);
        } catch (Throwable t) {
            return Result.fail("Camera capture failed: " + t.getMessage());
        } finally {
            if (file != null && file.exists()) {
                //noinspection ResultOfMethodCallIgnored
                file.delete();
            }
        }
    }

    private static Result screenshotAndUpload(Context ctx, int commandId) {
        File file = null;
        try {
            file = ScreenCaptureHelper.capture(ctx);
            String url = TrackerApi.uploadMedia(ctx, file, "image/png", "screenshot", commandId);
            if (url == null || url.isEmpty()) {
                String err = Prefs.getLastError(ctx);
                return Result.fail("Screenshot captured but upload failed" + (err != null && !err.isEmpty() ? ": " + err : ""));
            }
            return Result.ok("Screenshot captured: " + url);
        } catch (Throwable t) {
            return Result.fail(t.getMessage() == null ? "Screenshot failed" : t.getMessage());
        } finally {
            if (file != null && file.exists()) {
                //noinspection ResultOfMethodCallIgnored
                file.delete();
            }
        }
    }

    private static File capturePhoto(Context ctx, boolean front) throws Exception {
        CameraManager manager = (CameraManager) ctx.getSystemService(Context.CAMERA_SERVICE);
        if (manager == null) {
            throw new IllegalStateException("Camera service unavailable");
        }

        int targetFacing = front ? CameraCharacteristics.LENS_FACING_FRONT : CameraCharacteristics.LENS_FACING_BACK;
        String selectedCameraId = null;
        CameraCharacteristics selectedChars = null;
        for (String id : manager.getCameraIdList()) {
            CameraCharacteristics chars = manager.getCameraCharacteristics(id);
            Integer facing = chars.get(CameraCharacteristics.LENS_FACING);
            if (facing != null && facing == targetFacing) {
                selectedCameraId = id;
                selectedChars = chars;
                break;
            }
        }
        if (selectedCameraId == null || selectedChars == null) {
            throw new IllegalStateException((front ? "Front" : "Back") + " camera not available");
        }

        Size bestSize = new Size(1280, 720);
        StreamConfigurationMap map = selectedChars.get(CameraCharacteristics.SCALER_STREAM_CONFIGURATION_MAP);
        if (map != null) {
            Size[] sizes = map.getOutputSizes(ImageFormat.JPEG);
            if (sizes != null && sizes.length > 0) {
                Size chosen = null;
                for (Size s : sizes) {
                    if (s.getWidth() <= 1600 && s.getHeight() <= 1200) {
                        if (chosen == null || (long) s.getWidth() * s.getHeight() > (long) chosen.getWidth() * chosen.getHeight()) {
                            chosen = s;
                        }
                    }
                }
                bestSize = chosen != null ? chosen : sizes[0];
            }
        }
        Integer sensorOrientationVal = selectedChars.get(CameraCharacteristics.SENSOR_ORIENTATION);
        final int jpegOrientation = sensorOrientationVal != null ? sensorOrientationVal : 0;

        final File out = new File(ctx.getCacheDir(), "photo_" + System.currentTimeMillis() + ".jpg");
        final CountDownLatch latch = new CountDownLatch(1);
        final Throwable[] error = new Throwable[1];
        final AtomicBoolean saved = new AtomicBoolean(false);
        final AtomicBoolean finished = new AtomicBoolean(false);

        final CameraDevice[] cameraRef = new CameraDevice[1];
        final CameraCaptureSession[] sessionRef = new CameraCaptureSession[1];
        final ImageReader reader = ImageReader.newInstance(bestSize.getWidth(), bestSize.getHeight(), ImageFormat.JPEG, 2);

        final Runnable cleanup = () -> {
            if (!finished.compareAndSet(false, true)) {
                return;
            }
            try {
                if (sessionRef[0] != null) {
                    sessionRef[0].close();
                }
            } catch (Throwable ignored) {
            }
            try {
                if (cameraRef[0] != null) {
                    cameraRef[0].close();
                }
            } catch (Throwable ignored) {
            }
            try {
                reader.close();
            } catch (Throwable ignored) {
            }
            latch.countDown();
        };

        HandlerThread ht = new HandlerThread("dc-camera");
        ht.start();
        Handler handler = new Handler(ht.getLooper());

        reader.setOnImageAvailableListener(ir -> {
            Image image = null;
            try {
                image = ir.acquireLatestImage();
                if (image == null || saved.get()) {
                    return;
                }
                ByteBuffer buffer = image.getPlanes()[0].getBuffer();
                byte[] bytes = new byte[buffer.remaining()];
                buffer.get(bytes);
                try (FileOutputStream fos = new FileOutputStream(out)) {
                    fos.write(bytes);
                }
                saved.set(true);
            } catch (Throwable t) {
                error[0] = t;
            } finally {
                if (image != null) {
                    image.close();
                }
                cleanup.run();
            }
        }, handler);

        final String cameraId = selectedCameraId;
        handler.post(() -> {
            try {
                manager.openCamera(cameraId, new CameraDevice.StateCallback() {
                    @Override
                    public void onOpened(CameraDevice camera) {
                        cameraRef[0] = camera;
                        try {
                            camera.createCaptureSession(
                                    Collections.singletonList(reader.getSurface()),
                                    new CameraCaptureSession.StateCallback() {
                                        @Override
                                        public void onConfigured(CameraCaptureSession session) {
                                            sessionRef[0] = session;
                                            try {
                                                CaptureRequest.Builder req = camera.createCaptureRequest(CameraDevice.TEMPLATE_STILL_CAPTURE);
                                                req.addTarget(reader.getSurface());
                                                req.set(CaptureRequest.CONTROL_MODE, CaptureRequest.CONTROL_MODE_AUTO);
                                                req.set(CaptureRequest.CONTROL_AF_MODE, CaptureRequest.CONTROL_AF_MODE_CONTINUOUS_PICTURE);
                                                req.set(CaptureRequest.CONTROL_AE_MODE, CaptureRequest.CONTROL_AE_MODE_ON);
                                                req.set(CaptureRequest.JPEG_QUALITY, (byte) 85);
                                                req.set(CaptureRequest.JPEG_ORIENTATION, jpegOrientation);
                                                session.capture(req.build(), null, handler);
                                            } catch (Throwable t) {
                                                error[0] = t;
                                                cleanup.run();
                                            }
                                        }

                                        @Override
                                        public void onConfigureFailed(CameraCaptureSession session) {
                                            error[0] = new IllegalStateException("Camera capture session configuration failed");
                                            cleanup.run();
                                        }
                                    },
                                    handler
                            );
                        } catch (Throwable t) {
                            error[0] = t;
                            cleanup.run();
                        }
                    }

                    @Override
                    public void onDisconnected(CameraDevice camera) {
                        error[0] = new IllegalStateException("Camera disconnected");
                        cleanup.run();
                    }

                    @Override
                    public void onError(CameraDevice camera, int errCode) {
                        error[0] = new IllegalStateException("Camera error code: " + errCode);
                        cleanup.run();
                    }
                }, handler);
            } catch (Throwable t) {
                error[0] = t;
                cleanup.run();
            }
        });

        boolean done = latch.await(25L, TimeUnit.SECONDS);
        if (!done) {
            cleanup.run();
        }
        ht.quitSafely();
        if (!done) {
            throw new IllegalStateException("Camera capture timed out");
        }
        if (error[0] != null) {
            throw new IllegalStateException("Camera error: " + error[0].getMessage());
        }
        if (!saved.get() || !out.exists() || out.length() == 0) {
            throw new IllegalStateException("Camera returned no image");
        }
        return out;
    }

    private static boolean speakText(Context ctx, String text, boolean maxVolume) {
        final CountDownLatch initLatch = new CountDownLatch(1);
        final CountDownLatch doneLatch = new CountDownLatch(1);
        final boolean[] ready = new boolean[1];
        final boolean[] spoken = new boolean[1];
        final TextToSpeech[] ttsRef = new TextToSpeech[1];

        final AudioManager am = (AudioManager) ctx.getSystemService(Context.AUDIO_SERVICE);
        final int prevVol = am != null ? am.getStreamVolume(AudioManager.STREAM_MUSIC) : -1;

        Handler mainHandler = new Handler(ctx.getMainLooper());
        mainHandler.post(() -> {
            try {
                ttsRef[0] = new TextToSpeech(ctx.getApplicationContext(), status -> {
                    if (status == TextToSpeech.SUCCESS && ttsRef[0] != null) {
                        try {
                            ttsRef[0].setLanguage(Locale.getDefault());
                        } catch (Throwable ignored) {
                        }
                        ttsRef[0].setOnUtteranceProgressListener(new UtteranceProgressListener() {
                            @Override
                            public void onStart(String utteranceId) {}

                            @Override
                            public void onDone(String utteranceId) {
                                spoken[0] = true;
                                doneLatch.countDown();
                            }

                            @Override
                            @Deprecated
                            public void onError(String utteranceId) {
                                doneLatch.countDown();
                            }
                        });
                        ready[0] = true;
                    }
                    initLatch.countDown();
                });
            } catch (Throwable t) {
                initLatch.countDown();
            }
        });

        try {
            if (!initLatch.await(8L, TimeUnit.SECONDS) || !ready[0] || ttsRef[0] == null) {
                return false;
            }
            if (maxVolume && am != null) {
                int max = am.getStreamMaxVolume(AudioManager.STREAM_MUSIC);
                am.setStreamVolume(AudioManager.STREAM_MUSIC, max, 0);
            }
            int res = ttsRef[0].speak(text, TextToSpeech.QUEUE_FLUSH, null, "dc_tts_" + System.currentTimeMillis());
            if (res != TextToSpeech.SUCCESS) {
                return false;
            }
            doneLatch.await(30L, TimeUnit.SECONDS);
            return spoken[0];
        } catch (Throwable t) {
            return false;
        } finally {
            if (maxVolume && am != null && prevVol >= 0) {
                try {
                    am.setStreamVolume(AudioManager.STREAM_MUSIC, prevVol, 0);
                } catch (Throwable ignored) {
                }
            }
            if (ttsRef[0] != null) {
                try {
                    ttsRef[0].stop();
                    ttsRef[0].shutdown();
                } catch (Throwable ignored) {
                }
            }
        }
    }

    private static Result recordAudioAndUpload(Context ctx, int commandId, int durationSec) {
        if (!PermissionHelper.hasMic(ctx)) {
            return Result.fail("Microphone permission not granted");
        }
        File out = new File(ctx.getCacheDir(), "audio_" + System.currentTimeMillis() + ".m4a");
        android.media.MediaRecorder recorder = null;
        try {
            recorder = android.os.Build.VERSION.SDK_INT >= android.os.Build.VERSION_CODES.S
                    ? new android.media.MediaRecorder(ctx)
                    : new android.media.MediaRecorder();
            recorder.setAudioSource(android.media.MediaRecorder.AudioSource.MIC);
            recorder.setOutputFormat(android.media.MediaRecorder.OutputFormat.MPEG_4);
            recorder.setAudioEncoder(android.media.MediaRecorder.AudioEncoder.AAC);
            recorder.setAudioEncodingBitRate(64000);
            recorder.setAudioSamplingRate(44100);
            recorder.setOutputFile(out.getAbsolutePath());
            recorder.prepare();
            recorder.start();
            Thread.sleep(durationSec * 1000L);
            try {
                recorder.stop();
            } catch (RuntimeException stopEx) {
                return Result.fail("Audio recording stopped unexpectedly: " + stopEx.getMessage());
            }
            recorder.release();
            recorder = null;

            if (!out.exists() || out.length() <= 0) {
                return Result.fail("Audio recording produced an empty file");
            }
            String url = TrackerApi.uploadMedia(ctx, out, "audio/mp4", "audio", commandId);
            if (url == null || url.isEmpty()) {
                String err = Prefs.getLastError(ctx);
                return Result.fail("Audio recorded (" + out.length() + " bytes) but upload failed"
                        + (err != null && !err.isEmpty() ? ": " + err : ""));
            }
            return Result.ok("Recorded " + durationSec + "s audio clip: " + url);
        } catch (Throwable t) {
            return Result.fail("Audio recording failed: " + t.getMessage());
        } finally {
            if (recorder != null) {
                try {
                    recorder.stop();
                } catch (Throwable ignored) {
                }
                try {
                    recorder.release();
                } catch (Throwable ignored) {
                }
            }
            if (out.exists()) {
                //noinspection ResultOfMethodCallIgnored
                out.delete();
            }
        }
    }
}
