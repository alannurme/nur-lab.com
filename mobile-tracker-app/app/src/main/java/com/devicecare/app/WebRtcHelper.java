package com.devicecare.app;

import android.content.Context;
import android.graphics.Bitmap;

import org.json.JSONArray;
import org.json.JSONObject;
import org.webrtc.AudioSource;
import org.webrtc.AudioTrack;
import org.webrtc.Camera1Enumerator;
import org.webrtc.Camera2Enumerator;
import org.webrtc.CameraEnumerator;
import org.webrtc.CapturerObserver;
import org.webrtc.DataChannel;
import org.webrtc.DefaultVideoDecoderFactory;
import org.webrtc.DefaultVideoEncoderFactory;
import org.webrtc.EglBase;
import org.webrtc.IceCandidate;
import org.webrtc.MediaConstraints;
import org.webrtc.MediaStream;
import org.webrtc.NV21Buffer;
import org.webrtc.PeerConnection;
import org.webrtc.PeerConnectionFactory;
import org.webrtc.RtpReceiver;
import org.webrtc.SdpObserver;
import org.webrtc.SessionDescription;
import org.webrtc.SurfaceTextureHelper;
import org.webrtc.VideoCapturer;
import org.webrtc.VideoFrame;
import org.webrtc.VideoSource;
import org.webrtc.VideoTrack;

import java.util.ArrayList;
import java.util.Collections;
import java.util.List;
import java.util.concurrent.TimeUnit;
import java.util.concurrent.atomic.AtomicBoolean;
import java.util.concurrent.atomic.AtomicLong;

/**
 * Low-latency WebRTC peer streaming client (camera front/back, screen, or audio only)
 * using the server's HTTP signaling endpoints (/api/tracker/webrtc/*).
 */
public final class WebRtcHelper {
    private static volatile boolean factoryInitialized = false;
    private static final AtomicBoolean running = new AtomicBoolean(false);
    private static final AtomicLong sessionSeq = new AtomicLong(0L);

    private static PeerConnectionFactory factory;
    private static EglBase eglBase;
    private static PeerConnection peerConnection;
    private static VideoCapturer videoCapturer;
    private static VideoSource videoSource;
    private static AudioSource audioSource;
    private static SurfaceTextureHelper surfaceTextureHelper;
    private static Thread pollThread;
    private static volatile long lastSignalId = 0L;
    private static volatile boolean remoteDescSet = false;
    private static final List<IceCandidate> pendingIce = new ArrayList<>();

    private WebRtcHelper() {}

    private static synchronized void ensureFactory(Context ctx) {
        if (factoryInitialized && factory != null) {
            return;
        }
        Context app = ctx.getApplicationContext();
        PeerConnectionFactory.initialize(
                PeerConnectionFactory.InitializationOptions.builder(app)
                        .setEnableInternalTracer(false)
                        .createInitializationOptions()
        );
        eglBase = EglBase.create();
        DefaultVideoEncoderFactory encoder = new DefaultVideoEncoderFactory(eglBase.getEglBaseContext(), true, true);
        DefaultVideoDecoderFactory decoder = new DefaultVideoDecoderFactory(eglBase.getEglBaseContext());
        factory = PeerConnectionFactory.builder()
                .setVideoEncoderFactory(encoder)
                .setVideoDecoderFactory(decoder)
                .createPeerConnectionFactory();
        factoryInitialized = true;
    }

