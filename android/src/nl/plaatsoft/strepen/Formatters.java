/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen;

import java.time.Instant;
import java.time.LocalDate;
import java.time.ZoneId;
import java.time.format.DateTimeFormatter;
import java.time.format.FormatStyle;
import java.util.Locale;

import android.content.Context;
import android.widget.TextView;

public class Formatters {
    private Formatters() {}

    // The minus sign goes before the currency symbol, like the plus and minus of the transaction prices
    public static String money(String currencySymbol, double amount) {
        var cents = Math.round(amount * 100);
        return (cents < 0 ? "\u2212" : "") + currencySymbol + " "
            + String.format(Locale.getDefault(), "%,.2f", Math.abs(cents) / 100.0);
    }

    // A balance turns red as soon as it is negative
    public static void balanceColor(TextView label, double balance) {
        if (balance < 0)
            label.setTextColor(label.getContext().getColor(R.color.negative_color));
    }

    public static String amount(double amount) {
        return String.format(Locale.getDefault(), "%,d\u00d7", Math.round(amount));
    }

    public static String dateTime(Context context, Instant instant) {
        return DateTimeFormatter.ofPattern(context.getString(R.string.date_time_format))
            .withZone(ZoneId.systemDefault())
            .format(instant);
    }

    public static String date(LocalDate date) {
        return DateTimeFormatter.ofLocalizedDate(FormatStyle.MEDIUM).format(date);
    }

}
