<?php
declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use Illuminate\Http\Request;
use App\DTOs\RegisterUserDTO;
use App\Services\RegisterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Contracts\View\View;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\VerifyEmailRequest;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class RegisterController extends Controller
{
    /**
     * @param RegisterRequest $request
     * @return JsonResponse
     */
    public function store(RegisterRequest $request): JsonResponse
    {
        /** @var RegisterService $registerService */
        $registerService = resolve(RegisterService::class);
        $data = RegisterUserDTO::transform($request->validated());

        $registerService->register($data);

        return $this->responseWithSuccess();
    }

    /**
     * @param VerifyEmailRequest $request
     * @return JsonResponse
     */
    public function verifyEmail(VerifyEmailRequest $request): JsonResponse
    {
        /** @var RegisterService $registerService */
        $registerService = resolve(RegisterService::class);

        $registerService->verifyEmail($request->get('token'));

        return $this->responseWithSuccess();
    }

    public function verifyEmailWeb(Request $request): View
    {
        $token = (string) $request->query('token', '');

        try {
            /** @var RegisterService $registerService */
            $registerService = resolve(RegisterService::class);
            $registerService->verifyEmail($token);
            $success = true;
        } catch (ModelNotFoundException) {
            $success = false;
        }

        return view('auth.verify-email-result', ['success' => $success]);
    }
}
