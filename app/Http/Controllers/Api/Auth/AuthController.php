<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Auth\LoginRequest;
use App\Http\Requests\Api\Auth\RegisterClientRequest;
use App\Http\Requests\Api\Auth\RegisterSpecialistRequest;
use App\Http\Requests\Api\Auth\VerifyEmailRequest;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    /**
     * @OA\Post(
     *     path="/api/auth/register/specialist",
     *     tags={"Auth"},
     *     summary="Registrar especialista y negocio",
     *     description="Crea un usuario specialist y su negocio en una transacción. Envía email de verificación.",
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"name","email","password","password_confirmation","business_name","business_slug"},
     *
     *             @OA\Property(property="name", type="string", example="María García"),
     *             @OA\Property(property="email", type="string", format="email", example="maria@ejemplo.com"),
     *             @OA\Property(property="password", type="string", format="password", example="Password123!"),
     *             @OA\Property(property="password_confirmation", type="string", format="password", example="Password123!"),
     *             @OA\Property(property="business_name", type="string", example="Salón María"),
     *             @OA\Property(property="business_slug", type="string", example="salon-maria")
     *         )
     *     ),
     *
     *     @OA\Response(response=201, description="Registro exitoso"),
     *     @OA\Response(response=422, description="Error de validación")
     * )
     */
    public function registerSpecialist(RegisterSpecialistRequest $request): JsonResponse
    {
        $result = $this->authService->registerSpecialist($request->validated());

        return response()->json([
            'data' => [
                'user' => $this->authService->formatUserSummary($result['user']),
                'business' => $this->authService->formatBusiness($result['business']),
            ],
            'message' => 'Registro exitoso. Revisa tu email para verificar tu cuenta.',
        ], Response::HTTP_CREATED);
    }

    /**
     * @OA\Post(
     *     path="/api/auth/register/client",
     *     tags={"Auth"},
     *     summary="Registrar cliente",
     *     description="Crea un usuario client. Envía email de verificación.",
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"name","email","password","password_confirmation"},
     *
     *             @OA\Property(property="name", type="string", example="Juan Pérez"),
     *             @OA\Property(property="email", type="string", format="email", example="juan@ejemplo.com"),
     *             @OA\Property(property="password", type="string", format="password", example="Password123!"),
     *             @OA\Property(property="password_confirmation", type="string", format="password", example="Password123!")
     *         )
     *     ),
     *
     *     @OA\Response(response=201, description="Registro exitoso"),
     *     @OA\Response(response=422, description="Error de validación")
     * )
     */
    public function registerClient(RegisterClientRequest $request): JsonResponse
    {
        $user = $this->authService->registerClient($request->validated());

        return response()->json([
            'data' => [
                'user' => $this->authService->formatUserSummary($user),
            ],
            'message' => 'Registro exitoso. Revisa tu email para verificar tu cuenta.',
        ], Response::HTTP_CREATED);
    }

    /**
     * @OA\Post(
     *     path="/api/auth/login",
     *     tags={"Auth"},
     *     summary="Iniciar sesión",
     *     description="Autentica al usuario y devuelve un token Sanctum. Requiere email verificado.",
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"email","password"},
     *
     *             @OA\Property(property="email", type="string", format="email", example="specialist@yayegue.com"),
     *             @OA\Property(property="password", type="string", format="password", example="Specialist123!")
     *         )
     *     ),
     *
     *     @OA\Response(response=200, description="Login exitoso"),
     *     @OA\Response(response=401, description="Credenciales incorrectas"),
     *     @OA\Response(response=403, description="Email no verificado"),
     *     @OA\Response(response=422, description="Error de validación"),
     *     @OA\Response(response=429, description="Demasiados intentos")
     * )
     */
    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->login($request->validated());
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], Response::HTTP_FORBIDDEN);
        } catch (ValidationException) {
            return response()->json(['message' => 'Credenciales incorrectas.'], Response::HTTP_UNAUTHORIZED);
        }

        return response()->json([
            'data' => [
                'token' => $result['token'],
                'user' => $this->authService->formatUserSummary($result['user']),
            ],
            'message' => 'ok',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/auth/logout",
     *     tags={"Auth"},
     *     summary="Cerrar sesión",
     *     description="Revoca el token Sanctum actual.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Response(response=200, description="Sesión cerrada"),
     *     @OA\Response(response=401, description="No autenticado")
     * )
     */
    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return response()->json([
            'message' => 'Sesión cerrada correctamente.',
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/auth/verify-email/{id}/{hash}",
     *     tags={"Auth"},
     *     summary="Verificar email",
     *     description="Verifica el email del usuario mediante enlace firmado.",
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Parameter(name="hash", in="path", required=true, @OA\Schema(type="string")),
     *
     *     @OA\Response(response=200, description="Email verificado"),
     *     @OA\Response(response=403, description="Enlace inválido o expirado")
     * )
     */
    public function verifyEmail(VerifyEmailRequest $request): JsonResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email verificado correctamente.']);
        }

        $request->fulfill();

        return response()->json(['message' => 'Email verificado correctamente.']);
    }

    /**
     * @OA\Get(
     *     path="/api/me",
     *     tags={"Me"},
     *     summary="Usuario autenticado",
     *     description="Devuelve los datos del usuario autenticado, incluyendo negocio si es specialist.",
     *     security={{"sanctum":{}}},
     *
     *     @OA\Response(response=200, description="Datos del usuario"),
     *     @OA\Response(response=401, description="No autenticado")
     * )
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->authService->formatUser($request->user()),
            'message' => 'ok',
        ]);
    }
}
