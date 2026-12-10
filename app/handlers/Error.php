<?php
 
namespace App\Handlers;
 
use Monolog\Logger;

final class Error extends \Slim\Handlers\Error
{
    protected $logger;

    protected $container;

    protected $code;

    protected $message;
 
    public function __construct(Logger $logger, $container) {
        $this->logger = $logger;
        $this->container = $container;
    }
 
    public function __invoke($request, $response, \Exception $exception) {

		// Log the message
		$this->logger->error("API - ".$exception->getMessage(), ["code" => $exception->getCode()]);

		// Return Exception data as JSON. Errors thrown by the API carry an HTTP status (400, 403, 404...);
		// any other (database, PHP) is answered with a plain 500, its details stay in the log
		$http = is_int($exception->getCode()) && $exception->getCode() >= 400 && $exception->getCode() < 600;
		$data = [
			'code'    => $http ? $exception->getCode() : 500,
			'message' => $http ? $exception->getMessage() : 'Internal error;',
		];

		$response = $response->withStatus($data['code'])
		->withHeader('Content-Type', 'application/json')
		->write(json_encode($data,JSON_PRETTY_PRINT));

		return $response;

	}
}
