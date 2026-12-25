# Strepen Desktop App

A [stam.diekantankys.nl](https://stam.diekantankys.nl/) webview wrapper for macOS and Windows, written in Rust with the
[bwebview](https://github.com/bplaat/bron/tree/master/lib/ui/bwebview) library of [bron](https://github.com/bplaat/bron).

## Building

```sh
bob run                       # Build and run the app
bob build --release           # Build a macOS app bundle or a Windows MSIX package
bob build --release --dmg     # Build a macOS app bundle and DMG installer
bob build --release --nsis    # Build a Windows app and NSIS setup wizard
```

## License

Copyright © 2021-2026 [Bastiaan van der Plaat](https://bplaat.nl/)

Licensed under the [MIT](../LICENSE) license.
