/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

package nl.plaatsoft.strepen.activities;

import java.io.ByteArrayInputStream;
import java.io.ByteArrayOutputStream;
import java.io.IOException;
import java.util.Map;

import android.app.Activity;
import android.content.Context;
import android.content.Intent;
import android.graphics.Bitmap;
import android.graphics.BitmapFactory;
import android.graphics.ImageDecoder;
import android.graphics.Matrix;
import android.media.ExifInterface;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.util.Log;
import android.view.View;
import android.widget.ImageView;
import android.widget.TextView;
import androidx.activity.result.ActivityResultLauncher;
import androidx.activity.result.contract.ActivityResultContracts;

import nl.plaatsoft.android.fetch.FetchDataTask;
import nl.plaatsoft.android.material.EdgeToEdgeUtils;
import nl.plaatsoft.android.material.Snackbar;
import nl.plaatsoft.strepen.Api;
import nl.plaatsoft.strepen.Config;
import nl.plaatsoft.strepen.R;
import nl.plaatsoft.strepen.components.Gifs;
import nl.plaatsoft.strepen.components.Images;
import nl.plaatsoft.strepen.components.UserEdit;
import nl.plaatsoft.strepen.models.User;

import org.jspecify.annotations.Nullable;

// Change the avatar or the thanks gif of the user
public class ImageActivity extends BaseActivity {
    public static final String TYPE_AVATAR = "avatar";
    public static final String TYPE_THANKS = "thanks";
    private static final int AVATAR_SIZE = 512;
    private static final int AVATAR_QUALITY = 75;

    private String type = TYPE_AVATAR;
    private final ActivityResultLauncher<String> pickLauncher =
        registerForActivityResult(new ActivityResultContracts.GetContent(), uri -> {
            if (uri != null)
                uploadPicked(uri);
        });
    private final ActivityResultLauncher<Intent> giphyLauncher =
        registerForActivityResult(new ActivityResultContracts.StartActivityForResult(), result -> {
            var data = result.getData();
            var url = data != null ? data.getStringExtra("url") : null;
            if (result.getResultCode() == Activity.RESULT_OK && url != null)
                uploadGiphy(url);
        });

    public static void start(Context context, String type) {
        context.startActivity(new Intent(context, ImageActivity.class).putExtra("type", type));
    }

    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        var typeExtra = getIntent().getStringExtra("type");
        if (typeExtra != null)
            type = typeExtra;
        var isAvatar = type.equals(TYPE_AVATAR);
        setContentView(R.layout.activity_image);
        EdgeToEdgeUtils.applyWindowInsets(getWindow(), findViewById(R.id.image_scroll));
        findViewById(R.id.image_back_button).setOnClickListener(view -> finish());
        ((TextView) findViewById(R.id.image_title_label))
            .setText(isAvatar ? R.string.avatar_title : R.string.thanks_title);

        TextView uploadButton = findViewById(R.id.image_upload_button);
        uploadButton.setText(isAvatar ? R.string.avatar_upload_button : R.string.thanks_upload_button);
        uploadButton.setOnClickListener(view -> pickLauncher.launch(isAvatar ? "image/*" : "image/gif"));
        var searchButton = findViewById(R.id.image_search_button);
        searchButton.setVisibility(!isAvatar && !Config.GIPHY_API_KEY.isEmpty() ? View.VISIBLE : View.GONE);
        searchButton.setOnClickListener(view -> giphyLauncher.launch(new Intent(this, GiphyActivity.class)));
        TextView deleteButton = findViewById(R.id.image_delete_button);
        deleteButton.setText(isAvatar ? R.string.avatar_delete_button : R.string.thanks_delete_button);
        deleteButton.setOnClickListener(view -> save(api.request("POST", UserEdit.path(api), Map.of(type, "null"))));

