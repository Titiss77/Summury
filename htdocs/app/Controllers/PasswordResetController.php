<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\AuditLogModel;

class PasswordResetController extends BaseController
{
    private const RESET_CODE_TTL = 900;
    private const RESET_VERIFICATION_TTL = 600;
    private const RATE_WINDOW = 900;
    private const RESET_SEND_LIMIT_EMAIL = 3;
    private const RESET_SEND_LIMIT_IP = 10;
    private const RESET_VERIFY_LIMIT_EMAIL = 10;
    private const RESET_VERIFY_LIMIT_IP = 40;

    public function forgotPasswordView()
    {
        return view('auth/forgot_password');
    }

    public function sendCode()
    {
        $emailInput = $this->request->getPost('email');
        $email = is_string($emailInput) ? trim($emailInput) : '';

        if ('' === $email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->with('error', 'Veuillez fournir une adresse e-mail valide.');
        }

        $emailKey = hash('sha256', strtolower($email));
        $ipKey = hash('sha256', (string) $this->request->getIPAddress());
        $emailLimited = $this->rateLimitExceeded('reset-send-email-' . $emailKey, self::RESET_SEND_LIMIT_EMAIL);
        $ipLimited = $this->rateLimitExceeded('reset-send-ip-' . $ipKey, self::RESET_SEND_LIMIT_IP);

        $users = auth()->getProvider();
        $user = $users->findByCredentials(['email' => $email]);

        if ($user && !$emailLimited && !$ipLimited) {
            $code = (string) random_int(100000, 999999);
            try {
                $emailConfig = config('Email');
                $emailService = \Config\Services::email();
                $emailService->initialize($emailConfig);
                $emailService->setFrom($emailConfig->fromEmail, $emailConfig->fromName);
                $emailService->setTo($email);
                $emailService->setSubject('Code de réinitialisation de mot de passe');

                $siteName = esc((string) env('SITENAME', ''));
                $message = "
                <div style='font-family: Inter, Helvetica, Arial, sans-serif; background-color: #f3f5f8; padding: 40px 20px; color: #182131;'>
                    <div style='max-width: 500px; margin: 0 auto; background-color: #ffffff; border-radius: 10px; padding: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border: 1px solid #e1e5ec;'>
                        <div style='text-align: center; margin-bottom: 20px;'>
                            <h2 style='color: #182131; margin: 0; font-size: 22px; font-weight: 800;'>{$siteName}</h2>
                        </div>
                        <p style='font-size: 15px; line-height: 1.6; color: #657084;'>Bonjour,</p>
                        <p style='font-size: 15px; line-height: 1.6; color: #657084;'>Vous avez demandé à réinitialiser votre mot de passe. Voici votre code de vérification :</p>
                        <div style='text-align: center; margin: 35px 0;'>
                            <span style='display: inline-block; font-size: 32px; font-weight: bold; letter-spacing: 8px; color: #ffffff; background-color: #98733d; padding: 15px 30px; border-radius: 8px; box-shadow: 0 4px 6px rgba(152, 115, 61, 0.2);'>{$code}</span>
                        </div>
                        <p style='font-size: 14px; text-align: center; color: #657084;'>Ce code est valide pendant <strong>15 minutes</strong>.</p>
                        <hr style='border: none; border-top: 1px solid #e1e5ec; margin: 30px 0;'>
                        <p style='font-size: 12px; text-align: center; color: #8791a1; margin: 0; line-height: 1.5;'>Si vous n'avez pas fait cette demande, vous pouvez ignorer cet e-mail en toute sécurité. Votre compte reste protégé.</p>
                    </div>
                </div>
                ";
                $emailService->setMessage($message);

                $sent = $emailService->send();
            } catch (\Throwable $e) {
                $sent = false;
                log_message('error', 'Erreur d’envoi de l’e-mail de réinitialisation : {message}', ['message' => $e->getMessage()]);
            }

            if ($sent) {
                cache()->save('reset-code-' . $emailKey, $code, self::RESET_CODE_TTL);
            } else {
                log_message('error', 'Erreur d’envoi de l’e-mail de réinitialisation.');
            }
        }

        session()->set('reset_email', $email);
        session()->remove('reset_verified_at');

        return redirect()->to('forgot-password/verify')->with('message', 'Si cette adresse e-mail correspond à un compte, un code à 6 chiffres a été envoyé.');
    }

