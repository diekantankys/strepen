/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.components;

import java.util.List;

import android.content.Context;
import android.graphics.Canvas;
import android.graphics.DashPathEffect;
import android.graphics.Paint;
import android.graphics.Path;
import android.util.AttributeSet;
import android.view.View;

import nl.plaatsoft.strepen.Formatters;
import nl.plaatsoft.strepen.R;

import org.jspecify.annotations.Nullable;

// A line chart of the balance of a user over time
public class BalanceChartView extends View {
    public static record Point(String date, double balance) {}

    private final float density = getResources().getDisplayMetrics().density;
    private final Paint linePaint = new Paint(Paint.ANTI_ALIAS_FLAG);
    private final Paint fillPaint = new Paint(Paint.ANTI_ALIAS_FLAG);
    private final Paint negativeLinePaint = new Paint(Paint.ANTI_ALIAS_FLAG);
    private final Paint negativeFillPaint = new Paint(Paint.ANTI_ALIAS_FLAG);
    private final Path fillPath = new Path();
    private final Paint gridPaint = new Paint(Paint.ANTI_ALIAS_FLAG);
    private final Paint textPaint = new Paint(Paint.ANTI_ALIAS_FLAG);
    private final Path path = new Path();
    private List<Point> points = List.of();
    private String currencySymbol = "";

    public BalanceChartView(Context context, @Nullable AttributeSet attrs) {
        super(context, attrs);
        linePaint.setStyle(Paint.Style.STROKE);
        linePaint.setStrokeWidth(2 * density);
        linePaint.setStrokeJoin(Paint.Join.ROUND);
        linePaint.setColor(context.getColor(R.color.accent_color));
        fillPaint.setColor(context.getColor(R.color.accent_color));
        fillPaint.setAlpha(40);
        negativeLinePaint.set(linePaint);
        negativeLinePaint.setColor(context.getColor(R.color.negative_color));
        negativeFillPaint.setColor(context.getColor(R.color.negative_color));
        negativeFillPaint.setAlpha(40);
        gridPaint.setStyle(Paint.Style.STROKE);
        gridPaint.setStrokeWidth(density);
        gridPaint.setColor(context.getColor(R.color.outline_variant_color));
        gridPaint.setPathEffect(new DashPathEffect(new float[] {4 * density, 4 * density}, 0));
        textPaint.setTextSize(12 * density);
        textPaint.setColor(context.getColor(R.color.secondary_text_color));
    }

    public void setPoints(List<Point> points, String currencySymbol) {
        this.points = points;
        this.currencySymbol = currencySymbol;
        invalidate();
    }

    @Override
    protected void onDraw(Canvas canvas) {
        if (points.size() < 2)
            return;
        var min = Math.min(0, points.stream().mapToDouble(Point::balance).min().orElse(0));
        var max = Math.max(0, points.stream().mapToDouble(Point::balance).max().orElse(0));
        if (max == min)
            max = min + 1;

        // Labels of the min, max and zero balance on the left
        var labels = new double[] {max, 0, min};
        var labelWidth = 0f;
        for (var label : labels)
            labelWidth = Math.max(labelWidth, textPaint.measureText(Formatters.money(currencySymbol, label)));
        var left = labelWidth + 8 * density;
        var top = textPaint.getTextSize();
        var bottom = getHeight() - 2 * textPaint.getTextSize();
        var width = getWidth() - left;
        var height = bottom - top;
        var range = max - min;
        for (var label : labels) {
            var y = (float) (top + (max - label) / range * height);
            canvas.drawLine(left, y, getWidth(), y, gridPaint);
            canvas.drawText(Formatters.money(currencySymbol, label), 0, y + textPaint.getTextSize() / 3, textPaint);
        }

        // The balance line with a fill to the zero line, red below zero
        path.reset();
        for (var i = 0; i < points.size(); i++) {
            var x = left + (float) i / (points.size() - 1) * width;
            var y = (float) (top + (max - points.get(i).balance()) / range * height);
            if (i == 0)
                path.moveTo(x, y);
            else
                path.lineTo(x, y);
        }
        var zeroY = (float) (top + max / range * height);
        fillPath.set(path);
        fillPath.lineTo(getWidth(), zeroY);
        fillPath.lineTo(left, zeroY);
        fillPath.close();
        canvas.save();
        canvas.clipRect(0, 0, getWidth(), zeroY);
        canvas.drawPath(fillPath, fillPaint);
        canvas.drawPath(path, linePaint);
        canvas.restore();
        canvas.save();
        canvas.clipRect(0, zeroY, getWidth(), getHeight());
        canvas.drawPath(fillPath, negativeFillPaint);
        canvas.drawPath(path, negativeLinePaint);
        canvas.restore();

        // The first and last date below
        var firstDate = points.get(0).date();
        var lastDate = points.get(points.size() - 1).date();
        canvas.drawText(firstDate, left, getHeight() - textPaint.getTextSize() / 2, textPaint);
        canvas.drawText(lastDate, getWidth() - textPaint.measureText(lastDate),
            getHeight() - textPaint.getTextSize() / 2, textPaint);
    }
}
