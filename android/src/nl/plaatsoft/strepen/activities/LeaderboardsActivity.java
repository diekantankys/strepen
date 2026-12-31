/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.activities;

import java.time.LocalDate;
import java.util.ArrayList;
import java.util.stream.IntStream;

import android.app.AlertDialog;
import android.content.res.ColorStateList;
import android.os.Bundle;
import android.view.LayoutInflater;
import android.view.View;
import android.widget.LinearLayout;
import android.widget.TextView;
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout;

import nl.plaatsoft.android.material.EdgeToEdgeUtils;
import nl.plaatsoft.strepen.Formatters;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.components.Images;
import nl.plaatsoft.strepen.components.SwipeRefresh;
import nl.plaatsoft.strepen.models.ServerSettings;
import nl.plaatsoft.strepen.util.Json;

import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;
import org.jspecify.annotations.Nullable;

public class LeaderboardsActivity extends BaseActivity {
    // An empty range is the default range of the server, this year
    private static final String[] RANGES = {
        "month_to_date", "month", "half_year", "", "year", "two_year", "five_year", "ten_year", "everything"};
    private static final int[] RANGE_NAMES = {R.string.leaderboards_range_month_to_date,
        R.string.leaderboards_range_month, R.string.leaderboards_range_half_year,
        R.string.leaderboards_range_year_to_date, R.string.leaderboards_range_year,
        R.string.leaderboards_range_two_year, R.string.leaderboards_range_five_year,
        R.string.leaderboards_range_ten_year, R.string.leaderboards_range_everything};
    // The default range of the server, from the start of this year
    private static final int DEFAULT_RANGE = 3;
    private static final int[] MEDAL_COLORS = {R.color.gold_color, R.color.silver_color, R.color.bronze_color};

