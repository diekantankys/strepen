/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.activities;

import android.content.Context;
import android.content.Intent;
import android.view.View;
import android.widget.TextView;
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout;

import nl.plaatsoft.strepen.Api;
import nl.plaatsoft.strepen.Formatters;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.components.Images;
import nl.plaatsoft.strepen.components.SwipeRefresh;

public class ProfileTab {
    private final View root;
    private final Context context;
    private final Api api;
    private final SwipeRefreshLayout swipeRefresh;
    private final View errorPage;

    public ProfileTab(View root) {
        this.root = root;
        context = root.getContext();
        api = Api.get(context);
        swipeRefresh = root.findViewById(R.id.profile_swipe_refresh);
        errorPage = root.findViewById(R.id.profile_error_page);
        SwipeRefresh.style(swipeRefresh);
        swipeRefresh.setOnRefreshListener(() -> refresh(true));
        errorPage.findViewById(R.id.error_retry_button).setOnClickListener(view -> refresh(true));

        openOnClick(R.id.profile_notification_history_button, NotificationHistoryActivity.class);
        openOnClick(R.id.profile_balance_button, BalanceActivity.class);
        openOnClick(R.id.profile_leaderboards_button, LeaderboardsActivity.class);
        refresh(false);
    }

    private void openOnClick(int buttonId, Class<?> activityClass) {
        root.findViewById(buttonId).setOnClickListener(
            view -> context.startActivity(new Intent(context, activityClass)));
    }

    public void refresh(boolean force) {
        swipeRefresh.setRefreshing(true);
        api.loadServerSettings(serverSettings -> api.loadUser(force, user -> {
            swipeRefresh.setRefreshing(false);
            errorPage.setVisibility(View.GONE);
            swipeRefresh.setVisibility(View.VISIBLE);
            Images.load(root.findViewById(R.id.profile_avatar_image), user.avatar);
            ((TextView) root.findViewById(R.id.profile_name_label)).setText(user.getName());
            TextView balanceLabel = root.findViewById(R.id.profile_balance_label);
            balanceLabel.setText(Formatters.money(serverSettings.currencySymbol, user.balance));
            balanceLabel.setTextColor(context.getColor(R.color.secondary_text_color));
            Formatters.balanceColor(balanceLabel, user.balance);
            root.findViewById(R.id.profile_leaderboards_button)
                .setVisibility(serverSettings.leaderboardsEnabled || user.isManager() ? View.VISIBLE : View.GONE);
        }, this::onError), this::onError);
    }

    private void onError(Exception exception) {
        swipeRefresh.setRefreshing(false);
        swipeRefresh.setVisibility(View.GONE);
        errorPage.setVisibility(View.VISIBLE);
    }
}
