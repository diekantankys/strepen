/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.activities;

import java.time.LocalDate;
import java.time.ZoneId;
import java.util.HashMap;

import android.app.AlertDialog;
import android.app.DatePickerDialog;
import android.os.Bundle;
import android.view.View;
import android.widget.Button;
import android.widget.EditText;
import android.widget.TextView;

import nl.plaatsoft.android.material.EdgeToEdgeUtils;
import nl.plaatsoft.android.material.Snackbar;
import nl.plaatsoft.strepen.Formatters;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.components.UserEdit;
import nl.plaatsoft.strepen.models.User;

import org.jspecify.annotations.Nullable;

public class DetailsActivity extends BaseActivity {
    private static final String[] TEXT_FIELDS = {
        "firstname", "insertion", "lastname", "email", "phone", "address", "postcode", "city"};
    private static final int[] TEXT_INPUTS = {R.id.details_firstname_input, R.id.details_insertion_input,
        R.id.details_lastname_input, R.id.details_email_input, R.id.details_phone_input, R.id.details_address_input,
        R.id.details_postcode_input, R.id.details_city_input};
    private static final int[] TEXT_ERRORS = {R.id.details_firstname_error_label, R.id.details_insertion_error_label,
        R.id.details_lastname_error_label, R.id.details_email_error_label, R.id.details_phone_error_label,
        R.id.details_address_error_label, R.id.details_postcode_error_label, R.id.details_city_error_label};
    private static final String[] GENDERS = {"", "male", "female", "other"};
    private static final int[] GENDER_NAMES = {R.string.details_gender_null, R.string.details_gender_male,
        R.string.details_gender_female, R.string.details_gender_other};

    private int gender = 0;
    private @Nullable LocalDate birthday;

    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_details);
        EdgeToEdgeUtils.applyWindowInsets(getWindow(), findViewById(R.id.details_scroll));
        findViewById(R.id.details_back_button).setOnClickListener(view -> finish());
        api.loadUser(false, this::show, exception -> finish());
    }

    private void show(User user) {
        var values = new @Nullable String[] {user.firstname, user.insertion, user.lastname, user.email, user.phone,
            user.address, user.postcode, user.city};
        for (var i = 0; i < TEXT_INPUTS.length; i++)
            ((EditText) findViewById(TEXT_INPUTS[i])).setText(values[i]);

        // Gender
        for (var i = 0; i < GENDERS.length; i++) {
            if (GENDERS[i].equals(user.gender != null ? user.gender : ""))
                gender = i;
        }
        TextView genderInput = findViewById(R.id.details_gender_input);
        updateGenderInput(genderInput);
        genderInput.setOnClickListener(view -> {
            var names = new String[GENDER_NAMES.length];
            for (var i = 0; i < names.length; i++)
                names[i] = getString(GENDER_NAMES[i]);
            new AlertDialog.Builder(this)
                .setTitle(R.string.details_gender_input)
                .setSingleChoiceItems(names, gender,
                    (dialog, which) -> {
                        dialog.dismiss();
                        gender = which;
                        updateGenderInput(genderInput);
                    })
                .show();
        });

        // Birthday, minors can't change it to get access to alcoholic products
        var userBirthday = user.birthday;
        birthday = userBirthday != null ? LocalDate.parse(userBirthday) : null;
        TextView birthdayInput = findViewById(R.id.details_birthday_input);
        updateBirthdayInput(birthdayInput);
        birthdayInput.setEnabled(!user.minor);
        findViewById(R.id.details_birthday_minor_label).setVisibility(user.minor ? View.VISIBLE : View.GONE);
        birthdayInput.setOnClickListener(view -> {
            var date = birthday != null ? birthday : LocalDate.now(ZoneId.systemDefault()).minusYears(18);
            new DatePickerDialog(this, (picker, year, month, day) -> {
                birthday = LocalDate.of(year, month + 1, day);
                updateBirthdayInput(birthdayInput);
            }, date.getYear(), date.getMonthValue() - 1, date.getDayOfMonth()).show();
        });

        var saveButton = findViewById(R.id.details_save_button);
        saveButton.setOnClickListener(view -> save(saveButton, user));
    }

    // An unset gender or birthday shows the empty field with its label
    private void updateGenderInput(TextView input) {
        input.setText(gender != 0 ? getString(GENDER_NAMES[gender]) : "");
    }

    private void updateBirthdayInput(TextView input) {
        input.setText(birthday != null ? Formatters.date(birthday) : "");
    }

    private void save(View saveButton, User user) {
        var fields = new HashMap<String, String>();
        var errorLabels = new HashMap<String, TextView>();
        for (var i = 0; i < TEXT_FIELDS.length; i++) {
            fields.put(TEXT_FIELDS[i], ((EditText) findViewById(TEXT_INPUTS[i])).getText().toString().trim());
            errorLabels.put(TEXT_FIELDS[i], findViewById(TEXT_ERRORS[i]));
        }
        fields.put("gender", GENDERS[gender]);
        errorLabels.put("gender", findViewById(R.id.details_gender_error_label));
        if (!user.minor && birthday != null)
            fields.put("birthday", birthday.toString());
        errorLabels.put("birthday", findViewById(R.id.details_birthday_error_label));
        UserEdit.submit(saveButton, api.request("POST", UserEdit.path(api), fields), errorLabels,
            saved -> Snackbar.make(saveButton, R.string.details_saved_message, Snackbar.LENGTH_SHORT).show());
    }
}
