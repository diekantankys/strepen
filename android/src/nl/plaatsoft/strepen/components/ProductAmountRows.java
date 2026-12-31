/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.components;

import java.util.List;

import android.view.LayoutInflater;
import android.view.View;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.TextView;

import nl.plaatsoft.strepen.Formatters;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.models.ProductAmount;

import org.jspecify.annotations.Nullable;

// The rows of the products of a transaction, used in the history and the transaction created dialog,
// the row layout can leave out the image
public class ProductAmountRows {
    private ProductAmountRows() {}

    public static void fill(
        LinearLayout container, List<ProductAmount> productAmounts, String currencySymbol, int rowLayoutId) {
        container.removeAllViews();
        container.setVisibility(productAmounts.isEmpty() ? View.GONE : View.VISIBLE);
        var inflater = LayoutInflater.from(container.getContext());
        for (var productAmount : productAmounts) {
            var row = inflater.inflate(rowLayoutId, container, false);
            @Nullable ImageView image = row.findViewById(R.id.product_amount_image);
            if (image != null)
                Images.load(image, productAmount.product().image);
            ((TextView) row.findViewById(R.id.product_amount_name_label)).setText(productAmount.product().name);
            ((TextView) row.findViewById(R.id.product_amount_price_label))
                .setText(Formatters.money(currencySymbol, productAmount.paidPrice()));
            showVoucherTag(row.findViewById(R.id.product_amount_voucher_label), productAmount.freeAmount());
            ((TextView) row.findViewById(R.id.product_amount_amount_label))
                .setText(Formatters.amount(productAmount.amount()));
            container.addView(row);
        }
    }

    // Show how many products vouchers pay for in a voucher tag, hidden when none
    public static void showVoucherTag(TextView tag, int freeAmount) {
        tag.setVisibility(freeAmount > 0 ? View.VISIBLE : View.GONE);
        tag.setText(tag.getContext().getString(R.string.voucher_free_label, freeAmount));
    }
}
