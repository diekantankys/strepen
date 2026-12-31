/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.activities;

import android.Manifest;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.os.Build;
import android.os.Bundle;
import android.view.Gravity;
import android.view.KeyEvent;
import android.view.View;
import android.view.inputmethod.EditorInfo;
import android.view.inputmethod.InputMethodManager;
import android.widget.EditText;
import android.widget.ImageButton;
import android.widget.PopupMenu;
import android.widget.TextView;
import android.widget.ViewFlipper;
import androidx.activity.OnBackPressedCallback;

import nl.plaatsoft.android.alerts.UpdateAlert;
import nl.plaatsoft.android.material.BottomNavigationView;
import nl.plaatsoft.android.material.EdgeToEdgeUtils;
import nl.plaatsoft.strepen.Push;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.models.Post;
import nl.plaatsoft.strepen.util.Json;

import org.jspecify.annotations.Nullable;

public class MainActivity extends BaseActivity {
    private static final int TAB_POSTS = 0;
    private static final int TAB_STRIPE = 1;
    private static final int TAB_HISTORY = 2;
    private static final int TAB_GAMES = 3;
    private static final int TAB_PROFILE = 4;
    private static final int[] TAB_TITLES = {R.string.main_posts_title, R.string.main_stripe_title,
        R.string.main_history_title, R.string.main_games_title, R.string.main_profile_title};
    private static final int[] TAB_BUTTONS = {R.id.main_posts_button, R.id.main_stripe_button, R.id.main_history_button,
        R.id.main_games_button, R.id.main_profile_button};

    private final OnBackPressedCallback backCallback = new OnBackPressedCallback(true) {
        @Override
        public void handleOnBackPressed() {
            if (searchInput.getVisibility() == View.VISIBLE)
                closeSearch();
            else
                showTab(TAB_STRIPE);
        }
    };
    private @SuppressWarnings({"null", "NullAway.Init"}) ViewFlipper viewFlipper;
    private @SuppressWarnings({"null", "NullAway.Init"}) BottomNavigationView bottomNavigation;
    private @SuppressWarnings({"null", "NullAway.Init"}) TextView titleLabel;
    private @SuppressWarnings({"null", "NullAway.Init"}) EditText searchInput;
    private @SuppressWarnings({"null", "NullAway.Init"}) ImageButton searchButton;
    private @SuppressWarnings({"null", "NullAway.Init"}) PostsTab postsTab;
    private @SuppressWarnings({"null", "NullAway.Init"}) HistoryTab historyTab;
    private @SuppressWarnings({"null", "NullAway.Init"}) ProfileTab profileTab;

    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        if (!api.isLoggedIn()) {
            startActivity(new Intent(this, LoginActivity.class));
            finish();
            return;
        }
        setContentView(R.layout.activity_main);

        titleLabel = findViewById(R.id.main_title_label);
        searchInput = findViewById(R.id.main_search_input);
        searchButton = findViewById(R.id.main_search_button);
        viewFlipper = findViewById(R.id.main_view_flipper);
        bottomNavigation = findViewById(R.id.main_bottom_navigation);
        EdgeToEdgeUtils.applyWindowInsets(getWindow(), bottomNavigation);

        // Tabs
        postsTab = new PostsTab(viewFlipper.getChildAt(TAB_POSTS));
        new StripeTab(viewFlipper.getChildAt(TAB_STRIPE), () -> {
            historyTab.refresh();
            profileTab.refresh(false);
        });
        historyTab = new HistoryTab(viewFlipper.getChildAt(TAB_HISTORY));
        new GamesTab(viewFlipper.getChildAt(TAB_GAMES));
        profileTab = new ProfileTab(viewFlipper.getChildAt(TAB_PROFILE));
        bottomNavigation.setOnItemSelectedListener(item -> {
            for (var i = 0; i < TAB_BUTTONS.length; i++) {
                if (TAB_BUTTONS[i] == item.getItemId())
                    showTab(i);
            }
        });
        showTab(savedInstanceState != null ? savedInstanceState.getInt("tab", TAB_STRIPE) : TAB_STRIPE);

