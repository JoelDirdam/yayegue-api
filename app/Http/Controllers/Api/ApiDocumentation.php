<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use OpenApi\Attributes as OA;

#[OA\Info(
    title: 'Yayegue API',
    version: '1.0.0',
    description: 'API REST para la plataforma de agendas virtuales Yayegue.',
    contact: new OA\Contact(email: 'dev@yayegue.com')
)]
#[OA\Server(url: 'http://localhost:8000', description: 'Servidor de desarrollo')]
#[OA\SecurityScheme(
    securityScheme: 'sanctum',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'Token',
    description: 'Token de API generado por Laravel Sanctum. Enviar en header: Authorization: Bearer {token}'
)]
#[OA\Tag(name: 'Auth', description: 'Registro, login, logout y verificación de email')]
#[OA\Tag(name: 'Me', description: 'Datos del usuario autenticado')]
class ApiDocumentation {}
