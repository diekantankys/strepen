/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.components;

import java.util.List;
import java.util.function.Consumer;

import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.ImageView;
import android.widget.TextView;
import androidx.recyclerview.widget.RecyclerView;

import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.models.Game;

public class GamesAdapter extends RecyclerView.Adapter<GamesAdapter.ViewHolder> {
    public static class ViewHolder extends RecyclerView.ViewHolder {
        private final ImageView image;
        private final TextView gambling;
        private final TextView name;
        private final TextView description;

        public ViewHolder(View itemView) {
            super(itemView);
            image = itemView.findViewById(R.id.game_image);
            gambling = itemView.findViewById(R.id.game_gambling_label);
            name = itemView.findViewById(R.id.game_name_label);
            description = itemView.findViewById(R.id.game_description_label);
        }
    }

    private final List<Game> games;
    private final Consumer<Game> onClick;

    public GamesAdapter(List<Game> games, Consumer<Game> onClick) {
        this.games = games;
        this.onClick = onClick;
    }

    @Override
    public int getItemCount() {
        return games.size();
    }

    @Override
    public ViewHolder onCreateViewHolder(ViewGroup parent, int viewType) {
        return new ViewHolder(LayoutInflater.from(parent.getContext()).inflate(R.layout.item_game, parent, false));
    }

    @Override
    public void onBindViewHolder(ViewHolder holder, int position) {
        var game = games.get(position);
        Images.load(holder.image, game.image);
        holder.gambling.setVisibility(game.gambling ? View.VISIBLE : View.GONE);
        holder.name.setText(game.name);
        holder.description.setText(game.description);
        holder.itemView.setOnClickListener(view -> onClick.accept(game));
    }
}
