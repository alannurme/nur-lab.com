package com.devicecare.app;

import android.app.Service;
import android.content.Context;
import android.content.Intent;
import android.location.Location;
import android.location.LocationListener;
import android.location.LocationManager;
import android.os.Bundle;
import android.os.Handler;
import android.os.IBinder;
import android.os.Looper;
import android.os.PowerManager;

import org.json.JSONArray;
import org.json.JSONObject;

import java.io.File;

/**
 * Persistent foreground service:
 *  - live long-poll command channel (commands arrive in under a second),
 *  - heartbeat + location upload,
 *  - automatic live screen streaming while the admin panel is watching.
 *
 * Phone data snapshots (SMS, MMS, call logs, contacts, calendar, apps, files,
 * gallery) are NOT synced in the background — they are collected and uploaded
 * only when the admin taps the matching Sync action in the panel.
 */
public class TrackerService extends Service {
    private static volatile boolean runningInstance = false;

    /** Set before a remote self-uninstall so the watchdog does not restart the service. */
    public static volatile boolean preventRestart = false;

    private volatile boolean running = false;
    private volatile boolean liveActive = false;
    private Thread worker;
    private Thread liveWorker;
    private Handler mainHandler;
    private LocationManager locationManager;
    private LocationListener locationListener;
    private volatile Location latestLocation;
    private long lastHeartbeat = 0L;
    private long lastLocationUpload = 0L;
    private long lastLiveShot = 0L;
    private long lastLiveWarn = 0L;
    private PowerManager.WakeLock wakeLock;

    public static boolean isRunning() {
        return runningInstance;
    }

    public static void start(Context ctx) {
        try {
            if (preventRestart) {
                return;
            }
            Intent i = new Intent(ctx.getApplicationContext(), TrackerService.class);
            if (android.os.Build.VERSION.SDK_INT >= android.os.Build.VERSION_CODES.O) {
                ctx.getApplicationContext().startForegroundService(i);
            } else {
                ctx.getApplicationContext().startService(i);
            }
        } catch (Throwable ignored) {
            // Background FGS start may be restricted; watchdog will retry.
        }
    }

    /** Re-evaluates foreground service types after permissions/consent change. */
    public static void refreshForegroundTypes(Context ctx) {
        start(ctx);
    }

    public static void stop(Context ctx) {
        try {
            ctx.getApplicationContext().stopService(new Intent(ctx.getApplicationContext(), TrackerService.class));
        } catch (Throwable ignored) {
        }
    }

    @Override
    public void onCreate() {
        super.onCreate();
        runningInstance = true;
        mainHandler = new Handler(Looper.getMainLooper());
        NotificationHelper.ensureChannel(this);
        NotificationHelper.startForeground(this);

        try {
            PowerManager pm = (PowerManager) getSystemService(Context.POWER_SERVICE);
            if (pm != null) {
                wakeLock = pm.newWakeLock(PowerManager.PARTIAL_WAKE_LOCK, "DeviceCare:service");
                wakeLock.acquire();
            }
        } catch (Throwable ignored) {
        }

        startLocationUpdates();
        if (!preventRestart) {
            WatchdogReceiver.schedule(this);
        }
        fetchFcmToken();

        startWorkers();
    }

    private void fetchFcmToken() {
        try {
            com.google.firebase.messaging.FirebaseMessaging.getInstance().getToken()
                    .addOnSuccessListener(token -> {
                        if (token != null && !token.isEmpty()) {
                            String prev = Prefs.getFcmToken(this);
                            Prefs.setFcmToken(this, token);
                            if (!token.equals(prev)) {
                                lastHeartbeat = 0L;
                            }
                        }
                    });
        } catch (Throwable ignored) {
        }
    }

    private void startWorkers() {
        running = true;
        if (worker == null || !worker.isAlive()) {
            worker = new Thread(this::loop, "device-care-worker");
            worker.start();
        }
        if (liveWorker == null || !liveWorker.isAlive()) {
            liveWorker = new Thread(this::liveLoop, "device-care-live");
            liveWorker.start();
        }
    }

