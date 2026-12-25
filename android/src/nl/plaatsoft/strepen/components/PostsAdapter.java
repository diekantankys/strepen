/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.components;

import java.net.URLEncoder;
import java.nio.charset.StandardCharsets;
import java.util.function.Consumer;

import android.content.Context;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.Button;
import android.widget.ImageView;
import android.widget.TextView;
import androidx.recyclerview.widget.RecyclerView;

import nl.plaatsoft.android.fetch.FetchImageTask;
import nl.plaatsoft.strepen.Formatters;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.models.Post;

public class PostsAdapter extends PagedAdapter<Post, PostsAdapter.ViewHolder> {
    public static class ViewHolder extends RecyclerView.ViewHolder {
        private final ImageView image;
        private final TextView title;
        private final TextView writtenBy;
        private final TextView body;
        private final Button likeButton;
        private final Button dislikeButton;

        public ViewHolder(View itemView) {
            super(itemView);
            image = itemView.findViewById(R.id.post_image);
            title = itemView.findViewById(R.id.post_title_label);
            writtenBy = itemView.findViewById(R.id.post_written_by_label);
            body = itemView.findViewById(R.id.post_body_label);
            likeButton = itemView.findViewById(R.id.post_like_button);
            dislikeButton = itemView.findViewById(R.id.post_dislike_button);
        }

        // Shared with the post activity, which shows the post above the comments
        public void bind(Post post) {
            var context = itemView.getContext();
            FetchImageTask.cancel(image);
            var imageUrl = post.image;
            if (imageUrl != null) {
                image.setVisibility(View.VISIBLE);
                Images.load(image, imageUrl);
            } else {
                image.setVisibility(View.GONE);
            }
            title.setText(post.title);
            writtenBy.setText(context.getString(R.string.posts_written_by,
                post.user != null ? post.user.getName() : "?", Formatters.dateTime(context, post.createdAt)));
            HtmlText.set(body, post.body);
            ReactionButtons.bind(likeButton, dislikeButton, post.reactions, "posts/" + post.id);
        }
    }

    private final Consumer<Post> onClick;

    public PostsAdapter(Context context, String query, Consumer<Post> onClick) {
        super(context,
            page -> "posts?page=" + page + "&query=" + URLEncoder.encode(query, StandardCharsets.UTF_8), Post::new);
        this.onClick = onClick;
    }

    @Override
    public ViewHolder onCreateViewHolder(ViewGroup parent, int viewType) {
        return new ViewHolder(LayoutInflater.from(context).inflate(R.layout.item_post, parent, false));
    }

    @Override
    public void onBindViewHolder(ViewHolder holder, int position) {
        var post = items.get(position);
        holder.bind(post);
        holder.itemView.setOnClickListener(view -> onClick.accept(post));
    }
}
