<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LeaderPeriod {
    public function resolve(Request $request): array {
        $data = $request->validate([
            'period' => ['sometimes', Rule::in(['day', 'week', 'month', 'year', 'custom'])],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'month' => ['nullable', 'date_format:Y-m'],
            'year' => ['nullable', 'integer', 'between:2020,2100'],
            'from' => ['required_if:period,custom', 'nullable', 'date_format:Y-m-d'],
            'to' => [
                'required_if:period,custom',
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:from',
            ],
        ]);
        $type = $data['period'] ?? 'month';
        $now = CarbonImmutable::now('Asia/Jakarta');
        $anchor = CarbonImmutable::parse(
            $data['date'] ?? $now->toDateString(),
            'Asia/Jakarta',
        )->startOfDay();
        [$start, $end] = match ($type) {
            'day' => [$anchor, $anchor->addDay()],
            'week' => [$anchor->startOfWeek(), $anchor->startOfWeek()->addWeek()],
            'year' => [
                $now->setDate((int) ($data['year'] ?? $now->year), 1, 1)->startOfDay(),
                $now->setDate((int) ($data['year'] ?? $now->year), 1, 1)->startOfDay()->addYear(),
            ],
            'custom' => [
                CarbonImmutable::parse($data['from'], 'Asia/Jakarta')->startOfDay(),
                CarbonImmutable::parse($data['to'], 'Asia/Jakarta')->startOfDay()->addDay(),
            ],
            default => [
                CarbonImmutable::parse(
                    ($data['month'] ?? $now->format('Y-m')) . '-01',
                    'Asia/Jakarta',
                )->startOfDay(),
                CarbonImmutable::parse(
                    ($data['month'] ?? $now->format('Y-m')) . '-01',
                    'Asia/Jakarta',
                )
                    ->startOfDay()
                    ->addMonth(),
            ],
        };
        if ($start->diffInDays($end) > 366) {
            throw ValidationException::withMessages(['to' => 'Rentang custom maksimal 366 hari.']);
        }

        return [
            'type' => $type,
            'start' => $start,
            'end' => $end,
            'startUtc' => $start->utc(),
            'endUtc' => $end->utc(),
            'label' => $start->format('d M Y') . ' – ' . $end->subDay()->format('d M Y') . ' (WIB)',
            'bucket' =>
                $type === 'day' ? 'H:00' : ($start->diffInDays($end) <= 62 ? 'Y-m-d' : 'Y-m'),
        ];
    }
}
