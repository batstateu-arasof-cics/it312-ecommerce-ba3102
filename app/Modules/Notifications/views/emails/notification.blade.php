<!DOCTYPE html>
<html>
<body>
    <h1>{{ config('app.name') }}</h1>
    <p>You have a new {{ str_replace('_', ' ', $template ?? 'notification') }} update.</p>
</body>
</html>
