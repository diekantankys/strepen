/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.activities;

import java.util.Map;

import android.content.ActivityNotFoundException;
import android.content.Context;
import android.content.Intent;
import android.content.res.Configuration;
import android.net.Uri;
import android.os.Bundle;
import android.util.Log;
import android.view.View;
import android.view.WindowManager;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebResourceResponse;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.ProgressBar;
import android.widget.TextView;
import androidx.activity.OnBackPressedCallback;
import androidx.core.view.ViewCompat;
import androidx.core.view.WindowCompat;
import androidx.core.view.WindowInsetsCompat;
import androidx.core.view.WindowInsetsControllerCompat;

import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.models.Game;
import nl.plaatsoft.strepen.util.Json;

import org.jspecify.annotations.Nullable;

// Plays a game of the website fullscreen in a webview, the website logs the user in with a play link of the API
public class GameActivity extends BaseActivity {
    private @SuppressWarnings({"null", "NullAway.Init"}) WebView webView;
    private @SuppressWarnings({"null", "NullAway.Init"}) ProgressBar progressBar;
    private @SuppressWarnings({"null", "NullAway.Init"}) View errorPage;
    private @SuppressWarnings({"null", "NullAway.Init"}) WindowInsetsControllerCompat insetsController;
    private @SuppressWarnings({"null", "NullAway.Init"}) String slug;

    public static void start(Context context, Game game) {
        context.startActivity(
            new Intent(context, GameActivity.class).putExtra("slug", game.slug).putExtra("name", game.name));
    }

    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_game);
        var extraSlug = getIntent().getStringExtra("slug");
        if (extraSlug == null) {
            finish();
            return;
        }
        slug = extraSlug;
        ((TextView) findViewById(R.id.game_title_label)).setText(getIntent().getStringExtra("name"));
        webView = findViewById(R.id.game_webview);
        progressBar = findViewById(R.id.game_progress_bar);
        errorPage = findViewById(R.id.game_error_page);

        // The screen stays on while playing and the system bars come back with a swipe
        getWindow().addFlags(WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON);
        insetsController = WindowCompat.getInsetsController(getWindow(), getWindow().getDecorView());
        insetsController.setSystemBarsBehavior(WindowInsetsControllerCompat.BEHAVIOR_SHOW_TRANSIENT_BARS_BY_SWIPE);
        setFullscreen(true);
        // Keep the game out of the display cutout, the app bar of the error page handles its own insets
        ViewCompat.setOnApplyWindowInsetsListener(findViewById(R.id.game_content), (view, windowInsets) -> {
            var insets = windowInsets.getInsets(WindowInsetsCompat.Type.displayCutout());
            view.setPadding(insets.left, insets.top, insets.right, insets.bottom);
            return windowInsets;
        });

        var webSettings = webView.getSettings();
        webSettings.setJavaScriptEnabled(true);
        webSettings.setDomStorageEnabled(true);
        webSettings.setMediaPlaybackRequiresUserGesture(false);
        webSettings.setSupportZoom(false);
        webView.setWebChromeClient(new WebChromeClient() {
            @Override
            public void onProgressChanged(WebView view, int progress) {
                progressBar.setProgress(progress);
                progressBar.setVisibility(progress < 100 ? View.VISIBLE : View.GONE);
            }
        });
        webView.setWebViewClient(new WebViewClient() {
            @Override
            public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
                // Frames inside a game keep their own navigation
                return request.isForMainFrame() && openUrl(request.getUrl());
            }

            @Override
            public void onReceivedError(WebView view, WebResourceRequest request, WebResourceError error) {
                if (request.isForMainFrame())
                    showError();
            }

            // Like an expired play link or a server error
            @Override
            public void onReceivedHttpError(
                WebView view, WebResourceRequest request, WebResourceResponse errorResponse) {
                if (request.isForMainFrame())
                    showError();
            }
        });

        // Back goes back in the game first, like from the leaderboard to the game, and closes the error page
        getOnBackPressedDispatcher().addCallback(this, new OnBackPressedCallback(true) {
            @Override
            public void handleOnBackPressed() {
                if (errorPage.getVisibility() != View.VISIBLE && webView.canGoBack())
                    webView.goBack();
                else
                    finish();
            }
        });

        errorPage.findViewById(R.id.error_retry_button).setOnClickListener(view -> play());
        findViewById(R.id.game_back_button).setOnClickListener(view -> finish());
        play();
    }

    @Override
    protected void onPause() {
        super.onPause();
        webView.onPause();
    }

    @Override
    protected void onResume() {
        super.onResume();
        webView.onResume();
    }

    @Override
    protected void onDestroy() {
        webView.destroy();
        super.onDestroy();
    }

    // A play link can only be opened once, so a retry asks for a new one
    private void play() {
        // Only a retry leaves the error page, the webview reports http errors before it starts the page
        errorPage.setVisibility(View.GONE);
        webView.setVisibility(View.VISIBLE);
        setFullscreen(true);
        progressBar.setVisibility(View.VISIBLE);
        progressBar.setProgress(0);
        api.fetch(api.request("POST", "games/" + slug + "/play", Map.of()),
            data -> Json.object(data).getString("url"), webView::loadUrl, exception -> showError());
    }

    private void showError() {
        progressBar.setVisibility(View.GONE);
        webView.setVisibility(View.INVISIBLE);
        errorPage.setVisibility(View.VISIBLE);
        setFullscreen(false);
    }

    // The game hides the system bars and gets light icons when they are swiped in, the error page uses the theme
    private void setFullscreen(boolean fullscreen) {
        var lightBars = !fullscreen
            && (getResources().getConfiguration().uiMode & Configuration.UI_MODE_NIGHT_MASK)
                != Configuration.UI_MODE_NIGHT_YES;
        insetsController.setAppearanceLightStatusBars(lightBars);
        insetsController.setAppearanceLightNavigationBars(lightBars);
        if (fullscreen)
            insetsController.hide(WindowInsetsCompat.Type.systemBars());
        else
            insetsController.show(WindowInsetsCompat.Type.systemBars());
    }

    // The games stay in the webview, the games page closes the game and other pages open in the browser
    private boolean openUrl(Uri uri) {
        var host = Uri.parse(api.getWebsiteUrl()).getHost();
        var path = uri.getPath();
        if (host != null && host.equals(uri.getHost()) && path != null) {
            if (path.equals("/games") || path.equals("/games/")) {
                finish();
                return true;
            }
            if (path.startsWith("/games/"))
                return false;
        }
        // Only web pages open outside the game, without a browser they are ignored
        var scheme = uri.getScheme();
        if ("http".equals(scheme) || "https".equals(scheme)) {
            try {
                startActivity(new Intent(Intent.ACTION_VIEW, uri));
            } catch (ActivityNotFoundException exception) {
                Log.w(getPackageName(), "No app to open " + uri, exception);
            }
        }
        return true;
    }
}
