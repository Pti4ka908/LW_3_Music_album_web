const mix = require('laravel-mix');

mix.setPublicPath('public');

mix.js('resources/js/app.js', 'js')
   .sass('resources/scss/main.scss', 'css')
   .copy(
       'node_modules/@fortawesome/fontawesome-free/css/all.min.css',
       'public/css/fontawesome.min.css'
   )
   .copyDirectory(
       'node_modules/@fortawesome/fontawesome-free/webfonts',
       'public/webfonts'
   )
   .options({
       processCssUrls: false
   });