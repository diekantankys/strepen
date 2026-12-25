/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.activities;

import java.util.Map;

import android.app.AlertDialog;
import android.content.Intent;
import android.net.Uri;
import android.os.Bundle;
import android.view.LayoutInflater;
import android.view.View;
import android.view.inputmethod.EditorInfo;
import android.widget.EditText;
import android.widget.TextView;

import nl.plaatsoft.android.fetch.FetchException;
import nl.plaatsoft.android.material.EdgeToEdgeUtils;
import nl.plaatsoft.android.material.Snackbar;
import nl.plaatsoft.strepen.Config;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.models.Server;
import nl.plaatsoft.strepen.models.User;
import nl.plaatsoft.strepen.util.Json;

import org.jspecify.annotations.Nullable;

public class LoginActivity extends BaseActivity {
    private @SuppressWarnings({"null", "NullAway.Init"}) EditText emailInput;
    private @SuppressWarnings({"null", "NullAway.Init"}) EditText passwordInput;
    private @SuppressWarnings({"null", "NullAway.Init"}) TextView errorLabel;
    private @SuppressWarnings({"null", "NullAway.Init"}) View submitButton;

    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_login);
        EdgeToEdgeUtils.applyWindowInsets(getWindow(), findViewById(R.id.login_scroll));

        findViewById(R.id.login_server_button).setOnClickListener(view -> chooseServer());
        updateServer();

        emailInput = findViewById(R.id.login_email_input);
        passwordInput = findViewById(R.id.login_password_input);
        errorLabel = findViewById(R.id.login_error_label);
        submitButton = findViewById(R.id.login_submit_button);
        submitButton.setOnClickListener(view -> login());
        passwordInput.setOnEditorActionListener((view, actionId, event) -> {
            if (actionId != EditorInfo.IME_ACTION_DONE)
                return false;
            login();
            return true;
        });
        findViewById(R.id.login_forgot_password_button).setOnClickListener(view -> {
            if (api.getServer() != null)
                startActivity(new Intent(Intent.ACTION_VIEW, Uri.parse(api.getWebsiteUrl() + "/auth/forgot-password")));
        });
    }

    private void updateServer() {
        var server = api.getServer();
        ((TextView)findViewById(R.id.login_server_label))
            .setText(server != null ? server.name() : getString(R.string.login_server_none));
        ((TextView)findViewById(R.id.login_tagline_label))
            .setText(getString(R.string.login_tagline_label, server != null ? server.host() : "Strepen"));
    }

    // Choose one of the configured servers or fill in another one
    private void chooseServer() {
        var servers = Server.parseList(Config.STREPEN_SERVERS);
        var names = new String[servers.size() + 1];
        var current = api.getServer();
        var selected = servers.size();
        for (var i = 0; i < servers.size(); i++) {
            names[i] = servers.get(i).name() + " (" + servers.get(i).host() + ")";
            if (servers.get(i).equals(current))
                selected = i;
        }
        names[servers.size()] = getString(R.string.login_server_other);
        var isCustom = selected == servers.size();
        var alertDialog = new AlertDialog.Builder(this)
                              .setTitle(R.string.login_server_button)
                              .setSingleChoiceItems(names, selected,
                                  (dialog, which) -> {
                                      dialog.dismiss();
                                      if (which < servers.size()) {
                                          api.setServer(servers.get(which));
                                          updateServer();
                                      } else {
                                          // Only a server that was filled in before is shown again
                                          enterServer(isCustom ? current : null);
                                      }
                                  })
                              .show();
        var density = getResources().getDisplayMetrics().density;
        alertDialog.getListView().setPadding(0, 0, 0, (int)(16 * density));
    }

    private void enterServer(@Nullable Server current) {
        var builder = new AlertDialog.Builder(this);
        var view = LayoutInflater.from(builder.getContext()).inflate(R.layout.dialog_server, null);
        EditText urlInput = view.findViewById(R.id.server_url_input);
        EditText apiKeyInput = view.findViewById(R.id.server_api_key_input);
        if (current != null) {
            urlInput.setText(current.url());
            apiKeyInput.setText(current.apiKey());
        }
        builder.setTitle(R.string.login_server_other)
            .setView(view)
            .setPositiveButton(R.string.ok_button, (dialog, which) -> {
                var url = urlInput.getText().toString().trim();
                var apiKey = apiKeyInput.getText().toString().trim();
                if (url.isEmpty() || apiKey.isEmpty()) {
                    Snackbar.make(submitButton, R.string.login_server_invalid, Snackbar.LENGTH_LONG).show();
                    return;
                }
                var normalizedUrl = Server.normalizeUrl(url);
                api.setServer(new Server(Uri.parse(normalizedUrl).getHost() + "", normalizedUrl, apiKey));
                updateServer();
            })
            .setNegativeButton(R.string.cancel_button, null)
            .show();
    }

    private void login() {
        if (api.getServer() == null) {
            chooseServer();
            return;
        }
        submitButton.setEnabled(false);
        errorLabel.setVisibility(View.GONE);
        api.fetch(api.request("POST", "auth/login",
                      Map.of("email", emailInput.getText().toString(), "password", passwordInput.getText().toString())),
            data -> {
                var json = Json.object(data);
                api.login(new User(json.getJSONObject("user")), json.getString("token"));
                return true;
            }, success -> {
                startActivity(new Intent(this, MainActivity.class));
                finish();
            }, exception -> {
                submitButton.setEnabled(true);
                errorLabel.setText(exception instanceof FetchException fetchException && (fetchException.getStatus() == 400 || fetchException.getStatus() == 403)
                        ? R.string.login_error_invalid
                        : R.string.error_message);
                errorLabel.setVisibility(View.VISIBLE);
            });
    }
}
