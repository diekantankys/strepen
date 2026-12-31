/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.activities;

import android.view.View;
import androidx.recyclerview.widget.RecyclerView;
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout;

import nl.plaatsoft.strepen.Api;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.components.PagedAdapter;
import nl.plaatsoft.strepen.components.SwipeRefresh;
import nl.plaatsoft.strepen.components.TransactionsAdapter;

import org.jspecify.annotations.Nullable;

public class HistoryTab {
    private final View root;
    private final SwipeRefreshLayout swipeRefresh;
    private final View errorPage;
    private @Nullable TransactionsAdapter adapter;

    public HistoryTab(View root) {
        this.root = root;
        swipeRefresh = root.findViewById(R.id.history_swipe_refresh);
        errorPage = root.findViewById(R.id.history_error_page);
        SwipeRefresh.style(swipeRefresh);
        errorPage.findViewById(R.id.error_retry_button).setOnClickListener(view -> refresh());
        refresh();
    }

    // The currency of the server settings is needed before the transactions can be shown
    public void refresh() {
        if (adapter != null) {
            adapter.refresh();
            return;
        }
        var context = root.getContext();
        var api = Api.get(context);
        swipeRefresh.setRefreshing(true);
        api.loadServerSettings(
            serverSettings
            -> {
                errorPage.setVisibility(View.GONE);
                var newAdapter = new TransactionsAdapter(context, api.getUserId(), serverSettings.currencySymbol);
                adapter = newAdapter;
                newAdapter.attach((RecyclerView) root.findViewById(R.id.history_list), swipeRefresh,
                    PagedAdapter.emptyPage(root.findViewById(R.id.history_empty_page), errorPage));
            },
            exception -> {
                swipeRefresh.setRefreshing(false);
                errorPage.setVisibility(View.VISIBLE);
            });
    }
}
