<?php

use Ctct\Exceptions\CtctException;
use Ctct\Services\BaseService;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;

class BaseServiceUnitTest extends PHPUnit\Framework\TestCase
{
    public function testConvertExceptionHandlesSingleErrorObjectFromGateway()
    {
        // Real response from https://api.constantcontact.com/v2/contacts with an invalid token (403 from AWS API Gateway).
        $gatewayErrorBody = '{"error_key":"server_error","error_message":"Bad Request."}';

        $ctctException = $this->convertResponseToCtctException(new Response(403, [], $gatewayErrorBody));

        $this->assertEquals(403, $ctctException->getCode());
        $this->assertEquals('server_error', $ctctException->getErrors()['error_key']);
        $this->assertStringContainsString('Bad Request.', $ctctException->getMessage());
    }

    public function testConvertExceptionHandlesBodyThatIsNotJson()
    {
        $ctctException = $this->convertResponseToCtctException(new Response(403, [], '<h1>Developer Inactive</h1>'));

        $this->assertEquals([], $ctctException->getErrors());
    }

    private function convertResponseToCtctException(Response $response): CtctException
    {
        $request = new Request('GET', 'https://api.constantcontact.com/v2/contacts');
        $clientException = ClientException::create($request, $response);

        $service = new class('api-key') extends BaseService {
            public function convertExceptionForTest($exception)
            {
                return $this->convertException($exception);
            }
        };

        return $service->convertExceptionForTest($clientException);
    }
}
