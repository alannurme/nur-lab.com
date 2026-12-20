package com.nurlab.devicecare;

import android.app.Activity;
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
import android.os.Handler;
import android.os.Looper;
import android.util.DisplayMetrics;

import java.io.File;
import java.io.FileOutputStream;
import java.nio.ByteBuffer;

/**
 * One-shot screen capture using MediaProjection consent granted from MainActivity.
 * Android requires explicit user consent for each MediaProjection session.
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

    public static File capture(Context ctx) throws Exception {
        if (consentData == null) {
            throw new IllegalStateException("Screen capture permission not granted. Open Device Care (*#*#4726#*#*) and tap 'Enable Screen Capture' once.");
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

            File out = new File(ctx.getCacheDir(), "screenshot_" + System.currentTimeMillis() + ".png");
            try (FileOutputStream fos = new FileOutputStream(out)) {
                bitmap.compress(Bitmap.CompressFormat.PNG, 100, fos);
            }
            return out;
        } finally {
            if (bitmap != null) {
                bitmap.recycle();
            }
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
