/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

//! A native desktop webview wrapper for the Strepen website

#![cfg_attr(all(windows, not(debug_assertions)), windows_subsystem = "windows")]

#[cfg(not(any(target_os = "macos", windows)))]
compile_error!("The Strepen desktop app only supports Windows and macOS");

use bwebview::{InjectionTime, WebviewBuilder};
use bwindow::{EventLoopBuilder, LogicalSize, WindowBuilder};

const STREPEN_URL: &str = "https://stam.diekantankys.nl/";

// Make the website feel more like a native app
const APP_SCRIPT: &str = r#"
const style = document.createElement('style');
style.innerHTML = `
    html {
        overscroll-behavior: none;
    }
`;
document.documentElement.appendChild(style);
window.addEventListener('contextmenu', (event) => {
    if (!event.target.closest('input, textarea, [contenteditable]')) event.preventDefault();
});
"#;

fn main() {
    let event_loop = EventLoopBuilder::new()
        .app_id("nl", "plaatsoft", "Strepen")
        .build();

    let window = WindowBuilder::new()
        .title("Strepen")
        .size(LogicalSize::new(1280.0, 720.0))
        .min_size(LogicalSize::new(640.0, 480.0))
        .center()
        .remember_window_state()
        .build();

    let mut webview = WebviewBuilder::new(&window).load_url(STREPEN_URL).build();
    webview.evaluate_script(APP_SCRIPT);
    webview.add_user_script(APP_SCRIPT, InjectionTime::DocumentStart);

    event_loop.run(move |_| {
        let _keep_alive = (&window, &webview);
    });
}
