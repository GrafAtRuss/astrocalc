package ru.ermakov.astrocalc;

import android.app.Activity;
import android.content.ClipData;
import android.content.ClipboardManager;
import android.content.Context;
import android.graphics.Color;
import android.os.Build;
import android.os.Bundle;
import android.view.View;
import android.view.Window;
import android.graphics.Insets;
import android.view.WindowInsets;
import android.view.WindowInsetsController;
import android.view.WindowManager;
import android.webkit.GeolocationPermissions;
import android.webkit.JavascriptInterface;
import android.webkit.WebChromeClient;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;

import java.io.BufferedReader;
import java.io.InputStream;
import java.io.InputStreamReader;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.net.URLEncoder;
import java.nio.charset.StandardCharsets;

import org.json.JSONArray;
import org.json.JSONObject;

public class MainActivity extends Activity {
    private WebView web;
    private final Runnable hideBars = new Runnable() {
        @Override
        public void run() {
            hideSystemBars();
        }
    };

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        web = new WebView(this);
        web.setBackgroundColor(Color.BLACK);
        WebSettings settings = web.getSettings();
        settings.setJavaScriptEnabled(true);
        settings.setDomStorageEnabled(true);
        settings.setAllowFileAccess(true);
        settings.setAllowContentAccess(true);
        settings.setAllowFileAccessFromFileURLs(true);
        settings.setAllowUniversalAccessFromFileURLs(true);
        settings.setMixedContentMode(WebSettings.MIXED_CONTENT_ALWAYS_ALLOW);
        web.addJavascriptInterface(new Bridge(), "AstroNative");
        web.setWebChromeClient(new WebChromeClient() {
            @Override
            public void onGeolocationPermissionsShowPrompt(String origin, GeolocationPermissions.Callback callback) {
                callback.invoke(origin, true, false);
            }
        });
        web.setWebViewClient(new WebViewClient() {
            @Override
            public void onPageFinished(WebView view, String url) {
                scheduleHide();
            }
        });
        setContentView(web);
        web.loadUrl("file:///android_asset/www/index.html");
    }

    @Override
    public void onWindowFocusChanged(boolean hasFocus) {
        super.onWindowFocusChanged(hasFocus);
        if (hasFocus) scheduleHide();
    }

    private void scheduleHide() {
        try {
            View decor = getWindow().getDecorView();
            decor.removeCallbacks(hideBars);
            decor.post(hideBars);
        } catch (Throwable ignored) {
        }
    }

    private void hideSystemBars() {
        try {
            Window window = getWindow();
            View decor = window.getDecorView();
            if (!decor.isAttachedToWindow()) return;
            window.addFlags(WindowManager.LayoutParams.FLAG_FULLSCREEN);
            if (Build.VERSION.SDK_INT >= 28) {
                WindowManager.LayoutParams params = window.getAttributes();
                params.layoutInDisplayCutoutMode = WindowManager.LayoutParams.LAYOUT_IN_DISPLAY_CUTOUT_MODE_SHORT_EDGES;
                window.setAttributes(params);
            }
            decor.setSystemUiVisibility(
                    View.SYSTEM_UI_FLAG_IMMERSIVE_STICKY
                            | View.SYSTEM_UI_FLAG_FULLSCREEN
                            | View.SYSTEM_UI_FLAG_HIDE_NAVIGATION
                            | View.SYSTEM_UI_FLAG_LAYOUT_FULLSCREEN
                            | View.SYSTEM_UI_FLAG_LAYOUT_HIDE_NAVIGATION
                            | View.SYSTEM_UI_FLAG_LAYOUT_STABLE);
            if (Build.VERSION.SDK_INT >= 30) {
                window.setDecorFitsSystemWindows(false);
                WindowInsetsController controller = decor.getWindowInsetsController();
                if (controller != null) {
                    controller.hide(WindowInsets.Type.statusBars() | WindowInsets.Type.navigationBars());
                    controller.setSystemBarsBehavior(WindowInsetsController.BEHAVIOR_SHOW_TRANSIENT_BARS_BY_SWIPE);
                }
            }
            decor.post(new Runnable() {
                @Override
                public void run() {
                    pushInsets();
                }
            });
        } catch (Throwable ignored) {
        }
    }

    private void pushInsets() {
        try {
            if (web == null) return;
            float density = getResources().getDisplayMetrics().density;
            if (density < 0.5f) density = 1f;
            int topPx = 0;
            int sidePx = 0;
            if (Build.VERSION.SDK_INT >= 30) {
                WindowInsets insets = getWindow().getDecorView().getRootWindowInsets();
                if (insets != null) {
                    Insets cut = insets.getInsetsIgnoringVisibility(WindowInsets.Type.statusBars() | WindowInsets.Type.displayCutout());
                    topPx = cut.top;
                    sidePx = Math.max(cut.right, cut.left);
                }
            }
            float top = Math.max(28f, topPx / density);
            float side = Math.max(10f, sidePx / density);
            web.evaluateJavascript(
                    "document.documentElement.style.setProperty('--seal-shift','" + top + "px');"
                            + "document.documentElement.style.setProperty('--seal-inset','" + side + "px');",
                    null);
        } catch (Throwable ignored) {
        }
    }

    @Override
    protected void onResume() {
        super.onResume();
        scheduleHide();
        if (web != null) {
            web.evaluateJavascript("window.onRustoreResume&&window.onRustoreResume()", null);
        }
    }

    @Override
    @SuppressWarnings("deprecation")
    public void onBackPressed() {
        if (web != null && web.canGoBack()) {
            web.goBack();
            return;
        }
        super.onBackPressed();
    }

    private final class Bridge {
        @JavascriptInterface
        public String request(String method, String url, String token, String body) {
            HttpURLConnection connection = null;
            try {
                URL target = new URL(url);
                connection = (HttpURLConnection) target.openConnection();
                connection.setConnectTimeout(20000);
                connection.setReadTimeout(30000);
                String verb = method == null || method.isEmpty() ? "POST" : method;
                connection.setRequestMethod(verb);
                connection.setRequestProperty("Accept", "application/json");
                connection.setRequestProperty("Content-Type", "application/json; charset=utf-8");
                connection.setRequestProperty("User-Agent", "Astrocalc/1.7.0");
                if (token != null && !token.isEmpty()) {
                    connection.setRequestProperty("X-Joomla-Token", token);
                }
                if (body != null && !body.isEmpty() && !"GET".equals(verb)) {
                    connection.setDoOutput(true);
                    byte[] bytes = body.getBytes(StandardCharsets.UTF_8);
                    connection.setFixedLengthStreamingMode(bytes.length);
                    OutputStream out = connection.getOutputStream();
                    out.write(bytes);
                    out.close();
                }
                int status = connection.getResponseCode();
                InputStream stream = status >= 400 ? connection.getErrorStream() : connection.getInputStream();
                return "{\"status\":" + status + ",\"body\":" + jsonString(read(stream)) + "}";
            } catch (Exception error) {
                String message = error.getMessage() == null ? "network" : error.getMessage();
                return "{\"error\":" + jsonString(message) + "}";
            } finally {
                if (connection != null) {
                    connection.disconnect();
                }
            }
        }

        @JavascriptInterface
        public String rustore() {
            return RuStoreAccount.read(MainActivity.this);
        }

        @JavascriptInterface
        public String geo(String query) {
            if (query == null || query.trim().length() < 2) {
                return "{\"places\":[]}";
            }
            HttpURLConnection connection = null;
            try {
                String url = "https://nominatim.openstreetmap.org/search?format=jsonv2&limit=5&accept-language=ru&q="
                        + URLEncoder.encode(query.trim(), StandardCharsets.UTF_8.name());
                connection = (HttpURLConnection) new URL(url).openConnection();
                connection.setConnectTimeout(6000);
                connection.setReadTimeout(8000);
                connection.setRequestProperty("Accept", "application/json");
                connection.setRequestProperty("User-Agent", "Astrocalc/1.7.0 (https://xn----8sbgknpmsdm.xn--p1ai)");
                int status = connection.getResponseCode();
                if (status >= 400) {
                    return "{\"places\":[]}";
                }
                JSONArray found = new JSONArray(read(connection.getInputStream()));
                JSONArray places = new JSONArray();
                int count = Math.min(found.length(), 5);
                for (int i = 0; i < count; i++) {
                    JSONObject row = found.getJSONObject(i);
                    JSONObject place = new JSONObject();
                    place.put("latitude", trimCoord(row.optString("lat", "")));
                    place.put("longitude", trimCoord(row.optString("lon", "")));
                    place.put("city", row.optString("name", query.trim()));
                    place.put("label", row.optString("display_name", query.trim()));
                    place.put("timezone", "");
                    places.put(place);
                }
                JSONObject wrap = new JSONObject();
                wrap.put("places", places);
                return wrap.toString();
            } catch (Exception error) {
                return "{\"places\":[]}";
            } finally {
                if (connection != null) {
                    connection.disconnect();
                }
            }
        }

        @JavascriptInterface
        public void openRustore() {
            runOnUiThread(() -> RuStoreAccount.open(MainActivity.this));
        }

        @JavascriptInterface
        public void copy(String text) {
            final String value = text == null ? "" : text;
            runOnUiThread(() -> {
                ClipboardManager manager = (ClipboardManager) getSystemService(Context.CLIPBOARD_SERVICE);
                if (manager != null) {
                    manager.setPrimaryClip(ClipData.newPlainText("astrocalc", value));
                }
            });
        }
    }

    private static String trimCoord(String value) {
        try {
            return String.format(java.util.Locale.US, "%.4f", Double.parseDouble(value));
        } catch (Exception error) {
            return value == null ? "" : value;
        }
    }

    private static String read(InputStream stream) throws Exception {
        if (stream == null) {
            return "";
        }
        BufferedReader reader = new BufferedReader(new InputStreamReader(stream, StandardCharsets.UTF_8));
        StringBuilder builder = new StringBuilder();
        char[] buffer = new char[4096];
        int count;
        while ((count = reader.read(buffer)) >= 0) {
            builder.append(buffer, 0, count);
        }
        reader.close();
        return builder.toString();
    }

    private static String jsonString(String value) {
        if (value == null) {
            return "null";
        }
        StringBuilder builder = new StringBuilder("\"");
        for (int i = 0; i < value.length(); i++) {
            char symbol = value.charAt(i);
            switch (symbol) {
                case '"':
                    builder.append("\\\"");
                    break;
                case '\\':
                    builder.append("\\\\");
                    break;
                case '\n':
                    builder.append("\\n");
                    break;
                case '\r':
                    builder.append("\\r");
                    break;
                case '\t':
                    builder.append("\\t");
                    break;
                default:
                    if (symbol < 0x20) {
                        builder.append(String.format("\\u%04x", (int) symbol));
                    } else {
                        builder.append(symbol);
                    }
            }
        }
        builder.append('"');
        return builder.toString();
    }
}
