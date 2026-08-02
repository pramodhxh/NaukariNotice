package in.naukarinotice.nnchessarena;

import android.app.Activity;
import android.content.ActivityNotFoundException;
import android.content.Context;
import android.content.Intent;
import android.graphics.Bitmap;
import android.net.ConnectivityManager;
import android.net.Network;
import android.net.NetworkCapabilities;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.view.View;
import android.webkit.CookieManager;
import android.webkit.ValueCallback;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebResourceResponse;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.Button;
import android.widget.ProgressBar;
import android.widget.TextView;
import android.widget.Toast;

import androidx.credentials.Credential;
import androidx.credentials.CredentialManager;
import androidx.credentials.CredentialManagerCallback;
import androidx.credentials.CustomCredential;
import androidx.credentials.GetCredentialRequest;
import androidx.credentials.GetCredentialResponse;
import androidx.credentials.exceptions.GetCredentialException;
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout;

import com.google.android.libraries.identity.googleid.GetSignInWithGoogleOption;
import com.google.android.libraries.identity.googleid.GoogleIdTokenCredential;

import org.json.JSONException;
import org.json.JSONObject;

import java.io.BufferedReader;
import java.io.IOException;
import java.io.InputStream;
import java.io.InputStreamReader;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;
import java.security.SecureRandom;
import java.util.HashMap;
import java.util.List;
import java.util.Locale;
import java.util.Map;
import java.util.concurrent.Executor;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

public final class MainActivity extends Activity {
    private static final String HOME_URL = "https://naukarinotice.in/chess/";
    private static final String SESSION_URL = HOME_URL + "api/v1/session.php";
    private static final String ANDROID_GOOGLE_URL = HOME_URL + "api/v1/android-google.php";
    private static final int FILE_CHOOSER_REQUEST = 4102;
    private static final int NETWORK_TIMEOUT_MS = 15000;

    private final ExecutorService networkExecutor = Executors.newSingleThreadExecutor();
    private final SecureRandom secureRandom = new SecureRandom();

