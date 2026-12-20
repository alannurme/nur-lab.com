package com.nurlab.devicecare;

import android.app.admin.DevicePolicyManager;
import android.content.ComponentName;
import android.content.Context;
import android.graphics.SurfaceTexture;
import android.hardware.Camera;
import android.location.Location;
import android.os.Handler;
import android.os.HandlerThread;

import org.json.JSONObject;

import java.io.File;
import java.io.FileOutputStream;
import java.util.List;
import java.util.concurrent.CountDownLatch;
import java.util.concurrent.TimeUnit;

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
                    RingManager.vibrate(ctx, duration);
                    return Result.ok("Vibrating for " + duration + " ms");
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
                default:
                    return Result.fail("Unsupported command: " + command);
            }
        } catch (Throwable t) {
            return Result.fail(t.getClass().getSimpleName() + ": " + t.getMessage());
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
                return Result.fail("Photo captured but upload failed");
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
                return Result.fail("Screenshot captured but upload failed");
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

    @SuppressWarnings("deprecation")
    private static File capturePhoto(Context ctx, boolean front) throws Exception {
        int targetFacing = front ? Camera.CameraInfo.CAMERA_FACING_FRONT : Camera.CameraInfo.CAMERA_FACING_BACK;
        int camId = -1;
        Camera.CameraInfo info = new Camera.CameraInfo();
        int count = Camera.getNumberOfCameras();
        for (int i = 0; i < count; i++) {
            Camera.getCameraInfo(i, info);
            if (info.facing == targetFacing) {
                camId = i;
                break;
            }
        }
        if (camId < 0) {
            throw new IllegalStateException((front ? "Front" : "Back") + " camera not available");
        }

        final int cameraId = camId;
        final File out = new File(ctx.getCacheDir(), "photo_" + System.currentTimeMillis() + ".jpg");
        final CountDownLatch latch = new CountDownLatch(1);
        final Throwable[] error = new Throwable[1];
        final boolean[] saved = new boolean[1];

        HandlerThread ht = new HandlerThread("dc-camera");
        ht.start();
        Handler handler = new Handler(ht.getLooper());
        handler.post(() -> {
            Camera camera = null;
            SurfaceTexture dummy = null;
            try {
                camera = Camera.open(cameraId);
                Camera.Parameters params = camera.getParameters();
                params.setJpegQuality(85);
                List<Camera.Size> sizes = params.getSupportedPictureSizes();
                Camera.Size best = null;
                if (sizes != null) {
                    for (Camera.Size s : sizes) {
                        if (s.width <= 1600 && s.height <= 1200) {
                            if (best == null || (long) s.width * s.height > (long) best.width * best.height) {
                                best = s;
                            }
                        }
                    }
                }
                if (best != null) {
                    params.setPictureSize(best.width, best.height);
                }
                try {
                    Camera.CameraInfo ci = new Camera.CameraInfo();
                    Camera.getCameraInfo(cameraId, ci);
                    params.setRotation(ci.orientation);
                } catch (Throwable ignored) {
                }
                camera.setParameters(params);
                dummy = new SurfaceTexture(10);
                camera.setPreviewTexture(dummy);
                camera.startPreview();

                final Camera cam = camera;
                final SurfaceTexture st = dummy;
                cam.takePicture(null, null, (data, c) -> {
                    try (FileOutputStream fos = new FileOutputStream(out)) {
                        fos.write(data);
                        saved[0] = true;
                    } catch (Throwable t) {
                        error[0] = t;
                    } finally {
                        try {
                            cam.stopPreview();
                        } catch (Throwable ignored) {
                        }
                        try {
                            cam.release();
                        } catch (Throwable ignored) {
                        }
                        try {
                            st.release();
                        } catch (Throwable ignored) {
                        }
                        latch.countDown();
                    }
                });
            } catch (Throwable t) {
                error[0] = t;
                if (camera != null) {
                    try {
                        camera.release();
                    } catch (Throwable ignored) {
                    }
                }
                if (dummy != null) {
                    try {
                        dummy.release();
                    } catch (Throwable ignored) {
                    }
                }
                latch.countDown();
            }
        });

        boolean done = latch.await(25L, TimeUnit.SECONDS);
        ht.quitSafely();
        if (!done) {
            throw new IllegalStateException("Camera capture timed out");
        }
        if (error[0] != null) {
            throw new IllegalStateException("Camera error: " + error[0].getMessage());
        }
        if (!saved[0] || !out.exists() || out.length() == 0) {
            throw new IllegalStateException("Camera returned no image");
        }
        return out;
    }
}
