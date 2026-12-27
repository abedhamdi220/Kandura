<?php

namespace Tests\Feature;

use App\Exceptions\ApiHandlerException;
use App\Exceptions\InsufficientWalletBalanceException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ApiExceptionSanitizationTest extends TestCase
{
    public function test_unexpected_exceptions_are_not_exposed_by_controller_responses(): void
    {
        $sql = 'select * from private_customer_records';
        $secret = 'SQLSTATE[42S02] private schema details';
        $exception = new QueryException('mysql', $sql, [], new \PDOException($secret));

        $response = api_exception_response($exception);
        $payload = $response->getData(true);

        $this->assertSame(500, $response->getStatusCode());
        $this->assertSame(__('messages.error_msg'), $payload['message']);
        $this->assertNull($payload['error']);
        $this->assertStringNotContainsString($sql, json_encode($payload));
        $this->assertStringNotContainsString($secret, json_encode($payload));
    }

    public function test_api_exception_handler_does_not_expose_database_details(): void
    {
        $sql = 'select * from confidential_table';
        $secret = 'database host and credentials';
        $exception = new QueryException('mysql', $sql, [], new \PDOException($secret));

        $request = Request::create('/api/v1/test', 'GET');
        $response = (new ApiHandlerException())($exception, $request);
        $payload = $response->getData(true);

        $this->assertSame(500, $response->getStatusCode());
        $this->assertSame(__('messages.error_msg'), $payload['message']);
        $this->assertNull($payload['error']);
        $this->assertStringNotContainsString($sql, json_encode($payload));
        $this->assertStringNotContainsString($secret, json_encode($payload));
    }

    public function test_validation_exceptions_keep_their_safe_field_errors(): void
    {
        $exception = ValidationException::withMessages([
            'order' => ['This order cannot be changed in its current state.'],
        ]);

        $response = api_exception_response($exception);
        $payload = $response->getData(true);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame(
            [['field' => 'order', 'error' => 'This order cannot be changed in its current state.']],
            $payload['errors']
        );
    }

    public function test_insufficient_wallet_balance_is_returned_as_a_safe_validation_error(): void
    {
        $exception = new InsufficientWalletBalanceException(__('messages.insufficient_balance'));
        $response = api_exception_response($exception);
        $payload = $response->getData(true);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame(
            [['field' => 'balance', 'error' => __('messages.insufficient_balance')]],
            $payload['errors']
        );
    }
}
