/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.components;

import java.util.ArrayList;
import java.util.List;
import java.util.regex.Pattern;

import android.graphics.Typeface;
import android.os.Build;
import android.text.Editable;
import android.text.Html;
import android.text.Layout;
import android.text.Spannable;
import android.text.SpannableStringBuilder;
import android.text.Spanned;
import android.text.TextPaint;
import android.text.TextUtils;
import android.text.method.LinkMovementMethod;
import android.text.style.BackgroundColorSpan;
import android.text.style.BulletSpan;
import android.text.style.ImageSpan;
import android.text.style.QuoteSpan;
import android.text.style.RelativeSizeSpan;
import android.text.style.StyleSpan;
import android.text.style.TabStopSpan;
import android.text.style.TypefaceSpan;
import android.widget.TextView;

import nl.plaatsoft.strepen.R;

import org.xml.sax.XMLReader;

// Shows the markdown HTML of the server as styled text with clickable links
public class HtmlText {
    private static final float BLOCK_GAP_SIZE = 0.5f;
    private static final Pattern TABLE_WHITESPACE =
        Pattern.compile("\\s*(</?(?:table|thead|tbody|tr|th|td)\\b[^>]*>)\\s*");

    private HtmlText() {}

    public static void set(TextView textView, String html) {
        var context = textView.getContext();
        var density = context.getResources().getDisplayMetrics().density;
        var accentColor = context.getColor(R.color.accent_color);

        // Blocks get an empty line between them, list items only a line break
        var tables = new TableHandler();
        var text = new SpannableStringBuilder(Html.fromHtml(TABLE_WHITESPACE.matcher(html).replaceAll("$1"),
            Html.FROM_HTML_SEPARATOR_LINE_BREAK_LIST_ITEM, null, tables));
        for (var table : tables.ranges)
            alignTable(text, table[0], table[1], textView.getPaint(), (int) (16 * density));

        // Images are not shown
        for (var span : text.getSpans(0, text.length(), ImageSpan.class)) {
            text.delete(text.getSpanStart(span), text.getSpanEnd(span));
            text.removeSpan(span);
        }

        // Style the bullets, quotes and code with the theme colors
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.P) {
            for (var span : text.getSpans(0, text.length(), BulletSpan.class))
                replaceSpan(text, span, new BulletSpan((int) (8 * density), accentColor, (int) (3 * density)));
            for (var span : text.getSpans(0, text.length(), QuoteSpan.class))
                replaceSpan(text, span, new QuoteSpan(accentColor, (int) (4 * density), (int) (12 * density)));
        }
        for (var span : text.getSpans(0, text.length(), TypefaceSpan.class)) {
            if ("monospace".equals(span.getFamily()))
                text.setSpan(new BackgroundColorSpan(context.getColor(R.color.loading_color)), text.getSpanStart(span),
                    text.getSpanEnd(span), Spanned.SPAN_EXCLUSIVE_EXCLUSIVE);
        }

        // Trim and make the empty lines between blocks half as high
        while (text.length() > 0 && Character.isWhitespace(text.charAt(text.length() - 1)))
            text.delete(text.length() - 1, text.length());
        while (text.length() > 0 && Character.isWhitespace(text.charAt(0)))
            text.delete(0, 1);
        for (var i = 1; i < text.length(); i++) {
            if (text.charAt(i - 1) == '\n' && text.charAt(i) == '\n')
                text.setSpan(new RelativeSizeSpan(BLOCK_GAP_SIZE), i, i + 1, Spanned.SPAN_EXCLUSIVE_EXCLUSIVE);
        }

        textView.setText(text);
        textView.setMovementMethod(LinkMovementMethod.getInstance());
    }

    // Put each table cell on a tab stop after the widest cell of its column
    private static void alignTable(SpannableStringBuilder text, int start, int end, TextPaint paint, int gap) {
        var columnWidths = new ArrayList<Float>();
        var lineStart = start;
        while (lineStart < end) {
            var lineEnd = TextUtils.indexOf(text, '\n', lineStart, end);
            if (lineEnd == -1)
                lineEnd = end;
            var cellStart = lineStart;
            for (var column = 0; cellStart <= lineEnd; column++) {
                var cellEnd = TextUtils.indexOf(text, '\t', cellStart, lineEnd);
                if (cellEnd == -1)
                    cellEnd = lineEnd;
                var width = Layout.getDesiredWidth(text, cellStart, cellEnd, paint);
                if (column == columnWidths.size())
                    columnWidths.add(width);
                else if (width > columnWidths.get(column))
                    columnWidths.set(column, width);
                cellStart = cellEnd + 1;
            }
            lineStart = lineEnd + 1;
        }
        var stop = 0f;
        for (var i = 0; i < columnWidths.size() - 1; i++) {
            stop += columnWidths.get(i) + gap;
            text.setSpan(new TabStopSpan.Standard((int) stop), start, end, Spanned.SPAN_EXCLUSIVE_EXCLUSIVE);
        }
    }

    // Html does not know tables: rows become lines, cells are separated by tabs and header cells are bold
    private static class TableHandler implements Html.TagHandler {
        final List<int[]> ranges = new ArrayList<>();
        private int tableStart;
        private int headerStart;
        private boolean firstCell;

        @Override
        public void handleTag(boolean opening, String tag, Editable output, XMLReader xmlReader) {
            switch (tag) {
                case "table" -> {
                    if (opening) {
                        if (output.length() > 0 && output.charAt(output.length() - 1) != '\n')
                            output.append('\n');
                        tableStart = output.length();
                    } else {
                        ranges.add(new int[] {tableStart, output.length()});
                        output.append('\n');
                    }
                }
                case "tr" -> {
                    if (opening)
                        firstCell = true;
                    else
                        output.append('\n');
                }
                case "td", "th" -> {
                    if (opening) {
                        if (!firstCell)
                            output.append('\t');
                        firstCell = false;
                        headerStart = output.length();
                    } else if (tag.equals("th")) {
                        output.setSpan(new StyleSpan(Typeface.BOLD), headerStart, output.length(),
                            Spanned.SPAN_EXCLUSIVE_EXCLUSIVE);
                    }
                }
                default -> {
                }
            }
        }
    }

    private static void replaceSpan(Spannable text, Object oldSpan, Object newSpan) {
        text.setSpan(newSpan, text.getSpanStart(oldSpan), text.getSpanEnd(oldSpan), text.getSpanFlags(oldSpan));
        text.removeSpan(oldSpan);
    }
}
