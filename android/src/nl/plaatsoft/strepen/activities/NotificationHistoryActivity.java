/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.activities;

import android.os.Bundle;
import androidx.recyclerview.widget.RecyclerView;
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout;

import nl.plaatsoft.android.material.EdgeToEdgeUtils;
import nl.plaatsoft.strepen.Push;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.components.ListGroupDecoration;
import nl.plaatsoft.strepen.components.NotificationsAdapter;
import nl.plaatsoft.strepen.components.PagedAdapter;
import nl.plaatsoft.strepen.components.SwipeRefresh;

import org.jspecify.annotations.Nullable;

public class NotificationHistoryActivity extends BaseActivity {
    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_notification_history);
        RecyclerView list = findViewById(R.id.notification_history_list);
        EdgeToEdgeUtils.applyWindowInsets(getWindow(), list);
        list.addItemDecoration(new ListGroupDecoration(this));
        findViewById(R.id.notification_history_back_button).setOnClickListener(view -> finish());

        SwipeRefreshLayout swipeRefresh = findViewById(R.id.notification_history_swipe_refresh);
        SwipeRefresh.style(swipeRefresh);
        var emptyPage = PagedAdapter.emptyPage(
            findViewById(R.id.notification_history_empty_page), findViewById(R.id.notification_history_error_page));
        api.loadServerSettings(
            serverSettings
            -> {
                var adapter =
                    new NotificationsAdapter(this, api.getUserId(), serverSettings.currencySymbol, notification -> {
                        Push.read(this, notification.id);
                        var post = notification.post;
                        if (post != null)
                            PostActivity.start(this, post);
                    });
                adapter.attach(list, swipeRefresh, emptyPage);
                findViewById(R.id.error_retry_button).setOnClickListener(view -> adapter.refresh());
            },
            exception -> {
                emptyPage.onStateChange(true, true);
                findViewById(R.id.error_retry_button).setOnClickListener(view -> recreate());
            });
    }
}
