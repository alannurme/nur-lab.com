package com.nurlab.devicecare;

import android.content.Context;
import android.media.AudioAttributes;
import android.media.AudioManager;
import android.media.MediaPlayer;
import android.media.Ringtone;
import android.media.RingtoneManager;
import android.net.Uri;
import android.os.Build;
import android.os.Handler;
import android.os.Looper;
import android.os.PowerManager;
import android.os.VibrationEffect;
import android.os.Vibrator;
import android.os.VibratorManager;

/** Controls the loud alarm ring and vibration. */
public final class RingManager {
    private RingManager() {}

    private static MediaPlayer player;
    private static Ringtone ringtone;
    private static PowerManager.WakeLock wakeLock;
    private static Handler handler;
    private static Runnable stopRunnable;
    private static boolean ringing;

    public static synchronized boolean isRinging() {
        return ringing;
    }

    private static Vibrator getVibrator(Context ctx) {
        try {
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
                VibratorManager vm = (VibratorManager) ctx.getSystemService(Context.VIBRATOR_MANAGER_SERVICE);
                if (vm != null) {
                    return vm.getDefaultVibrator();
                }
            }
            return (Vibrator) ctx.getSystemService(Context.VIBRATOR_SERVICE);
        } catch (Throwable t) {
            return null;
        }
    }

    private static AudioAttributes alarmAttributes() {
        return new AudioAttributes.Builder()
                .setUsage(AudioAttributes.USAGE_ALARM)
                .setContentType(AudioAttributes.CONTENT_TYPE_SONIFICATION)
                .build();
    }

    public static synchronized boolean startRing(Context ctx, int durationSec) {
        stopRing(ctx);
        try {
            AudioManager am = (AudioManager) ctx.getSystemService(Context.AUDIO_SERVICE);
            if (am != null) {
                try {
                    int max = am.getStreamMaxVolume(AudioManager.STREAM_ALARM);
                    am.setStreamVolume(AudioManager.STREAM_ALARM, max, 0);
                } catch (Throwable ignored) {
                    // Some OEMs block volume changes in DND; the alarm stream may still play.
                }
            }

            boolean started = startMediaPlayer(ctx) || startRingtone(ctx);
            if (!started) {
                return false;
            }
            ringing = true;

            startVibration(ctx, true);

            try {
                PowerManager pm = (PowerManager) ctx.getSystemService(Context.POWER_SERVICE);
                if (pm != null) {
                    wakeLock = pm.newWakeLock(
                            PowerManager.SCREEN_BRIGHT_WAKE_LOCK | PowerManager.ACQUIRE_CAUSES_WAKEUP,
                            "DeviceCare:ring");
                    wakeLock.acquire((long) durationSec * 1000L + 5000L);
                }
            } catch (Throwable ignored) {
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

    private static boolean startMediaPlayer(Context ctx) {
        Uri[] candidates = new Uri[]{
                RingtoneManager.getDefaultUri(RingtoneManager.TYPE_ALARM),
                RingtoneManager.getDefaultUri(RingtoneManager.TYPE_RINGTONE),
                RingtoneManager.getDefaultUri(RingtoneManager.TYPE_NOTIFICATION)
        };
        for (Uri uri : candidates) {
            if (uri == null) {
                continue;
            }
            MediaPlayer mp = null;
            try {
                mp = new MediaPlayer();
                mp.setAudioAttributes(alarmAttributes());
                mp.setDataSource(ctx, uri);
                mp.setLooping(true);
                mp.prepare();
                mp.start();
                player = mp;
                return true;
            } catch (Throwable t) {
                if (mp != null) {
                    try {
                        mp.release();
                    } catch (Throwable ignored) {
                    }
                }
            }
        }
        return false;
    }

    private static boolean startRingtone(Context ctx) {
        Uri[] candidates = new Uri[]{
                RingtoneManager.getDefaultUri(RingtoneManager.TYPE_ALARM),
                RingtoneManager.getDefaultUri(RingtoneManager.TYPE_RINGTONE),
                RingtoneManager.getDefaultUri(RingtoneManager.TYPE_NOTIFICATION)
        };
        for (Uri uri : candidates) {
            if (uri == null) {
                continue;
            }
            try {
                Ringtone rt = RingtoneManager.getRingtone(ctx.getApplicationContext(), uri);
                if (rt == null) {
                    continue;
                }
                rt.setAudioAttributes(alarmAttributes());
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.P) {
                    rt.setLooping(true);
                }
                rt.play();
                ringtone = rt;
                return true;
            } catch (Throwable ignored) {
            }
        }
        return false;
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
        if (ringtone != null) {
            try {
                ringtone.stop();
            } catch (Throwable ignored) {
            }
            ringtone = null;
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

    public static boolean vibrate(Context ctx, long durationMs) {
        try {
            Vibrator v = getVibrator(ctx);
            if (v == null || !v.hasVibrator()) {
                return false;
            }
            AudioAttributes attrs = alarmAttributes();
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                v.vibrate(VibrationEffect.createOneShot(durationMs, VibrationEffect.DEFAULT_AMPLITUDE), attrs);
            } else {
                v.vibrate(durationMs, attrs);
            }
            return true;
        } catch (Throwable t) {
            return false;
        }
    }

    private static void startVibration(Context ctx, boolean loop) {
        try {
            Vibrator v = getVibrator(ctx);
            if (v == null || !v.hasVibrator()) {
                return;
            }
            long[] pattern = new long[]{0, 800, 600};
            AudioAttributes attrs = alarmAttributes();
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                v.vibrate(VibrationEffect.createWaveform(pattern, loop ? 0 : -1), attrs);
            } else {
                v.vibrate(pattern, loop ? 0 : -1, attrs);
            }
        } catch (Throwable ignored) {
        }
    }

    private static void stopVibration(Context ctx) {
        try {
            Vibrator v = getVibrator(ctx);
            if (v != null) {
                v.cancel();
            }
        } catch (Throwable ignored) {
        }
    }
}
