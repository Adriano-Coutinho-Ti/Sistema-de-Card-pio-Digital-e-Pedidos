<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Um dia da semana de uma loja, com até dois turnos. Acesso sempre por $store->hours(). */
class StoreHour extends Model
{
    protected $fillable = ['day_of_week', 'is_open', 'open_time', 'close_time', 'second_open_time', 'second_close_time'];

    protected function casts(): array
    {
        return ['is_open' => 'boolean', 'day_of_week' => 'integer'];
    }

    /** @return list<array{0: string, 1: string}> turnos como ['11:00', '14:00'] */
    public function shifts(): array
    {
        if (! $this->is_open) {
            return [];
        }

        $shifts = [];

        foreach ([[$this->open_time, $this->close_time], [$this->second_open_time, $this->second_close_time]] as [$open, $close]) {
            if ($open !== null && $close !== null) {
                $shifts[] = [substr($open, 0, 5), substr($close, 0, 5)];
            }
        }

        return $shifts;
    }
}
