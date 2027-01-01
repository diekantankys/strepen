<?php

namespace App\Services;

use Random\Randomizer;

// Poker with six ranks: five cards each, one chance to swap cards and the best hand wins
class PictureHand
{
    // Five copies of each rank, ordered from low to high.
    public const RANKS = ['9', '10', 'J', 'Q', 'K', 'A'];

    // The hands from low to high, a prize is won with its hand or a better one
    public const HANDS = ['junk', 'one_pair', 'two_pairs', 'three_of_a_kind', 'full_house', 'four_of_a_kind', 'five_of_a_kind'];

    private const COPIES = 5;

    private const SIZE = 5;

    // Shuffle the deck, the cards after both hands are used for swapping
    /** @return array{cards: list<int>, dealer: list<int>, deck: list<int>} */
    public static function deal(Randomizer $random): array
    {
        $deck = $random->shuffleArray(array_merge(...array_map(fn ($rank) => array_fill(0, self::COPIES, $rank), array_keys(self::RANKS))));

        return [
            'cards' => array_slice($deck, 0, self::SIZE),
            'dealer' => array_slice($deck, self::SIZE, self::SIZE),
            'deck' => array_slice($deck, self::SIZE * 2),
        ];
    }

    // Get a key to compare hands with: the kind of hand, then the ranks of the biggest groups first
    /**
     * @param  list<int>  $cards
     * @return list<int>
     */
    public static function score(array $cards): array
    {
        $counts = array_count_values($cards);
        $ranks = array_keys($counts);
        usort($ranks, fn ($a, $b) => [$counts[$b], $b] <=> [$counts[$a], $a]);
        $kind = match (array_map(fn ($rank) => $counts[$rank], $ranks)) {
            [5] => 6,
            [4, 1] => 5,
            [3, 2] => 4,
            [3, 1, 1] => 3,
            [2, 2, 1] => 2,
            [2, 1, 1, 1] => 1,
            default => 0,
        };

        return [$kind, ...$ranks];
    }

    // Hands of the same kind have the same length, so they compare rank by rank
    public static function compare(array $score, array $other): int
    {
        return $score[0] <=> $other[0] ?: $score <=> $other;
    }

    // The dealer keeps every group, with nothing she only keeps her highest rank
    /**
     * @param  list<int>  $cards
     * @return list<bool>
     */
    public static function dealerHolds(array $cards): array
    {
        $counts = array_count_values($cards);
        $holds = array_map(fn ($card) => $counts[$card] > 1, $cards);
        if (! in_array(true, $holds, true)) {
            $holds[array_search(max($cards), $cards, true)] = true;
        }

        return $holds;
    }

    // Swap the cards that are not held, both players draw from the same deck
    /**
     * @param  array{cards: list<int>, dealer: list<int>, deck: list<int>}  $state
     * @param  list<bool>  $holds
     */
    public static function showdown(array $state, array $holds): array
    {
        $deck = $state['deck'];
        $cards = self::swap($state['cards'], $holds, $deck);
        $dealerHolds = self::dealerHolds($state['dealer']);
        $dealer = self::swap($state['dealer'], $dealerHolds, $deck);
        $score = self::score($cards);
        $dealerScore = self::score($dealer);

        return [
            'cards' => $cards,
            'holds' => $holds,
            'dealerStart' => $state['dealer'],
            'dealerHolds' => $dealerHolds,
            'dealer' => $dealer,
            'hand' => $score[0],
            'dealerHand' => $dealerScore[0],
            'outcome' => self::compare($score, $dealerScore),
        ];
    }

    /**
     * @param  list<int>  $cards
     * @param  list<bool>  $holds
     * @param  list<int>  $deck
     * @return list<int>
     */
    private static function swap(array $cards, array $holds, array &$deck): array
    {
        foreach ($cards as $index => $card) {
            if (! $holds[$index]) {
                $cards[$index] = array_shift($deck);
            }
        }

        return $cards;
    }
}
