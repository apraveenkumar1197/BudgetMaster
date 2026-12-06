<?php

namespace App\Services\Auth;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use OTPHP\InternalClock;
use OTPHP\TOTP;

class AuthenticatorService
{
    public function newSetup(User $user): array
    {
        $totp = TOTP::generate(new InternalClock());
        $totp->setIssuer('BudgetMaster');
        $totp->setLabel($user->email);
        $writer = new Writer(new ImageRenderer(new RendererStyle(240), new SvgImageBackEnd()));

        return [
            'secret' => $totp->getSecret(),
            'qr' => 'data:image/svg+xml;base64,'.base64_encode($writer->writeString($totp->getProvisioningUri())),
        ];
    }

    public function matchingStep(string $secret, string $code): ?int
    {
        $totp = TOTP::createFromSecret($secret, new InternalClock());
        $period = $totp->getPeriod();
        $step = intdiv(now()->timestamp, $period);

        foreach ([$step, $step - 1, $step + 1] as $candidate) {
            if ($totp->verify($code, $candidate * $period)) {
                return $candidate;
            }
        }

        return null;
    }
}
