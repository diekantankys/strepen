/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.activities;

import java.time.Instant;
import java.util.ArrayList;
import java.util.Arrays;
import java.util.HashMap;
import java.util.List;
import java.util.Map;

import android.app.Activity;
import android.app.AlertDialog;
import android.content.Context;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.Button;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.TextView;
import androidx.recyclerview.widget.RecyclerView;
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout;

import nl.plaatsoft.android.material.Snackbar;
import nl.plaatsoft.strepen.Api;
import nl.plaatsoft.strepen.Formatters;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.components.Gifs;
import nl.plaatsoft.strepen.components.Images;
import nl.plaatsoft.strepen.components.ListGroupDecoration;
import nl.plaatsoft.strepen.components.ProductAmountRows;
import nl.plaatsoft.strepen.components.SwipeRefresh;
import nl.plaatsoft.strepen.models.Product;
import nl.plaatsoft.strepen.models.ServerSettings;
import nl.plaatsoft.strepen.models.Transaction;
import nl.plaatsoft.strepen.models.User;
import nl.plaatsoft.strepen.util.Json;

import org.jspecify.annotations.Nullable;

public class StripeTab {
    private static class ProductsAdapter extends RecyclerView.Adapter<ProductsAdapter.ViewHolder> {
        private static class ViewHolder extends RecyclerView.ViewHolder {
            private final ImageView image;
            private final TextView name;
            private final TextView price;
            private final TextView voucher;
            private final View decrementButton;
            private final TextView amount;
            private final View incrementButton;

            private ViewHolder(View itemView) {
                super(itemView);
                image = itemView.findViewById(R.id.product_image);
                name = itemView.findViewById(R.id.product_name_label);
                price = itemView.findViewById(R.id.product_price_label);
                voucher = itemView.findViewById(R.id.product_voucher_label);
                decrementButton = itemView.findViewById(R.id.product_decrement_button);
                amount = itemView.findViewById(R.id.product_amount_label);
                incrementButton = itemView.findViewById(R.id.product_increment_button);
            }
        }

        private final List<Product> products;
        private final int[] amounts;
        private final ServerSettings serverSettings;
        private final Map<Integer, Integer> vouchers;
        private final Runnable onChange;

        private ProductsAdapter(
            List<Product> products, ServerSettings serverSettings, Map<Integer, Integer> vouchers, Runnable onChange) {
            this.products = products;
            amounts = new int[products.size()];
            this.serverSettings = serverSettings;
            this.vouchers = vouchers;
            this.onChange = onChange;
        }

        @Override
        public int getItemCount() {
            return products.size();
        }

        @Override
        public ViewHolder onCreateViewHolder(ViewGroup parent, int viewType) {
            return new ViewHolder(
                LayoutInflater.from(parent.getContext()).inflate(R.layout.item_product, parent, false));
        }

        @Override
        public void onBindViewHolder(ViewHolder holder, int position) {
            var product = products.get(position);
            Images.load(holder.image, product.image);
            holder.name.setText(product.name);
            holder.price.setText(Formatters.money(serverSettings.currencySymbol, product.price));
            ProductAmountRows.showVoucherTag(holder.voucher, vouchers.getOrDefault(product.id, 0));
            var amount = amounts[position];
            holder.amount.setText(String.valueOf(amount));
            holder.amount.setTextColor(holder.itemView.getContext().getColor(
                amount > 0 ? R.color.accent_color : R.color.secondary_text_color));
            setEnabled(holder.decrementButton, amount > 0);
            setEnabled(holder.incrementButton, amount < serverSettings.maxStripeAmount);
            holder.decrementButton.setOnClickListener(view -> change(holder, -1));
            holder.incrementButton.setOnClickListener(view -> change(holder, 1));
        }

        private void change(ViewHolder holder, int delta) {
            var position = holder.getBindingAdapterPosition();
            if (position == RecyclerView.NO_POSITION)
                return;
            amounts[position] = Math.max(0, Math.min(serverSettings.maxStripeAmount, amounts[position] + delta));
            notifyItemChanged(position);
            onChange.run();
        }

        private static void setEnabled(View button, boolean isEnabled) {
            button.setEnabled(isEnabled);
            button.setAlpha(isEnabled ? 1f : 0.38f);
        }

        // The total without the products that the vouchers pay for, like the server does
        private double total() {
            var total = 0.0;
            for (var i = 0; i < products.size(); i++) {
                var product = products.get(i);
                total += product.price * Math.max(0, amounts[i] - vouchers.getOrDefault(product.id, 0));
            }
            return total;
        }

        private boolean isEmpty() {
            for (var amount : amounts) {
                if (amount > 0)
                    return false;
            }
            return true;
        }

        private void reset() {
            Arrays.fill(amounts, 0);
            notifyDataSetChanged();
            onChange.run();
        }
    }

    private final View root;
    private final Context context;
    private final Api api;
    private final RecyclerView list;
    private final SwipeRefreshLayout swipeRefresh;
    private final View page;
    private final View errorPage;
    private final Button stripeButton;
    private final Runnable onTransactionCreated;
    private @Nullable ProductsAdapter adapter;

