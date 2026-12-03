<?php

class LoginThrottleTest extends TestCase
{
    protected function tryLogin(string $password, string $ip = '10.0.0.1')
    {
        $this->call('POST', 'admin/auth/login', ['username' => 'admin', 'password' => $password], [], [], ['REMOTE_ADDR' => $ip]);
    }

    public function testSixthAttemptFromAnIpIsBlocked()
    {
        for ($i = 0; $i < 5; $i++) {
            $this->tryLogin('wrong');
        }

        $this->tryLogin('admin');
        $this->dontSeeIsAuthenticated('admin');
        $this->assertRedirectedTo('admin/auth/login');
        $this->call('GET', 'admin/auth/login');
        $this->see('Too many attempts');

        $this->tryLogin('admin', '10.0.0.2');
        $this->seeIsAuthenticated('admin');
    }

    public function testLimitIsConfigurable()
    {
        config(['admin.login_throttle.max_attempts' => 0]);

        for ($i = 0; $i < 6; $i++) {
            $this->tryLogin('wrong');
        }

        $this->tryLogin('admin');
        $this->seeIsAuthenticated('admin');
    }
}
