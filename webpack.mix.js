const mix = require('laravel-mix');

// Desktop notifications can keep a headless Windows build waiting after compilation.
if (mix.inProduction()) {
    mix.disableNotifications();
}

mix.js('resources/js/app.js', 'public/js')
    .postCss('resources/css/app.css', 'public/css');
