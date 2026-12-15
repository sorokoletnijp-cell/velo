<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Enums\BikeStatus;
use App\Exceptions\BikeUnavailableException;

/**
 * Типаж состояния велосипеда: переходы available -> rented -> available
 * и проверка технической доступности (наследник может её уточнить).
 */
trait HasAvailability
{
    public function isAvailable(): bool
    {
        return $this->status === BikeStatus::Available
            && $this->technicalUnavailableReason() === null;
    }

    public function unavailableReason(): ?string
    {
        if ($this->status === BikeStatus::Maintenance) {
            return 'Велосипед на техническом обслуживании';
        }

        if ($this->status === BikeStatus::Rented) {
            return 'Велосипед уже выдан другому клиенту';
        }

        return $this->technicalUnavailableReason();
    }

    public function markAsRented(): void
    {
        $reason = $this->unavailableReason();

        if ($reason !== null) {
            throw new BikeUnavailableException($reason);
        }

        $this->status = BikeStatus::Rented;
    }

    public function markAsAvailable(): void
    {
        if ($this->status !== BikeStatus::Rented) {
            throw new BikeUnavailableException('Велосипед не находится в аренде');
        }

        $this->status = BikeStatus::Available;
    }

    public function markAsMaintenance(): void
    {
        if ($this->status === BikeStatus::Rented) {
            throw new BikeUnavailableException('Нельзя отправить на обслуживание выданный велосипед');
        }

        $this->status = BikeStatus::Maintenance;
    }

    public function returnFromMaintenance(): void
    {
        if ($this->status !== BikeStatus::Maintenance) {
            throw new BikeUnavailableException('Велосипед не находится на обслуживании');
        }

        $this->status = BikeStatus::Available;
    }

    protected function technicalUnavailableReason(): ?string
    {
        return null;
    }
}
