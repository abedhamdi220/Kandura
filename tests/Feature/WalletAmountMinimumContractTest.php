<?php

namespace Tests\Feature;

use App\Http\Requests\Wallet\DepositRequest;
use App\Http\Requests\Wallet\WithdrawRequest;
use Tests\TestCase;

class WalletAmountMinimumContractTest extends TestCase
{
    public function test_wallet_action_forms_match_the_server_enforced_minimum(): void
    {
        $depositAmountRules = (new DepositRequest())->rules()['amount'];
        $withdrawAmountRules = (new WithdrawRequest())->rules()['amount'];

        $depositAmountRules = is_array($depositAmountRules)
            ? $depositAmountRules
            : explode('|', $depositAmountRules);
        $withdrawAmountRules = is_array($withdrawAmountRules)
            ? $withdrawAmountRules
            : explode('|', $withdrawAmountRules);

        $this->assertContains('min:1', $depositAmountRules);
        $this->assertContains('min:1', $withdrawAmountRules);

        foreach ([
            resource_path('views/admin/apps/wallet/deposit.blade.php'),
            resource_path('views/admin/apps/wallet/withdraw.blade.php'),
        ] as $viewPath) {
            $view = file_get_contents($viewPath);

            $this->assertIsString($view);
            $this->assertSame(
                1,
                preg_match('/<input\b(?=[^>]*\bname="amount")(?=[^>]*\bmin="1")[^>]*>/s', $view),
                'The wallet amount input must advertise the server-enforced minimum of 1 AED.'
            );
            $this->assertSame(
                0,
                preg_match('/<input\b(?=[^>]*\bname="amount")(?=[^>]*\bmin="0\.01")[^>]*>/s', $view),
                'The wallet amount input must not advertise a lower minimum than the server accepts.'
            );
        }
    }
}
