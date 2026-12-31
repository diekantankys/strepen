/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.components;

import android.content.res.ColorStateList;
import android.util.TypedValue;
import android.widget.Button;

import nl.plaatsoft.strepen.Api;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.models.Reactions;
import nl.plaatsoft.strepen.util.Json;

// The like and dislike buttons of a post or comment
public class ReactionButtons {
    private ReactionButtons() {}

    // The path is the API path of the post or comment, like posts/1
    public static void bind(Button likeButton, Button dislikeButton, Reactions reactions, String path) {
        likeButton.setTag(path);
        update(likeButton, dislikeButton, reactions);
        likeButton.setOnClickListener(view -> react(likeButton, dislikeButton, reactions, path + "/like"));
        dislikeButton.setOnClickListener(view -> react(likeButton, dislikeButton, reactions, path + "/dislike"));
    }

    private static void react(Button likeButton, Button dislikeButton, Reactions reactions, String path) {
        var api = Api.get(likeButton.getContext());
        var boundTag = likeButton.getTag();
        api.fetch(api.request(path).method("PUT"),
            data
            -> {
                reactions.update(Json.object(data));
                return reactions;
            },
            updated
            -> {
                // A recycled list item shows another post now
                if (boundTag.equals(likeButton.getTag()))
                    update(likeButton, dislikeButton, updated);
            },
            exception -> {});
    }

    private static void update(Button likeButton, Button dislikeButton, Reactions reactions) {
        style(likeButton, reactions.likes, reactions.userLiked, R.color.positive_color);
        style(dislikeButton, reactions.dislikes, reactions.userDisliked, R.color.negative_color);
    }

    private static void style(Button button, int count, boolean isActive, int activeColorId) {
        var context = button.getContext();
        int color;
        if (isActive) {
            color = context.getColor(activeColorId);
        } else {
            var value = new TypedValue();
            context.getTheme().resolveAttribute(android.R.attr.textColorSecondary, value, true);
            color = context.getColor(value.resourceId);
        }
        button.setText(String.valueOf(count));
        button.setTextColor(color);
        button.setCompoundDrawableTintList(ColorStateList.valueOf(color));
    }
}