    private int range = DEFAULT_RANGE;
    private @SuppressWarnings({"null", "NullAway.Init"}) SwipeRefreshLayout swipeRefresh;
    private @SuppressWarnings({"null", "NullAway.Init"}) LinearLayout boards;

    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_leaderboards);
        EdgeToEdgeUtils.applyWindowInsets(getWindow(), findViewById(R.id.leaderboards_scroll));
        findViewById(R.id.leaderboards_back_button).setOnClickListener(view -> finish());

        boards = findViewById(R.id.leaderboards_boards);
        swipeRefresh = findViewById(R.id.leaderboards_swipe_refresh);
        SwipeRefresh.style(swipeRefresh);
        swipeRefresh.setOnRefreshListener(this::load);
        findViewById(R.id.error_retry_button).setOnClickListener(view -> load());
        findViewById(R.id.leaderboards_range_button).setOnClickListener(view -> {
            var names = IntStream.of(RANGE_NAMES).mapToObj(this::getString).toArray(String[] ::new);
            new AlertDialog.Builder(this)
                .setTitle(R.string.leaderboards_title)
                .setSingleChoiceItems(names, range,
                    (dialog, which) -> {
                        dialog.dismiss();
                        range = which;
                        load();
                    })
                .show();
        });
        load();
    }

    private void load() {
        ((TextView) findViewById(R.id.leaderboards_range_label)).setText(RANGE_NAMES[range]);
        swipeRefresh.setRefreshing(true);
        api.loadServerSettings(serverSettings
            -> api.fetch(api.request(RANGES[range].isEmpty() ? "leaderboards" : "leaderboards?range=" + RANGES[range]),
                Json::object,
                leaderboards
                -> {
                    swipeRefresh.setRefreshing(false);
                    swipeRefresh.setVisibility(View.VISIBLE);
                    findViewById(R.id.leaderboards_error_page).setVisibility(View.GONE);
                    try {
                        show(serverSettings, leaderboards);
                    } catch (JSONException exception) {
                        onError(exception);
                    }
                },
                this::onError),
            this::onError);
    }

    private void onError(Exception exception) {
        swipeRefresh.setRefreshing(false);
        swipeRefresh.setVisibility(View.GONE);
        findViewById(R.id.leaderboards_error_page).setVisibility(View.VISIBLE);
    }

    private void show(ServerSettings serverSettings, JSONObject leaderboards) throws JSONException {
        var currency = serverSettings.currencySymbol;
        var startDate = Json.optString(leaderboards, "start_date");
        ((TextView) findViewById(R.id.leaderboards_start_date_label))
            .setText(startDate != null ? getString(R.string.leaderboards_from,
                                             Formatters.date(LocalDate.parse(startDate.substring(0, 10))))
                                       : "");
        findViewById(R.id.leaderboards_not_configured_label)
            .setVisibility(leaderboards.getBoolean("product_ids_configured") ? View.GONE : View.VISIBLE);
        var changeFormat = leaderboards.getString("change_period").equals("year") ? R.string.leaderboards_change_year
                                                                                  : R.string.leaderboards_change_month;
        boards.removeAllViews();

        // Live stats of the last hours
        var live = leaderboards.getJSONObject("live");
        var liveGroup = addGroup(R.string.leaderboards_live_stats);
        for (var product : new String[] {"beer", "soda", "snacks"}) {
            var stat = live.getJSONObject(product);
            addStat(liveGroup, getString(productName(product)),
                Formatters.amount(stat.getInt("amount")) + " ("
                    + getString(R.string.leaderboards_per_hour, Formatters.amount(stat.getInt("per_hour"))) + ")");
        }
        addStat(liveGroup, getString(R.string.leaderboards_total_spend),
            Formatters.money(currency, live.getDouble("total_spend")));
        addStat(liveGroup, getString(R.string.leaderboards_average_per_hour_spend),
            Formatters.money(currency, live.getDouble("average_per_hour_spend")));
        addStat(liveGroup, getString(R.string.leaderboards_by_different_users),
            String.valueOf(live.getInt("different_users")));

        var liveSpenders = leaderboards.getJSONArray("live_best_spenders");
        var liveSpendersGroup = addGroup(R.string.leaderboards_live_best_spenders);
        if (liveSpenders.length() == 0)
            addStat(liveSpendersGroup, getString(R.string.leaderboards_live_best_spenders_none), "");
        for (var i = 0; i < liveSpenders.length(); i++) {
            var item = liveSpenders.getJSONObject(i);
            // Only the products the user had
            var amounts = new ArrayList<String>();
            for (var product : new String[] {"beer", "soda", "snacks"}) {
                var amount = item.getInt(product);
                if (amount > 0)
                    amounts.add(Formatters.amount(amount) + " " + getString(productName(product)));
            }
            addRow(liveSpendersGroup, i, item.getJSONObject("user"),
                Formatters.money(currency, item.getDouble("spending")), item.getDouble("spending"),
                String.join(" \u00b7 ", amounts), 0);
        }

        // Ranked boards with the change in the last period
        addBoard(leaderboards.getJSONArray("best_beer"), R.string.leaderboards_best_beer, "amount", false, currency,
            changeFormat);
        addBoard(leaderboards.getJSONArray("best_soda"), R.string.leaderboards_best_soda, "amount", false, currency,
            changeFormat);
        addBoard(leaderboards.getJSONArray("best_snacks"), R.string.leaderboards_best_snacks, "amount", false, currency,
            changeFormat);
        addBoard(leaderboards.getJSONArray("best_spenders"), R.string.leaderboards_best_spenders, "spending", true,
            currency, changeFormat);
        addBoard(leaderboards.getJSONArray("best_balance"), R.string.leaderboards_best_balance, "balance", true,
            currency, changeFormat);
        addBoard(leaderboards.getJSONArray("worst_balance"), R.string.leaderboards_worst_balance, "balance", true,
            currency, changeFormat);

        // Totals of the whole range
        var totals = leaderboards.getJSONObject("totals");
        var totalsGroup = addGroup(R.string.leaderboards_totals);
        for (var product : new String[] {"beer", "soda", "snacks"})
            addStat(totalsGroup, getString(productName(product)), Formatters.amount(totals.getInt(product)));
        addStat(totalsGroup, getString(R.string.leaderboards_total_spend),
            Formatters.money(currency, totals.getDouble("spend")));
    }

    private static int productName(String product) {
        return switch (product) {
            case "beer" -> R.string.leaderboards_beer;
            case "soda" -> R.string.leaderboards_soda;
            default -> R.string.leaderboards_snacks;
        };
    }

    private LinearLayout addGroup(int titleId) {
        var inflater = LayoutInflater.from(this);
        var subheader = (TextView) inflater.inflate(R.layout.view_list_subheader, boards, false);
        subheader.setText(titleId);
        boards.addView(subheader);
        var group = (LinearLayout) inflater.inflate(R.layout.view_list_group, boards, false);
        boards.addView(group);
        return group;
    }

    private void addStat(LinearLayout group, String label, String value) {
        var view = LayoutInflater.from(this).inflate(R.layout.item_stat, group, false);
        ((TextView) view.findViewById(R.id.stat_label)).setText(label);
        ((TextView) view.findViewById(R.id.stat_value_label)).setText(value);
        group.addView(view);
    }

    private void addBoard(JSONArray items, int titleId, String key, boolean isMoney, String currency, int changeFormat)
        throws JSONException {
        if (items.length() == 0)
            return;
        var group = addGroup(titleId);
        for (var i = 0; i < items.length(); i++) {
            var item = items.getJSONObject(i);
            var value = item.getDouble(key);
            var change = item.optDouble("change", 0);
            var changeText = (change >= 0 ? "+" : "\u2212")
                + (isMoney ? Formatters.money(currency, Math.abs(change))
                           : String.valueOf(Math.round(Math.abs(change))));
            addRow(group, i, item.getJSONObject("user"),
                isMoney ? Formatters.money(currency, value) : Formatters.amount(value), value,
                change != 0 ? getString(changeFormat, changeText) : null,
                change > 0 ? R.color.positive_color : R.color.negative_color);
        }
    }

    private void addRow(LinearLayout group, int index, JSONObject user, String value, double numericValue,
        @Nullable String subtitle, int subtitleColorId) throws JSONException {
        var view = LayoutInflater.from(this).inflate(R.layout.item_leaderboard, group, false);
        TextView medal = view.findViewById(R.id.leaderboard_medal_label);
        medal.setText(String.valueOf(index + 1));
        if (index < MEDAL_COLORS.length) {
            medal.setBackgroundTintList(ColorStateList.valueOf(getColor(MEDAL_COLORS[index])));
            medal.setTextColor(getColor(android.R.color.white));
        }
        Images.load(view.findViewById(R.id.leaderboard_avatar_image), user.getString("avatar"));
        ((TextView) view.findViewById(R.id.leaderboard_name_label)).setText(user.getString("name"));
        if (subtitle != null) {
            TextView changeLabel = view.findViewById(R.id.leaderboard_change_label);
            changeLabel.setText(subtitle);
            changeLabel.setTextColor(
                subtitleColorId != 0 ? getColor(subtitleColorId) : getColor(R.color.secondary_text_color));
            changeLabel.setVisibility(View.VISIBLE);
        }
        TextView valueLabel = view.findViewById(R.id.leaderboard_value_label);
        valueLabel.setText(value);
        Formatters.balanceColor(valueLabel, numericValue);
        group.addView(view);
    }
}
