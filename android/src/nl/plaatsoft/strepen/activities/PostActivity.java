/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.activities;

import java.util.HashMap;
import java.util.List;

import android.app.AlertDialog;
import android.content.Context;
import android.content.Intent;
import android.os.Bundle;
import android.util.Log;
import android.view.LayoutInflater;
import android.view.View;
import android.widget.Button;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.TextView;
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout;

import nl.plaatsoft.android.material.EdgeToEdgeUtils;
import nl.plaatsoft.android.material.Snackbar;
import nl.plaatsoft.strepen.Formatters;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.components.Images;
import nl.plaatsoft.strepen.components.PostsAdapter;
import nl.plaatsoft.strepen.components.ReactionButtons;
import nl.plaatsoft.strepen.components.SwipeRefresh;
import nl.plaatsoft.strepen.models.Post;
import nl.plaatsoft.strepen.models.PostComment;
import nl.plaatsoft.strepen.util.Json;

import org.json.JSONException;
import org.json.JSONObject;
import org.jspecify.annotations.Nullable;

public class PostActivity extends BaseActivity {
    // Replies are allowed until this depth, like the website
    private static final int MAX_REPLY_DEPTH = 3;

    private @SuppressWarnings({"null", "NullAway.Init"}) Post post;
    private @SuppressWarnings({"null", "NullAway.Init"}) SwipeRefreshLayout swipeRefresh;
    private @SuppressWarnings({"null", "NullAway.Init"}) LinearLayout commentsContainer;
    private @SuppressWarnings({"null", "NullAway.Init"}) EditText commentInput;
    private @SuppressWarnings({"null", "NullAway.Init"}) View replyingBar;
    private @Nullable PostComment replyingTo;

    public static void start(Context context, Post post) {
        context.startActivity(new Intent(context, PostActivity.class).putExtra("post", post.json));
    }

    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        try {
            post = new Post(new JSONObject(getIntent().getStringExtra("post")));
        } catch (JSONException | NullPointerException exception) {
            Log.e(getPackageName(), "Can't parse post", exception);
            finish();
            return;
        }
        setContentView(R.layout.activity_post);
        EdgeToEdgeUtils.applyWindowInsets(getWindow());

        findViewById(R.id.post_back_button).setOnClickListener(view -> finish());
        ((TextView) findViewById(R.id.post_title_bar_label)).setText(post.title);
        new PostsAdapter.ViewHolder(findViewById(R.id.post_card)).bind(post);

        commentsContainer = findViewById(R.id.post_comments);
        swipeRefresh = findViewById(R.id.post_swipe_refresh);
        SwipeRefresh.style(swipeRefresh);
        swipeRefresh.setOnRefreshListener(this::loadComments);

        // Comment bar
        commentInput = findViewById(R.id.post_comment_input);
        replyingBar = findViewById(R.id.post_replying_bar);
        findViewById(R.id.post_replying_cancel_button).setOnClickListener(view -> setReplyingTo(null));
        findViewById(R.id.post_comment_submit_button).setOnClickListener(view -> submitComment());

        loadComments();
    }

    private void loadComments() {
        swipeRefresh.setRefreshing(true);
        api.fetch(api.request("posts/" + post.id + "/comments"),
            data
            -> PostComment.sortNewestFirst(Json.list(Json.array(data), PostComment::new)),
            comments
            -> {
                swipeRefresh.setRefreshing(false);
                findViewById(R.id.post_comments_error_label).setVisibility(View.GONE);
                findViewById(R.id.post_comments_empty_label)
                    .setVisibility(comments.isEmpty() ? View.VISIBLE : View.GONE);
                commentsContainer.setVisibility(comments.isEmpty() ? View.GONE : View.VISIBLE);
                commentsContainer.removeAllViews();
                addComments(commentsContainer, comments, 0);
            },
            exception -> {
                swipeRefresh.setRefreshing(false);
                findViewById(R.id.post_comments_error_label).setVisibility(View.VISIBLE);
            });
    }

    private void addComments(LinearLayout container, List<PostComment> comments, int depth) {
        var inflater = LayoutInflater.from(this);
        var user = api.getCachedUser();
        for (var comment : comments) {
            var view = inflater.inflate(R.layout.item_comment, container, false);
            var commentUser = comment.user;
            if (commentUser != null)
                Images.load(view.findViewById(R.id.comment_avatar_image), commentUser.avatar);
            ((TextView) view.findViewById(R.id.comment_name_label))
                .setText(commentUser != null ? commentUser.getName() : "?");
            ((TextView) view.findViewById(R.id.comment_date_label))
                .setText(Formatters.dateTime(this, comment.createdAt));
            ((TextView) view.findViewById(R.id.comment_body_label)).setText(comment.body);
            ReactionButtons.bind((Button) view.findViewById(R.id.comment_like_button),
                (Button) view.findViewById(R.id.comment_dislike_button), comment.reactions,
                "posts/" + post.id + "/comments/" + comment.id);

            var replyButton = view.findViewById(R.id.comment_reply_button);
            replyButton.setVisibility(depth < MAX_REPLY_DEPTH ? View.VISIBLE : View.GONE);
            replyButton.setOnClickListener(button -> setReplyingTo(comment));

            // Admins can delete every comment, users only their own comments without replies
            var canDelete = user != null
                && (user.isAdmin() || (commentUser != null && commentUser.id == user.id && comment.replies.isEmpty()));
            var deleteButton = view.findViewById(R.id.comment_delete_button);
            deleteButton.setVisibility(canDelete ? View.VISIBLE : View.GONE);
            deleteButton.setOnClickListener(button -> deleteComment(comment));

            addComments(view.findViewById(R.id.comment_replies), comment.replies, depth + 1);
            container.addView(view);
        }
    }

    private void setReplyingTo(@Nullable PostComment comment) {
        replyingTo = comment;
        replyingBar.setVisibility(comment != null ? View.VISIBLE : View.GONE);
        if (comment != null) {
            var commentUser = comment.user;
            ((TextView) findViewById(R.id.post_replying_label))
                .setText(getString(R.string.post_replying_to_label, commentUser != null ? commentUser.getName() : "?"));
            commentInput.requestFocus();
        }
    }

    private void submitComment() {
        var body = commentInput.getText().toString().trim();
        if (body.isEmpty())
            return;
        var fields = new HashMap<String, String>();
        fields.put("body", body);
        var parent = replyingTo;
        if (parent != null)
            fields.put("parent_id", String.valueOf(parent.id));
        api.fetch(api.request("POST", "posts/" + post.id + "/comments", fields), data -> true, success -> {
            commentInput.setText("");
            setReplyingTo(null);
            loadComments();
        }, exception -> showError());
    }

    private void deleteComment(PostComment comment) {
        new AlertDialog.Builder(this)
            .setTitle(R.string.delete_button)
            .setMessage(R.string.post_comment_delete_message)
            .setPositiveButton(R.string.delete_button,
                (dialog, which)
                    -> api.fetch(api.request("posts/" + post.id + "/comments/" + comment.id).method("DELETE"),
                        data -> true, success -> loadComments(), exception -> showError()))
            .setNegativeButton(R.string.cancel_button, null)
            .show();
    }

    private void showError() {
        Snackbar.make(commentsContainer, R.string.error_message, Snackbar.LENGTH_LONG)
            .setAnchorView(findViewById(R.id.post_comment_bar))
            .show();
    }
}
