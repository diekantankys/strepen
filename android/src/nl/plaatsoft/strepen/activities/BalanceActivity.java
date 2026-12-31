/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.activities;

import java.time.LocalDate;
import java.time.ZoneId;
import java.util.ArrayList;
import java.util.List;
import java.util.function.Consumer;
import java.util.stream.DoubleStream;

import android.app.DatePickerDialog;
import android.os.Bundle;
import android.view.LayoutInflater;
import android.view.View;
import android.widget.Button;
import android.widget.LinearLayout;
import android.widget.TextView;

import nl.plaatsoft.android.material.EdgeToEdgeUtils;
import nl.plaatsoft.strepen.Formatters;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.components.BalanceChartView;
import nl.plaatsoft.strepen.util.Json;

import org.jspecify.annotations.Nullable;

public class BalanceActivity extends BaseActivity {
    private LocalDate startDate = LocalDate.now(ZoneId.systemDefault()).minusYears(1);
    private LocalDate endDate = LocalDate.now(ZoneId.systemDefault());
    private @SuppressWarnings({"null", "NullAway.Init"}) Button startDateButton;
    private @SuppressWarnings({"null", "NullAway.Init"}) Button endDateButton;

    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_balance);
        EdgeToEdgeUtils.applyWindowInsets(getWindow(), findViewById(R.id.balance_scroll));
        findViewById(R.id.balance_back_button).setOnClickListener(view -> finish());

        startDateButton = findViewById(R.id.balance_start_date_button);
        endDateButton = findViewById(R.id.balance_end_date_button);
        startDateButton.setOnClickListener(view -> pickDate(startDate, date -> startDate = date));
        endDateButton.setOnClickListener(view -> pickDate(endDate, date -> endDate = date));
        load();
    }

    private void pickDate(LocalDate date, Consumer<LocalDate> onPick) {
        new DatePickerDialog(this, (view, year, month, day) -> {
            onPick.accept(LocalDate.of(year, month + 1, day));
            load();
        }, date.getYear(), date.getMonthValue() - 1, date.getDayOfMonth()).show();
    }

    private void load() {
        startDateButton.setText(getString(R.string.balance_start_date, Formatters.date(startDate)));
        endDateButton.setText(getString(R.string.balance_end_date, Formatters.date(endDate)));
        TextView messageLabel = findViewById(R.id.balance_message_label);
        View loading = findViewById(R.id.balance_loading);
        BalanceChartView chart = findViewById(R.id.balance_chart);
        LinearLayout stats = findViewById(R.id.balance_stats);
        messageLabel.setVisibility(View.GONE);
        stats.setVisibility(View.GONE);
        loading.setVisibility(View.VISIBLE);
        api.loadServerSettings(serverSettings
            -> api.fetch(api.request("users/" + api.getUserId() + "/balance_chart?start_date=" + startDate
                             + "&end_date=" + endDate),
                data
                -> {
                    var json = Json.array(data);
                    var points = new ArrayList<BalanceChartView.Point>();
                    for (var i = 0; i < json.length(); i++) {
                        var point = json.getJSONObject(i);
                        points.add(new BalanceChartView.Point(point.getString("date"), point.getDouble("balance")));
                    }
                    return (List<BalanceChartView.Point>) points;
                },
                points
                -> {
                    loading.setVisibility(View.GONE);
                    chart.setPoints(points, serverSettings.currencySymbol);
                    if (points.size() < 2) {
                        messageLabel.setText(R.string.balance_empty);
                        messageLabel.setVisibility(View.VISIBLE);
                        return;
                    }
                    showStats(stats, points, serverSettings.currencySymbol);
                },
                this::onError),
            this::onError);
    }

    private void showStats(LinearLayout stats, List<BalanceChartView.Point> points, String currencySymbol) {
        var balances = points.stream().mapToDouble(BalanceChartView.Point::balance).toArray();
        var first = balances[0];
        var last = balances[balances.length - 1];
        var change = last - first;
        stats.removeAllViews();
        var highest = DoubleStream.of(balances).max().orElse(0);
        var lowest = DoubleStream.of(balances).min().orElse(0);
        addStat(stats, R.string.balance_end_label, Formatters.money(currencySymbol, last), last);
        addStat(stats, R.string.balance_highest_label, Formatters.money(currencySymbol, highest), highest);
        addStat(stats, R.string.balance_lowest_label, Formatters.money(currencySymbol, lowest), lowest);
        addStat(stats, R.string.balance_change_label,
            (change >= 0 ? "+" : "\u2212") + Formatters.money(currencySymbol, Math.abs(change)), change);
        stats.setVisibility(View.VISIBLE);
    }

    private void addStat(LinearLayout stats, int labelId, String value, double balance) {
        var view = LayoutInflater.from(this).inflate(R.layout.item_stat, stats, false);
        ((TextView) view.findViewById(R.id.stat_label)).setText(labelId);
        TextView valueLabel = view.findViewById(R.id.stat_value_label);
        valueLabel.setText(value);
        Formatters.balanceColor(valueLabel, balance);
        stats.addView(view);
    }

    private void onError(Exception exception) {
        findViewById(R.id.balance_loading).setVisibility(View.GONE);
        TextView messageLabel = findViewById(R.id.balance_message_label);
        messageLabel.setText(R.string.error_message);
        messageLabel.setVisibility(View.VISIBLE);
    }
}
