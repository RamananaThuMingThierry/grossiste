<?php

namespace App\Services;

use App\Enums\PaymentMethodType;
use App\Interfaces\PaymentMethodManagementInterface;
use App\Models\PaymentMethod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Throwable;

class PaymentMethodManagementService
{
    public function __construct(private PaymentMethodManagementInterface $paymentMethodRepository) {}

    /** @return Collection<int, PaymentMethod> */
    public function paymentMethods(): Collection
    {
        return $this->paymentMethodRepository->allPaymentMethods();
    }

    /** @param array<string, mixed> $data */
    public function createPaymentMethod(array $data): PaymentMethod
    {
        return $this->paymentMethodRepository->createPaymentMethod($this->prepareAttributes($data));
    }

    /** @param array<string, mixed> $data */
    public function updatePaymentMethod(string $encryptedId, array $data): PaymentMethod
    {
        $paymentMethod = $this->findPaymentMethod($encryptedId);

        return $this->paymentMethodRepository->updatePaymentMethod(
            $paymentMethod,
            $this->prepareAttributes($data, $paymentMethod),
        );
    }

    public function deletePaymentMethod(string $encryptedId): void
    {
        $this->paymentMethodRepository->deletePaymentMethod($this->findPaymentMethod($encryptedId));
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function prepareAttributes(array $data, ?PaymentMethod $paymentMethod = null): array
    {
        $code = mb_strtoupper(trim($data['code']));
        if ($this->paymentMethodRepository->codeExists($code, $paymentMethod?->id)) {
            throw ValidationException::withMessages(['code' => 'Ce code est déjà utilisé.']);
        }

        return [
            'code' => $code,
            'name' => trim($data['name']),
            'type' => PaymentMethodType::from($data['type']),
            'description' => $data['description'] ?? null,
            'icon' => $data['icon'] ?? null,
            'color' => $data['color'] ?? null,
            'requires_reference' => (bool) $data['requires_reference'],
            'requires_attachment' => (bool) $data['requires_attachment'],
            'is_active' => (bool) $data['is_active'],
            'sort_order' => (int) $data['sort_order'],
        ];
    }

    private function findPaymentMethod(string $encryptedId): PaymentMethod
    {
        try {
            $id = Crypt::decryptString($encryptedId);
        } catch (Throwable) {
            throw ValidationException::withMessages(['encrypted_id' => 'L’identifiant sélectionné est invalide.']);
        }

        if (! ctype_digit($id)) {
            throw ValidationException::withMessages(['encrypted_id' => 'L’identifiant sélectionné est invalide.']);
        }

        return $this->paymentMethodRepository->paymentMethodById((int) $id)
            ?? throw ValidationException::withMessages(['encrypted_id' => 'Le moyen de paiement sélectionné est introuvable.']);
    }
}