    public function verifyCodeView()
    {
        if (!session()->has('reset_email')) {
            return redirect()->to('forgot-password');
        }

        return view('auth/verify_reset_code');
    }

    public function verifyCode()
    {
        $email = session('reset_email');
        $code = $this->request->getPost('code');

        if (!is_string($email) || '' === $email || !is_string($code) || !preg_match('/^\d{6}$/D', $code)) {
            return redirect()->to('forgot-password')->with('error', 'Session expirée ou code manquant.');
        }

        $emailKey = hash('sha256', strtolower($email));
        $ipKey = hash('sha256', (string) $this->request->getIPAddress());
        $emailLimited = $this->rateLimitExceeded('reset-verify-email-' . $emailKey, self::RESET_VERIFY_LIMIT_EMAIL);
        $ipLimited = $this->rateLimitExceeded('reset-verify-ip-' . $ipKey, self::RESET_VERIFY_LIMIT_IP);
        if ($emailLimited || $ipLimited) {
            cache()->delete('reset-code-' . $emailKey);
            session()->remove('reset_verified_at');

            return redirect()->back()->with('error', 'Code invalide ou expiré.');
        }

        $cachedCode = cache('reset-code-' . $emailKey);
        if (is_string($cachedCode) && hash_equals($cachedCode, $code)) {
            cache()->delete('reset-code-' . $emailKey);
            session()->set('reset_verified_at', time());

            return redirect()->to('forgot-password/reset')->with('message', 'Code validé. Choisissez votre nouveau mot de passe.');
        }

        return redirect()->back()->with('error', 'Code invalide ou expiré.');
    }

    public function resetPasswordView()
    {
        if (!$this->hasValidResetVerification()) {
            return redirect()->to('forgot-password');
        }

        return view('auth/reset_password');
    }

    public function updatePassword()
    {
        if (!$this->hasValidResetVerification()) {
            return redirect()->to('forgot-password');
        }

        $rules = [
            'password' => 'required|min_length[12]',
            'password_confirm' => 'required|matches[password]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $email = (string) session('reset_email');
        $users = auth()->getProvider();
        $user = $users->findByCredentials(['email' => $email]);
        if (!$user) {
            session()->remove(['reset_email', 'reset_verified_at']);

            return redirect()->to('forgot-password')->with('error', 'La demande de réinitialisation a expiré.');
        }

        $user->fill(['password' => $this->request->getPost('password')]);
        if (!$users->save($user)) {
            return redirect()->back()->withInput()->with('error', "Impossible d'enregistrer le nouveau mot de passe. Réessayez.");
        }

        (new AuditLogModel())->logAction(
            'Réinitialisation Mot de passe',
            "L'utilisateur ID {$user->id} a réinitialisé son mot de passe via un code de secours e-mail."
        );

        cache()->delete('reset-code-' . hash('sha256', strtolower($email)));
        session()->remove(['reset_email', 'reset_verified_at']);

        return redirect()->to('z')->with('message', 'Votre mot de passe a été modifié avec succès. Vous pouvez maintenant vous connecter.');
    }

    private function hasValidResetVerification(): bool
    {
        $email = session('reset_email');
        $verifiedAt = session('reset_verified_at');
        if (!is_string($email) || '' === $email || !is_numeric($verifiedAt)) {
            return false;
        }

        $verifiedAt = (int) $verifiedAt;
        if ($verifiedAt > time() || time() - $verifiedAt > self::RESET_VERIFICATION_TTL) {
            session()->remove(['reset_email', 'reset_verified_at']);

            return false;
        }

        return true;
    }

    private function rateLimitExceeded(string $key, int $limit): bool
    {
        $now = time();
        $cacheKey = $key . '-window';
        $cachedAttempts = cache()->get($cacheKey);
        $attempts = is_array($cachedAttempts) ? $cachedAttempts : [];
        $cutoff = $now - self::RATE_WINDOW;
        $attempts = array_values(array_filter(
            $attempts,
            static fn ($attempt): bool => is_int($attempt) && $attempt > $cutoff,
        ));

        $exceeded = count($attempts) >= $limit;
        if (!$exceeded) {
            $attempts[] = $now;
        }

        cache()->save($cacheKey, $attempts, self::RATE_WINDOW);

        return $exceeded;
    }
}
