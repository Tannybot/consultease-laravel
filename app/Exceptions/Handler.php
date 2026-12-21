<?php

namespace App\Exceptions;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class Handler extends ExceptionHandler
{
    /** Redisplay editable fields only. Credentials, files and actor IDs stay out of flash data. */
    protected function invalid($request, ValidationException $exception)
    {
        $fields = ['useremail', 'newemail', 'fname', 'lname', 'address', 'dob', 'tele', 'subject'];
        if ($request->routeIs('student.schedule.add')) {
            $fields = ['title', 'purpose', 'docid', 'nop', 'date', 'time'];
        } elseif ($request->routeIs('admin.faculty.add', 'admin.faculty.edit', 'student.settings.edit', 'faculty.settings.edit')) {
            $fields = ['name', 'email', 'Tele', $request->routeIs('student.settings.edit') ? 'address' : 'spec'];
        }
        $values = array_filter($request->only($fields), 'is_string');
        if ($request->routeIs('faculty.settings.edit') && $request->input('action') === 'update_availability') {
            $values = [];
            foreach (['start_time', 'end_time'] as $field) {
                foreach (range(1, 7) as $day) {
                    $slots = $request->input("$field.$day");
                    if (is_array($slots)) {
                        $values[$field][$day] = array_map(static fn ($time) =>
                            is_string($time) && preg_match('/^\d{2}:\d{2}(:\d{2})?$/D', $time) ? $time : '',
                            array_values($slots)
                        );
                    }
                }
            }
        }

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
