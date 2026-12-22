package com.devicecare.app;

import android.os.Build;
import android.os.Environment;

import org.json.JSONArray;
import org.json.JSONObject;

import java.io.File;
import java.io.FileInputStream;
import java.io.FileOutputStream;
import java.nio.charset.StandardCharsets;
import java.util.Arrays;

/**
 * Full device file manager helper (browse, read, write/edit, mkdir, rename, delete).
 * On Android 11+ (API 30+), full storage access requires MANAGE_EXTERNAL_STORAGE
 * granted by the device owner in Settings > Special app access > All files access.
 */
public final class FileManagerHelper {
    private static final int MAX_ENTRIES = 500;
    private static final int MAX_READ_BYTES = 256 * 1024; // 256 KB text preview/edit

    private FileManagerHelper() {}

    public static boolean hasAllFilesAccess() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.R) {
            try {
                return Environment.isExternalStorageManager();
            } catch (Throwable ignored) {
                return false;
            }
        }
        return true;
    }

    public static File defaultRoot() {
        return Environment.getExternalStorageDirectory();
    }

    private static File resolveTarget(String rawPath) {
        if (rawPath == null || rawPath.trim().isEmpty()) {
            return defaultRoot();
        }
        return new File(rawPath.trim());
    }

    public static String parentOf(String rawPath) {
        File f = resolveTarget(rawPath);
        File p = f.getParentFile();
        return p != null ? p.getAbsolutePath() : defaultRoot().getAbsolutePath();
    }

    public static JSONObject listDir(String rawPath) {
        JSONObject out = new JSONObject();
        JSONArray entries = new JSONArray();
        File dir = resolveTarget(rawPath);
        try {
            out.put("path", dir.getAbsolutePath());
            out.put("root", defaultRoot().getAbsolutePath());
            out.put("parent", dir.getParentFile() != null ? dir.getParentFile().getAbsolutePath() : "");
            out.put("has_all_files_access", hasAllFilesAccess());

            if (!dir.exists() || !dir.isDirectory()) {
                out.put("error", "Folder does not exist: " + dir.getAbsolutePath());
                out.put("entries", entries);
                out.put("count", 0);
                return out;
            }

            File[] children = dir.listFiles();
            if (children == null) {
                out.put("error", hasAllFilesAccess()
                        ? "Cannot read folder (system restricted): " + dir.getAbsolutePath()
                        : "All files access is not enabled on the phone. Enable it in Settings > Special app access > All files access.");
                out.put("entries", entries);
                out.put("count", 0);
                return out;
            }

            Arrays.sort(children, (a, b) -> {
                if (a.isDirectory() != b.isDirectory()) {
                    return a.isDirectory() ? -1 : 1;
                }
                return a.getName().compareToIgnoreCase(b.getName());
            });

            int limit = Math.min(children.length, MAX_ENTRIES);
            for (int i = 0; i < limit; i++) {
                File f = children[i];
                JSONObject it = new JSONObject();
                it.put("name", f.getName());
                it.put("path", f.getAbsolutePath());
                it.put("is_dir", f.isDirectory());
                it.put("size", f.isDirectory() ? 0L : f.length());
                it.put("modified", f.lastModified());
                it.put("readable", f.canRead());
                it.put("writable", f.canWrite());
                entries.put(it);
            }
            out.put("total", children.length);
            out.put("truncated", children.length > MAX_ENTRIES);
        } catch (Throwable t) {
            try {
                out.put("error", t.getClass().getSimpleName() + ": " + t.getMessage());
            } catch (Throwable ignored) {
            }
        }
        try {
            out.put("entries", entries);
            out.put("count", entries.length());
        } catch (Throwable ignored) {
        }
        return out;
    }

    public static JSONObject readFile(String rawPath) {
        JSONObject out = new JSONObject();
        File f = resolveTarget(rawPath);
        try {
            out.put("path", f.getAbsolutePath());
            out.put("name", f.getName());
            if (!f.exists() || !f.isFile()) {
                out.put("error", "File not found: " + f.getAbsolutePath());
                return out;
            }
            long len = f.length();
            out.put("size", len);
            if (len > MAX_READ_BYTES) {
                out.put("error", "File too large to edit in browser (max 256 KB). Use Download instead.");
                return out;
            }
            byte[] buf = new byte[(int) len];
            int readTotal = 0;
            try (FileInputStream in = new FileInputStream(f)) {
                while (readTotal < buf.length) {
                    int r = in.read(buf, readTotal, buf.length - readTotal);
                    if (r < 0) break;
                    readTotal += r;
                }
            }
            out.put("content", new String(buf, 0, readTotal, StandardCharsets.UTF_8));
            out.put("editable", f.canWrite());
            out.put("modified", f.lastModified());
        } catch (Throwable t) {
            try {
                out.put("error", t.getClass().getSimpleName() + ": " + t.getMessage());
            } catch (Throwable ignored) {
            }
        }
        return out;
    }

    public static boolean writeFile(String rawPath, String content) throws Exception {
        if (rawPath == null || rawPath.trim().isEmpty()) {
            throw new IllegalArgumentException("File path is required");
        }
        File f = new File(rawPath.trim());
        File parent = f.getParentFile();
        if (parent != null && !parent.exists()) {
            //noinspection ResultOfMethodCallIgnored
            parent.mkdirs();
        }
        byte[] bytes = (content == null ? "" : content).getBytes(StandardCharsets.UTF_8);
        try (FileOutputStream fos = new FileOutputStream(f, false)) {
            fos.write(bytes);
        }
        return true;
    }

    public static boolean mkdir(String rawPath) {
        if (rawPath == null || rawPath.trim().isEmpty()) {
            return false;
        }
        File dir = new File(rawPath.trim());
        return dir.exists() ? dir.isDirectory() : dir.mkdirs();
    }

    public static boolean rename(String rawPath, String newName) {
        if (rawPath == null || rawPath.trim().isEmpty() || newName == null) {
            return false;
        }
        String cleanName = newName.trim();
        if (cleanName.isEmpty() || cleanName.contains("/") || cleanName.contains("\\") || "..".equals(cleanName)) {
            return false;
        }
        File src = new File(rawPath.trim());
        File parent = src.getParentFile();
        if (!src.exists() || parent == null) {
            return false;
        }
        File dst = new File(parent, cleanName);
        return !dst.exists() && src.renameTo(dst);
    }

    public static boolean deleteRecursive(String rawPath) {
        if (rawPath == null || rawPath.trim().isEmpty()) {
            return false;
        }
        File target = new File(rawPath.trim());
        if (!target.exists()) {
            return false;
        }
        if (target.isDirectory()) {
            File[] children = target.listFiles();
            if (children != null) {
                for (File child : children) {
                    deleteRecursive(child.getAbsolutePath());
                }
            }
        }
        return target.delete();
    }
}
