<?php

return [
    // Search Header blade component
    'search_header.query' => 'Zoek naar :item.name...',
    'search_header.search' => 'Zoeken',

    // Notifications livewire component
    'notifications.empty' => 'Geen ongelezen notificaties',

    'notifications.new_deposit_header' => 'Nieuwe storting',
    'notifications.new_deposit_start' => 'U heeft een nieuwe storting ontvangen van',
    'notifications.new_deposit_end' => 'op',

    'notifications.new_post_header' => 'Nieuw nieuws bericht',
    'notifications.new_post_text' => 'Een nieuw bericht genaamd \':post.title\' is te vinden op de home pagina van :post.created_at',

    'notifications.low_balance_header' => 'Balans te laag',
    'notifications.low_balance_start' => 'Jouw balans van',
    'notifications.low_balance_end' => 'is te laag stort wat geld om uw schuld te vereffen',

    'notifications.new_transaction_header' => 'Nieuwe transactie',
    'notifications.new_transaction_start' => 'Er is een transactie gedaan van',
    'notifications.new_transaction_end' => 'op',

    // User Chooser livewire component
    'user_chooser.user' => 'Gebruiker',
    'user_chooser.search_user' => 'Zoek een gebruiker...',
    'user_chooser.search_by_user' => 'Zoek op gebruiker...',
    'user_chooser.empty' => 'Geen gebruikers gevonden!',
    'user_chooser.empty_error' => 'U moet een gebruiker selecteren',
    'user_chooser.anonymous' => 'Anoniem',

    // Product Chooser livewire component
    'product_chooser.product' => 'Product',
    'product_chooser.search_product' => 'Zoek een product...',
    'product_chooser.search_by_product' => 'Zoek op product...',
    'product_chooser.empty' => 'Geen producten gevonden!',
    'product_chooser.empty_error' => 'U moet een product selecteren',

    // Products Chooser livewire component
    'products_chooser.products' => 'Producten',
    'products_chooser.products_help' => 'U heeft nog geen enkel product toegevoegd!',
    'products_chooser.search_product' => 'Zoek een product...',
    'products_chooser.add_product' => 'Voeg product toe',
    'products_chooser.empty' => 'Geen producten gevonden!',
    'products_chooser.minor' => 'Er zijn minder producten beschikbaar omdat je minderjarig bent',
    'products_chooser.price' => 'Prijs',
    'products_chooser.amount' => 'Hoeveelheid',
    'products_chooser.vouchers' => ':amount× voucher',
    'products_chooser.empty_error' => 'U moet minstens een product selecteren',

    // Products Amounts blade component
    'products_amounts.vouchers' => ':amount× voucher',

    // Transaction Type Chooser blade component
    'transaction_type_chooser_all' => 'Alle transacties',
    'transaction_type_chooser_transaction' => 'Transacties alleen',
    'transaction_type_chooser_deposit' => 'Stortingen alleen',
    'transaction_type_chooser_payment' => 'Betalingen alleen',

    // Transaction Created Modal blade component
    'transaction_created_modal_header' => 'Uw transactie is opgeslagen',
    'transaction_created_modal_thanks' => ':user.firstname, bedankt!',
    'transaction_created_modal_new_balance' => 'Jouw nieuwe balans',
    'transaction_created_modal_close' => 'Sluiten',
];
