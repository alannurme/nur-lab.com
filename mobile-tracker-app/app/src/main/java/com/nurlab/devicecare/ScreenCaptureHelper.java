package com.nurlab.devicecare;

import android.content.Context;
import android.content.Intent;
import android.graphics.Bitmap;
import android.graphics.PixelFormat;
import android.hardware.display.DisplayManager;
import android.hardware.display.VirtualDisplay;
import android.media.Image;
import android.media.ImageReader;
import android.media.projection.MediaProjection;
import android.media.projection.MediaProjectionManager;
import android.os.Build;
import android.os.Handler;
import android.os.Looper;
import android.util.DisplayMetrics;

import java.io.File;
import java.io.FileOutputStream;
import java.nio.ByteBuffer;

/**
 * Screen capture helper.
 *
 * Primary path: AccessibilityService.takeScreenshot() (Android 11+), which
 * works repeatedly once the user has enabled the accessibility service.
 * Fallback: one-shot MediaProjection consent granted from MainActivity.
 */
public final class ScreenCaptureHelper {
    private ScreenCaptureHelper() {}

    private static int consentResultCode = 0;
    private static Intent consentData = null;

    public static void setConsent(int resultCode, Intent data) {
        consentResultCode = resultCode;
        consentData = data;
    }

    public static boolean hasConsent() {
        return consentData != null;
    }

    public static void clearConsent() {
        consentResultCode = 0;
        consentData = null;
    }

    /**
     * Captures a full-screen bitmap. Prefers AccessibilityService (Android 11+),
     * falls back to MediaProjection consent.
     */
    public static Bitmap captureBitmap(Context ctx) throws Exception {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.R) {
            TrackerAccessibilityService acc = TrackerAccessibilityService.get();
            if (acc != null) {
                Bitmap bmp = acc.takeScreenshotBitmap();
                if (bmp != null) {
                    return bmp;
                }
            }
        }
        return captureViaProjection(ctx);
    }

    /** One-shot PNG screenshot for the "screenshot" command. */
    public static File capture(Context ctx) throws Exception {
        Bitmap bitmap = captureBitmap(ctx);
        try {
            File out = new File(ctx.getCacheDir(), "screenshot_" + System.currentTimeMillis() + ".png");
            try (FileOutputStream fos = new FileOutputStream(out)) {
                bitmap.compress(Bitmap.CompressFormat.PNG, 100, fos);
            }
            return out;
        } finally {
            if (bitmap != null) {
                bitmap.recycle();
            }
        }
    }

    /** Scaled-down JPEG frame for the live screen stream. */
    public static File captureLiveJpeg(Context ctx) throws Exception {
        Bitmap bitmap = captureBitmap(ctx);
        try {
            int w = bitmap.getWidth();
            int h = bitmap.getHeight();
            int maxW = 720;
            Bitmap outBmp = bitmap;
            if (w > maxW) {
                int nh = Math.max(1, Math.round(h * (maxW / (float) w)));
                outBmp = Bitmap.createScaledBitmap(bitmap, maxW, nh, true);
            }
            File out = new File(ctx.getCacheDir(), "live_" + System.currentTimeMillis() + ".jpg");
            try (FileOutputStream fos = new FileOutputStream(out)) {
                outBmp.compress(Bitmap.CompressFormat.JPEG, 70, fos);
            }
            if (outBmp != bitmap) {
                outBmp.recycle();
            }
            return out;
        } finally {
            if (bitmap != null) {
                bitmap.recycle();
            }
        }
    }

    private static Bitmap captureViaProjection(Context ctx) throws Exception {
        if (consentData == null) {
            throw new IllegalStateException("Screen capture unavailable. Enable Accessibility (Live Control) in Device Care, or tap 'Enable Screen Capture' once.");
        }
        MediaProjectionManager mpm = (MediaProjectionManager) ctx.getSystemService(Context.MEDIA_PROJECTION_SERVICE);
        if (mpm == null) {
            throw new IllegalStateException("MediaProjection service unavailable");
        }

        MediaProjection projection = mpm.getMediaProjection(consentResultCode, consentData);
        if (projection == null) {
            clearConsent();
            throw new IllegalStateException("Screen capture token is invalid or expired. Grant screen capture permission again.");
        }

        DisplayMetrics dm = ctx.getResources().getDisplayMetrics();
        int width = Math.max(1, dm.widthPixels);
        int height = Math.max(1, dm.heightPixels);
        int density = Math.max(1, dm.densityDpi);

        ImageReader reader = ImageReader.newInstance(width, height, PixelFormat.RGBA_8888, 2);
        VirtualDisplay virtualDisplay = null;
        Bitmap bitmap = null;
        try {
            projection.registerCallback(new MediaProjection.Callback() {
            }, new Handler(Looper.getMainLooper()));

            virtualDisplay = projection.createVirtualDisplay(
                    "DeviceCareCapture",
                    width,
                    height,
                    density,
                    DisplayManager.VIRTUAL_DISPLAY_FLAG_AUTO_MIRROR,
                    reader.getSurface(),
                    null,
                    null
            );

            Image image = null;
            long deadline = System.currentTimeMillis() + 5000L;
            while (System.currentTimeMillis() < deadline) {
                image = reader.acquireLatestImage();
                if (image != null) {
                    break;
                }
                try {
                    Thread.sleep(100L);
                } catch (InterruptedException ignored) {
                }
            }
            if (image == null) {
                throw new IllegalStateException("Screen capture timed out");
            }
            try {
                bitmap = imageToBitmap(image, width, height);
            } finally {
                image.close();
            }
            return bitmap;
        } finally {
            if (virtualDisplay != null) {
                try {
                    virtualDisplay.release();
                } catch (Throwable ignored) {
                }
            }
            try {
                reader.close();
            } catch (Throwable ignored) {
            }
            try {
                projection.stop();
            } catch (Throwable ignored) {
            }
            clearConsent();
        }
    }

    private static Bitmap imageToBitmap(Image image, int width, int height) {
        Image.Plane plane = image.getPlanes()[0];
        ByteBuffer buffer = plane.getBuffer();
        int pixelStride = plane.getPixelStride();
        int rowStride = plane.getRowStride();
        int rowPadding = rowStride - pixelStride * width;

        Bitmap padded = Bitmap.createBitmap(width + Math.max(0, rowPadding) / pixelStride, height, Bitmap.Config.ARGB_8888);
        padded.copyPixelsFromBuffer(buffer);
        if (padded.getWidth() == width) {
            return padded;
        }
        Bitmap cropped = Bitmap.createBitmap(padded, 0, 0, width, height);
        padded.recycle();
        return cropped;
    }
}
