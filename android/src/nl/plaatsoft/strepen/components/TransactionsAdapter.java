/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.components;

import android.content.Context;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.LinearLayout;
import android.widget.TextView;
import androidx.recyclerview.widget.RecyclerView;

import nl.plaatsoft.strepen.Formatters;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.models.Transaction;

public class TransactionsAdapter extends PagedAdapter<Transaction, TransactionsAdapter.ViewHolder> {
    public static class ViewHolder extends RecyclerView.ViewHolder {
        private final TextView title;
        private final TextView date;
        private final TextView price;
        private final TextView voucher;
        private final LinearLayout products;

        public ViewHolder(View itemView) {
            super(itemView);
            title = itemView.findViewById(R.id.transaction_title_label);
            date = itemView.findViewById(R.id.transaction_date_label);
            price = itemView.findViewById(R.id.transaction_price_label);
            voucher = itemView.findViewById(R.id.transaction_voucher_label);
            products = itemView.findViewById(R.id.transaction_products);
        }
    }

    private final String currencySymbol;

    public TransactionsAdapter(Context context, int userId, String currencySymbol) {
        super(context, page -> "users/" + userId + "/transactions?page=" + page, Transaction::new);
        this.currencySymbol = currencySymbol;
    }

    @Override
    public ViewHolder onCreateViewHolder(ViewGroup parent, int viewType) {
        return new ViewHolder(LayoutInflater.from(context).inflate(R.layout.item_transaction, parent, false));
    }

    @Override
    public void onBindViewHolder(ViewHolder holder, int position) {
        var transaction = items.get(position);
        var isDeposit = transaction.type.equals(Transaction.TYPE_DEPOSIT);
        // A won voucher costs nothing, its name says what was won
        var isVoucher = transaction.type.equals(Transaction.TYPE_VOUCHER);
        holder.title.setText(switch (transaction.type) {
            case Transaction.TYPE_DEPOSIT -> context.getString(R.string.history_deposit);
            case Transaction.TYPE_PAYMENT -> context.getString(R.string.history_payment);
            case Transaction.TYPE_VOUCHER -> transaction.name;
            default -> context.getString(R.string.history_transaction);
        });
        holder.date.setText(Formatters.dateTime(context, transaction.createdAt));
        holder.price.setVisibility(isVoucher ? View.GONE : View.VISIBLE);
        holder.voucher.setVisibility(isVoucher ? View.VISIBLE : View.GONE);
        // Deposits add to the balance, transactions and payments subtract from it
        holder.price.setText((isDeposit ? "+" : "\u2212") + Formatters.money(currencySymbol, transaction.price));
        holder.price.setTextColor(context.getColor(isDeposit ? R.color.positive_color : R.color.primary_text_color));
        ProductAmountRows.fill(holder.products, transaction.products, currencySymbol, R.layout.item_product_amount);
    }
}
