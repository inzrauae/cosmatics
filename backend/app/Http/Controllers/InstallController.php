<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * For cPanel accounts without SSH/Terminal: visit /install?key=YOUR_INSTALL_KEY once
 * to create the tables and seed the catalogue + admin user. Then REMOVE INSTALL_KEY
 * from .env (or leave it empty) so this URL is switched off.
 */
class InstallController extends Controller
{
    public function run(Request $request)
    {
        $key = (string) config('store.install_key');
        abort_if($key === '' || ! hash_equals($key, (string) $request->query('key')), 404);

        @set_time_limit(300);
        $out = '';
        foreach ([['migrate', ['--force' => true]], ['db:seed', ['--force' => true]], ['optimize:clear', []]] as [$cmd, $args]) {
            Artisan::call($cmd, $args);
            $out .= "$ php artisan $cmd\n" . Artisan::output() . "\n";
        }
        if (! file_exists(public_path('images/products'))) {
            @mkdir(public_path('images/products'), 0755, true);
        }
        $out .= "Done. Now set INSTALL_KEY= (empty) in .env and log in at /admin.\n";

        return response($out, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
