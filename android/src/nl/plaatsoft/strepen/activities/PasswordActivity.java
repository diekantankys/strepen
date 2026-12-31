/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.activities;

import java.util.HashMap;

import android.os.Bundle;
import android.widget.EditText;
import android.widget.TextView;

import nl.plaatsoft.android.material.EdgeToEdgeUtils;
import nl.plaatsoft.android.material.Snackbar;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.components.UserEdit;

import org.jspecify.annotations.Nullable;

public class PasswordActivity extends BaseActivity {
    private static final String[] FIELDS = {"current_password", "password", "password_confirmation"};
    private static final int[] INPUTS = {
        R.id.password_current_input, R.id.password_new_input, R.id.password_confirmation_input};
    private static final int[] ERRORS = {
        R.id.password_current_error_label, R.id.password_new_error_label, R.id.password_confirmation_error_label};

    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_password);
        EdgeToEdgeUtils.applyWindowInsets(getWindow(), findViewById(R.id.password_scroll));
        findViewById(R.id.password_back_button).setOnClickListener(view -> finish());

        var saveButton = findViewById(R.id.password_save_button);
        saveButton.setOnClickListener(view -> {
            var fields = new HashMap<String, String>();
            var errorLabels = new HashMap<String, TextView>();
            for (var i = 0; i < FIELDS.length; i++) {
                fields.put(FIELDS[i], ((EditText) findViewById(INPUTS[i])).getText().toString());
                errorLabels.put(FIELDS[i], findViewById(ERRORS[i]));
            }
            UserEdit.submit(saveButton, api.request("POST", UserEdit.path(api), fields), errorLabels, user -> {
                for (var input : INPUTS)
                    ((EditText) findViewById(input)).setText("");
                Snackbar.make(saveButton, R.string.password_saved_message, Snackbar.LENGTH_SHORT).show();
            });
        });
    }
}