        // Search posts
        searchButton.setOnClickListener(view -> openSearch());
        searchInput.setOnEditorActionListener((view, actionId, event) -> {
            if (actionId != EditorInfo.IME_ACTION_SEARCH
                && (event == null || event.getKeyCode() != KeyEvent.KEYCODE_ENTER))
                return false;
            postsTab.search(searchInput.getText().toString().trim());
            getSystemService(InputMethodManager.class).hideSoftInputFromWindow(searchInput.getWindowToken(), 0);
            return true;
        });
        // Back closes the search and then goes to the stripe tab, only then the system handles it
        getOnBackPressedDispatcher().addCallback(this, backCallback);
        updateBackCallback();

        // Options menu
        findViewById(R.id.main_options_menu_button).setOnClickListener(view -> {
            var optionsMenu = new PopupMenu(this, view, Gravity.TOP | Gravity.RIGHT);
            optionsMenu.getMenuInflater().inflate(R.menu.options, optionsMenu.getMenu());
            optionsMenu.setOnMenuItemClickListener(item -> {
                if (item.getItemId() == R.id.menu_options_settings)
                    startActivity(new Intent(this, SettingsActivity.class));
                return true;
            });
            optionsMenu.show();
        });

        // Push notifications
        if (savedInstanceState == null) {
            if (Push.isEnabled() && Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU
                && checkSelfPermission(Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED)
                requestPermissions(new String[] {Manifest.permission.POST_NOTIFICATIONS}, 0);
            openPushNotification(getIntent());
            UpdateAlert.checkAndShow(this, bottomNavigation,
                "https://raw.githubusercontent.com/diekantankys/strepen/refs/heads/master/android/bob.toml",
                "https://github.com/diekantankys/strepen/releases/tag/android-v%s");
        }
    }

    @Override
    protected void onNewIntent(Intent intent) {
        super.onNewIntent(intent);
        if (api.isLoggedIn())
            openPushNotification(intent);
    }

    @Override
    protected void onResume() {
        super.onResume();
        if (!api.isLoggedIn())
            return;
        // The settings page can change the user, like the avatar or name
        profileTab.refresh(false);
        // Sending the push token on every resume fixes a failed send or a token that the server removed
        Push.register(this);
    }

    @Override
    protected void onSaveInstanceState(Bundle outState) {
        super.onSaveInstanceState(outState);
        outState.putInt("tab", viewFlipper.getDisplayedChild());
    }

    private void showTab(int tab) {
        if (tab != TAB_POSTS)
            closeSearch();
        viewFlipper.setDisplayedChild(tab);
        bottomNavigation.setSelectedItemId(TAB_BUTTONS[tab]);
        titleLabel.setText(TAB_TITLES[tab]);
        searchButton.setVisibility(tab == TAB_POSTS ? View.VISIBLE : View.GONE);
        updateBackCallback();
    }

    private void updateBackCallback() {
        backCallback.setEnabled(
            searchInput.getVisibility() == View.VISIBLE || viewFlipper.getDisplayedChild() != TAB_STRIPE);
    }

    private void openSearch() {
        titleLabel.setVisibility(View.GONE);
        searchButton.setVisibility(View.GONE);
        searchInput.setVisibility(View.VISIBLE);
        searchInput.requestFocus();
        getSystemService(InputMethodManager.class).showSoftInput(searchInput, 0);
        updateBackCallback();
    }

    private void closeSearch() {
        if (searchInput.getVisibility() != View.VISIBLE)
            return;
        searchInput.setText("");
        searchInput.setVisibility(View.GONE);
        titleLabel.setVisibility(View.VISIBLE);
        searchButton.setVisibility(View.VISIBLE);
        getSystemService(InputMethodManager.class).hideSoftInputFromWindow(searchInput.getWindowToken(), 0);
        postsTab.search("");
        updateBackCallback();
    }

    // A tapped push notification has the notification id and post id in its extras
    private void openPushNotification(Intent intent) {
        var notificationId = intent.getStringExtra("notification_id");
        if (notificationId == null)
            return;
        Push.read(this, notificationId);
        var postId = intent.getStringExtra("post_id");
        if (postId != null) {
            api.fetch(api.request("posts/" + postId),
                data -> new Post(Json.object(data)), post -> PostActivity.start(this, post), exception -> {});
        } else {
            showTab(TAB_PROFILE);
        }
    }
}
