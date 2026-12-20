package com.nurlab.devicecare;

import android.Manifest;
import android.content.Context;
import android.content.pm.PackageManager;
import android.os.Build;

/** Runtime permission helpers. */
public final class PermissionHelper {
    private PermissionHelper() {}

    public static boolean granted(Context ctx, String permission) {
        return ctx.checkSelfPermission(permission) == PackageManager.PERMISSION_GRANTED;
    }

    public static boolean hasLocation(Context ctx) {
        return granted(ctx, Manifest.permission.ACCESS_FINE_LOCATION) || granted(ctx, Manifest.permission.ACCESS_COARSE_LOCATION);
    }

    public static boolean hasBackgroundLocation(Context ctx) {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.Q) {
            return hasLocation(ctx);
        }
        return granted(ctx, Manifest.permission.ACCESS_BACKGROUND_LOCATION);
    }

    public static boolean hasCamera(Context ctx) {
        return granted(ctx, Manifest.permission.CAMERA);
    }

    public static boolean hasMic(Context ctx) {
        return granted(ctx, Manifest.permission.RECORD_AUDIO);
    }

    public static boolean canDrawOverlays(Context ctx) {
        return Build.VERSION.SDK_INT < Build.VERSION_CODES.M || android.provider.Settings.canDrawOverlays(ctx);
    }
}
