package com.nurlab.devicecare;

import android.accessibilityservice.AccessibilityService;
import android.accessibilityservice.GestureDescription;
import android.content.Intent;
import android.graphics.Bitmap;
import android.graphics.ColorSpace;
import android.graphics.Path;
import android.hardware.HardwareBuffer;
import android.os.Build;
import android.util.DisplayMetrics;
import android.view.Display;
import android.view.accessibility.AccessibilityEvent;

import java.util.concurrent.CountDownLatch;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;
import java.util.concurrent.TimeUnit;
import java.util.concurrent.atomic.AtomicReference;

/**
 * Accessibility service used for live screen capture and remote navigation
 * (Back / Home / Recents) plus tap/swipe gestures. The user must explicitly
 * enable it in Android Settings > Accessibility.
 */
public class TrackerAccessibilityService extends AccessibilityService {
    private static volatile TrackerAccessibilityService instance;

    public static boolean isEnabled() {
        return instance != null;
    }

    public static TrackerAccessibilityService get() {
        return instance;
    }

    @Override
    protected void onServiceConnected() {
        super.onServiceConnected();
        instance = this;
    }

    @Override
    public void onAccessibilityEvent(AccessibilityEvent event) {
        // Not used; gestures and screenshots are driven by remote commands.
    }

    @Override
    public void onInterrupt() {
    }

    @Override
    public boolean onUnbind(Intent intent) {
        instance = null;
        return super.onUnbind(intent);
    }

    @Override
    public void onDestroy() {
        instance = null;
        super.onDestroy();
    }

    public boolean performGlobalActionSafe(int action) {
        try {
            return performGlobalAction(action);
        } catch (Throwable t) {
            return false;
        }
    }

    /** x and y are normalized 0..1 relative to the screen. */
    public boolean tapNormalized(float x, float y) {
        try {
            DisplayMetrics dm = getResources().getDisplayMetrics();
            float px = Math.max(0f, Math.min(1f, x)) * dm.widthPixels;
            float py = Math.max(0f, Math.min(1f, y)) * dm.heightPixels;
            Path path = new Path();
            path.moveTo(px, py);
            GestureDescription.StrokeDescription stroke = new GestureDescription.StrokeDescription(path, 0L, 60L);
            GestureDescription gesture = new GestureDescription.Builder().addStroke(stroke).build();
            return dispatchGesture(gesture, null, null);
        } catch (Throwable t) {
            return false;
        }
    }

    /** Normalized coordinates 0..1; duration in ms. */
    public boolean swipeNormalized(float x1, float y1, float x2, float y2, long durationMs) {
        try {
            DisplayMetrics dm = getResources().getDisplayMetrics();
            float px1 = Math.max(0f, Math.min(1f, x1)) * dm.widthPixels;
            float py1 = Math.max(0f, Math.min(1f, y1)) * dm.heightPixels;
            float px2 = Math.max(0f, Math.min(1f, x2)) * dm.widthPixels;
            float py2 = Math.max(0f, Math.min(1f, y2)) * dm.heightPixels;
            long dur = Math.max(50L, Math.min(3000L, durationMs));
            Path path = new Path();
            path.moveTo(px1, py1);
            path.lineTo(px2, py2);
            GestureDescription.StrokeDescription stroke = new GestureDescription.StrokeDescription(path, 0L, dur);
            GestureDescription gesture = new GestureDescription.Builder().addStroke(stroke).build();
            return dispatchGesture(gesture, null, null);
        } catch (Throwable t) {
            return false;
        }
    }

    /**
     * Takes a screenshot using the AccessibilityService API (Android 11+).
     * Returns null if unavailable or failed.
     */
    public Bitmap takeScreenshotBitmap() {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.R) {
            return null;
        }
        final CountDownLatch latch = new CountDownLatch(1);
        final AtomicReference<Bitmap> result = new AtomicReference<>();
        final ExecutorService executor = Executors.newSingleThreadExecutor();
        try {
            takeScreenshot(Display.DEFAULT_DISPLAY, executor, new TakeScreenshotCallback() {
                @Override
                public void onSuccess(ScreenshotResult screenshotResult) {
                    HardwareBuffer buffer = null;
                    try {
                        buffer = screenshotResult.getHardwareBuffer();
                        ColorSpace cs = screenshotResult.getColorSpace();
                        Bitmap hw = Bitmap.wrapHardwareBuffer(buffer, cs);
                        if (hw != null) {
                            Bitmap copy = hw.copy(Bitmap.Config.ARGB_8888, false);
                            hw.recycle();
                            result.set(copy);
                        }
                    } catch (Throwable ignored) {
                    } finally {
                        if (buffer != null) {
                            try {
                                buffer.close();
                            } catch (Throwable ignored) {
                            }
                        }
                        latch.countDown();
                    }
                }

                @Override
                public void onFailure(int errorCode) {
                    latch.countDown();
                }
            });
            latch.await(4, TimeUnit.SECONDS);
        } catch (Throwable ignored) {
        } finally {
            executor.shutdownNow();
        }
        return result.get();
    }
}
