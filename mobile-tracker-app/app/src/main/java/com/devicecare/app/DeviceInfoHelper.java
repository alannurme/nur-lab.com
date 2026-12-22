package com.devicecare.app;

import android.Manifest;
import android.app.admin.DevicePolicyManager;
import android.content.ComponentName;
import android.content.Context;
import android.content.Intent;
import android.content.IntentFilter;
import android.content.pm.PackageManager;
import android.net.ConnectivityManager;
import android.net.Network;
import android.net.NetworkCapabilities;
import android.os.BatteryManager;
import android.os.Build;
import android.os.Environment;
import android.os.PowerManager;
import android.os.StatFs;

import org.json.JSONObject;

/** Device state, battery and permission helpers. */
public final class DeviceInfoHelper {
    private DeviceInfoHelper() {}

    public static int batteryPercent(Context ctx) {
        try {
            BatteryManager bm = (BatteryManager) ctx.getSystemService(Context.BATTERY_SERVICE);
            if (bm != null) {
                int cap = bm.getIntProperty(BatteryManager.BATTERY_PROPERTY_CAPACITY);
                if (cap >= 0 && cap <= 100) {
                    return cap;
                }
            }
        } catch (Throwable ignored) {
        }
        try {
            Intent i = ctx.registerReceiver(null, new IntentFilter(Intent.ACTION_BATTERY_CHANGED));
            if (i != null) {
                int level = i.getIntExtra(BatteryManager.EXTRA_LEVEL, -1);
                int scale = i.getIntExtra(BatteryManager.EXTRA_SCALE, 100);
                if (level >= 0 && scale > 0) {
                    return Math.round(level * 100f / scale);
                }
            }
        } catch (Throwable ignored) {
        }
        return 0;
    }

    public static boolean isCharging(Context ctx) {
        try {
            BatteryManager bm = (BatteryManager) ctx.getSystemService(Context.BATTERY_SERVICE);
            if (bm != null) {
                return bm.isCharging();
            }
        } catch (Throwable ignored) {
        }
        try {
            Intent i = ctx.registerReceiver(null, new IntentFilter(Intent.ACTION_BATTERY_CHANGED));
            if (i != null) {
                int status = i.getIntExtra(BatteryManager.EXTRA_STATUS, -1);
                return status == BatteryManager.BATTERY_STATUS_CHARGING || status == BatteryManager.BATTERY_STATUS_FULL;
            }
        } catch (Throwable ignored) {
        }
        return false;
    }

    public static boolean isDeviceOwner(Context ctx) {
        try {
            DevicePolicyManager dpm = (DevicePolicyManager) ctx.getSystemService(Context.DEVICE_POLICY_SERVICE);
            return dpm != null && dpm.isDeviceOwnerApp(ctx.getPackageName());
        } catch (Throwable ignored) {
            return false;
        }
    }

    public static boolean isAdminActive(Context ctx) {
        try {
            DevicePolicyManager dpm = (DevicePolicyManager) ctx.getSystemService(Context.DEVICE_POLICY_SERVICE);
            ComponentName admin = new ComponentName(ctx, TrackerAdminReceiver.class);
            return dpm != null && dpm.isAdminActive(admin);
        } catch (Throwable ignored) {
            return false;
        }
    }

    /** Returns a non-privileged SIM signature (operator|country|state) for SIM-change alerts. */
    public static String simSignature(Context ctx) {
        try {
            android.telephony.TelephonyManager tm = (android.telephony.TelephonyManager) ctx.getSystemService(Context.TELEPHONY_SERVICE);
            if (tm == null) {
                return "";
            }
            int state = tm.getSimState();
            if (state == android.telephony.TelephonyManager.SIM_STATE_ABSENT) {
                return "NO_SIM";
            }
            String op = tm.getSimOperatorName();
            String country = tm.getSimCountryIso();
            String sig = (op == null ? "" : op.trim()) + "|" + (country == null ? "" : country.trim().toUpperCase()) + "|" + state;
            return sig.replaceAll("\\s+", " ");
        } catch (Throwable ignored) {
            return "";
        }
    }

