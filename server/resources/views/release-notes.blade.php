@component('layouts.app')
    @slot('title', __('release-notes.title'))
    <div class="container">
        <h1 class="title">@lang('release-notes.header')</h1>

        <div class="box content">
            <h2 class="title is-4">Version 1.8.3</h2>
            <p><i>Released at 2027-01-01 with <a href="https://github.com/diekantankys/strepen/commit/935ed97f75f26bf61591bc5ca0214210b795af5d" target="_blank" rel="noreferrer">this commit</a></i></p>
            <ul>
                <li>Play Kroegpoker against Roos at a 3D table and win product vouchers for winning hands</li>
                <li>Let managers choose the vouchers for each hand and estimate the price per hand from a target payout</li>
                <li>Show gambling leaderboards in the apps and hide them and paid games from minors on the website and in the apps</li>
                <li>Let only managers change a minor's birthday in the apps</li>
                <li>Apply the configured minimum balance to game purchases</li>
                <li>Hide the chances of winning from players in Kratrace and Spin the Wheel</li>
                <li>Show the price on the play buttons of Kroegpoker, Kratrace and Spin the Wheel</li>
            </ul>
        </div>

        <div class="box content">
            <h2 class="title is-4">Version 1.8.2</h2>
            <p><i>Released at 2027-01-01 with <a href="https://github.com/diekantankys/strepen/commit/b8bc99955e8ba030b3c9f46d200dcc1d830e9c57" target="_blank" rel="noreferrer">this commit</a></i></p>
            <ul>
                <li>Add the Finger Picker: everybody puts a finger on the screen and it picks who is chosen or makes teams</li>
                <li>Play Flappy Flügel and Kratje Hop with two players side by side on a computer, with a ghost of the other player and the scores saved for both</li>
                <li>Show the biggest gambling addicts and the luckiest guys on the leaderboards</li>
                <li>Let the apps show new leaderboards without an update</li>
                <li>Make the website faster with lighter game images and images that only load when you scroll to them</li>
                <li>Make the website easier to use on phones with a user menu, compact cards, scrollable tables and readable charts in the dark theme</li>
                <li>Show the games in the apps in your own language</li>
                <li>Let the games in the Android app fill the whole screen, with the buttons out of the way of the camera</li>
            </ul>
        </div>

        <div class="box content">
            <h2 class="title is-4">Version 1.8.1</h2>
            <p><i>Released at 2026-12-31 with <a href="https://github.com/diekantankys/strepen/commit/6835bb27d32c99aac50f6f2e47164e98f43abc44" target="_blank" rel="noreferrer">this commit</a></i></p>
            <ul>
                <li>Add the Biertje vs Wijntje game</li>
                <li>Add a games menu to the navbar to quickly start a game</li>
                <li>Show product photos, a winner screen and clearly if you win or lose in Spin the Wheel and Kratrace</li>
                <li>Make the levels of Kratje Hop fairer and redraw its character</li>
                <li>The apps can show your vouchers and play the games</li>
            </ul>
        </div>

        <div class="box content">
            <h2 class="title is-4">Version 1.8.0</h2>
            <p><i>Released at 2026-12-31 with <a href="https://github.com/diekantankys/strepen/commit/9714c5a2c57dec7f618b3c92ef9fe3e65c47bfa4" target="_blank" rel="noreferrer">this commit</a></i></p>
            <ul>
                <li>Add vouchers that pay for products, managers can give them on the new vouchers admin page</li>
                <li>Add the Spin the Wheel and Kratrace games where vouchers can be won</li>
                <li>Add the Kateralarm game</li>
                <li>Add the Wheel of Names to pick somebody at random</li>
                <li>Redesign Flappy Flügel and Kratje Hop</li>
                <li>Remove the Wanted game</li>
                <li>Improve the security and the logging of the server</li>
            </ul>
        </div>

        <div class="box content">
            <h2 class="title is-4">Version 1.7.1</h2>
            <p><i>Released at 2026-12-30 with <a href="https://github.com/diekantankys/strepen/commit/6b2a10b47e9712c344c082757f45dbb0bdb93dd2" target="_blank" rel="noreferrer">this commit</a></i></p>
            <ul>
                <li>Fix push notifications not arriving</li>
                <li>Fix the weekly low balance notifications not being sent</li>
                <li>Fix the balances when saving transactions</li>
                <li>Fix the start date of the product chart</li>
                <li>Fix the kiosk page</li>
                <li>Improve the security of logging in and the admin pages</li>
            </ul>
        </div>

        <div class="box content">
            <h2 class="title is-4">Version 1.7.0</h2>
            <p><i>Released at 2026-12-26 with <a href="https://github.com/diekantankys/strepen/commit/4839f25735b8a6d06c731d2dd28666cce909f5f6" target="_blank" rel="noreferrer">this commit</a></i></p>
            <ul>
                <li>Add a new Android app with leaderboards and a balance history chart</li>
                <li>Add one new desktop app for macOS and Windows</li>
                <li>Add a setting to choose whether you get push notifications</li>
                <li>Fix the year range of the leaderboards</li>
            </ul>
        </div>

        <div class="box content">
            <h2 class="title is-4">Version 1.6.0</h2>
            <p><i>Released at 2026-08-27 with <a href="https://github.com/diekantankys/strepen/commit/496ae44ae81b02c2a5db30bec4ad2e3c84a72484" target="_blank" rel="noreferrer">this commit</a></i></p>
            <ul>
                <li>Add games page, score system and Flappy Flügel game</li>
                <li>Add Kratje Hop and Wantend games</li>
                <li>Add posts comments system</li>
                <li>Add fine grade notification settings</li>
                <li>Add mobile push notification support</li>
                <li>Various bug fixes</li>
            </ul>
        </div>

        <div class="box content">
            <h2 class="title is-4">Version 1.5.0</h2>
            <p><i>Released at 2026-06-25 with <a href="https://github.com/diekantankys/strepen/commit/87f4c916f0836c6717ec67dce0cd14b2c73e2866" target="_blank" rel="noreferrer">this commit</a></i></p>
            <ul>
                <li>Add live stats to leaderboards page</li>
                <li>Add users amount input to leaderboards page</li>
                <li>Add admin settings multiple beer, soda and snack products chooser</li>
                <li>Fix bug where transactions products current price was not correctly saved</li>
                <li>Add support for admin to set custom product prices in transaction and inventory</li>
                <li>Remove the word 'new' from welcome page</li>
                <li>Add totals section to leaderboards page</li>
                <li>Fixed some issue with PHP 8.5</li>
                <li>Add PHP linting to GitHub actions CI</li>
                <li>Remove unused email_verified_at column from users table</li>
                <li>Upgrade to Laravel 13 and Livewire 4 and other used libraries</li>
                <li>Fixed other small bugs</li>
            </ul>
        </div>

        <div class="box content">
            <h2 class="title is-4">Version 1.4.0</h2>
            <p><i>Released at 2025-10-01 with <a href="https://github.com/diekantankys/strepen/commit/000a247a4a1b195f6179c67474d61c967816505d" target="_blank" rel="noreferrer">this commit</a></i></p>
            <ul>
                <li>Added release notes page</li>
                <li>Refactor small portions of the codebase</li>
                <li>Add name and balance to transaction created modal</li>
                <li>Moved some hard id constants to settings</li>
                <li>Made leaderboards page more secure</li>
                <li>Fixed some column width issues on smaller screens</li>
                <li>Upgraded to Laravel 10 and also to PHP 8.2</li>
                <li>Updated to Bulma 1.0 with real dark theme support</li>
                <li>Add new default theme option system</li>
                <li>Fixed many bugs</li>
            </ul>
        </div>

        <div class="box content">
            <h2 class="title is-4">Version 1.3.0</h2>
            <p><i>Released at 2022-05-17 with <a href="https://github.com/diekantankys/strepen/commit/291c2d097279c66e5100596fdbf7bec0fa7ed626" target="_blank" rel="noreferrer">this commit</a></i></p>
            <ul>
                <li>Add arrow keys support to custom dropdown elements</li>
                <li>Food transactions are now generic payment transactions</li>
                <li>Add users export to text dialog</li>
                <li>Add PHP linter to the project for higher code quality control</li>
                <li>You can now like and dislikes post images</li>
                <li>Fixed many bugs</li>
            </ul>
        </div>

        <div class="box content">
            <h2 class="title is-4">Version 1.2.0</h2>
            <p><i>Released at 2022-01-16 with <a href="https://github.com/diekantankys/strepen/commit/0f6ec4bf0753b20db4d08de09fca9bc8ee664f29" target="_blank" rel="noreferrer">this commit</a></i></p>
            <ul>
                <li>Refactor small portions of the codebase</li>
                <li>Added more routes to the REST API for the mobile app</li>
                <li>Posts can now contain images</li>
                <li>Added show dedicate post page for email links</li>
                <li>Made the layout of the website better</li>
                <li>Fixed many bugs</li>
            </ul>
        </div>

        <div class="box content">
            <h2 class="title is-4">Version 1.1.0</h2>
            <p><i>Released at 2021-10-30 with <a href="https://github.com/diekantankys/strepen/commit/291b26282ec29dfc6eb5e5553ca8c09b1bcbf1be" target="_blank" rel="noreferrer">this commit</a></i></p>
            <ul>
                <li>Refactor small portions of the codebase</li>
                <li>Made the layout of the website better</li>
                <li>Fixed many bugs</li>
            </ul>
        </div>

        <div class="box content">
            <h2 class="title is-4">Version 0.5.0</h2>
            <p><i>Released at 2021-09-14 with <a href="https://github.com/diekantankys/strepen/commit/fcd731f6926ab03640f60bf5c328942b8f8cc971" target="_blank" rel="noreferrer">this commit</a></i></p>
            <ul>
                <li>Created the new Strepen System website in Laravel with Livewire</li>
                <li>Auth system with accounts from previous strepen system</li>
                <li>Admin accounts can manage products and inventory and users can stripe products</li>
                <li>Users can view there past transactions and a graph of there balance history</li>
            </ul>
        </div>
    </div>
@endcomponent
