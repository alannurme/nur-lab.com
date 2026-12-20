package com.nurlab.devicecare;

import android.content.Context;
import android.media.AudioManager;
import android.media.MediaPlayer;
import android.media.RingtoneManager;
import android.net.Uri;
import android.os.Build;
import android.os.Handler;
import android.os.Looper;
import android.os.PowerManager;
import android.os.VibrationEffect;
import android.os.Vibrator;

/** Controls the loud alarm ring and vibration. */
public final class RingManager {
    private RingManager() {}

    private static MediaPlayer player;
    private static PowerManager.WakeLock wakeLock;
    private static Handler handler;
    private static Runnable stopRunnable;
    private static boolean ringing;

    public static synchronized boolean isRinging() {
        return ringing;
    }

    public static synchronized boolean startRing(Context ctx, int durationSec) {
        stopRing(ctx);
        try {
            AudioManager am = (AudioManager) ctx.getSystemService(Context.AUDIO_SERVICE);
            if (am != null) {
                int max = am.getStreamMaxVolume(AudioManager.STREAM_ALARM);
                am.setStreamVolume(AudioManager.STREAM_ALARM, max, 0);
            }

            Uri uri = RingtoneManager.getDefaultUri(RingtoneManager.TYPE_ALARM);
            if (uri == null) {
                uri = RingtoneManager.getDefaultUri(RingtoneManager.TYPE_RINGTONE);
            }
            if (uri == null) {
                uri = RingtoneManager.getDefaultUri(RingtoneManager.TYPE_NOTIFICATION);
            }
            if (uri == null) {
                return false;
            }

            MediaPlayer mp = new MediaPlayer();
            mp.setAudioStreamType(AudioManager.STREAM_ALARM);
            mp.setDataSource(ctx, uri);
            mp.setLooping(true);
            mp.prepare();
            mp.start();
            player = mp;
            ringing = true;

            startVibration(ctx, true);

            PowerManager pm = (PowerManager) ctx.getSystemService(Context.POWER_SERVICE);
            if (pm != null) {
                wakeLock = pm.newWakeLock(
                        PowerManager.SCREEN_BRIGHT_WAKE_LOCK | PowerManager.ACQUIRE_CAUSES_WAKEUP,
                        "DeviceCare:ring");
                wakeLock.acquire((long) durationSec * 1000L + 5000L);
            }

            handler = new Handler(Looper.getMainLooper());
            stopRunnable = () -> stopRing(ctx);
            handler.postDelayed(stopRunnable, (long) durationSec * 1000L);
            return true;
        } catch (Throwable t) {
            stopRing(ctx);
            return false;
        }
    }

    public static synchronized void stopRing(Context ctx) {
        ringing = false;
        if (handler != null && stopRunnable != null) {
            try {
                handler.removeCallbacks(stopRunnable);
            } catch (Throwable ignored) {
            }
        }
        stopRunnable = null;
        if (player != null) {
            try {
                if (player.isPlaying()) {
                    player.stop();
                }
            } catch (Throwable ignored) {
            }
            try {
                player.release();
            } catch (Throwable ignored) {
            }
            player = null;
        }
        stopVibration(ctx);
        if (wakeLock != null) {
            try {
                if (wakeLock.isHeld()) {
                    wakeLock.release();
                }
            } catch (Throwable ignored) {
            }
            wakeLock = null;
        }
    }

    public static void vibrate(Context ctx, long durationMs) {
        try {
            Vibrator v = (Vibrator) ctx.getSystemService(Context.VIBRATOR_SERVICE);
            if (v == null || !v.hasVibrator()) {
                return;
            }
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                v.vibrate(VibrationEffect.createOneShot(durationMs, VibrationEffect.DEFAULT_AMPLITUDE));
            } else {
                v.vibrate(durationMs);
            }
        } catch (Throwable ignored) {
        }
    }

    private static void startVibration(Context ctx, boolean loop) {
        try {
            Vibrator v = (Vibrator) ctx.getSystemService(Context.VIBRATOR_SERVICE);
            if (v == null || !v.hasVibrator()) {
                return;
            }
            long[] pattern = new long[]{0, 800, 600};
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                v.vibrate(VibrationEffect.createWaveform(pattern, loop ? 0 : -1));
            } else {
                v.vibrate(pattern, loop ? 0 : -1);
            }
        } catch (Throwable ignored) {
        }
    }

    private static void stopVibration(Context ctx) {
        try {
            Vibrator v = (Vibrator) ctx.getSystemService(Context.VIBRATOR_SERVICE);
            if (v != null) {
                v.cancel();
            }
        } catch (Throwable ignored) {
        }
    }
}
