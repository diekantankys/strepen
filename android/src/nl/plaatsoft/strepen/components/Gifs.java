/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.components;

import java.io.IOException;
import java.nio.ByteBuffer;

import android.graphics.BitmapFactory;
import android.graphics.ImageDecoder;
import android.graphics.drawable.AnimatedImageDrawable;
import android.os.Build;
import android.util.Log;
import android.widget.ImageView;

import nl.plaatsoft.android.fetch.FetchDataTask;
import nl.plaatsoft.strepen.R;

// Shows an animated gif, Android 8 has no animated image decoder so it shows the first frame
public class Gifs {
    private Gifs() {}

    public static void load(ImageView imageView, String url) {
        imageView.setImageDrawable(null);
        imageView.setTag(R.id.gif_url_tag, url);
        FetchDataTask.with(imageView.getContext())
            .load(url)
            .withCache()
            .then(
                data
                -> {
                    if (url.equals(imageView.getTag(R.id.gif_url_tag)))
                        show(imageView, data);
                },
                exception -> Log.e(imageView.getContext().getPackageName(), "Can't load gif", exception))
            .fetch();
    }

    public static void show(ImageView imageView, byte[] data) {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.P) {
            try {
                var drawable = ImageDecoder.decodeDrawable(ImageDecoder.createSource(ByteBuffer.wrap(data)));
                imageView.setImageDrawable(drawable);
                if (drawable instanceof AnimatedImageDrawable animatedDrawable)
                    animatedDrawable.start();
            } catch (IOException exception) {
                Log.e(imageView.getContext().getPackageName(), "Can't decode gif", exception);
            }
        } else {
            imageView.setImageBitmap(BitmapFactory.decodeByteArray(data, 0, data.length));
        }
    }
}
