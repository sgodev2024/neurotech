<?php

namespace App\Exceptions;

use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }
    public function render($request, Throwable $exception)
    {

        if ($request->is('api/v1/*')) {
            $status = $exception instanceof \Illuminate\Session\TokenMismatchException ? 419 : ($exception instanceof ValidationException ? 422
                : ($exception instanceof ModelNotFoundException ? 404
                : ($exception instanceof \Illuminate\Auth\AuthenticationException ? 401
                : ($exception instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface ? $exception->getStatusCode() : 500))));
            return response()->json(['data' => null, 'error' => [
                'code' => (string) $status,
                'message' => $status >= 500 ? 'Không thể xử lý yêu cầu.' : ($exception instanceof ValidationException ? 'Vui lòng kiểm tra thông tin.' : ($status === 404 ? 'Không tìm thấy dữ liệu.' : ($status === 401 ? 'Vui lòng đăng nhập.' : $exception->getMessage()))),
                'field_errors' => $exception instanceof ValidationException ? $exception->errors() : (object) [],
            ]], $status);
        }
        if ($exception instanceof ModelNotFoundException) {
            abort(404);
        }

        if ($exception instanceof \Illuminate\Session\TokenMismatchException) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.'], 419);
            }
            toastr()->warning('Phiên làm việc đã hết hạn do trang để quá lâu. Vui lòng thử lại!');
            return redirect()->back()->withInput($request->except('password', 'password_confirmation', '_token'));
        }

        // if ($exception instanceof ValidationException) {
        //     return response()->json([
        //         'errors' => $exception->errors(),
        //     ], 422);
        // }

        return parent::render($request, $exception);
    }
}
