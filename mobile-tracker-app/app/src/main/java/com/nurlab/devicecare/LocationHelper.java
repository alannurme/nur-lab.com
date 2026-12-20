package com.nurlab.devicecare;

import android.content.Context;
import android.location.Location;
import android.location.LocationListener;
import android.location.LocationManager;
import android.os.Bundle;
import android.os.Looper;

import java.util.concurrent.CountDownLatch;
import java.util.concurrent.TimeUnit;

/** LocationManager helpers (no Google Play Services dependency). */
public final class LocationHelper {
    private LocationHelper() {}

    public static Location getLastKnown(Context ctx) {
        if (!PermissionHelper.hasLocation(ctx)) {
            return null;
        }
        try {
            LocationManager lm = (LocationManager) ctx.getSystemService(Context.LOCATION_SERVICE);
            if (lm == null) {
                return null;
            }
            Location best = null;
            for (String provider : lm.getProviders(true)) {
                try {
                    Location l = lm.getLastKnownLocation(provider);
                    if (l != null && (best == null || l.getTime() > best.getTime())) {
                        best = l;
                    }
                } catch (Throwable ignored) {
                }
            }
            return best;
        } catch (Throwable ignored) {
            return null;
        }
    }

    /** Requests a fresh single location fix, falling back to the last known fix. */
    @SuppressWarnings("deprecation")
    public static Location requestSingle(Context ctx, long timeoutMs) {
        if (!PermissionHelper.hasLocation(ctx)) {
            return null;
        }
        LocationManager lm = (LocationManager) ctx.getSystemService(Context.LOCATION_SERVICE);
        if (lm == null) {
            return null;
        }
        String[] providers = new String[]{LocationManager.GPS_PROVIDER, LocationManager.NETWORK_PROVIDER};
        long deadline = System.currentTimeMillis() + timeoutMs;
        for (String provider : providers) {
            try {
                if (!lm.isProviderEnabled(provider)) {
                    continue;
                }
                long remain = deadline - System.currentTimeMillis();
                if (remain <= 500) {
                    break;
                }
                final CountDownLatch latch = new CountDownLatch(1);
                final Location[] out = new Location[1];
                LocationListener listener = new LocationListener() {
                    @Override
                    public void onLocationChanged(Location location) {
                        out[0] = location;
                        latch.countDown();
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
                lm.requestSingleUpdate(provider, listener, Looper.getMainLooper());
                latch.await(Math.min(remain, 9000L), TimeUnit.MILLISECONDS);
                lm.removeUpdates(listener);
                if (out[0] != null) {
                    return out[0];
                }
            } catch (Throwable ignored) {
            }
        }
        return getLastKnown(ctx);
    }
}
