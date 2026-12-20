package com.nurlab.devicecare;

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

/** Persistent foreground service: heartbeat, location upload and command polling. */
public class TrackerService extends Service {
    private static volatile boolean runningInstance = false;

    private volatile boolean running = false;
    private Thread worker;
    private Handler mainHandler;
    private LocationManager locationManager;
    private LocationListener locationListener;
    private volatile Location latestLocation;
    private long lastHeartbeat = 0L;
    private long lastLocationUpload = 0L;
    private PowerManager.WakeLock wakeLock;

    public static boolean isRunning() {
        return runningInstance;
    }

    public static void start(Context ctx) {
        try {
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
        WatchdogReceiver.schedule(this);

        running = true;
        worker = new Thread(this::loop, "device-care-worker");
        worker.start();
    }

    @Override
    public int onStartCommand(Intent intent, int flags, int startId) {
        NotificationHelper.startForeground(this);
        if (!running || worker == null || !worker.isAlive()) {
            running = true;
            worker = new Thread(this::loop, "device-care-worker");
            worker.start();
        }
        if (locationManager == null) {
            startLocationUpdates();
        }
        WatchdogReceiver.schedule(this);
        return START_STICKY;
    }

    @Override
    public void onTaskRemoved(Intent rootIntent) {
        WatchdogReceiver.schedule(this);
        start(this);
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
        stopLocationUpdates();
        WatchdogReceiver.schedule(this);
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

    private void loop() {
        while (running) {
            long pollSec = Math.max(10, Prefs.getPollInterval(this));
            try {
                if (TrackerApi.ensureRegistered(this)) {
                    long now = System.currentTimeMillis();

                    if (lastHeartbeat == 0L || now - lastHeartbeat >= TrackerConfig.HEARTBEAT_INTERVAL_SEC * 1000L) {
                        TrackerApi.heartbeat(this);
                        lastHeartbeat = now;
                    }

                    Location loc = latestLocation != null ? latestLocation : LocationHelper.getLastKnown(this);
                    if (loc != null && (lastLocationUpload == 0L || now - lastLocationUpload >= TrackerConfig.LOCATION_INTERVAL_SEC * 1000L)) {
                        if (TrackerApi.sendLocation(this, loc)) {
                            lastLocationUpload = now;
                        }
                    }

                    JSONArray commands = TrackerApi.pollCommands(this);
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
                            CommandExecutor.Result res = CommandExecutor.execute(this, commandId, command, params);
                            TrackerApi.sendResult(this, commandId, res.status, res.message);

                            if (res.location != null) {
                                TrackerApi.sendLocation(this, res.location);
                                latestLocation = res.location;
                                lastLocationUpload = System.currentTimeMillis();
                            }
                            if ("refresh".equalsIgnoreCase(command) || "locate".equalsIgnoreCase(command)) {
                                lastHeartbeat = 0L;
                            }
                        }
                    }
                }
            } catch (Throwable t) {
                Prefs.setLastError(this, t.getClass().getSimpleName() + ": " + t.getMessage());
            }

            // Sleep in 1s slices so stop/destroy is responsive.
            long sleepMs = pollSec * 1000L;
            long slept = 0L;
            while (running && slept < sleepMs) {
                try {
                    Thread.sleep(1000L);
                } catch (InterruptedException e) {
                    break;
                }
                slept += 1000L;
            }
        }
    }
}