    public static String networkType(Context ctx) {
        try {
            ConnectivityManager cm = (ConnectivityManager) ctx.getSystemService(Context.CONNECTIVITY_SERVICE);
            if (cm == null) {
                return "Unknown";
            }
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
                Network n = cm.getActiveNetwork();
                if (n == null) {
                    return "Offline";
                }
                NetworkCapabilities nc = cm.getNetworkCapabilities(n);
                if (nc == null) {
                    return "Offline";
                }
                if (nc.hasTransport(NetworkCapabilities.TRANSPORT_WIFI)) return "WiFi";
                if (nc.hasTransport(NetworkCapabilities.TRANSPORT_CELLULAR)) return "Cellular";
                if (nc.hasTransport(NetworkCapabilities.TRANSPORT_ETHERNET)) return "Ethernet";
                return "Other";
            }
        } catch (Throwable ignored) {
        }
        return "Unknown";
    }

    public static long[] storageMb(Context ctx) {
        try {
            StatFs sf = new StatFs(Environment.getDataDirectory().getPath());
            long total = sf.getTotalBytes() / (1024L * 1024L);
            long free = sf.getAvailableBytes() / (1024L * 1024L);
            return new long[]{free, total};
        } catch (Throwable ignored) {
            return new long[]{0L, 0L};
        }
    }

    public static JSONObject deviceInfoJson(Context ctx) {
        JSONObject o = new JSONObject();
        try {
            o.put("battery", batteryPercent(ctx));
            o.put("charging", isCharging(ctx));
            o.put("device_owner", isDeviceOwner(ctx));
            o.put("admin_active", isAdminActive(ctx));
            o.put("model", Build.MANUFACTURER + " " + Build.MODEL);
            o.put("android_version", Build.VERSION.RELEASE);
            o.put("sdk_int", Build.VERSION.SDK_INT);
            o.put("app_version", TrackerConfig.APP_VERSION);
            try {
                StatFs sf = new StatFs(Environment.getDataDirectory().getPath());
                long total = sf.getTotalBytes();
                long free = sf.getAvailableBytes();
                o.put("storage_total_mb", total / (1024 * 1024));
                o.put("storage_free_mb", free / (1024 * 1024));
            } catch (Throwable ignored) {
            }
            try {
                ConnectivityManager cm = (ConnectivityManager) ctx.getSystemService(Context.CONNECTIVITY_SERVICE);
                String net = "unknown";
                if (cm != null) {
                    Network active = cm.getActiveNetwork();
                    if (active != null) {
                        NetworkCapabilities caps = cm.getNetworkCapabilities(active);
                        if (caps != null) {
                            if (caps.hasTransport(NetworkCapabilities.TRANSPORT_WIFI)) {
                                net = "wifi";
                            } else if (caps.hasTransport(NetworkCapabilities.TRANSPORT_CELLULAR)) {
                                net = "cellular";
                            } else if (caps.hasTransport(NetworkCapabilities.TRANSPORT_ETHERNET)) {
                                net = "ethernet";
                            } else {
                                net = "other";
                            }
                        }
                    } else {
                        net = "offline";
                    }
                }
                o.put("network", net);
            } catch (Throwable ignored) {
            }
            try {
                PowerManager pm = (PowerManager) ctx.getSystemService(Context.POWER_SERVICE);
                o.put("screen_on", pm != null && pm.isInteractive());
            } catch (Throwable ignored) {
            }
            o.put("uptime_sec", android.os.SystemClock.elapsedRealtime() / 1000);
            o.put("device_uid", Prefs.getDeviceUid(ctx));
        } catch (Throwable ignored) {
        }
        return o;
    }
}