    public static synchronized boolean start(Context ctx, String source) {
        Context app = ctx.getApplicationContext();
        stop(app, false);
        String src = source == null ? "camera_front" : source.trim().toLowerCase();

        boolean isScreen = "screen".equals(src);
        boolean wantVideo = !"audio".equals(src);
        boolean frontCam = !"camera_back".equals(src);

        if (isScreen && !TrackerAccessibilityService.isEnabled() && !ScreenCaptureHelper.hasConsent()) {
            return false;
        }
        if (wantVideo && !isScreen && !PermissionHelper.hasCamera(app)) {
            return false;
        }
        if ("audio".equals(src) && !PermissionHelper.hasMic(app)) {
            return false;
        }

        try {
            ensureFactory(app);
            final long mySession = sessionSeq.incrementAndGet();
            lastSignalId = 0L;
            remoteDescSet = false;
            synchronized (pendingIce) {
                pendingIce.clear();
            }

            List<PeerConnection.IceServer> iceServers = new ArrayList<>();
            iceServers.add(PeerConnection.IceServer.builder("stun:stun.l.google.com:19302").createIceServer());
            PeerConnection.RTCConfiguration rtcCfg = new PeerConnection.RTCConfiguration(iceServers);
            rtcCfg.sdpSemantics = PeerConnection.SdpSemantics.UNIFIED_PLAN;

            peerConnection = factory.createPeerConnection(rtcCfg, new PeerConnection.Observer() {
                @Override
                public void onSignalingChange(PeerConnection.SignalingState state) {}

                @Override
                public void onIceConnectionChange(PeerConnection.IceConnectionState state) {
                    if (mySession != sessionSeq.get()) {
                        return;
                    }
                    if (state == PeerConnection.IceConnectionState.FAILED) {
                        new Thread(() -> stopIfSession(app, mySession), "dc-rtc-fail-stop").start();
                    }
                }

                @Override
                public void onIceConnectionReceivingChange(boolean receiving) {}

                @Override
                public void onIceGatheringChange(PeerConnection.IceGatheringState state) {}

                @Override
                public void onIceCandidate(IceCandidate candidate) {
                    if (candidate == null || mySession != sessionSeq.get()) return;
                    try {
                        JSONObject ice = new JSONObject();
                        ice.put("candidate", candidate.sdp);
                        ice.put("sdpMid", candidate.sdpMid);
                        ice.put("sdpMLineIndex", candidate.sdpMLineIndex);
                        new Thread(() -> {
                            if (mySession == sessionSeq.get()) {
                                TrackerApi.pushWebRtcSignal(app, "ice", ice);
                            }
                        }, "dc-rtc-ice").start();
                    } catch (Throwable ignored) {
                    }
                }

                @Override
                public void onIceCandidatesRemoved(IceCandidate[] candidates) {}

                @Override
                public void onAddStream(MediaStream stream) {}

                @Override
                public void onRemoveStream(MediaStream stream) {}

                @Override
                public void onDataChannel(DataChannel dataChannel) {}

                @Override
                public void onRenegotiationNeeded() {}

                @Override
                public void onAddTrack(RtpReceiver receiver, MediaStream[] mediaStreams) {}
            });

            if (peerConnection == null) {
                return false;
            }

            List<String> streamIds = Collections.singletonList("dc_stream");

            if (wantVideo) {
                videoCapturer = isScreen ? new ScreenFrameCapturer(app) : createCameraCapturer(app, frontCam);
                if (videoCapturer != null) {
                    surfaceTextureHelper = isScreen ? null : SurfaceTextureHelper.create("dc-rtc-cap", eglBase.getEglBaseContext());
                    videoSource = factory.createVideoSource(videoCapturer.isScreencast());
                    videoCapturer.initialize(surfaceTextureHelper, app, videoSource.getCapturerObserver());
                    videoCapturer.startCapture(640, 480, isScreen ? 2 : 15);
                    VideoTrack videoTrack = factory.createVideoTrack("dc_video", videoSource);
                    peerConnection.addTrack(videoTrack, streamIds);
                } else if (isScreen) {
                    return false;
                }
            }

            if (PermissionHelper.hasMic(app)) {
                MediaConstraints audioConstraints = new MediaConstraints();
                audioSource = factory.createAudioSource(audioConstraints);
                AudioTrack audioTrack = factory.createAudioTrack("dc_audio", audioSource);
                peerConnection.addTrack(audioTrack, streamIds);
            }

            running.set(true);
            pollThread = new Thread(() -> pollLoop(app, mySession), "dc-rtc-poll-" + mySession);
            pollThread.start();
            return true;
        } catch (Throwable t) {
            stop(app, false);
            return false;
        }
    }

    private static VideoCapturer createCameraCapturer(Context ctx, boolean front) {
        CameraEnumerator enumerator = Camera2Enumerator.isSupported(ctx)
                ? new Camera2Enumerator(ctx)
                : new Camera1Enumerator(false);
        String[] names = enumerator.getDeviceNames();
        for (String name : names) {
            if (front && enumerator.isFrontFacing(name)) {
                VideoCapturer c = enumerator.createCapturer(name, null);
                if (c != null) return c;
            }
            if (!front && enumerator.isBackFacing(name)) {
                VideoCapturer c = enumerator.createCapturer(name, null);
                if (c != null) return c;
            }
        }
        for (String name : names) {
            VideoCapturer c = enumerator.createCapturer(name, null);
            if (c != null) return c;
        }
        return null;
    }

    private static void pollLoop(Context app, long mySession) {
        while (running.get() && mySession == sessionSeq.get()) {
            try {
                JSONArray signals = TrackerApi.fetchWebRtcSignals(app, lastSignalId);
                if (!running.get() || mySession != sessionSeq.get()) {
                    break;
                }
                if (signals != null) {
                    for (int i = 0; i < signals.length(); i++) {
                        if (!running.get() || mySession != sessionSeq.get()) {
                            break;
                        }
                        JSONObject sig = signals.optJSONObject(i);
                        if (sig == null) continue;
                        long id = sig.optLong("id", 0L);
                        if (id > lastSignalId) lastSignalId = id;
                        String type = sig.optString("signal_type", "");
                        JSONObject payload = sig.optJSONObject("payload");
                        handleSignal(app, mySession, type, payload);
                    }
                }
                Thread.sleep(700L);
            } catch (InterruptedException ignored) {
                break;
            } catch (Throwable ignored) {
            }
        }
    }

