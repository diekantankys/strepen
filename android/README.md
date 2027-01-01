# Strepen Android App

A native Android app for the Strepen system, written in Java with the Material 3 libraries of [bron](https://github.com/bplaat/bron) and built with [bob](https://github.com/bplaat/bron/tree/master/tools/bob).

## Features

- Stripe products with the amount of each product and see the thanks GIF of your account afterwards
- Read, search, like and dislike posts and read, write, like and delete comments with replies
- See your stripe history, balance and balance history chart with stats
- Push notifications and an in-app list of notifications for new posts, deposits, transactions and a low balance
- The leaderboards with live stats, when enabled on the server
- See the products your vouchers still pay for and play the games of the website fullscreen
- Change your details, password, avatar and thanks GIF, with a Giphy search when a Giphy API key is configured
- Choose between the configured servers or enter the website address and API key of any other Strepen server
- English and Dutch translations and a light and dark theme
- In-app updates when installed from Google Play, otherwise an update alert for new GitHub releases

## Building

Copy `.env.example` to `.env` and fill in the servers and optional Giphy API key, the servers are a `;` separated list
of `name|url|api_key` entries. Keep the value in double quotes, because a server name can contain a `'`.

Push notifications use Firebase Cloud Messaging and are optional: fill in the `FIREBASE_*` values with those of the
`google-services.json` of the Android app in your Firebase project. The server sends them when its
`FIREBASE_CREDENTIALS` is set to the service account JSON of the same project.

```sh
cp .env.example .env
bob build    # Build target/debug/strepen-2.2.1.apk
bob run      # Build and run on a connected device or emulator
```

## License

Copyright © 2021-2026 [Bastiaan van der Plaat](https://bplaat.nl/)

Licensed under the [MIT](../LICENSE) license.
