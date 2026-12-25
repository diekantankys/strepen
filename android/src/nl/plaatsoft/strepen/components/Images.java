/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.components;

import android.widget.ImageView;

import nl.plaatsoft.android.fetch.FetchImageTask;
import nl.plaatsoft.strepen.R;

public class Images {
    private Images() {}

    public static void load(ImageView imageView, String url) {
        FetchImageTask.with(imageView.getContext())
            .load(url)
            .fadeIn()
            .loadingColor(imageView.getContext().getColor(R.color.loading_color))
            .into(imageView)
            .fetch();
    }

}
