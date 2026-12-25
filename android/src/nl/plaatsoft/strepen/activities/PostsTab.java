/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.activities;

import android.content.Intent;
import android.view.View;
import androidx.recyclerview.widget.RecyclerView;
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout;

import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.components.PagedAdapter;
import nl.plaatsoft.strepen.components.PostsAdapter;
import nl.plaatsoft.strepen.components.SwipeRefresh;

import org.jspecify.annotations.Nullable;

public class PostsTab {
    private final View root;
    private final RecyclerView list;
    private final SwipeRefreshLayout swipeRefresh;
    private String query = "";
    private @Nullable PostsAdapter adapter;

    public PostsTab(View root) {
        this.root = root;
        list = root.findViewById(R.id.posts_list);
        swipeRefresh = root.findViewById(R.id.posts_swipe_refresh);
        SwipeRefresh.style(swipeRefresh);
        root.findViewById(R.id.error_retry_button).setOnClickListener(view -> load());
        load();
    }

    public void search(String query) {
        if (this.query.equals(query))
            return;
        this.query = query;
        load();
    }

    private void load() {
        var context = root.getContext();
        if (adapter != null)
            adapter.detach();
        adapter = new PostsAdapter(context, query, post -> PostActivity.start(context, post));
        adapter.attach(list, swipeRefresh,
                PagedAdapter.emptyPage(root.findViewById(R.id.posts_empty_page), root.findViewById(R.id.posts_error_page)));
    }
}