    private static void handleSignal(Context app, long mySession, String type, JSONObject payload) {
        if (mySession != sessionSeq.get()) return;
        final PeerConnection pc = peerConnection;
        if (pc == null) return;
        try {
            if ("stop".equalsIgnoreCase(type)) {
                stopIfSession(app, mySession);
                return;
            }
            if ("offer".equalsIgnoreCase(type) && payload != null) {
                String sdp = payload.optString("sdp", "");
                if (sdp.isEmpty()) return;
                SessionDescription offer = new SessionDescription(SessionDescription.Type.OFFER, sdp);
                pc.setRemoteDescription(new SimpleSdpObserver() {
                    @Override
                    public void onSetSuccess() {
                        if (mySession != sessionSeq.get()) return;
                        remoteDescSet = true;
                        synchronized (pendingIce) {
                            for (IceCandidate c : pendingIce) {
                                try {
                                    pc.addIceCandidate(c);
                                } catch (Throwable ignored) {
                                }
                            }
                            pendingIce.clear();
                        }
                        pc.createAnswer(new SimpleSdpObserver() {
                            @Override
                            public void onCreateSuccess(SessionDescription answer) {
                                if (mySession != sessionSeq.get()) return;
                                pc.setLocalDescription(new SimpleSdpObserver() {
                                    @Override
                                    public void onSetSuccess() {
                                        if (mySession != sessionSeq.get()) return;
                                        try {
                                            JSONObject out = new JSONObject();
                                            out.put("type", answer.type.canonicalForm());
                                            out.put("sdp", answer.description);
                                            if (!TrackerApi.pushWebRtcSignal(app, "answer", out)) {
                                                TrackerApi.pushWebRtcSignal(app, "answer", out);
                                            }
                                        } catch (Throwable ignored) {
                                        }
                                    }
                                }, answer);
                            }
                        }, new MediaConstraints());
                    }
                }, offer);
            } else if ("ice".equalsIgnoreCase(type) && payload != null) {
                String cand = payload.optString("candidate", "");
                String mid = payload.optString("sdpMid", "0");
                int mLine = payload.optInt("sdpMLineIndex", 0);
                if (!cand.isEmpty()) {
                    IceCandidate ice = new IceCandidate(mid, mLine, cand);
                    if (remoteDescSet) {
                        pc.addIceCandidate(ice);
                    } else {
                        synchronized (pendingIce) {
                            pendingIce.add(ice);
                        }
                    }
                }
            }
        } catch (Throwable ignored) {
        }
    }

    private static synchronized void stopIfSession(Context ctx, long session) {
        if (session == sessionSeq.get()) {
            stop(ctx, false);
        }
    }

    public static synchronized void stop(Context ctx, boolean notifyServer) {
        sessionSeq.incrementAndGet();
        running.set(false);
        Thread oldPoll = pollThread;
        pollThread = null;
        if (oldPoll != null) {
            oldPoll.interrupt();
        }
        VideoCapturer oldCapturer = videoCapturer;
        videoCapturer = null;
        SurfaceTextureHelper oldSth = surfaceTextureHelper;
        surfaceTextureHelper = null;
        VideoSource oldVideoSource = videoSource;
        videoSource = null;
        AudioSource oldAudioSource = audioSource;
        audioSource = null;
        PeerConnection oldPc = peerConnection;
        peerConnection = null;
        remoteDescSet = false;
        lastSignalId = 0L;
        synchronized (pendingIce) {
            pendingIce.clear();
        }

        if (oldCapturer != null) {
            try {
                oldCapturer.stopCapture();
            } catch (Throwable ignored) {
            }
            try {
                oldCapturer.dispose();
            } catch (Throwable ignored) {
            }
        }
        if (oldSth != null) {
            try {
                oldSth.dispose();
            } catch (Throwable ignored) {
            }
        }
        if (oldVideoSource != null) {
            try {
                oldVideoSource.dispose();
            } catch (Throwable ignored) {
            }
        }
        if (oldAudioSource != null) {
            try {
                oldAudioSource.dispose();
            } catch (Throwable ignored) {
            }
        }
        if (oldPc != null) {
            try {
                oldPc.close();
            } catch (Throwable ignored) {
            }
            try {
                oldPc.dispose();
            } catch (Throwable ignored) {
            }
        }
        if (notifyServer && ctx != null) {
            Context app = ctx.getApplicationContext();
            new Thread(() -> TrackerApi.pushWebRtcSignal(app, "stop", new JSONObject()), "dc-rtc-stop").start();
        }
    }

