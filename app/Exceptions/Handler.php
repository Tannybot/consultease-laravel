<?php

namespace App\Exceptions;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class Handler extends ExceptionHandler
{
    /** Only these scalar fields are redisplayed by the access forms. */
    protected function invalid($request, ValidationException $exception)
    {
        $fields = ['useremail', 'newemail', 'fname', 'lname', 'address', 'dob', 'tele', 'subject'];
        $values = array_filter($request->only($fields), 'is_string');

        return redirect($exception->redirectTo ?? url()->previous())
            ->withInput($values)
            ->withErrors($exception->errors(), $exception->errorBag);
    }

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->renderable(function (QueryException $e, $request) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Unable to complete the request.'], 500)
                : response('Unable to complete the request. Please try again later.', 500);
        });

        $this->reportable(function (QueryException $e) {
            // QueryException messages include interpolated bindings, including credentials.
            Log::error('Database operation failed', ['sqlstate' => (string) $e->getCode()]);

            return false;
        });
    }
}
