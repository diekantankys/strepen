/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.activities;

import java.util.List;

import android.content.Intent;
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

import nl.plaatsoft.android.material.BottomNavigationView;
import nl.plaatsoft.android.material.EdgeToEdgeUtils;
import nl.plaatsoft.strepen.util.Json;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.components.NotificationsAdapter;
import nl.plaatsoft.strepen.models.Notification;

import org.jspecify.annotations.Nullable;

public class MainActivity extends BaseActivity {
    private static final int TAB_POSTS = 0;
    private static final int TAB_STRIPE = 1;
    private static final int TAB_HISTORY = 2;
    private static final int TAB_PROFILE = 3;
    private static final int[] TAB_TITLES = {
        R.string.main_posts_title, R.string.main_stripe_title, R.string.main_history_title, R.string.main_profile_title};
    private static final int[] TAB_BUTTONS = {
        R.id.main_posts_button, R.id.main_stripe_button, R.id.main_history_button, R.id.main_profile_button};
    private static final int UNREAD_NOTIFICATIONS_LIMIT = 5;
    private static final int ALL_NOTIFICATIONS_ITEM = -1;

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
    private @SuppressWarnings({"null", "NullAway.Init"}) ImageButton notificationsButton;
    private @SuppressWarnings({"null", "NullAway.Init"}) PostsTab postsTab;
    private @SuppressWarnings({"null", "NullAway.Init"}) HistoryTab historyTab;
    private @SuppressWarnings({"null", "NullAway.Init"}) ProfileTab profileTab;
    private List<Notification> unreadNotifications = List.of();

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
        notificationsButton = findViewById(R.id.main_notifications_button);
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
        profileTab = new ProfileTab(viewFlipper.getChildAt(TAB_PROFILE), this::logout);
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

        // Notifications
        notificationsButton.setOnClickListener(view -> showNotificationsMenu());
    }

    @Override
    protected void onResume() {
        super.onResume();
        if (!api.isLoggedIn())
            return;
        loadUnreadNotifications();
        // The settings page can change the user, like the avatar or name
        profileTab.refresh(false);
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
        backCallback.setEnabled(searchInput.getVisibility() == View.VISIBLE || viewFlipper.getDisplayedChild() != TAB_STRIPE);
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

    private void loadUnreadNotifications() {
        api.fetch(api.request("users/" + api.getUserId() + "/notifications/unread?limit=" + UNREAD_NOTIFICATIONS_LIMIT),
            data -> Json.list(Json.object(data), Notification::new), notifications -> {
                unreadNotifications = notifications;
                notificationsButton.setImageResource(notifications.isEmpty() ? R.drawable.ic_bell : R.drawable.ic_bell_ring);
            }, exception -> {});
    }

    private void showNotificationsMenu() {
        api.loadServerSettings(serverSettings -> {
            if (isFinishing())
                return;
            var popupMenu = new PopupMenu(this, notificationsButton, Gravity.TOP | Gravity.RIGHT);
            var menu = popupMenu.getMenu();
            if (unreadNotifications.isEmpty())
                menu.add(R.string.main_notifications_empty).setEnabled(false);
            for (var i = 0; i < unreadNotifications.size(); i++)
                menu.add(0, i, 0, NotificationsAdapter.textOf(this, unreadNotifications.get(i), serverSettings.currencySymbol));
            menu.add(0, ALL_NOTIFICATIONS_ITEM, 0, R.string.main_notifications_all);
            popupMenu.setOnMenuItemClickListener(item -> {
                if (item.getItemId() == ALL_NOTIFICATIONS_ITEM) {
                    startActivity(new Intent(this, NotificationsActivity.class));
                } else {
                    openNotification(unreadNotifications.get(item.getItemId()));
                }
                return true;
            });
            popupMenu.show();
        }, exception -> {});
    }

    private void openNotification(Notification notification) {
        api.request("notifications/" + notification.id + "/read").then(data -> loadUnreadNotifications(), exception -> {}).fetch();
        var post = notification.post;
        if (post != null) {
            PostActivity.start(this, post);
        } else {
            showTab(TAB_PROFILE);
        }
    }
}
