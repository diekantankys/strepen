/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.activities;

import java.net.URLEncoder;
import java.nio.charset.StandardCharsets;
import java.util.ArrayList;
import java.util.List;

import android.app.Activity;
import android.content.Intent;
import android.os.Bundle;
import android.util.Log;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.view.inputmethod.EditorInfo;
import android.widget.EditText;
import android.widget.ImageView;
import androidx.recyclerview.widget.GridLayoutManager;
import androidx.recyclerview.widget.RecyclerView;

import nl.plaatsoft.android.fetch.FetchDataTask;
import nl.plaatsoft.android.fetch.FetchImageTask;
import nl.plaatsoft.android.material.EdgeToEdgeUtils;
import nl.plaatsoft.strepen.Config;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.components.Images;
import nl.plaatsoft.strepen.util.Json;

import org.json.JSONException;
import org.jspecify.annotations.Nullable;

// Search a thanks gif on GIPHY, returns the url of the chosen gif
public class GiphyActivity extends BaseActivity {
    private static record Gif(String previewUrl, String url) {}

    private static class GifsAdapter extends RecyclerView.Adapter<GifsAdapter.ViewHolder> {
        private static class ViewHolder extends RecyclerView.ViewHolder {
            private ViewHolder(View itemView) {
                super(itemView);
            }
        }

        private final List<Gif> gifs;
        private final Activity activity;

        private GifsAdapter(Activity activity, List<Gif> gifs) {
            this.activity = activity;
            this.gifs = gifs;
        }

        @Override
        public int getItemCount() {
            return gifs.size();
        }

        @Override
        public ViewHolder onCreateViewHolder(ViewGroup parent, int viewType) {
            return new ViewHolder(LayoutInflater.from(parent.getContext()).inflate(R.layout.item_giphy, parent, false));
        }

        @Override
        public void onBindViewHolder(ViewHolder holder, int position) {
            var gif = gifs.get(position);
            var image = (ImageView) holder.itemView;
            FetchImageTask.cancel(image);
            Images.load(image, gif.previewUrl());
            image.setOnClickListener(view -> {
                activity.setResult(Activity.RESULT_OK, new Intent().putExtra("url", gif.url()));
                activity.finish();
            });
        }
    }

    private static final int COLUMNS = 2;

    private @SuppressWarnings({"null", "NullAway.Init"}) RecyclerView list;
    private @Nullable FetchDataTask task;

    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_giphy);
        list = findViewById(R.id.giphy_list);
        list.setLayoutManager(new GridLayoutManager(this, COLUMNS));
        EdgeToEdgeUtils.applyWindowInsets(getWindow(), list);
        findViewById(R.id.giphy_back_button).setOnClickListener(view -> finish());

        EditText searchInput = findViewById(R.id.giphy_search_input);
        searchInput.setOnEditorActionListener((view, actionId, event) -> {
            if (actionId != EditorInfo.IME_ACTION_SEARCH)
                return false;
            search(searchInput.getText().toString().trim());
            return true;
        });
        search("");
    }

    // Without a query the trending gifs are shown
    private void search(String query) {
        if (task != null)
            task.cancel();
        var url = query.isEmpty() ? "https://api.giphy.com/v1/gifs/trending?limit=50&api_key=" + Config.GIPHY_API_KEY
                                  : "https://api.giphy.com/v1/gifs/search?limit=50&api_key=" + Config.GIPHY_API_KEY
                + "&q=" + URLEncoder.encode(query, StandardCharsets.UTF_8);
        // Not with the API, because an error of GIPHY isn't an expired login
        var emptyPage = findViewById(R.id.giphy_empty_page);
        task = FetchDataTask.with(this)
                   .load(url)
                   .then(
                       data
                       -> {
                           var gifs = new ArrayList<Gif>();
                           try {
                               var items = Json.object(data).getJSONArray("data");
                               for (var i = 0; i < items.length(); i++) {
                                   var images = items.getJSONObject(i).getJSONObject("images");
                                   gifs.add(new Gif(images.getJSONObject("fixed_width_still").getString("url"),
                                       images.getJSONObject("downsized").getString("url")));
                               }
                           } catch (JSONException exception) {
                               Log.e(getPackageName(), "Can't parse GIPHY response", exception);
                           }
                           emptyPage.setVisibility(gifs.isEmpty() ? View.VISIBLE : View.GONE);
                           list.setAdapter(new GifsAdapter(this, gifs));
                       },
                       exception -> emptyPage.setVisibility(View.VISIBLE))
                   .fetch();
    }
}
