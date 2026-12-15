<?php

namespace App\Services;

use App\Interfaces\PackagingManagementInterface;
use App\Models\Packaging;
use App\Models\PackagingType;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class PackagingManagementService
{
    public function __construct(
        private PackagingManagementInterface $packagingRepository,
        private PackagingDepositLedgerManagementService $depositLedgerService,
    ) {}

    /** @param array<string, mixed> $filters */
    public function packagings(array $filters, int $perPage): LengthAwarePaginator
    {
        if (isset($filters['packaging_type_encrypted_id'])) {
            $filters['packaging_type_id'] = $this->activePackagingTypeId($filters['packaging_type_encrypted_id']);
            unset($filters['packaging_type_encrypted_id']);
        }

        return $this->packagingRepository->paginatePackagings($filters, $perPage);
    }

    /** @return Collection<int, array{encrypted_id: string|null, code: string, name: string}> */
    public function packagingTypeOptions(): Collection
    {
        return $this->packagingRepository->packagingTypeOptions()
            ->map(fn (PackagingType $packagingType): array => [
                'encrypted_id' => $packagingType->encrypted_id,
                'code' => $packagingType->code,
                'name' => $packagingType->name,
            ]);
    }

    /** @param array<string, mixed> $data */
    public function createPackaging(array $data, User $actor): Packaging
    {
        $attributes = $this->prepareAttributes($data);
        $attributes['image'] = $this->storeImage($data['image'] ?? null);

        return DB::transaction(function () use ($attributes, $data, $actor): Packaging {
            $packaging = $this->packagingRepository->createPackaging($attributes);

            if ($packaging->is_deposit_required && (float) $packaging->deposit_amount > 0) {
                $this->depositLedgerService->recordChange([
                    'packaging_id' => $packaging->id,
                    'previous_amount' => '0.00',
                    'new_amount' => $packaging->deposit_amount,
                    'effective_at' => now(),
                    'changed_by' => $actor->id,
                    'reason' => filled($data['deposit_change_reason'] ?? null)
                        ? trim($data['deposit_change_reason'])
                        : 'Valeur initiale de la consigne.',
                ]);
            }

            return $packaging;
        });
    }

    /** @param array<string, mixed> $data */
    public function updatePackaging(string $encryptedId, array $data, User $actor): Packaging
    {
        $packaging = $this->findPackaging($encryptedId);
        $oldImage = $packaging->image;
        $previousDepositAmount = $packaging->is_deposit_required ? $packaging->deposit_amount : '0.00';
        $attributes = $this->prepareAttributes($data, $packaging);
        $newDepositAmount = $attributes['is_deposit_required'] ? $attributes['deposit_amount'] : '0.00';
        $newImage = $this->storeImage($data['image'] ?? null);

        if ($newImage !== null) {
            $attributes['image'] = $newImage;
        }

        $updatedPackaging = DB::transaction(function () use ($attributes, $data, $packaging, $actor, $previousDepositAmount, $newDepositAmount): Packaging {
            $packaging = $this->packagingRepository->updatePackaging($packaging, $attributes);

            if ($this->amountInCents($previousDepositAmount) !== $this->amountInCents($newDepositAmount)) {
                $this->depositLedgerService->recordChange([
                    'packaging_id' => $packaging->id,
                    'previous_amount' => $previousDepositAmount,
                    'new_amount' => $newDepositAmount,
                    'effective_at' => now(),
                    'changed_by' => $actor->id,
                    'reason' => filled($data['deposit_change_reason'] ?? null)
                        ? trim($data['deposit_change_reason'])
                        : 'Montant modifié depuis la fiche emballage.',
                ]);
            }

            return $packaging;
        });

        if ($newImage !== null && $oldImage !== null) {
            Storage::disk('public')->delete($oldImage);
        }

        return $updatedPackaging;
    }

    public function deletePackaging(string $encryptedId): void
    {
        $this->packagingRepository->deletePackaging($this->findPackaging($encryptedId));
    }

    public function restorePackaging(string $encryptedId): Packaging
    {
        $packaging = $this->findPackaging($encryptedId, true);

        if (! $packaging->trashed()) {
            throw ValidationException::withMessages([
                'encrypted_id' => 'Cet emballage n’est pas supprimé.',
            ]);
        }

        return $this->packagingRepository->restorePackaging($packaging);
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function prepareAttributes(array $data, ?Packaging $packaging = null): array
    {
        $code = mb_strtoupper(trim($data['code']));
        if ($this->packagingRepository->codeExists($code, $packaging?->id)) {
            throw ValidationException::withMessages(['code' => 'Ce code est déjà utilisé.']);
        }

        return [
            'packaging_type_id' => $this->activePackagingTypeId($data['packaging_type_encrypted_id']),
            'code' => $code,
            'name' => trim($data['name']),
            'description' => $data['description'] ?? null,
            'size' => $data['size'] ?? null,
            'material' => $data['material'] ?? null,
            'is_reusable' => (bool) $data['is_reusable'],
            'is_returnable' => (bool) $data['is_returnable'],
            'is_deposit_required' => (bool) $data['is_deposit_required'],
            'deposit_amount' => $data['deposit_amount'] ?? 0,
            'cost_price' => $data['cost_price'] ?? 0,
            'is_active' => (bool) $data['is_active'],
        ];
    }

    private function activePackagingTypeId(string $encryptedId): int
    {
        $id = $this->decryptId($encryptedId, 'packaging_type_encrypted_id');

        return $this->packagingRepository->packagingTypeById($id)
            ?? throw ValidationException::withMessages([
                'packaging_type_encrypted_id' => 'Le type d’emballage sélectionné est indisponible.',
            ]);
    }

    private function storeImage(mixed $image): ?string
    {
        if (! $image instanceof UploadedFile) {
            return null;
        }

        return $image->store('packagings', 'public');
    }

    private function amountInCents(string|int|float $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function findPackaging(string $encryptedId, bool $withTrashed = false): Packaging
    {
        $id = $this->decryptId($encryptedId, 'encrypted_id');

        return $this->packagingRepository->packagingById($id, $withTrashed)
            ?? throw ValidationException::withMessages([
                'encrypted_id' => 'L’emballage sélectionné est introuvable.',
            ]);
    }

    private function decryptId(string $encryptedId, string $field): int
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages([$field => 'L’identifiant sélectionné est invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages([$field => 'L’identifiant sélectionné est invalide.']);
        }

        return (int) $id;
    }
}