    public StripeTab(View root, Runnable onTransactionCreated) {
        this.root = root;
        context = root.getContext();
        api = Api.get(context);
        this.onTransactionCreated = onTransactionCreated;
        list = root.findViewById(R.id.stripe_list);
        list.addItemDecoration(new ListGroupDecoration(context));
        list.setItemAnimator(null); // Change the amounts without a fade
        swipeRefresh = root.findViewById(R.id.stripe_swipe_refresh);
        page = root.findViewById(R.id.stripe_page);
        errorPage = root.findViewById(R.id.stripe_error_page);
        stripeButton = root.findViewById(R.id.stripe_stripe_button);
        SwipeRefresh.style(swipeRefresh);
        swipeRefresh.setOnRefreshListener(() -> load(true));
        errorPage.findViewById(R.id.error_retry_button).setOnClickListener(view -> load(true));
        stripeButton.setOnClickListener(view -> stripe());
        load(false);
    }

    private void load(boolean force) {
        swipeRefresh.setRefreshing(true);
        api.loadServerSettings(serverSettings -> api.loadUser(force, user -> api.loadProducts(force, products -> {
            api.loadVouchers(vouchers -> {
                swipeRefresh.setRefreshing(false);
                page.setVisibility(View.VISIBLE);
                errorPage.setVisibility(View.GONE);
                show(serverSettings, user, products, vouchers);
            });
        }, this::onError), this::onError), this::onError);
    }

    private void onError(Exception exception) {
        swipeRefresh.setRefreshing(false);
        page.setVisibility(View.GONE);
        errorPage.setVisibility(View.VISIBLE);
    }

    private void show(
        ServerSettings serverSettings, User user, List<Product> allProducts, Map<Integer, Integer> vouchers) {
        var products = new ArrayList<Product>();
        for (var product : allProducts) {
            if (!user.minor || !product.alcoholic)
                products.add(product);
        }
        root.findViewById(R.id.stripe_minor_label).setVisibility(user.minor ? View.VISIBLE : View.GONE);
        var newAdapter = new ProductsAdapter(products, serverSettings, vouchers, this::updateStripeButton);
        adapter = newAdapter;
        list.setAdapter(newAdapter);
        updateStripeButton();
    }

    private void updateStripeButton() {
        var currentAdapter = adapter;
        var isEmpty = currentAdapter == null || currentAdapter.isEmpty();
        stripeButton.setEnabled(!isEmpty);
        if (isEmpty || currentAdapter == null) {
            stripeButton.setText(R.string.stripe_stripe_button);
            return;
        }
        var total = currentAdapter.total();
        stripeButton.setText(total > 0 ? context.getString(R.string.stripe_stripe_total_button,
                                             Formatters.money(currentAdapter.serverSettings.currencySymbol, total))
                                       : context.getString(R.string.stripe_stripe_free_button));
    }

    private void stripe() {
        var currentAdapter = adapter;
        if (currentAdapter == null)
            return;
        stripeButton.setEnabled(false);
        var fields = new HashMap<String, String>();
        fields.put(
            "name", context.getString(R.string.stripe_transaction_name, Formatters.dateTime(context, Instant.now())));
        var index = 0;
        for (var i = 0; i < currentAdapter.products.size(); i++) {
            if (currentAdapter.amounts[i] == 0)
                continue;
            fields.put("products[" + index + "][product_id]", String.valueOf(currentAdapter.products.get(i).id));
            fields.put("products[" + index + "][amount]", String.valueOf(currentAdapter.amounts[i]));
            index++;
        }
        api.fetch(api.request("POST", "transactions", fields),
            data
            -> new Transaction(Json.object(data).getJSONObject("transaction")),
            transaction
            -> {
                currentAdapter.reset();
                api.loadUser(true, user -> {
                    load(false); // Show the vouchers that are left
                    onTransactionCreated.run();
                    showCreatedDialog(currentAdapter.serverSettings, user, transaction);
                }, exception -> onTransactionCreated.run());
            },
            exception -> {
                updateStripeButton();
                Snackbar.make(root, R.string.stripe_create_error, Snackbar.LENGTH_LONG)
                    .setAnchorView(stripeButton)
                    .show();
            });
    }

    private void showCreatedDialog(ServerSettings serverSettings, User user, Transaction transaction) {
        if (context instanceof Activity activity && (activity.isFinishing() || activity.isDestroyed()))
            return;
        var builder = new AlertDialog.Builder(context);
        var view = LayoutInflater.from(builder.getContext()).inflate(R.layout.dialog_transaction_created, null);
        Gifs.load(view.findViewById(R.id.created_thanks_image), user.thanks);
        ((TextView) view.findViewById(R.id.created_thanks_label))
            .setText(context.getString(R.string.stripe_thanks_label, user.firstname));
        TextView balanceLabel = view.findViewById(R.id.created_balance_label);
        balanceLabel.setText(Formatters.money(serverSettings.currencySymbol, user.balance));
        Formatters.balanceColor(balanceLabel, user.balance);
        ProductAmountRows.fill((LinearLayout) view.findViewById(R.id.created_products), transaction.products,
            serverSettings.currencySymbol, R.layout.item_receipt_product);
        ((TextView) view.findViewById(R.id.created_total_label))
            .setText(Formatters.money(serverSettings.currencySymbol, transaction.price));
        builder.setView(view).setPositiveButton(R.string.stripe_close_button, null).show();
    }
}