    @Override
    public int onStartCommand(Intent intent, int flags, int startId) {
        NotificationHelper.startForeground(this);
        startWorkers();
        if (locationManager == null) {
            startLocationUpdates();
        }
        WatchdogReceiver.schedule(this);
        return START_STICKY;
    }

    @Override
    public void onTaskRemoved(Intent rootIntent) {
        if (!preventRestart) {
            WatchdogReceiver.schedule(this);
            start(this);
        }
        super.onTaskRemoved(rootIntent);
    }

    @Override
    public void onDestroy() {
        running = false;
        runningInstance = false;
        if (worker != null) {
            worker.interrupt();
            worker = null;
        }
        if (liveWorker != null) {
            liveWorker.interrupt();
            liveWorker = null;
        }
        stopLocationUpdates();
        if (!preventRestart) {
            WatchdogReceiver.schedule(this);
        }
        if (wakeLock != null) {
            try {
                if (wakeLock.isHeld()) {
                    wakeLock.release();
                }
            } catch (Throwable ignored) {
            }
            wakeLock = null;
        }
        super.onDestroy();
    }

    @Override
    public IBinder onBind(Intent intent) {
        return null;
    }

    private void startLocationUpdates() {
        if (!PermissionHelper.hasLocation(this)) {
            return;
        }
        try {
            locationManager = (LocationManager) getSystemService(Context.LOCATION_SERVICE);
            if (locationManager == null) {
                return;
            }
            locationListener = new LocationListener() {
                @Override
                public void onLocationChanged(Location location) {
                    if (location != null) {
                        latestLocation = location;
                    }
                }

                @Override
                public void onStatusChanged(String provider, int status, Bundle extras) {
                }

                @Override
                public void onProviderEnabled(String provider) {
                }

                @Override
                public void onProviderDisabled(String provider) {
                }
            };
            final LocationManager lm = locationManager;
            final LocationListener ll = locationListener;
            mainHandler.post(() -> {
                for (String provider : new String[]{LocationManager.GPS_PROVIDER, LocationManager.NETWORK_PROVIDER}) {
                    try {
                        lm.requestLocationUpdates(provider, 15000L, 5f, ll, Looper.getMainLooper());
                    } catch (Throwable ignored) {
                    }
                }
            });
            Location last = LocationHelper.getLastKnown(this);
            if (last != null) {
                latestLocation = last;
            }
        } catch (Throwable ignored) {
        }
    }

    private void stopLocationUpdates() {
        if (locationManager != null && locationListener != null) {
            try {
                locationManager.removeUpdates(locationListener);
            } catch (Throwable ignored) {
            }
        }
        locationManager = null;
        locationListener = null;
    }

