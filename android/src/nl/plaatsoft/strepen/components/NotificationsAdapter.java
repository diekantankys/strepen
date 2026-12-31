/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.components;

import java.util.function.Consumer;

import android.content.Context;
import android.graphics.Typeface;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.ImageView;
import android.widget.TextView;
import androidx.recyclerview.widget.RecyclerView;

import nl.plaatsoft.strepen.Formatters;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.models.Notification;

public class NotificationsAdapter extends PagedAdapter<Notification, NotificationsAdapter.ViewHolder> {
    public static class ViewHolder extends RecyclerView.ViewHolder {
        private final ImageView icon;
        private final TextView title;
        private final TextView date;

        public ViewHolder(View itemView) {
            super(itemView);
            icon = itemView.findViewById(R.id.notification_icon);
            title = itemView.findViewById(R.id.notification_title_label);
            date = itemView.findViewById(R.id.notification_date_label);
        }
    }

    private final String currencySymbol;
    private final Consumer<Notification> onClick;

    public NotificationsAdapter(Context context, int userId, String currencySymbol, Consumer<Notification> onClick) {
        super(context, page -> "users/" + userId + "/notifications?page=" + page, Notification::new);
        this.currencySymbol = currencySymbol;
        this.onClick = onClick;
    }

    @Override
    public ViewHolder onCreateViewHolder(ViewGroup parent, int viewType) {
        return new ViewHolder(LayoutInflater.from(context).inflate(R.layout.item_notification, parent, false));
    }

    @Override
    public void onBindViewHolder(ViewHolder holder, int position) {
        var notification = items.get(position);
        holder.icon.setImageResource(iconOf(notification));
        holder.title.setText(textOf(context, notification, currencySymbol));
        holder.title.setTypeface(null, notification.read ? Typeface.NORMAL : Typeface.BOLD);
        holder.date.setText(Formatters.dateTime(context, notification.createdAt));
        holder.itemView.setOnClickListener(view -> {
            notification.read = true;
            var bindingPosition = holder.getBindingAdapterPosition();
            if (bindingPosition != RecyclerView.NO_POSITION)
                notifyItemChanged(bindingPosition);
            onClick.accept(notification);
        });
    }

    public static int iconOf(Notification notification) {
        return switch (notification.type) {
            case Notification.TYPE_NEW_POST -> R.drawable.ic_newspaper_variant;
            case Notification.TYPE_NEW_DEPOSIT -> R.drawable.ic_cash_plus;
            case Notification.TYPE_LOW_BALANCE -> R.drawable.ic_cash_minus;
            default -> R.drawable.ic_receipt_text;
        };
    }

    public static String textOf(Context context, Notification notification, String currencySymbol) {
        return switch (notification.type) {
            case Notification.TYPE_NEW_DEPOSIT ->
                context.getString(R.string.notification_new_deposit,
                    Formatters.money(currencySymbol, notification.data.optDouble("amount")));
            case Notification.TYPE_NEW_POST -> context.getString(R.string.notification_new_post);
            case Notification.TYPE_LOW_BALANCE ->
                context.getString(R.string.notification_low_balance,
                    Formatters.money(currencySymbol, notification.data.optDouble("balance")));
            case Notification.TYPE_NEW_TRANSACTION ->
                context.getString(R.string.notification_new_transaction,
                    Formatters.money(currencySymbol, notification.data.optDouble("amount")));
            default -> context.getString(R.string.notification_unknown);
        };
    }
}
