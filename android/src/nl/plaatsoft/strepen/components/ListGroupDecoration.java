/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.components;

import android.content.Context;
import android.graphics.Canvas;
import android.graphics.Paint;
import android.graphics.Rect;
import android.view.View;
import androidx.recyclerview.widget.RecyclerView;

import nl.plaatsoft.strepen.R;

// Draws one Material 3 list group card behind all items of a RecyclerView, the list needs
// a bottom padding for the bottom padding of the card
public class ListGroupDecoration extends RecyclerView.ItemDecoration {
    private final Paint paint = new Paint(Paint.ANTI_ALIAS_FLAG);
    private final float radius;
    private final int padding;

    public ListGroupDecoration(Context context) {
        var density = context.getResources().getDisplayMetrics().density;
        paint.setColor(context.getColor(R.color.surface_color));
        radius = 28 * density;
        padding = (int) (8 * density);
    }

    @Override
    public void getItemOffsets(Rect outRect, View view, RecyclerView parent, RecyclerView.State state) {
        outRect.set(0, parent.getChildAdapterPosition(view) == 0 ? padding : 0, 0, 0);
    }

    @Override
    public void onDraw(Canvas canvas, RecyclerView parent, RecyclerView.State state) {
        var layoutManager = parent.getLayoutManager();
        var childCount = parent.getChildCount();
        if (layoutManager == null || childCount == 0)
            return;

        // Extend the card past the edges when the first or last item is scrolled away
        var first = parent.getChildAt(0);
        var last = parent.getChildAt(childCount - 1);
        var top = parent.getChildAdapterPosition(first) == 0 ? layoutManager.getDecoratedTop(first) : -radius;
        var bottom = parent.getChildAdapterPosition(last) == state.getItemCount() - 1
            ? layoutManager.getDecoratedBottom(last) + padding
            : parent.getHeight() + radius;
        canvas.drawRoundRect(parent.getPaddingLeft(), top + first.getTranslationY(),
            parent.getWidth() - parent.getPaddingRight(), bottom + last.getTranslationY(), radius, radius, paint);
    }
}
