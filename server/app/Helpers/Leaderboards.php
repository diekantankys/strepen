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

        // Best spenders
        $spendings = self::spendingsPerUser($startDate);
        $spendingChanges = $changeDate != null ? self::spendingsPerUser($changeDate) : collect();
        $bestSpenders = self::rank($users, $amountUsers, fn ($user) => round($spendings[$user->id] ?? 0, 2), 'spending')
            ->each(fn ($user) => $user->change = $changeDate != null ? round($spendingChanges[$user->id] ?? 0, 2) : null);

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

    // The leaderboards as JSON, with a small user object for each row
    public static function toApiArray(array $leaderboards): array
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
        ];
    }
}
