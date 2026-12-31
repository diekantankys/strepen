/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.components;

import java.util.ArrayList;
import java.util.List;
import java.util.function.IntFunction;

import android.content.Context;
import android.view.View;
import androidx.recyclerview.widget.LinearLayoutManager;
import androidx.recyclerview.widget.RecyclerView;
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout;

import nl.plaatsoft.android.fetch.FetchDataTask;
import nl.plaatsoft.strepen.Api;
import nl.plaatsoft.strepen.util.Json;

import org.jspecify.annotations.Nullable;

// A list of a paginated API resource that loads the next page when it is scrolled to the end
public abstract class PagedAdapter<T, VH extends RecyclerView.ViewHolder> extends RecyclerView.Adapter<VH> {
    public static interface OnStateChangeListener {
        void onStateChange(boolean isEmpty, boolean isError);
    }

    private static final int LOAD_MORE_THRESHOLD = 5;

    private record Page<T>(List<T> items, boolean isLast) {}

    protected final Context context;
    protected final List<T> items = new ArrayList<>();
    private final IntFunction<String> pathForPage;
    private final Json.Parser<T> parser;
    private @Nullable RecyclerView list;
    private @Nullable SwipeRefreshLayout swipeRefresh;
    private @Nullable OnStateChangeListener onStateChangeListener;
    private @Nullable FetchDataTask task;
    private int page = 1;
    private boolean isDone = false;

    protected PagedAdapter(Context context, IntFunction<String> pathForPage, Json.Parser<T> parser) {
        this.context = context;
        this.pathForPage = pathForPage;
        this.parser = parser;
    }

    private final RecyclerView.OnScrollListener scrollListener = new RecyclerView.OnScrollListener() {
        @Override
        public void onScrolled(RecyclerView recyclerView, int dx, int dy) {
            if (recyclerView.getLayoutManager() instanceof LinearLayoutManager layoutManager
                && layoutManager.findLastVisibleItemPosition() >= items.size() - LOAD_MORE_THRESHOLD)
                loadNextPage();
        }
    };

    public void attach(RecyclerView list, SwipeRefreshLayout swipeRefresh, OnStateChangeListener listener) {
        this.list = list;
        this.swipeRefresh = swipeRefresh;
        onStateChangeListener = listener;
        list.setAdapter(this);
        list.addOnScrollListener(scrollListener);
        swipeRefresh.setOnRefreshListener(this::refresh);
        refresh();
    }

    // Stop loading and listening, before another adapter is attached to the same list
    public void detach() {
        if (task != null)
            task.cancel();
        task = null;
        if (list != null)
            list.removeOnScrollListener(scrollListener);
        list = null;
        swipeRefresh = null;
        onStateChangeListener = null;
    }

    public void refresh() {
        if (task != null)
            task.cancel();
        task = null;
        page = 1;
        isDone = false;
        if (swipeRefresh != null)
            swipeRefresh.setRefreshing(true);
        loadNextPage();
    }

    @Override
    public int getItemCount() {
        return items.size();
    }

    private void loadNextPage() {
        if (isDone || (task != null && task.isPending()))
            return;
        var loadingPage = page;
        var api = Api.get(context);
        task = api.fetch(api.request(pathForPage.apply(loadingPage)),
            data
            -> {
                var json = Json.object(data);
                var links = json.optJSONObject("links");
                return new Page<>(Json.list(json, parser), links == null || links.isNull("next"));
            },
            result
            -> {
                if (loadingPage == 1) {
                    items.clear();
                    notifyDataSetChanged();
                }
                var start = items.size();
                items.addAll(result.items());
                notifyItemRangeInserted(start, result.items().size());
                isDone = result.isLast();
                page++;
                onLoaded(false);
            },
            exception -> onLoaded(true));
    }

    private void onLoaded(boolean isError) {
        if (swipeRefresh != null)
            swipeRefresh.setRefreshing(false);
        if (onStateChangeListener != null)
            onStateChangeListener.onStateChange(items.isEmpty(), isError);
    }

    // Show the empty page with the right texts when the list is empty
    public static OnStateChangeListener emptyPage(View emptyPage, View errorPage) {
        return (isEmpty, isError) -> {
            emptyPage.setVisibility(isEmpty && !isError ? View.VISIBLE : View.GONE);
            errorPage.setVisibility(isEmpty && isError ? View.VISIBLE : View.GONE);
        };
    }
}
