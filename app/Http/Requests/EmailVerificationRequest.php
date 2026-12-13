<?php

namespace App\Http\Requests;

use App\Models\Prospecto;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class EmailVerificationRequest extends FormRequest
{
    private $user;

    public function __construct()
    {
        $this->user = $this->getUserToValidate();
    }

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        $user = $this->user();

        if (! isset($user)) {
            return false;
        }

        if (! hash_equals((string) $user->getKey(), (string) $this->route('id'))) {
            return false;
        }

        if (! hash_equals(sha1($user->getEmailForVerification()), (string) $this->route('hash'))) {
            return false;
        }

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            //
        ];
    }

    /**
     * Fulfill the email verification request.
     *
     * @return void
     */
    public function fulfill()
    {
        if (! $this->user()->hasVerifiedEmail()) {
            $this->user()->markEmailAsVerified();
            event(new Verified($this->user()));
        }
    }

    /**
     * Configure the validator instance.
     *
     * @return Validator
     */
    public function withValidator(Validator $validator)
    {
        return $validator;
    }

    /**
     * @return User|Prospecto
     */
    public function getUserToValidate()
    {
        $request = request();
        $isEmployee = $request->has('employee');
        $user = $request->route('id');
        $userAuth = $request->user() ? $request->user()->getKey() : -1;

        if ($user && ($isEmployee || $userAuth != $user)) {
            $user = $isEmployee ? Prospecto::find($user) : User::find($user);
        } else {
            $user = $request->user();
        }

        return $user;
    }

    /**
     * @return User|Prospecto
     */
    public function user($guard = null)
    {
        return $this->user;
    }
}
