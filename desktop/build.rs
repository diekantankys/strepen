/*
 * Copyright (c) 2021-2026 Bastiaan van der Plaat
 *
 * SPDX-License-Identifier: MIT
 */

fn main() {
    if std::env::var("CARGO_CFG_TARGET_OS").expect("CARGO_CFG_TARGET_OS not set") == "windows" {
        println!("cargo:rerun-if-changed=meta/windows");
        let version = env!("CARGO_PKG_VERSION");
        let manifest = include_str!("meta/windows/app.manifest").replace("@VERSION@", &format!("{version}.0"));
        winresource::WindowsResource::new()
            .set("ProductName", "Strepen")
            .set("FileDescription", "Strepen")
            .set("CompanyName", "PlaatSoft")
            .set("LegalCopyright", "Copyright © 2021-2026 PlaatSoft")
            .set_icon("meta/windows/icon.ico")
            .set_manifest(&manifest)
            .compile()
            .expect("failed to compile Windows resources");
    }
}