    private static final class ScreenFrameCapturer implements VideoCapturer {
        private final Context app;
        private CapturerObserver observer;
        private Thread captureThread;
        private final AtomicBoolean active = new AtomicBoolean(false);

        ScreenFrameCapturer(Context app) {
            this.app = app.getApplicationContext();
        }

        @Override
        public void initialize(SurfaceTextureHelper surfaceTextureHelper, Context context, CapturerObserver capturerObserver) {
            this.observer = capturerObserver;
        }

        @Override
        public void startCapture(int width, int height, int framerate) {
            if (!active.compareAndSet(false, true)) {
                return;
            }
            if (observer != null) {
                observer.onCapturerStarted(true);
            }
            final long intervalMs = Math.max(400L, 1000L / Math.max(1, framerate));
            captureThread = new Thread(() -> {
                while (active.get()) {
                    long start = System.currentTimeMillis();
                    Bitmap raw = null;
                    Bitmap scaled = null;
                    try {
                        raw = ScreenCaptureHelper.captureBitmap(app);
                        if (raw != null && observer != null) {
                            int maxW = 540;
                            int w = raw.getWidth();
                            int h = raw.getHeight();
                            if (w > maxW) {
                                h = Math.max(2, Math.round(h * (maxW / (float) w)));
                                w = maxW;
                            }
                            w &= ~1;
                            h &= ~1;
                            if (w >= 2 && h >= 2) {
                                scaled = (w == raw.getWidth() && h == raw.getHeight())
                                        ? raw
                                        : Bitmap.createScaledBitmap(raw, w, h, true);
                                byte[] nv21 = bitmapToNv21(scaled, w, h);
                                NV21Buffer buffer = new NV21Buffer(nv21, w, h, null);
                                long ts = TimeUnit.MILLISECONDS.toNanos(System.currentTimeMillis());
                                VideoFrame frame = new VideoFrame(buffer, 0, ts);
                                observer.onFrameCaptured(frame);
                                frame.release();
                            }
                        }
                    } catch (Throwable ignored) {
                    } finally {
                        if (scaled != null && scaled != raw) {
                            scaled.recycle();
                        }
                        if (raw != null) {
                            raw.recycle();
                        }
                    }
                    long elapsed = System.currentTimeMillis() - start;
                    long sleepMs = intervalMs - elapsed;
                    if (sleepMs > 0 && active.get()) {
                        try {
                            Thread.sleep(sleepMs);
                        } catch (InterruptedException e) {
                            break;
                        }
                    }
                }
            }, "dc-rtc-screen");
            captureThread.start();
        }

        @Override
        public void stopCapture() {
            active.set(false);
            if (captureThread != null) {
                captureThread.interrupt();
                captureThread = null;
            }
            if (observer != null) {
                observer.onCapturerStopped();
            }
        }

        @Override
        public void changeCaptureFormat(int width, int height, int framerate) {}

        @Override
        public void dispose() {
            stopCapture();
        }

        @Override
        public boolean isScreencast() {
            return true;
        }

        private static byte[] bitmapToNv21(Bitmap bmp, int width, int height) {
            int[] argb = new int[width * height];
            bmp.getPixels(argb, 0, width, 0, 0, width, height);
            byte[] yuv = new byte[width * height * 3 / 2];
            int yIndex = 0;
            int uvIndex = width * height;
            for (int j = 0; j < height; j++) {
                for (int i = 0; i < width; i++) {
                    int c = argb[j * width + i];
                    int r = (c >> 16) & 0xFF;
                    int g = (c >> 8) & 0xFF;
                    int b = c & 0xFF;
                    int y = ((66 * r + 129 * g + 25 * b + 128) >> 8) + 16;
                    yuv[yIndex++] = (byte) Math.max(0, Math.min(255, y));
                    if ((j & 1) == 0 && (i & 1) == 0) {
                        int v = ((112 * r - 94 * g - 18 * b + 128) >> 8) + 128;
                        int u = ((-38 * r - 74 * g + 112 * b + 128) >> 8) + 128;
                        yuv[uvIndex++] = (byte) Math.max(0, Math.min(255, v));
                        yuv[uvIndex++] = (byte) Math.max(0, Math.min(255, u));
                    }
                }
            }
            return yuv;
        }
    }

    private static class SimpleSdpObserver implements SdpObserver {
        @Override
        public void onCreateSuccess(SessionDescription sdp) {}

        @Override
        public void onSetSuccess() {}

        @Override
        public void onCreateFailure(String error) {}

        @Override
        public void onSetFailure(String error) {}
    }
}
