<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Carbon;

/**
 * Data for the Sales chart: per year the daily (by month), weekly and monthly totals,
 * plus a yearly summary across all years.
 */
class SalesChart
{
    public static function build(): array
    {
        $today = Carbon::today();

        $buckets = [];

        Order::whereIn('status', ['completed', 'pending'])
            ->select('created_at', 'total')
            ->cursor()
            ->each(function ($o) use (&$buckets) {
                $d = Carbon::parse($o->created_at)->startOfDay();
                $y = (int) $d->year;
                $m = (int) $d->month;
                $day = (int) $d->day;
                $first = Carbon::create($y, 1, 1)->startOfWeek(Carbon::MONDAY);
                $w = intdiv($first->diffInDays($d), 7);
                $t = (float) $o->total;

                $buckets[$y]['weeks'][$w]['sales'] = ($buckets[$y]['weeks'][$w]['sales'] ?? 0) + $t;
                $buckets[$y]['weeks'][$w]['orders'] = ($buckets[$y]['weeks'][$w]['orders'] ?? 0) + 1;
                $buckets[$y]['months'][$m]['sales'] = ($buckets[$y]['months'][$m]['sales'] ?? 0) + $t;
                $buckets[$y]['months'][$m]['orders'] = ($buckets[$y]['months'][$m]['orders'] ?? 0) + 1;
                $buckets[$y]['days'][$m][$day]['sales'] = ($buckets[$y]['days'][$m][$day]['sales'] ?? 0) + $t;
                $buckets[$y]['days'][$m][$day]['orders'] = ($buckets[$y]['days'][$m][$day]['orders'] ?? 0) + 1;
                $buckets[$y]['total']['sales'] = ($buckets[$y]['total']['sales'] ?? 0) + $t;
                $buckets[$y]['total']['orders'] = ($buckets[$y]['total']['orders'] ?? 0) + 1;
            });

        $years = array_keys($buckets);
        $years[] = (int) $today->year;
        // Complete, gap-free list: from the earliest year (at least 5 years back) up to this year
        $years = [(int) $today->year];
        rsort($years);

        $dash = "\u{2013}";
        $data = [];
        foreach ($years as $y) {
            $yearStart = Carbon::create($y, 1, 1)->startOfDay();
            $yearEnd = Carbon::create($y, 12, 31)->startOfDay();
            $firstMonday = $yearStart->copy()->startOfWeek(Carbon::MONDAY);

            $lastDay = $y === (int) $today->year ? $today : $yearEnd;
            $weekCount = intdiv($firstMonday->diffInDays($lastDay), 7) + 1;

            $weeks = [];
            for ($i = 0; $i < $weekCount; $i++) {
                $start = $firstMonday->copy()->addDays($i * 7);
                $end = $start->copy()->addDays(6);
                if ($start->lt($yearStart)) {
                    $start = $yearStart->copy();
                }
                if ($end->gt($yearEnd)) {
                    $end = $yearEnd->copy();
                }
                $range = $start->month === $end->month
                    ? $start->format('M j').$dash.$end->format('j')
                    : $start->format('M j').$dash.$end->format('M j');

                $weeks[] = [
                    'label' => 'Week '.($i + 1),
                    'range' => $range,
                    'sales' => round((float) ($buckets[$y]['weeks'][$i]['sales'] ?? 0), 2),
                    'orders' => (int) ($buckets[$y]['weeks'][$i]['orders'] ?? 0),
                    'current' => $today->between($start, $end),
                ];
            }

            $months = [];
            $days = [];
            for ($m = 1; $m <= 12; $m++) {
                $months[] = [
                    'label' => Carbon::create($y, $m, 1)->format('F'),
                    'short' => Carbon::create($y, $m, 1)->format('M'),
                    'sales' => round((float) ($buckets[$y]['months'][$m]['sales'] ?? 0), 2),
                    'orders' => (int) ($buckets[$y]['months'][$m]['orders'] ?? 0),
                    'current' => $y === (int) $today->year && $m === (int) $today->month,
                ];

                $dim = Carbon::create($y, $m, 1)->daysInMonth;
                $list = [];
                for ($d = 1; $d <= $dim; $d++) {
                    $date = Carbon::create($y, $m, $d)->startOfDay();
                    $list[] = [
                        'label' => $date->format('D, M j'),
                        'short' => (string) $d,
                        'dow' => $date->format('D'),
                        'sales' => round((float) ($buckets[$y]['days'][$m][$d]['sales'] ?? 0), 2),
                        'orders' => (int) ($buckets[$y]['days'][$m][$d]['orders'] ?? 0),
                        'current' => $date->equalTo($today),
                    ];
                }
                $days[(string) $m] = $list;
            }

            $data[(string) $y] = ['weeks' => $weeks, 'months' => $months, 'days' => $days];
        }

        $yearly = [];
        for ($y = min($years); $y <= (int) $today->year; $y++) {
            $yearly[] = [
                'label' => (string) $y,
                'short' => (string) $y,
                'sales' => round((float) ($buckets[$y]['total']['sales'] ?? 0), 2),
                'orders' => (int) ($buckets[$y]['total']['orders'] ?? 0),
                'current' => $y === (int) $today->year,
            ];
        }

        return [
            'years' => $years,
            'currentYear' => (int) $today->year,
            'currentMonth' => (int) $today->month,
            'data' => $data,
            'yearly' => $yearly,
        ];
    }
}