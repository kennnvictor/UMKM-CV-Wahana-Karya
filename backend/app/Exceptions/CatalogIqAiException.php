<?php

namespace App\Exceptions;

use RuntimeException;

class CatalogIqAiException extends RuntimeException
{
    private function __construct(
        public readonly string $errorCode,
        public readonly string $publicMessage,
        public readonly int $httpStatus,
    ) {
        parent::__construct($publicMessage);
    }

    public static function unavailable(): self
    {
        return new self(
            'ai_service_unavailable',
            'Layanan chatbot sedang tidak dapat dihubungi. Silakan coba kembali.',
            502,
        );
    }

    public static function timeout(): self
    {
        return new self(
            'ai_service_timeout',
            'Layanan chatbot membutuhkan waktu terlalu lama untuk merespons. Silakan coba kembali.',
            504,
        );
    }
}
