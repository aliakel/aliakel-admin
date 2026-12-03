<?php

use AliAkel\Admin\Auth\Database\Administrator;
use AliAkel\Admin\Auth\Database\OperationLog;
use AliAkel\Admin\Auth\TwoFactor;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorTest extends TestCase
{
    protected $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['admin.two_factor' => ['enable' => true, 'force' => true]]);

        $this->admin = Administrator::first();
        $this->admin->forceFill(['password_changed_at' => now()])->save();
    }

    protected function login()
    {
        $this->be($this->admin->fresh(), 'admin');
    }

    /**
     * Enrol the admin. The code used here is spent, so codeFor(1) is the next valid one.
     */
    protected function enrol(): array
    {
        $secret = TwoFactor::generateSecret();
        $codes = TwoFactor::enable($this->admin, $secret, (new Google2FA())->getCurrentOtp($secret));

        return [$secret, $codes];
    }

    protected function nextCode(string $secret): string
    {
        $totp = new Google2FA();

        return $totp->oathTotp($secret, $totp->getTimestamp() + 1);
    }

    public function testForcedSetup()
    {
        $this->login();

        $this->call('GET', 'admin/auth/users');
        $this->assertRedirectedTo('admin/auth/two-factor');

        $this->call('GET', 'admin/auth/two-factor');
        $this->assertResponseOk();
        $this->see('<svg');

        $secret = session('admin_two_factor_pending_secret');

        $this->call('POST', 'admin/auth/two-factor/enable', ['code' => 'nope']);
        $this->assertFalse(TwoFactor::enabled($this->admin->fresh()));

        $this->call('POST', 'admin/auth/two-factor/enable', ['code' => (new Google2FA())->getCurrentOtp($secret)]);
        $this->assertTrue(TwoFactor::enabled($this->admin->fresh()));
        $this->assertCount(8, session('two_factor_recovery_codes'));

        $this->login();
        $this->call('GET', 'admin/auth/users');
        $this->assertResponseOk();
    }

    public function testOptionalAndDisabled()
    {
        config(['admin.two_factor.force' => false]);
        $this->login();
        $this->call('GET', 'admin/auth/users');
        $this->assertResponseOk();

        $this->enrol();
        $this->login();
        $this->call('GET', 'admin/auth/users');
        $this->assertRedirectedTo('admin/auth/two-factor');

        config(['admin.two_factor.enable' => false]);
        $this->call('GET', 'admin/auth/users');
        $this->assertResponseOk();
    }

    public function testChallenge()
    {
        [$secret] = $this->enrol();
        $this->login();

        // Only the password was given: no page, no ajax endpoint, and no way to replace the secret.
        $this->call('GET', 'admin/auth/users');
        $this->assertRedirectedTo('admin/auth/two-factor');
        $this->json('POST', 'admin/_handle_action_')->assertResponseStatus(403);
        $this->call('POST', 'admin/auth/two-factor/enable', ['code' => '123456']);
        $this->assertResponseStatus(403);

        $code = $this->nextCode($secret);
        $this->call('POST', 'admin/auth/two-factor', ['code' => $code]);
        $this->assertRedirectedTo('admin/auth/users');
        $this->call('GET', 'admin/auth/users');
        $this->assertResponseOk();

        $this->assertFalse(TwoFactor::verify($this->admin, $code), 'A code must not work twice.');
        $this->assertSame(0, OperationLog::where('input', 'like', "%{$code}%")->count());
    }

    public function testRecoveryCodeWorksOnce()
    {
        [, $codes] = $this->enrol();

        $this->assertTrue(TwoFactor::verify($this->admin, strtoupper($codes[0])));
        $this->assertFalse(TwoFactor::verify($this->admin, $codes[0]));
        $this->assertTrue(TwoFactor::verify($this->admin, $codes[1]));
    }

    public function testTooManyAttempts()
    {
        [$secret] = $this->enrol();
        $this->login();

        for ($i = 0; $i < 5; $i++) {
            $this->call('POST', 'admin/auth/two-factor', ['code' => 'wrong']);
        }

        $this->call('POST', 'admin/auth/two-factor', ['code' => $this->nextCode($secret)]);
        $this->call('GET', 'admin/auth/users');
        $this->assertRedirectedTo('admin/auth/two-factor');
    }

    public function testDisableNeedsCode()
    {
        [$secret] = $this->enrol();
        $this->login();

        $this->call('POST', 'admin/auth/two-factor/disable', ['code' => 'wrong']);
        $this->assertTrue(TwoFactor::enabled($this->admin->fresh()));

        $this->call('POST', 'admin/auth/two-factor/disable', ['code' => $this->nextCode($secret)]);
        $this->assertFalse(TwoFactor::enabled($this->admin->fresh()));
    }

    public function testResetCommand()
    {
        $this->enrol();
        $this->artisan('admin:reset-two-factor', ['username' => 'admin']);
        $this->assertFalse(TwoFactor::enabled($this->admin->fresh()));
    }
}