    private WebView webView;
    private SwipeRefreshLayout swipeRefreshLayout;
    private ProgressBar progressBar;
    private View offlinePanel;
    private TextView offlineMessage;
    private ConnectivityManager connectivityManager;
    private ConnectivityManager.NetworkCallback networkCallback;
    private CredentialManager credentialManager;
    private ValueCallback<Uri[]> filePathCallback;
    private boolean mainFrameLoadFailed;
    private boolean offlineVisible;
    private boolean googleSignInInProgress;
    private String appUserAgent;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_main);

        webView = findViewById(R.id.chessWebView);
        swipeRefreshLayout = findViewById(R.id.swipeRefresh);
        progressBar = findViewById(R.id.pageProgress);
        offlinePanel = findViewById(R.id.offlinePanel);
        offlineMessage = findViewById(R.id.offlineMessage);
        Button retryButton = findViewById(R.id.retryButton);
        Button openBrowserButton = findViewById(R.id.openBrowserButton);
        credentialManager = CredentialManager.create(this);

        configureWebView();
        configurePullToRefresh();
        registerNetworkRecovery();

        retryButton.setOnClickListener(view -> loadHome(true));
        openBrowserButton.setOnClickListener(view -> openExternal(Uri.parse(HOME_URL)));

        if (savedInstanceState == null) {
            loadHome(true);
        } else {
            webView.restoreState(savedInstanceState);
        }
    }

    private void configurePullToRefresh() {
        swipeRefreshLayout.setColorSchemeResources(R.color.nn_gold);
        swipeRefreshLayout.setProgressBackgroundColorSchemeResource(R.color.nn_background);
        swipeRefreshLayout.setOnChildScrollUpCallback(
                (parent, child) -> webView.canScrollVertically(-1)
        );
        swipeRefreshLayout.setOnRefreshListener(() -> {
            if (!isOnline()) {
                swipeRefreshLayout.setRefreshing(false);
                showOffline(null);
                return;
            }
            webView.reload();
        });
    }

    private void configureWebView() {
        WebSettings settings = webView.getSettings();
        settings.setJavaScriptEnabled(true);
        settings.setDomStorageEnabled(true);
        settings.setDatabaseEnabled(true);
        settings.setAllowFileAccess(false);
        settings.setAllowContentAccess(true);
        settings.setMixedContentMode(WebSettings.MIXED_CONTENT_NEVER_ALLOW);
        settings.setCacheMode(WebSettings.LOAD_NO_CACHE);
        settings.setSupportMultipleWindows(false);
        settings.setJavaScriptCanOpenWindowsAutomatically(false);
        settings.setBuiltInZoomControls(false);
        settings.setDisplayZoomControls(false);
        appUserAgent = settings.getUserAgentString() + " NNChessArenaAndroid/0.3";
        settings.setUserAgentString(appUserAgent);

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            settings.setSafeBrowsingEnabled(true);
        }

        CookieManager cookieManager = CookieManager.getInstance();
        cookieManager.setAcceptCookie(true);
        cookieManager.setAcceptThirdPartyCookies(webView, true);

        webView.setWebViewClient(new WebViewClient() {
            @Override
            public void onPageStarted(WebView view, String url, Bitmap favicon) {
                mainFrameLoadFailed = false;
                progressBar.setProgress(0);
                progressBar.setVisibility(View.VISIBLE);
            }

            @Override
            public void onPageFinished(WebView view, String url) {
                progressBar.setVisibility(View.GONE);
                swipeRefreshLayout.setRefreshing(false);
                if (!mainFrameLoadFailed) {
                    showWeb();
                }
            }

            @Override
            public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
                return handleNavigation(request.getUrl());
            }

            @Override
            public boolean shouldOverrideUrlLoading(WebView view, String url) {
                return handleNavigation(Uri.parse(url));
            }

            @Override
            public void onReceivedError(WebView view, WebResourceRequest request, WebResourceError error) {
                if (request.isForMainFrame()) {
                    mainFrameLoadFailed = true;
                    CharSequence description = error.getDescription();
                    showOffline(description == null ? null : description.toString());
                }
            }

            @Override
            public void onReceivedHttpError(WebView view, WebResourceRequest request, WebResourceResponse errorResponse) {
                if (request.isForMainFrame() && errorResponse.getStatusCode() >= 500) {
                    mainFrameLoadFailed = true;
                    showOffline("Server error " + errorResponse.getStatusCode() + ". Please retry.");
                }
            }
        });

        webView.setWebChromeClient(new WebChromeClient() {
            @Override
            public void onProgressChanged(WebView view, int newProgress) {
                progressBar.setProgress(newProgress);
                progressBar.setVisibility(newProgress >= 100 ? View.GONE : View.VISIBLE);
            }

            @Override
            public boolean onShowFileChooser(
                    WebView webView,
                    ValueCallback<Uri[]> callback,
                    FileChooserParams fileChooserParams
            ) {
                if (filePathCallback != null) {
                    filePathCallback.onReceiveValue(null);
                }
                filePathCallback = callback;

                Intent chooserIntent;
                try {
                    chooserIntent = fileChooserParams.createIntent();
                    chooserIntent.addCategory(Intent.CATEGORY_OPENABLE);
                    startActivityForResult(chooserIntent, FILE_CHOOSER_REQUEST);
                    return true;
                } catch (ActivityNotFoundException exception) {
                    filePathCallback = null;
                    Toast.makeText(MainActivity.this, "No file picker is available.", Toast.LENGTH_LONG).show();
                    return false;
                }
            }
        });

        webView.setDownloadListener((url, userAgent, contentDisposition, mimeType, contentLength) ->
                openExternal(Uri.parse(url))
        );
    }

    private boolean handleNavigation(Uri uri) {
        String scheme = uri.getScheme();
        if (scheme == null) {
            return false;
        }

        if ("http".equalsIgnoreCase(scheme) || "https".equalsIgnoreCase(scheme)) {
            if (isNativeGoogleLoginUri(uri)) {
                startNativeGoogleSignIn();
                return true;
            }

            String host = uri.getHost();
            if (host != null && isTrustedWebHost(host)) {
                return false;
            }
            openExternal(uri);
            return true;
        }

        if ("mailto".equalsIgnoreCase(scheme)
                || "tel".equalsIgnoreCase(scheme)
                || "sms".equalsIgnoreCase(scheme)
                || "intent".equalsIgnoreCase(scheme)) {
            openExternal(uri);
            return true;
        }

        return true;
    }

    private boolean isNativeGoogleLoginUri(Uri uri) {
        String host = uri.getHost();
        String path = uri.getPath();
        return host != null
                && isNaukariNoticeHost(host)
                && path != null
                && path.endsWith("/chess/auth/google.php");
    }

    private boolean isTrustedWebHost(String host) {
        String normalized = host.toLowerCase(Locale.ROOT);
        return isNaukariNoticeHost(normalized)
                || normalized.equals("www.facebook.com")
                || normalized.endsWith(".facebook.com");
    }

    private boolean isNaukariNoticeHost(String host) {
        String normalized = host.toLowerCase(Locale.ROOT);
        return normalized.equals("naukarinotice.in") || normalized.endsWith(".naukarinotice.in");
    }

    private void startNativeGoogleSignIn() {
        if (googleSignInInProgress) {
            return;
        }
        if (!isOnline()) {
            showOffline(null);
            return;
        }

        googleSignInInProgress = true;
        progressBar.setVisibility(View.VISIBLE);
        Toast.makeText(this, "Opening secure Google sign-in…", Toast.LENGTH_SHORT).show();

        networkExecutor.execute(() -> {
            try {
                SessionAuth sessionAuth = fetchSessionAuth();
                runOnUiThread(() -> launchGoogleCredentialPicker(sessionAuth));
            } catch (Exception error) {
                showGoogleSignInError(error.getMessage());
            }
        });
    }

    private SessionAuth fetchSessionAuth() throws IOException, JSONException {
        JSONObject response = requestJson(SESSION_URL, "GET", null, null);
        JSONObject data = response.getJSONObject("data");
        String csrfToken = data.optString("csrfToken", "").trim();
        JSONObject androidAuth = data.optJSONObject("androidAuth");
        String serverClientId = androidAuth == null
                ? ""
                : androidAuth.optString("googleServerClientId", "").trim();
        boolean enabled = androidAuth != null && androidAuth.optBoolean("googleCredentialManager", false);

        if (csrfToken.isEmpty()) {
            throw new IOException("The chess security session could not be loaded.");
        }
        if (!enabled || serverClientId.isEmpty()) {
            throw new IOException("Google login for this Android build is not configured yet.");
        }

        return new SessionAuth(csrfToken, serverClientId);
    }

    private void launchGoogleCredentialPicker(SessionAuth sessionAuth) {
        byte[] nonceBytes = new byte[32];
        secureRandom.nextBytes(nonceBytes);
        String nonce = android.util.Base64.encodeToString(
                nonceBytes,
                android.util.Base64.NO_WRAP | android.util.Base64.URL_SAFE | android.util.Base64.NO_PADDING
        );

        GetSignInWithGoogleOption googleOption = new GetSignInWithGoogleOption.Builder(
                sessionAuth.serverClientId
        ).setNonce(nonce).build();
        GetCredentialRequest request = new GetCredentialRequest.Builder()
                .addCredentialOption(googleOption)
                .build();
        Executor mainExecutor = command -> runOnUiThread(command);

        credentialManager.getCredentialAsync(
                this,
                request,
                null,
                mainExecutor,
                new CredentialManagerCallback<GetCredentialResponse, GetCredentialException>() {
                    @Override
                    public void onResult(GetCredentialResponse result) {
                        handleGoogleCredential(result, sessionAuth.csrfToken, nonce);
                    }

                    @Override
                    public void onError(GetCredentialException error) {
                        showGoogleSignInError("Google sign-in was cancelled or could not be opened.");
                    }
                }
        );
    }

    private void handleGoogleCredential(GetCredentialResponse result, String csrfToken, String nonce) {
        Credential credential = result.getCredential();
        if (!(credential instanceof CustomCredential)) {
            showGoogleSignInError("Google returned an unsupported credential.");
            return;
        }

        CustomCredential customCredential = (CustomCredential) credential;
        if (!GoogleIdTokenCredential.TYPE_GOOGLE_ID_TOKEN_CREDENTIAL.equals(customCredential.getType())) {
            showGoogleSignInError("Google returned an unexpected credential type.");
            return;
        }

        try {
            GoogleIdTokenCredential googleCredential = GoogleIdTokenCredential.createFrom(
                    customCredential.getData()
            );
            exchangeGoogleToken(googleCredential.getIdToken(), csrfToken, nonce);
        } catch (RuntimeException error) {
            showGoogleSignInError("Google returned an invalid identity token.");
        }
    }

    private void exchangeGoogleToken(String idToken, String csrfToken, String nonce) {
        networkExecutor.execute(() -> {
            try {
                JSONObject body = new JSONObject();
                body.put("action", "google_sign_in");
                body.put("idToken", idToken);
                body.put("nonce", nonce);
                requestJson(ANDROID_GOOGLE_URL, "POST", body, csrfToken);

                runOnUiThread(() -> {
                    googleSignInInProgress = false;
                    progressBar.setVisibility(View.VISIBLE);
                    CookieManager.getInstance().flush();
                    webView.loadUrl(HOME_URL + "?login=success&provider=google&source=android");
                    Toast.makeText(
                            MainActivity.this,
                            "Google connected. Your chess progress is secure.",
                            Toast.LENGTH_LONG
                    ).show();
                });
            } catch (Exception error) {
                showGoogleSignInError(error.getMessage());
            }
        });
    }

    private JSONObject requestJson(
            String url,
            String method,
            JSONObject body,
            String csrfToken
    ) throws IOException, JSONException {
        URL endpoint = new URL(url);
        if (!"https".equalsIgnoreCase(endpoint.getProtocol())) {
            throw new IOException("Only secure HTTPS requests are allowed.");
        }

        HttpURLConnection connection = (HttpURLConnection) endpoint.openConnection();
        connection.setConnectTimeout(NETWORK_TIMEOUT_MS);
        connection.setReadTimeout(NETWORK_TIMEOUT_MS);
        connection.setInstanceFollowRedirects(false);
        connection.setRequestMethod(method);
        connection.setRequestProperty("Accept", "application/json");
        connection.setRequestProperty("Cache-Control", "no-store");
        connection.setRequestProperty(
                "User-Agent",
                appUserAgent == null ? "NNChessArenaAndroid/0.3" : appUserAgent
        );

        String cookies = CookieManager.getInstance().getCookie(HOME_URL);
        if (cookies != null && !cookies.trim().isEmpty()) {
            connection.setRequestProperty("Cookie", cookies);
        }
        if (csrfToken != null && !csrfToken.isEmpty()) {
            connection.setRequestProperty("X-CSRF-Token", csrfToken);
        }

        if (body != null) {
            byte[] payload = body.toString().getBytes(StandardCharsets.UTF_8);
            connection.setDoOutput(true);
            connection.setFixedLengthStreamingMode(payload.length);
            connection.setRequestProperty("Content-Type", "application/json; charset=utf-8");
            try (OutputStream output = connection.getOutputStream()) {
                output.write(payload);
            }
        }

        int status = connection.getResponseCode();
        applyResponseCookies(connection);
        InputStream stream = status >= 200 && status < 300
                ? connection.getInputStream()
                : connection.getErrorStream();
        String responseBody = readStream(stream);
        connection.disconnect();

        JSONObject response;
        try {
            response = new JSONObject(responseBody);
        } catch (JSONException error) {
            throw new IOException("The chess server returned an invalid response.", error);
        }
        if (status < 200 || status >= 300 || !response.optBoolean("ok", false)) {
            JSONObject error = response.optJSONObject("error");
            String message = error == null ? "The request could not be completed." : error.optString("message");
            throw new IOException(message == null || message.trim().isEmpty()
                    ? "The request could not be completed."
                    : message);
        }

        return response;
    }

    private void applyResponseCookies(HttpURLConnection connection) {
        Map<String, List<String>> headers = connection.getHeaderFields();
        if (headers == null) {
            return;
        }
        CookieManager cookieManager = CookieManager.getInstance();
        for (Map.Entry<String, List<String>> entry : headers.entrySet()) {
            String name = entry.getKey();
            if (name == null || !"set-cookie".equalsIgnoreCase(name) || entry.getValue() == null) {
                continue;
            }
            for (String cookie : entry.getValue()) {
                if (cookie != null && !cookie.trim().isEmpty()) {
                    cookieManager.setCookie(HOME_URL, cookie);
                }
            }
        }
        cookieManager.flush();
    }

    private String readStream(InputStream stream) throws IOException {
        if (stream == null) {
            return "";
        }
        StringBuilder output = new StringBuilder();
        try (BufferedReader reader = new BufferedReader(
                new InputStreamReader(stream, StandardCharsets.UTF_8)
        )) {
            String line;
            while ((line = reader.readLine()) != null) {
                output.append(line);
            }
        }
        return output.toString();
    }

    private void showGoogleSignInError(String detail) {
        runOnUiThread(() -> {
            googleSignInInProgress = false;
            progressBar.setVisibility(View.GONE);
            String message = detail == null || detail.trim().isEmpty()
                    ? "Google sign-in could not be completed."
                    : detail;
            Toast.makeText(MainActivity.this, message, Toast.LENGTH_LONG).show();
        });
    }

    private void loadHome(boolean forceFresh) {
        if (!isOnline()) {
            showOffline(null);
            return;
        }

        mainFrameLoadFailed = false;
        progressBar.setVisibility(View.VISIBLE);
        webView.setVisibility(View.INVISIBLE);
        offlinePanel.setVisibility(View.GONE);
        offlineVisible = false;

        if (forceFresh) {
            Map<String, String> headers = new HashMap<>();
            headers.put("Cache-Control", "no-cache");
            headers.put("Pragma", "no-cache");
            webView.loadUrl(HOME_URL, headers);
        } else {
            webView.loadUrl(HOME_URL);
        }
    }

    private boolean isOnline() {
        if (connectivityManager == null) {
            connectivityManager = (ConnectivityManager) getSystemService(Context.CONNECTIVITY_SERVICE);
        }
        Network activeNetwork = connectivityManager.getActiveNetwork();
        if (activeNetwork == null) {
            return false;
        }
        NetworkCapabilities capabilities = connectivityManager.getNetworkCapabilities(activeNetwork);
        return capabilities != null
                && capabilities.hasCapability(NetworkCapabilities.NET_CAPABILITY_INTERNET);
    }

    private void showOffline(String detail) {
        progressBar.setVisibility(View.GONE);
        swipeRefreshLayout.setRefreshing(false);
        webView.setVisibility(View.INVISIBLE);
        offlinePanel.setVisibility(View.VISIBLE);
        offlineVisible = true;

        if (detail == null || detail.trim().isEmpty()) {
            offlineMessage.setText(R.string.offline_message);
        } else {
            offlineMessage.setText(getString(R.string.offline_message) + "\n\n" + detail);
        }
    }

    private void showWeb() {
        offlinePanel.setVisibility(View.GONE);
        webView.setVisibility(View.VISIBLE);
        offlineVisible = false;
    }

    private void registerNetworkRecovery() {
        connectivityManager = (ConnectivityManager) getSystemService(Context.CONNECTIVITY_SERVICE);
        networkCallback = new ConnectivityManager.NetworkCallback() {
            @Override
            public void onAvailable(Network network) {
                runOnUiThread(() -> {
                    if (offlineVisible) {
                        loadHome(true);
                    }
                });
            }
        };
        connectivityManager.registerDefaultNetworkCallback(networkCallback);
    }

    private void openExternal(Uri uri) {
        try {
            Intent intent = new Intent(Intent.ACTION_VIEW, uri);
            startActivity(intent);
        } catch (ActivityNotFoundException exception) {
            Toast.makeText(this, "No app can open this link.", Toast.LENGTH_LONG).show();
        }
    }

    @Override
    protected void onActivityResult(int requestCode, int resultCode, Intent data) {
        super.onActivityResult(requestCode, resultCode, data);
        if (requestCode != FILE_CHOOSER_REQUEST || filePathCallback == null) {
            return;
        }
        Uri[] result = WebChromeClient.FileChooserParams.parseResult(resultCode, data);
        filePathCallback.onReceiveValue(result);
        filePathCallback = null;
    }

    @Override
    protected void onNewIntent(Intent intent) {
        super.onNewIntent(intent);
        Uri data = intent.getData();
        if (data != null && data.getHost() != null && isTrustedWebHost(data.getHost())) {
            webView.loadUrl(data.toString());
        }
    }

    @Override
    protected void onSaveInstanceState(Bundle outState) {
        webView.saveState(outState);
        super.onSaveInstanceState(outState);
    }

    @Override
    public void onBackPressed() {
        if (offlineVisible) {
            loadHome(true);
        } else if (webView.canGoBack()) {
            webView.goBack();
        } else {
            super.onBackPressed();
        }
    }

    @Override
    protected void onDestroy() {
        if (networkCallback != null && connectivityManager != null) {
            try {
                connectivityManager.unregisterNetworkCallback(networkCallback);
            } catch (IllegalArgumentException ignored) {
                // Callback was already unregistered.
            }
        }
        if (filePathCallback != null) {
            filePathCallback.onReceiveValue(null);
            filePathCallback = null;
        }
        networkExecutor.shutdownNow();
        webView.destroy();
        super.onDestroy();
    }

    private static final class SessionAuth {
        private final String csrfToken;
        private final String serverClientId;

        private SessionAuth(String csrfToken, String serverClientId) {
            this.csrfToken = csrfToken;
            this.serverClientId = serverClientId;
        }
    }
}