        // The avatar is shown as a circle like everywhere else
        if (isAvatar)
            findViewById(R.id.image_image).setBackgroundResource(R.drawable.circle_background);
        api.loadUser(false, this::show, exception -> finish());
    }

    // The server returns the url of the default image when the user has none
    private void show(User user) {
        api.loadServerSettings(serverSettings -> {
            var isAvatar = type.equals(TYPE_AVATAR);
            var url = isAvatar ? user.avatar : user.thanks;
            show(url, url.equals(isAvatar ? serverSettings.defaultUserAvatar : serverSettings.defaultUserThanks));
        }, exception -> finish());
    }

    private void show(String url, boolean isDefault) {
        var isAvatar = type.equals(TYPE_AVATAR);
        ((TextView) findViewById(R.id.image_message_label))
            .setText(isAvatar ? (isDefault ? R.string.avatar_default_label : R.string.avatar_has_label)
                              : (isDefault ? R.string.thanks_default_label : R.string.thanks_has_label));
        findViewById(R.id.image_delete_button).setVisibility(isDefault ? View.GONE : View.VISIBLE);
        ImageView image = findViewById(R.id.image_image);
        if (isAvatar)
            Images.load(image, url);
        else
            Gifs.load(image, url);
    }

    // An avatar is cropped and resized to a small square jpeg, a gif is uploaded as is, both off the main thread
    private void uploadPicked(Uri uri) {
        findViewById(R.id.image_loading).setVisibility(View.VISIBLE);
        new Thread(() -> {
            try {
                var part = type.equals(TYPE_AVATAR)
                    ? new Api.FilePart(type, "avatar.jpg", "image/jpeg", avatarJpeg(uri))
                    : new Api.FilePart(type, "thanks.gif", "image/gif", readAll(uri));
                runOnUiThread(() -> upload(part));
            } catch (IOException | RuntimeException | OutOfMemoryError exception) {
                // A broken or very big picture can also fail while decoding
                Log.e(getPackageName(), "Can't read picked image", exception);
                runOnUiThread(this::showError);
            }
        }).start();
    }

    private byte[] readAll(Uri uri) throws IOException {
        try (var inputStream = getContentResolver().openInputStream(uri)) {
            if (inputStream == null)
                throw new IOException("Can't open " + uri);
            return inputStream.readAllBytes();
        }
    }

    private byte[] avatarJpeg(Uri uri) throws IOException {
        var bitmap = decodeUpright(uri);
        var size = Math.min(bitmap.getWidth(), bitmap.getHeight());
        var square =
            Bitmap.createBitmap(bitmap, (bitmap.getWidth() - size) / 2, (bitmap.getHeight() - size) / 2, size, size);
        var scaled = Bitmap.createScaledBitmap(square, AVATAR_SIZE, AVATAR_SIZE, true);
        var outputStream = new ByteArrayOutputStream();
        scaled.compress(Bitmap.CompressFormat.JPEG, AVATAR_QUALITY, outputStream);
        return outputStream.toByteArray();
    }

    // Decode a camera photo not much bigger than the avatar size and turned like it was taken
    private Bitmap decodeUpright(Uri uri) throws IOException {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.P) {
            return ImageDecoder.decodeBitmap(
                ImageDecoder.createSource(getContentResolver(), uri), (decoder, info, source) -> {
                    var size = info.getSize();
                    decoder.setTargetSampleSize(sampleSize(size.getWidth(), size.getHeight()));
                    decoder.setAllocator(ImageDecoder.ALLOCATOR_SOFTWARE);
                });
        }
        var data = readAll(uri);
        var options = new BitmapFactory.Options();
        options.inJustDecodeBounds = true;
        BitmapFactory.decodeByteArray(data, 0, data.length, options);
        options.inJustDecodeBounds = false;
        options.inSampleSize = sampleSize(options.outWidth, options.outHeight);
        var bitmap = BitmapFactory.decodeByteArray(data, 0, data.length, options);
        if (bitmap == null)
            throw new IOException("Can't decode " + uri);
        var degrees = switch (new ExifInterface(new ByteArrayInputStream(data))
                .getAttributeInt(ExifInterface.TAG_ORIENTATION, ExifInterface.ORIENTATION_NORMAL)) {
            case ExifInterface.ORIENTATION_ROTATE_90 -> 90;
            case ExifInterface.ORIENTATION_ROTATE_180 -> 180;
            case ExifInterface.ORIENTATION_ROTATE_270 -> 270;
            default -> 0;
        };
        if (degrees == 0)
            return bitmap;
        var matrix = new Matrix();
        matrix.postRotate(degrees);
        return Bitmap.createBitmap(bitmap, 0, 0, bitmap.getWidth(), bitmap.getHeight(), matrix, true);
    }

    private static int sampleSize(int width, int height) {
        var sampleSize = 1;
        while (Math.min(width, height) / (sampleSize * 2) >= AVATAR_SIZE)
            sampleSize *= 2;
        return sampleSize;
    }

    private void uploadGiphy(String url) {
        findViewById(R.id.image_loading).setVisibility(View.VISIBLE);
        FetchDataTask.with(this)
            .load(url)
            .then(data -> upload(new Api.FilePart(type, "thanks.gif", "image/gif", data)), exception -> showError())
            .fetch();
    }

    private void upload(Api.FilePart file) {
        save(api.request(UserEdit.path(api), Map.of(), file));
    }

    private void save(FetchDataTask task) {
        var isAvatar = type.equals(TYPE_AVATAR);
        var loading = findViewById(R.id.image_loading);
        loading.setVisibility(View.VISIBLE);
        api.fetch(task, api::parseEditedUser, user -> {
            loading.setVisibility(View.GONE);
            show(user);
            Snackbar
                .make(loading, isAvatar ? R.string.avatar_saved_message : R.string.thanks_saved_message,
                    Snackbar.LENGTH_SHORT)
                .show();
        }, exception -> showError());
    }

    private void showError() {
        var loading = findViewById(R.id.image_loading);
        loading.setVisibility(View.GONE);
        Snackbar
            .make(loading, type.equals(TYPE_AVATAR) ? R.string.avatar_error_message : R.string.thanks_error_message,
                Snackbar.LENGTH_LONG)
            .show();
    }
}
