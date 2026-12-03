<?php

namespace App\Lessons;

use App\Models\AvailabilitySlot;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Opens and removes the availability slots of a tutor.
 */
class OpenSlots
{
    /**
     * Replaces the free slots of a day and keeps the booked ones.
     *
     * @param  list<string>  $times  Some of SlotTimes::STARTS.
     */
    public function save(User $tutor, CarbonImmutable $day, array $times): void
    {
        DB::transaction(function () use ($tutor, $day, $times) {
            User::whereKey($tutor->id)->lockForUpdate()->first();

            $chosen = collect($times)->map(fn (string $time) => $day->setTimeFromTimeString($time));
            $slots = $tutor->slots()->whereDate('starts_at', $day)->lockForUpdate()->get();

            $slots->reject(fn (AvailabilitySlot $slot) => $chosen->contains($slot->starts_at))
                ->filter->isFree()
                ->each($this->delete(...));

            $chosen->reject(fn (CarbonImmutable $startsAt) => $slots->contains('starts_at', $startsAt))
                ->each(fn (CarbonImmutable $startsAt) => $tutor->slots()->create([
                    'starts_at' => $startsAt,
                    'ends_at' => SlotTimes::endOf($startsAt),
                ]));
        }, attempts: 3);
    }

    /** Removes one slot, or says why it has to stay. */
    public function remove(AvailabilitySlot $slot): void
    {
        DB::transaction(function () use ($slot) {
            $slot = AvailabilitySlot::lockForUpdate()->find($slot->id);

            match (true) {
                $slot === null => null,
                ! $slot->isFree() => throw new RuleBroken('Este horário tem uma aula marcada. Cancele a aula antes de remover o horário.'),
                $slot->starts_at <= now() => throw new RuleBroken('Este horário já começou e não pode mais ser removido.'),
                default => $this->delete($slot),
            };
        }, attempts: 3);
    }

    /** The cancelled lessons of a slot go with it. */
    private function delete(AvailabilitySlot $slot): void
    {
        $slot->lessons()->delete();
        $slot->delete();
    }
}
