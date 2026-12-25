/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.components;

import androidx.swiperefreshlayout.widget.SwipeRefreshLayout;

import nl.plaatsoft.strepen.R;

public class SwipeRefresh {
    private SwipeRefresh() {}

    public static void style(SwipeRefreshLayout swipeRefresh) {
        swipeRefresh.setColorSchemeResources(R.color.accent_color);
        swipeRefresh.setProgressBackgroundColorSchemeResource(R.color.surface_color);
    }
}
