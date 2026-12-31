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
import nl.plaatsoft.strepen.components.GamesAdapter;
import nl.plaatsoft.strepen.components.SwipeRefresh;
import nl.plaatsoft.strepen.models.Game;
import nl.plaatsoft.strepen.util.Json;

public class GamesTab {
    private final View root;
    private final RecyclerView list;
    private final SwipeRefreshLayout swipeRefresh;
    private final View errorPage;

    public GamesTab(View root) {
        this.root = root;
        list = root.findViewById(R.id.games_list);
        swipeRefresh = root.findViewById(R.id.games_swipe_refresh);
        errorPage = root.findViewById(R.id.games_error_page);
        SwipeRefresh.style(swipeRefresh);
        swipeRefresh.setOnRefreshListener(this::refresh);
        errorPage.findViewById(R.id.error_retry_button).setOnClickListener(view -> refresh());
        refresh();
    }

    public void refresh() {
        var context = root.getContext();
        var api = Api.get(context);
        swipeRefresh.setRefreshing(true);
        api.fetch(api.request("games"),
            data
            -> Json.list(Json.object(data), Game::new),
            games
            -> {
                swipeRefresh.setRefreshing(false);
                errorPage.setVisibility(View.GONE);
                list.setAdapter(new GamesAdapter(games, game -> GameActivity.start(context, game)));
            },
            exception -> {
                swipeRefresh.setRefreshing(false);
                list.setAdapter(null);
                errorPage.setVisibility(View.VISIBLE);
            });
    }
}