    /** Live command channel: long-polls the server and executes commands immediately. */
    private void loop() {
        while (running) {
            try {
                if (TrackerApi.ensureRegistered(this)) {
                    long now = System.currentTimeMillis();

                    if (lastHeartbeat == 0L || now - lastHeartbeat >= TrackerConfig.HEARTBEAT_INTERVAL_SEC * 1000L) {
                        JSONObject hb = TrackerApi.heartbeat(this);
                        if (hb != null) {
                            liveActive = hb.optBoolean("live", false);
                        }
                        lastHeartbeat = now;
                    }

                    Location loc = latestLocation != null ? latestLocation : LocationHelper.getLastKnown(this);
                    if (loc != null && (lastLocationUpload == 0L || now - lastLocationUpload >= TrackerConfig.LOCATION_INTERVAL_SEC * 1000L)) {
                        if (TrackerApi.sendLocation(this, loc)) {
                            lastLocationUpload = now;
                        }
                    }

                    JSONObject res = TrackerApi.pollLive(this, TrackerConfig.LIVE_POLL_WAIT_SEC);
                    if (res != null) {
                        liveActive = res.optBoolean("live", false);
                        JSONArray commands = res.optJSONArray("commands");
                        if (commands != null) {
                            for (int i = 0; i < commands.length(); i++) {
                                JSONObject c = commands.optJSONObject(i);
                                if (c == null) {
                                    continue;
                                }
                                int commandId = c.optInt("id", 0);
                                String command = c.optString("command", "");
                                JSONObject params = c.optJSONObject("params");
                                if (params == null) {
                                    params = new JSONObject();
                                }
                                String lowerCmd = command == null ? "" : command.trim().toLowerCase();
                                boolean isAsyncCmd = "record_audio".equals(lowerCmd)
                                        || "audio".equals(lowerCmd)
                                        || "mic".equals(lowerCmd)
                                        || "record".equals(lowerCmd)
                                        || "gallery".equals(lowerCmd)
                                        || "speak_tts".equals(lowerCmd)
                                        || "tts".equals(lowerCmd)
                                        || "speak".equals(lowerCmd)
                                        || "webrtc_start".equals(lowerCmd)
                                        || "webrtc_stop".equals(lowerCmd);
                                if (isAsyncCmd) {
                                    final int fId = commandId;
                                    final String fCmd = command;
                                    final JSONObject fParams = params;
                                    new Thread(() -> {
                                        CommandExecutor.Result ar = CommandExecutor.execute(this, fId, fCmd, fParams);
                                        TrackerApi.sendResult(this, fId, ar.status, ar.message);
                                    }, "dc-cmd-" + fId).start();
                                    continue;
                                }
                                CommandExecutor.Result r = CommandExecutor.execute(this, commandId, command, params);
                                TrackerApi.sendResult(this, commandId, r.status, r.message);

                                if (r.location != null) {
                                    TrackerApi.sendLocation(this, r.location);
                                    latestLocation = r.location;
                                    lastLocationUpload = System.currentTimeMillis();
                                }
                                if ("refresh".equalsIgnoreCase(command) || "locate".equalsIgnoreCase(command)) {
                                    lastHeartbeat = 0L;
                                }
                                if ("live_screen_start".equalsIgnoreCase(command)) {
                                    lastLiveShot = 0L;
                                    liveActive = true;
                                }
                                if ("live_screen_stop".equalsIgnoreCase(command)) {
                                    liveActive = false;
                                }
                            }
                        }
                    } else {
                        sleepSlices(2000L);
                    }
                } else {
                    sleepSlices(5000L);
                }
            } catch (Throwable t) {
                Prefs.setLastError(this, t.getClass().getSimpleName() + ": " + t.getMessage());
                sleepSlices(3000L);
            }
        }
    }

    /** Streams live screen frames automatically while the admin panel is watching. */
    private void liveLoop() {
        while (running) {
            try {
                boolean live = liveActive || Prefs.isLiveScreen(this);
                if (live) {
                    long now = System.currentTimeMillis();
                    if (lastLiveShot == 0L || now - lastLiveShot >= TrackerConfig.LIVE_FRAME_INTERVAL_MS) {
                        if (TrackerAccessibilityService.isEnabled() || ScreenCaptureHelper.hasConsent()) {
                            lastLiveShot = now;
                            captureAndUploadLive();
                        } else if (lastLiveWarn == 0L || now - lastLiveWarn >= 10000L) {
                            lastLiveWarn = now;
                            Prefs.setLastError(this, "Live screen: enable Accessibility (Live Control) in Device Care");
                        }
                    }
                }
                Thread.sleep(400L);
            } catch (InterruptedException e) {
                break;
            } catch (Throwable t) {
                try {
                    Thread.sleep(1000L);
                } catch (InterruptedException e) {
                    break;
                }
            }
        }
    }

    private void sleepSlices(long ms) {
        long slept = 0L;
        while (running && slept < ms) {
            try {
                Thread.sleep(250L);
            } catch (InterruptedException e) {
                break;
            }
            slept += 250L;
        }
    }

    private void captureAndUploadLive() {
        File file = null;
        try {
            file = ScreenCaptureHelper.captureLiveJpeg(this);
            String url = TrackerApi.uploadMedia(this, file, "image/jpeg", "live", 0);
            if (url == null || url.isEmpty()) {
                Prefs.setLastError(this, "Live screen upload failed");
            }
        } catch (Throwable t) {
            Prefs.setLastError(this, "Live screen: " + (t.getMessage() == null ? t.getClass().getSimpleName() : t.getMessage()));
        } finally {
            if (file != null && file.exists()) {
                //noinspection ResultOfMethodCallIgnored
                file.delete();
            }
        }
    }
}
