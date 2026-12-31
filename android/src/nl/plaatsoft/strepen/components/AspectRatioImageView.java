/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.components;

import android.content.Context;
import android.util.AttributeSet;
import android.widget.ImageView;

import org.jspecify.annotations.Nullable;

// An image view with the height of the game tiles, so the cards don't jump when the images load
public class AspectRatioImageView extends ImageView {
    private static final float ASPECT_RATIO = 660f / 1440f;

    public AspectRatioImageView(Context context, @Nullable AttributeSet attrs) {
        super(context, attrs);
    }

    @Override
    protected void onMeasure(int widthMeasureSpec, int heightMeasureSpec) {
        var width = MeasureSpec.getSize(widthMeasureSpec);
        setMeasuredDimension(width, Math.round(width * ASPECT_RATIO));
    }
}
