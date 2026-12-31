/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.components;

import java.util.Map;
import java.util.function.Consumer;

import android.view.View;
import android.widget.TextView;

import nl.plaatsoft.android.fetch.FetchDataTask;
import nl.plaatsoft.android.fetch.FetchException;
import nl.plaatsoft.android.material.Snackbar;
import nl.plaatsoft.strepen.Api;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.models.User;
import nl.plaatsoft.strepen.util.Json;

// Saves fields of the logged in user and shows the validation errors under the fields
public class UserEdit {
    private UserEdit() {}

    public static String path(Api api) {
        return "users/" + api.getUserId() + "/edit";
    }

    public static void submit(
        View button, FetchDataTask task, Map<String, TextView> errorLabels, Consumer<User> onSaved) {
        var api = Api.get(button.getContext());
        button.setEnabled(false);
        for (var errorLabel : errorLabels.values())
            errorLabel.setVisibility(View.GONE);
        api.fetch(task, api::parseEditedUser,
            user
            -> {
                button.setEnabled(true);
                onSaved.accept(user);
            },
            exception -> {
                button.setEnabled(true);
                if (exception instanceof FetchException fetchException && fetchException.getStatus() == 400) {
                    var errors = Json.errors(fetchException.getBody());
                    var isShown = false;
                    for (var errorLabel : errorLabels.entrySet()) {
                        var error = errors.optString(errorLabel.getKey());
                        if (error.isEmpty())
                            continue;
                        errorLabel.getValue().setText(error);
                        errorLabel.getValue().setVisibility(View.VISIBLE);
                        isShown = true;
                    }
                    if (isShown)
                        return;
                }
                Snackbar.make(button, R.string.error_message, Snackbar.LENGTH_LONG).show();
            });
    }
}
