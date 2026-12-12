<input type="hidden" name="form_token"
    value="{{ old('form_token', app(\App\Services\FormTokenService::class)->issue()) }}">