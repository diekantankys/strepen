<?php

namespace App\Helpers;

use App\Models\Inventory;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Leaderboards
{
    public const RANGES = ['month_to_date', 'month', 'half_year', 'year', 'two_year', 'five_year', 'ten_year', 'everything'];

    // The live stats use the transactions of the last hours
    private const LIVE_HOURS = 6;

    public static function normalizeRange($range): ?string
    {
        return in_array($range, self::RANGES, true) ? $range : null;
    }

    public static function oldestItemDate(): string
    {
        $firstTransaction = Transaction::orderBy('created_at')->first();
        $firstInventory = Inventory::orderBy('created_at')->first();

        return date('Y-m-d', min(
            $firstTransaction != null ? $firstTransaction->created_at->getTimestamp() : time(),
            $firstInventory != null ? $firstInventory->created_at->getTimestamp() : time()
        ));
    }

    public static function startDate(?string $range, string $oldestItemDate): string
    {
        $day = 24 * 60 * 60;

        return match ($range) {
            'month_to_date' => date('Y-m-01'),
            'month' => date('Y-m-d', time() - 30 * $day),
            'half_year' => date('Y-m-d', time() - 182 * $day),
            'year' => date('Y-m-d', time() - 365 * $day),
            'two_year' => date('Y-m-d', time() - 2 * 365 * $day),
            'five_year' => date('Y-m-d', time() - 5 * 365 * $day),
            'ten_year' => date('Y-m-d', time() - 10 * 365 * $day),
            'everything' => $oldestItemDate,
            default => date('Y-01-01'),
        };
    }

    // The period of the change column: month, year or none for the short ranges
    public static function changePeriod(?string $range): ?string
    {
        if ($range == 'half_year' || $range == null || $range == 'year') {
            return 'month';
        }
        if ($range == 'two_year' || $range == 'five_year' || $range == 'ten_year' || $range == 'everything') {
            return 'year';
        }

        return null;
    }

    public static function get(?string $range, int $amountUsers): array
    {
        $range = self::normalizeRange($range);
        $amountUsers = max(1, min($amountUsers, 50));
        $oldestItemDate = self::oldestItemDate();
        $startDate = self::startDate($range, $oldestItemDate);
        $changePeriod = self::changePeriod($range);
        $changeDate = $changePeriod != null ? date('Y-m-d', time() - ($changePeriod == 'month' ? 30 : 365) * 24 * 60 * 60) : null;
        $liveDate = now()->subHours(self::LIVE_HOURS);

        $productIds = [
            'beer' => ParseProductIds::parse(Setting::get('product_beer_ids')),
            'soda' => ParseProductIds::parse(Setting::get('product_soda_ids')),
            'snacks' => ParseProductIds::parse(Setting::get('product_snack_ids')),
        ];
        $users = User::where('active', true)->where('id', '!=', 1)->get(); // Exclude the kiosk user

        // Live stats
        $live = [];
        $maxLiveHours = 1;
        foreach ($productIds as $name => $ids) {
            $amount = (int) self::productQuery($ids, $liveDate)->sum('amount');
            $firstPurchase = self::productQuery($ids, $liveDate)->min('transactions.created_at');
            $hours = $firstPurchase != null ? max(ceil(now()->diffInMinutes(Carbon::parse($firstPurchase), true) / 60), 1) : 1;
            $maxLiveHours = max($maxLiveHours, $hours);
            $live[$name] = ['amount' => $amount, 'per_hour' => (int) ceil($amount / $hours)];
        }
        $liveSpendings = self::spendingsPerUser($liveDate);
        $live['total_spend'] = round($liveSpendings->sum(), 2);
        $live['average_per_hour_spend'] = round($live['total_spend'] / $maxLiveHours, 2);
        $live['different_users'] = $liveSpendings->count();

        // Live best spenders
        $liveAmounts = array_map(fn ($ids) => self::amountsPerUser($ids, $liveDate), $productIds);
        $liveBestSpenders = self::rank($users, $amountUsers, fn ($user) => $liveSpendings[$user->id] ?? 0, 'spending')
            ->filter(fn ($user) => $user->spending > 0)->values()
            ->each(function ($user) use ($liveAmounts) {
                foreach ($liveAmounts as $name => $amounts) {
                    $user->{$name} = (int) ($amounts[$user->id] ?? 0);
                }
            });

        // Best product users
        $boards = [];
        foreach ($productIds as $name => $ids) {
            $amounts = self::amountsPerUser($ids, $startDate);
            $changes = $changeDate != null ? self::amountsPerUser($ids, $changeDate) : collect();
            $boards[$name] = self::rank($users, $amountUsers, fn ($user) => (int) ($amounts[$user->id] ?? 0), 'amount')
                ->each(fn ($user) => $user->change = $changeDate != null ? (int) ($changes[$user->id] ?? 0) : null);
        }

        // Money boards of the range, with the change of the last period
        $moneyBoard = function (Collection $totals, callable $perUser) use ($users, $amountUsers, $changeDate) {
            $changes = $changeDate != null ? $perUser($changeDate) : collect();

            return self::rank($users, $amountUsers, fn ($user) => round($totals[$user->id] ?? 0, 2), 'spending')
                ->each(fn ($user) => $user->change = $changeDate != null ? round($changes[$user->id] ?? 0, 2) : null);
        };

        // Best spenders
        $spendings = self::spendingsPerUser($startDate);
        $bestSpenders = $moneyBoard($spendings, self::spendingsPerUser(...));

        // The biggest gamblers stake the most money in the games, the luckiest players win the most prize value with them
        $gamblingBoard = fn (int $type, string $column) => $moneyBoard(self::gamblingPerUser($type, $column, $startDate),
            fn ($since) => self::gamblingPerUser($type, $column, $since))->filter(fn ($user) => $user->spending > 0)->values();
        $biggestGamblers = $gamblingBoard(Transaction::TYPE_PAYMENT, 'price');
        $luckiest = $gamblingBoard(Transaction::TYPE_VOUCHER, 'prize_cost_cents / 100.0');

        // Best and worst balances
        $balanceChanges = $changeDate != null ? self::balanceChangesPerUser($changeDate) : collect();
        $withBalanceChange = fn ($user) => $user->change = $changeDate != null ? round($balanceChanges[$user->id] ?? 0, 2) : null;
        $bestBalance = $users->sortByDesc('balance')->values()->slice(0, $amountUsers)->values()->each($withBalanceChange);
        $worstBalance = $users->sortBy('balance')->values()->slice(0, $amountUsers)->values()->each($withBalanceChange);

        // Totals
        $totals = array_map(fn ($ids) => (int) self::productQuery($ids, $startDate)->sum('amount'), $productIds);
        $totals['spend'] = round($spendings->sum(), 2);

        return [
            'range' => $range,
            'start_date' => $startDate,
            'oldest_item_date' => $oldestItemDate,
            'change_period' => $changePeriod,
            'product_ids_configured' => count($productIds['beer']) > 0 && count($productIds['soda']) > 0 && count($productIds['snacks']) > 0,
            'live' => $live,
            'live_best_spenders' => $liveBestSpenders,
            'best_beer' => $boards['beer'],
            'best_soda' => $boards['soda'],
            'best_snacks' => $boards['snacks'],
            'best_spenders' => $bestSpenders,
            'biggest_gamblers' => $biggestGamblers,
            'luckiest' => $luckiest,
            'best_balance' => $bestBalance,
            'worst_balance' => $worstBalance,
            'totals' => $totals,
        ];
    }

    // Sort users by a value descending and keep the first ones, the value is stored on the user as attribute
    private static function rank(Collection $users, int $amountUsers, callable $value, string $attribute): Collection
    {
        return $users->map(function ($user) use ($value, $attribute) {
            $user = clone $user;
            $user->{$attribute} = $value($user);

            return $user;
        })->sortByDesc($attribute)->values()->slice(0, $amountUsers)->values();
    }

    private static function productQuery(array $productIds, $since)
    {
        return DB::table('transaction_product')
            ->join('transactions', 'transactions.id', 'transaction_id')
            ->whereNull('deleted_at')
            ->whereIn('product_id', $productIds)
            ->where('transactions.created_at', '>=', $since);
    }

    private static function amountsPerUser(array $productIds, $since): Collection
    {
        return self::productQuery($productIds, $since)
            ->groupBy('user_id')
            ->selectRaw('user_id, SUM(amount) AS total')
            ->pluck('total', 'user_id');
    }

    // Transactions and positive payments are spendings
    private static function spendingsPerUser($since): Collection
    {
        return DB::table('transactions')
            ->whereNull('deleted_at')
            ->where('created_at', '>=', $since)
            ->where(fn ($query) => $query->where('type', Transaction::TYPE_TRANSACTION)
                ->orWhere(fn ($query) => $query->where('type', Transaction::TYPE_PAYMENT)->where('price', '>', 0)))
            ->groupBy('user_id')
            ->selectRaw('user_id, SUM(price) AS total')
            ->pluck('total', 'user_id')
            ->map(fn ($total) => (float) $total)
            ->filter(fn ($total) => $total > 0);
    }

    // The stakes or the prize value of the game rounds, the column is never user input
    private static function gamblingPerUser(int $type, string $column, $since): Collection
    {
        return DB::table('transactions')
            ->whereNull('deleted_at')
            ->whereNotNull('game_id')
            ->where('type', $type)
            ->where('created_at', '>=', $since)
            ->groupBy('user_id')
            ->selectRaw('user_id, SUM('.$column.') AS total')
            ->pluck('total', 'user_id')
            ->map(fn ($total) => (float) $total)
            ->filter(fn ($total) => $total > 0);
    }

    private static function balanceChangesPerUser($since): Collection
    {
        return DB::table('transactions')
            ->whereNull('deleted_at')
            ->where('created_at', '>=', $since)
            ->groupBy('user_id')
            ->selectRaw('user_id, SUM(CASE WHEN type = ? THEN price ELSE -price END) AS total', [Transaction::TYPE_DEPOSIT])
            ->pluck('total', 'user_id')
            ->map(fn ($total) => (float) $total);
    }

    // The ranked boards in the order of the page, without the empty ones and without the gambling boards for minors
    public static function boards(array $leaderboards, bool $withGambling): array
    {
        $boards = [
            ['key' => 'best_beer', 'header' => 'best_beer_header', 'column' => 'amount', 'value' => 'amount', 'isMoney' => false],
            ['key' => 'best_soda', 'header' => 'best_soda_header', 'column' => 'amount', 'value' => 'amount', 'isMoney' => false],
            ['key' => 'best_snacks', 'header' => 'best_snack_header', 'column' => 'amount', 'value' => 'amount', 'isMoney' => false],
            ['key' => 'best_spenders', 'header' => 'best_spenders_header', 'column' => 'cost', 'value' => 'spending', 'isMoney' => true],
            ['key' => 'biggest_gamblers', 'header' => 'biggest_gamblers_header', 'column' => 'staked', 'value' => 'spending', 'isMoney' => true, 'gambling' => true],
            ['key' => 'luckiest', 'header' => 'luckiest_header', 'column' => 'won', 'value' => 'spending', 'isMoney' => true, 'gambling' => true],
            ['key' => 'best_balance', 'header' => 'best_balance_header', 'column' => 'balance', 'value' => 'balance', 'isMoney' => true],
            ['key' => 'worst_balance', 'header' => 'worst_balance_header', 'column' => 'balance', 'value' => 'balance', 'isMoney' => true],
        ];

        return collect($boards)
            ->reject(fn ($board) => ! $withGambling && ($board['gambling'] ?? false))
            ->map(fn ($board) => $board + ['users' => $leaderboards[$board['key']]])
            ->filter(fn ($board) => $board['users']->isNotEmpty())
            ->values()->all();
    }

    // The leaderboards as JSON, with a small user object for each row
    public static function toApiArray(array $leaderboards, bool $withGambling): array
    {
        $user = fn ($user) => [
            'id' => $user->id,
            'name' => $user->name,
            'avatar' => asset('/storage/avatars/'.($user->avatar ?? Setting::get('default_user_avatar'))),
        ];
        $board = fn (Collection $users, string $value) => $users->map(fn ($item) => [
            'user' => $user($item),
            $value => $item->{$value},
            'change' => $item->change,
        ])->all();

        return [
            'range' => $leaderboards['range'],
            'start_date' => $leaderboards['start_date'],
            'oldest_item_date' => $leaderboards['oldest_item_date'],
            'change_period' => $leaderboards['change_period'],
            'product_ids_configured' => $leaderboards['product_ids_configured'],
            'live' => $leaderboards['live'],
            'live_best_spenders' => $leaderboards['live_best_spenders']->map(fn ($item) => [
                'user' => $user($item),
                'beer' => $item->beer,
                'soda' => $item->soda,
                'snacks' => $item->snacks,
                'spending' => $item->spending,
            ])->all(),
            'best_beer' => $board($leaderboards['best_beer'], 'amount'),
            'best_soda' => $board($leaderboards['best_soda'], 'amount'),
            'best_snacks' => $board($leaderboards['best_snacks'], 'amount'),
            'best_spenders' => $board($leaderboards['best_spenders'], 'spending'),
            'best_balance' => $board($leaderboards['best_balance'], 'balance'),
            'worst_balance' => $board($leaderboards['worst_balance'], 'balance'),
            'totals' => $leaderboards['totals'],
            // The apps show every board in this list, so a new board needs no new app version
            'boards' => array_map(fn ($board) => [
                'key' => $board['key'],
                'title' => __('leaderboards.'.$board['header']),
                'value_title' => __('leaderboards.'.$board['column']),
                'money' => $board['isMoney'],
                'items' => array_map(fn ($item) => [
                    'user' => $user($item),
                    'value' => $item->{$board['value']},
                    'change' => $item->change,
                ], $board['users']->all()),
            ], self::boards($leaderboards, $withGambling)),
        ];
    }
}
